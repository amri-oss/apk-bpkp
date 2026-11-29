<?php

namespace Tests\Feature;

use App\Models\Konsultasi;
use App\Models\KonsultasiResponDibaca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResponNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function pasangan(): array
    {
        $audiens = User::factory()->create(['role' => 'audiens', 'name' => 'Audiens Uji']);
        $konsultan = User::factory()->create(['role' => 'konsultan', 'name' => 'Konsultan Uji']);

        return [$audiens, $konsultan];
    }

    private function ajukanKonsultasi(User $audiens, User $konsultan): Konsultasi
    {
        return Konsultasi::create([
            'audiens_id' => $audiens->id,
            'konsultan_id' => $konsultan->id,
            'status' => 'menunggu',
        ]);
    }

    /**
     * Halaman audiens yang menampilkan navigasi (lonceng notifikasi).
     * Memakai ?daftar=1 agar obrolan tidak otomatis dibuka/ditandai baca.
     */
    private function halamanAudiens(User $audiens): string
    {
        return $this->actingAs($audiens)
            ->get(route('audiens.konsultasi-saya', ['daftar' => 1]))
            ->assertOk()
            ->getContent();
    }

    /**
     * Cari status baca pada baris notifikasi jenis respon.
     */
    private function statusBacaRespon(string $html): ?string
    {
        if (!preg_match('/data-jenis="respon"[\s\S]{0,120}?data-dibaca="([01])"/', $html, $cocok)) {
            return null;
        }

        return $cocok[1];
    }

    public function test_respon_disetujui_muncul_sebagai_belum_dibaca_untuk_audiens(): void
    {
        [$audiens, $konsultan] = $this->pasangan();
        $konsultasi = $this->ajukanKonsultasi($audiens, $konsultan);

        $this->actingAs($konsultan)
            ->patch(route('konsultasi.terima', $konsultasi))
            ->assertRedirect();

        $html = $this->halamanAudiens($audiens);

        $this->assertSame('0', $this->statusBacaRespon($html));
        $this->assertStringContainsString('Permintaan Anda disetujui konsultan', $html);
        $this->assertStringContainsString('-right-1 -top-1', $html);
    }

    public function test_membuka_obrolan_menandai_respon_terbaca_dan_badge_hilang(): void
    {
        [$audiens, $konsultan] = $this->pasangan();
        $konsultasi = $this->ajukanKonsultasi($audiens, $konsultan);

        $this->actingAs($konsultan)->patch(route('konsultasi.terima', $konsultasi));

        $this->actingAs($audiens)
            ->get(route('audiens.konsultasi-saya', $konsultasi))
            ->assertOk();

        $this->assertDatabaseHas('konsultasi_respon_dibaca', [
            'user_id' => $audiens->id,
            'konsultasi_id' => $konsultasi->id,
            'kunci' => 'berlangsung|',
        ]);

        $html = $this->halamanAudiens($audiens);

        $this->assertSame('1', $this->statusBacaRespon($html));
        $this->assertStringNotContainsString('-right-1 -top-1', $html);
    }

    public function test_status_baca_respon_bertahan_setelah_logout_dan_login_ulang(): void
    {
        [$audiens, $konsultan] = $this->pasangan();
        $konsultasi = $this->ajukanKonsultasi($audiens, $konsultan);

        $this->actingAs($konsultan)->patch(route('konsultasi.terima', $konsultasi));

        $this->actingAs($audiens)
            ->get(route('audiens.konsultasi-saya', $konsultasi))
            ->assertOk();

        // Simulasi sesi berakhir: logout lalu login lagi (sesi baru).
        $this->actingAs($audiens)->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $audiens->email,
            'password' => 'password',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($audiens);

        $html = $this->halamanAudiens($audiens);

        $this->assertSame('1', $this->statusBacaRespon($html));
        $this->assertStringNotContainsString('-right-1 -top-1', $html);
    }

    public function test_respon_baru_setelah_status_berubah_kembali_belum_dibaca(): void
    {
        [$audiens, $konsultan] = $this->pasangan();
        $konsultasi = $this->ajukanKonsultasi($audiens, $konsultan);

        $this->actingAs($konsultan)->patch(route('konsultasi.terima', $konsultasi));
        $this->actingAs($audiens)->get(route('audiens.konsultasi-saya', $konsultasi))->assertOk();

        // Konsultan menandai selesai: respon baru untuk audiens.
        $this->actingAs($konsultan)->patch(route('konsultasi.selesai', $konsultasi));

        $html = $this->halamanAudiens($audiens);

        $this->assertSame('0', $this->statusBacaRespon($html));
        $this->assertStringContainsString('Konsultasi telah diselesaikan', $html);
    }

    public function test_audiens_menandai_selesai_memberi_notifikasi_belum_dibaca_untuk_konsultan(): void
    {
        [$audiens, $konsultan] = $this->pasangan();
        $konsultasi = $this->ajukanKonsultasi($audiens, $konsultan);

        $this->actingAs($konsultan)->patch(route('konsultasi.terima', $konsultasi));
        $this->actingAs($audiens)->patch(route('konsultasi.selesai', $konsultasi));

        $html = $this->actingAs($konsultan)
            ->get(route('konsultan.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertSame('0', $this->statusBacaRespon($html));
        $this->assertStringContainsString('Audiens menandai konsultasi selesai', $html);

        // Konsultan membuka obrolan -> notifikasi ditandai dibaca.
        $this->actingAs($konsultan)->get(route('konsultan.obrolan', $konsultasi))->assertOk();

        $this->assertDatabaseHas('konsultasi_respon_dibaca', [
            'user_id' => $konsultan->id,
            'konsultasi_id' => $konsultasi->id,
            'kunci' => 'selesai|',
        ]);

        $html = $this->actingAs($konsultan)->get(route('konsultan.dashboard'))->getContent();
        $this->assertSame('1', $this->statusBacaRespon($html));
    }

    public function test_penanda_dibaca_terpisah_untuk_tiap_pengguna(): void
    {
        [$audiens, $konsultan] = $this->pasangan();
        $konsultasi = $this->ajukanKonsultasi($audiens, $konsultan);

        $this->actingAs($konsultan)->patch(route('konsultasi.terima', $konsultasi));
        $this->actingAs($audiens)->get(route('audiens.konsultasi-saya', $konsultasi))->assertOk();

        // Audiens sudah membaca; konsultan tetap punya penanda sendiri
        // dari aksi persetujuan yang ia lakukan.
        $this->assertDatabaseCount('konsultasi_respon_dibaca', 2);
        $this->assertSame(1, KonsultasiResponDibaca::where('user_id', $audiens->id)->count());
        $this->assertSame(1, KonsultasiResponDibaca::where('user_id', $konsultan->id)->count());
    }
}
