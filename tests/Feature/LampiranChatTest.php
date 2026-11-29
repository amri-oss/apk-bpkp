<?php

namespace Tests\Feature;

use App\Models\Konsultasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LampiranChatTest extends TestCase
{
    use RefreshDatabase;

    private User $audiens;

    private User $konsultan;

    private Konsultasi $konsultasi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->audiens = User::factory()->create(['role' => 'audiens']);
        $this->konsultan = User::factory()->create(['role' => 'konsultan']);

        $this->konsultasi = Konsultasi::create([
            'audiens_id' => $this->audiens->id,
            'konsultan_id' => $this->konsultan->id,
            'status' => 'berlangsung',
        ]);
    }

    private function kirim(array $data = [])
    {
        return $this->actingAs($this->audiens)
            ->postJson(route('pesan.store', $this->konsultasi), $data);
    }

    public function test_pdf_di_bawah_lima_mb_diterima(): void
    {
        $res = $this->kirim([
            'isi_pesan' => 'Berikut dokumennya',
            'file' => UploadedFile::fake()->create('dokumen.pdf', 1024, 'application/pdf'),
        ]);

        $res->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseCount('pesans', 1);
    }

    public function test_pdf_lebih_dari_lima_mb_ditolak(): void
    {
        $res = $this->kirim([
            'file' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
        ]);

        $res->assertStatus(422);
        $this->assertStringContainsString('terlalu besar', $res->json('message'));
        $this->assertDatabaseCount('pesans', 0);
    }

    public function test_gambar_lebih_dari_lima_ratus_kb_ditolak(): void
    {
        $res = $this->kirim([
            'file' => UploadedFile::fake()->create('foto.png', 600, 'image/png'),
        ]);

        $res->assertStatus(422);
        $this->assertSame('Gambar maksimal 512 KB.', $res->json('message'));
        $this->assertDatabaseCount('pesans', 0);
    }

    public function test_gambar_di_bawah_lima_ratus_kb_diterima(): void
    {
        $res = $this->kirim([
            'file' => UploadedFile::fake()->create('foto.jpg', 300, 'image/jpeg'),
        ]);

        $res->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseCount('pesans', 1);
    }

    public function test_format_selain_pdf_dan_gambar_ditolak(): void
    {
        $res = $this->kirim([
            'file' => UploadedFile::fake()->create('data.zip', 100, 'application/zip'),
        ]);

        $res->assertStatus(422);
        $this->assertStringContainsString('PDF atau gambar', $res->json('message'));
        $this->assertDatabaseCount('pesans', 0);
    }

    public function test_pesan_kosong_tanpa_lampiran_ditolak(): void
    {
        $res = $this->kirim(['isi_pesan' => '   ']);

        $res->assertStatus(422);
        $this->assertSame('Pesan atau file wajib diisi.', $res->json('message'));
        $this->assertDatabaseCount('pesans', 0);
    }
}
