<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpRegistrasiMail;
use App\Models\User;
use App\Services\OtpRegistrasiService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    public function __construct(private OtpRegistrasiService $otp)
    {
    }

    /**
     * Menampilkan formulir pendaftaran audiens.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Memvalidasi data pendaftaran lalu mengirim OTP ke email.
     *
     * Akun belum dibuat pada tahap ini. Akun baru dibuat setelah OTP terbukti valid.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if (! $this->otp->bolehKirim($validated['email'])) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu sering meminta kode OTP. Tunggu beberapa saat lalu coba lagi.',
            ]);
        }

        $kode = $this->otp->buat($validated['email']);

        try {
            Mail::to($validated['email'])->send(
                new OtpRegistrasiMail(
                    nama: $validated['name'],
                    kode: $kode,
                    berlakuMenit: OtpRegistrasiService::TTL_MENIT,
                )
            );
        } catch (Throwable $e) {
            $this->otp->lupakan($validated['email']);
            report($e);

            throw ValidationException::withMessages([
                'email' => 'Gagal mengirim kode OTP. Periksa koneksi email lalu coba lagi.',
            ]);
        }

        $this->otp->tandaiTerkirim($validated['email']);

        $request->session()->put('registrasi_otp', [
            'name' => $validated['name'],
            'email' => $validated['email'],
            // Simpan hash, bukan password plaintext, selama menunggu verifikasi OTP.
            'password_hash' => Hash::make($validated['password']),
            'role' => 'audiens',
        ]);

        return redirect()
            ->route('register.otp.form')
            ->with('status', 'Kode OTP telah dikirim ke email Anda. Kode berlaku '.OtpRegistrasiService::TTL_MENIT.' menit.');
    }

    /**
     * Menampilkan halaman verifikasi OTP.
     */
    public function showVerifikasi(Request $request): View|RedirectResponse
    {
        $data = $request->session()->get('registrasi_otp');

        if (! is_array($data)) {
            return redirect()->route('register');
        }

        return view('auth.verifikasi-otp', [
            'email' => $data['email'],
        ]);
    }

    /**
     * Memverifikasi OTP lalu membuat akun audiens.
     *
     * @throws ValidationException
     */
    public function verifikasi(Request $request): RedirectResponse
    {
        $data = $request->session()->get('registrasi_otp');

        if (! is_array($data)) {
            return redirect()
                ->route('register')
                ->withErrors(['otp' => 'Sesi pendaftaran berakhir. Silakan daftar ulang.']);
        }

        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $hasil = $this->otp->cek($data['email'], (string) $request->input('otp'));

        if ($hasil !== OtpRegistrasiService::HASIL_VALID) {
            throw ValidationException::withMessages([
                'otp' => match ($hasil) {
                    OtpRegistrasiService::HASIL_KEDALUWARSA => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode baru.',
                    OtpRegistrasiService::HASIL_TERLALU_BANYAK => 'Terlalu banyak percobaan. Silakan kirim ulang kode baru.',
                    OtpRegistrasiService::HASIL_TIDAK_ADA => 'Kode OTP tidak ditemukan. Silakan kirim ulang kode baru.',
                    default => 'Kode OTP salah. Periksa kembali kode pada email Anda.',
                },
            ]);
        }

        // Cegah pembuatan akun ganda jika email sudah terdaftar di antara waktu kirim dan verifikasi.
        if (User::where('email', $data['email'])->exists()) {
            $request->session()->forget('registrasi_otp');
            $this->otp->bersihkan($data['email']);

            throw ValidationException::withMessages([
                'email' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.',
            ]);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password_hash'],
            'role' => $data['role'],
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        $request->session()->forget('registrasi_otp');
        $this->otp->bersihkan($data['email']);

        Auth::login($user);

        event(new Registered($user));

        return redirect()->route('audiens.dashboard');
    }

    /**
     * Mengirim ulang kode OTP untuk pendaftaran yang sedang berjalan.
     *
     * @throws ValidationException
     */
    public function kirimUlang(Request $request): RedirectResponse
    {
        $data = $request->session()->get('registrasi_otp');

        if (! is_array($data)) {
            return redirect()->route('register');
        }

        if (! $this->otp->bolehKirim($data['email'])) {
            throw ValidationException::withMessages([
                'otp' => 'Tunggu sebentar sebelum meminta kode OTP baru.',
            ]);
        }

        $kode = $this->otp->buat($data['email']);

        try {
            Mail::to($data['email'])->send(
                new OtpRegistrasiMail(
                    nama: $data['name'],
                    kode: $kode,
                    berlakuMenit: OtpRegistrasiService::TTL_MENIT,
                )
            );
        } catch (Throwable $e) {
            $this->otp->lupakan($data['email']);
            report($e);

            throw ValidationException::withMessages([
                'otp' => 'Gagal mengirim kode OTP baru. Coba lagi beberapa saat.',
            ]);
        }

        $this->otp->tandaiTerkirim($data['email']);

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    /**
     * Membatalkan pendaftaran yang sedang menunggu verifikasi OTP.
     */
    public function batal(Request $request): RedirectResponse
    {
        $data = $request->session()->get('registrasi_otp');

        if (is_array($data)) {
            $this->otp->lupakan($data['email']);
        }

        $request->session()->forget('registrasi_otp');

        return redirect()->route('register');
    }
}
