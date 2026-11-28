<?php

namespace App\Http\Controllers;

use App\Events\AktivitasKonsultasi;
use App\Events\PesanDibaca;
use App\Events\PesanDikirim;
use App\Models\Konsultasi;
use App\Models\Pesan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KonsultasiController extends Controller
{
    public function show(Konsultasi $konsultasi)
    {
        $user = Auth::user();

        abort_unless(
            $konsultasi->audiens_id === $user->id || $konsultasi->konsultan_id === $user->id,
            403
        );

        // Tandai respon konsultasi ini sudah dibaca saat obrolan dibuka.
        session([
            Konsultasi::kunciSessionRespon($user->id, $konsultasi->id) => $konsultasi->kunciRespon(),
        ]);

        $batasWaktu = $user->id === $konsultasi->audiens_id
            ? $konsultasi->dibersihkan_audiens_pada
            : $konsultasi->dibersihkan_konsultan_pada;

        $konsultasi->load(['pesans' => function ($query) use ($user, $batasWaktu) {
            $query->where(function ($q) use ($user) {
                $q->where('disembunyikan_oleh_pengirim', false)
                  ->orWhere('pengirim_id', '!=', $user->id);
            });

            if ($batasWaktu) {
                $query->where('created_at', '>', $batasWaktu);
            }

            $query->orderBy('created_at');
        }, 'pesans.pengirim', 'pesans.balasKe.pengirim', 'audiens', 'konsultan']);

        $this->tandaiDibaca($konsultasi, $user->id);

        return view('konsultasi.show', compact('konsultasi'));
    }

    /**
     * Versi ringkas aktivitas konsultasi untuk polling frontend.
     * Dipakai agar status/respon terbaru tampil tanpa refresh manual.
     */
    public function versiAktivitas()
    {
        $user = Auth::user();

        $konsultasis = Konsultasi::query()
            ->withMax(['pesans' => function ($query) use ($user) {
                // Hanya pesan masuk yang memengaruhi versi, agar pesan yang
                // dikirim sendiri tidak memicu muat ulang halaman.
                $query->where('pengirim_id', '!=', $user->id);
            }], 'id')
            ->where(function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('audiens_id', $user->id)
                        ->where('disembunyikan_oleh_audiens', false);
                })->orWhere(function ($q) use ($user) {
                    $q->where('konsultan_id', $user->id)
                        ->where('disembunyikan_oleh_konsultan', false);
                });
            })
            ->get(['id', 'status', 'alasan_tolak', 'updated_at']);

        $mengetik = $konsultasis
            ->filter(fn ($konsultasi) => Cache::has($this->kunciMengetik($konsultasi, $this->idLawanBicara($konsultasi, $user->id))))
            ->pluck('id')
            ->values();

        return response()->json([
            'versi' => Konsultasi::versiAktivitasDari($konsultasis),
            'versi_pesan' => Konsultasi::versiPesanDari($konsultasis),
            'mengetik' => $mengetik,
        ]);
    }

    /**
     * Tandai pengguna sedang mengetik di konsultasi ini.
     * Status disimpan sementara di cache (5 detik) tanpa database.
     */
    public function mengetik(Konsultasi $konsultasi)
    {
        $user = Auth::user();

        abort_unless(
            $konsultasi->audiens_id === $user->id || $konsultasi->konsultan_id === $user->id,
            403
        );

        Cache::put($this->kunciMengetik($konsultasi, $user->id), 1, now()->addSeconds(5));

        return response()->json(['success' => true]);
    }

    private function kunciMengetik(Konsultasi $konsultasi, int $userId): string
    {
        return 'konsultasi-mengetik:' . $konsultasi->id . ':' . $userId;
    }

    private function idLawanBicara(Konsultasi $konsultasi, int $userId): int
    {
        return $konsultasi->audiens_id === $userId
            ? (int) $konsultasi->konsultan_id
            : (int) $konsultasi->audiens_id;
    }

    public function destroy(Konsultasi $konsultasi)
    {
        $user = Auth::user();

        $isParticipant = $konsultasi->audiens_id === $user->id || $konsultasi->konsultan_id === $user->id;
        $isAdmin = $user->role === 'admin';

        abort_unless($isParticipant || $isAdmin, 403);

        // Hanya admin yang boleh menghapus data dari database.
        if ($isAdmin) {
            $konsultasi->load('pesans');
            foreach ($konsultasi->pesans as $pesan) {
                if ($pesan->file_path) {
                    Storage::disk('public')->delete($pesan->file_path);
                }
            }
            $konsultasi->pesans()->delete();
            $konsultasi->delete();

            return redirect()->route('admin.pemantauan.index')->with('success', 'Konsultasi berhasil dihapus permanen dari database.');
        }

        if ($konsultasi->audiens_id === $user->id) {
            $konsultasi->update(['disembunyikan_oleh_audiens' => true]);
        } else {
            $konsultasi->update(['disembunyikan_oleh_konsultan' => true]);
        }

        return back()->with('success', 'Konsultasi disembunyikan dari daftar Anda. Data tetap tersimpan di sistem.');
    }

    public function terima(Request $request, Konsultasi $konsultasi)
    {
        $user = Auth::user();

        abort_unless($konsultasi->konsultan_id === $user->id, 403);

        // Kunci baris agar klik ganda tidak membuat balasan otomatis ganda.
        $pesanPersetujuan = DB::transaction(function () use ($konsultasi, $user) {
            $terkunci = Konsultasi::whereKey($konsultasi->id)->lockForUpdate()->first();

            if (!$terkunci || $terkunci->status !== 'menunggu') {
                return null;
            }

            $terkunci->update(['status' => 'berlangsung']);

            return Pesan::create([
                'konsultasi_id' => $terkunci->id,
                'pengirim_id' => $user->id,
                'isi_pesan' => 'Konsultasi Anda telah disetujui. Silakan sampaikan pertanyaan Anda. Kami siap membantu.',
            ]);
        });

        $konsultasi->refresh();

        // Pertahankan perilaku lama: permintaan yang belum berlangsung
        // tetap diubah menjadi berlangsung.
        if (!$pesanPersetujuan && $konsultasi->status !== 'berlangsung') {
            $konsultasi->update(['status' => 'berlangsung']);
        }

        // Respon yang dibuat sendiri oleh konsultan langsung dianggap dibaca.
        session([
            Konsultasi::kunciSessionRespon($user->id, $konsultasi->id) => $konsultasi->kunciRespon(),
        ]);

        if ($pesanPersetujuan) {
            try {
                broadcast(new PesanDikirim($pesanPersetujuan))->toOthers();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        try {
            broadcast(new AktivitasKonsultasi($konsultasi->audiens_id, $konsultasi->id, 'status'))->toOthers();
        } catch (\Throwable $e) {
            report($e);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Permintaan konsultasi telah diterima.']);
        }

        return redirect()->route('konsultan.obrolan', $konsultasi->id)
            ->with('success', 'Permintaan konsultasi telah diterima. Anda dapat memulai obrolan.');
    }

    public function tolak(Request $request, Konsultasi $konsultasi)
    {
        $user = Auth::user();

        abort_unless($konsultasi->konsultan_id === $user->id, 403);

        $validated = $request->validate([
            'alasan_tolak' => 'required|string|max:1000',
        ], [
            'alasan_tolak.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $konsultasi->update([
            'status' => 'selesai',
            'alasan_tolak' => $validated['alasan_tolak'],
            'disembunyikan_oleh_konsultan' => true,
        ]);

        // Respon yang dibuat sendiri oleh konsultan langsung dianggap dibaca.
        session([
            Konsultasi::kunciSessionRespon($user->id, $konsultasi->id) => $konsultasi->kunciRespon(),
        ]);

        try {
            broadcast(new AktivitasKonsultasi($konsultasi->audiens_id, $konsultasi->id, 'status'))->toOthers();
        } catch (\Throwable $e) {
            report($e);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Permintaan konsultasi telah ditolak.']);
        }

        return redirect()->route('konsultan.dashboard')
            ->with('success', 'Permintaan konsultasi telah ditolak.');
    }

    public function selesaikan(Konsultasi $konsultasi)
    {
        $user = Auth::user();

        abort_unless(
            $konsultasi->audiens_id === $user->id || $konsultasi->konsultan_id === $user->id,
            403
        );

        $konsultasi->update(['status' => 'selesai']);

        // Respon yang dibuat sendiri langsung dianggap dibaca.
        session([
            Konsultasi::kunciSessionRespon($user->id, $konsultasi->id) => $konsultasi->kunciRespon(),
        ]);

        $penerimaId = $user->id === $konsultasi->audiens_id
            ? $konsultasi->konsultan_id
            : $konsultasi->audiens_id;
        try {
            broadcast(new AktivitasKonsultasi($penerimaId, $konsultasi->id, 'status'));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Konsultasi ditandai selesai.');
    }

    public function tandaiDibaca(Konsultasi $konsultasi, $userId)
    {
        $belumDibaca = $konsultasi->pesans
            ->where('pengirim_id', '!=', $userId)
            ->whereNull('dibaca_at');

        if ($belumDibaca->isNotEmpty()) {
            $waktu = now();

            Pesan::whereIn('id', $belumDibaca->pluck('id'))->update(['dibaca_at' => $waktu]);

            // Sinkronkan model di memori supaya badge pada daftar obrolan
            // langsung hilang tanpa perlu memuat ulang relasi.
            $belumDibaca->each(function ($pesan) use ($waktu) {
                $pesan->dibaca_at = $waktu;
            });

            try {
                broadcast(new PesanDibaca($konsultasi->id, $userId))->toOthers();
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}