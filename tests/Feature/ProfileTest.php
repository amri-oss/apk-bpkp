<?php

namespace Tests\Feature;

use App\Mail\OtpGantiEmailMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create(['role' => 'audiens']);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertSee('Data Pribadi')
            ->assertSee('Kontak')
            ->assertSee('Email terverifikasi')
            ->assertSee('Ubah Email')
            ->assertSee('Ubah Password')
            ->assertSee('Bergabung sejak')
            ->assertSee('Terakhir masuk')
            ->assertSee('Edit Profil')
            ->assertSee('Ganti Foto')
            ->assertDontSee('Hapus Akun Saya');
    }

    public function test_profile_page_is_displayed_for_konsultan(): void
    {
        $user = User::factory()->create(['role' => 'konsultan']);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Email terverifikasi')
            ->assertSee('Ubah Password')
            ->assertSee('Hapus Akun Saya');
    }

    public function test_profile_page_is_displayed_for_admin(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Ubah Password');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create(['role' => 'audiens']);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);

        // Konfirmasi tampil di bagian Data Pribadi.
        $this->get('/profile')
            ->assertOk()
            ->assertSee('Data Pribadi')
            ->assertSee('Tersimpan.');
    }

    public function test_email_is_not_changed_through_profile_update(): void
    {
        $user = User::factory()->create([
            'role' => 'audiens',
            'email' => 'lama@example.com',
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'baru@example.com',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('lama@example.com', $user->fresh()->email);
    }

    public function test_email_change_sends_otp_to_new_address(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'audiens',
            'email' => 'lama@example.com',
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('profile.email.otp'), [
                'email' => 'baru@example.com',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        // Email belum berubah sebelum OTP diverifikasi.
        $this->assertSame('lama@example.com', $user->fresh()->email);

        Mail::assertSent(OtpGantiEmailMail::class, function (OtpGantiEmailMail $mail) {
            return $mail->hasTo('baru@example.com');
        });

        // Halaman profil menampilkan form verifikasi OTP untuk email baru.
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Kode OTP sudah dikirim ke')
            ->assertSee('baru@example.com')
            ->assertSee('Verifikasi &amp; Ganti Email', false)
            ->assertSee('Kirim Ulang Kode');
    }

    public function test_email_can_be_changed_after_verifying_otp(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'audiens',
            'email' => 'lama@example.com',
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.email.otp'), [
            'email' => 'baru@example.com',
            'current_password' => 'password',
        ]);

        $kode = $this->kodeOtpGantiEmailTerakhir();

        $response = $this->post(route('profile.email.verify'), [
            'otp' => $kode,
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('baru@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);

        // Konfirmasi ditampilkan di bagian Data Pribadi agar langsung terlihat.
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Data Pribadi')
            ->assertSee('Email akun berhasil diubah dan sudah terverifikasi.');
    }

    public function test_email_change_rejects_wrong_otp(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'audiens',
            'email' => 'lama@example.com',
        ]);

        $this->actingAs($user)->post(route('profile.email.otp'), [
            'email' => 'baru@example.com',
            'current_password' => 'password',
        ]);

        $response = $this->post(route('profile.email.verify'), [
            'otp' => '000000',
        ]);

        $response->assertSessionHasErrorsIn('gantiEmail', 'otp');
        $this->assertSame('lama@example.com', $user->fresh()->email);
    }

    public function test_email_change_requires_current_password(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'audiens',
            'email' => 'lama@example.com',
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('profile.email.otp'), [
                'email' => 'baru@example.com',
                'current_password' => 'password-salah',
            ]);

        $response->assertSessionHasErrorsIn('gantiEmail', 'current_password');
        Mail::assertNothingSent();
        $this->assertSame('lama@example.com', $user->fresh()->email);
    }

    public function test_email_change_rejects_email_already_used_by_another_account(): void
    {
        Mail::fake();

        User::factory()->create(['email' => 'dipakai@example.com']);

        $user = User::factory()->create([
            'role' => 'audiens',
            'email' => 'lama@example.com',
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('profile.email.otp'), [
                'email' => 'dipakai@example.com',
                'current_password' => 'password',
            ]);

        $response->assertSessionHasErrorsIn('gantiEmail', 'email');
        Mail::assertNothingSent();
    }

    public function test_email_change_rejects_same_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'audiens',
            'email' => 'lama@example.com',
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('profile.email.otp'), [
                'email' => 'lama@example.com',
                'current_password' => 'password',
            ]);

        $response->assertSessionHasErrorsIn('gantiEmail', 'email');
        Mail::assertNothingSent();
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create(['role' => 'konsultan']);

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_audiens_cannot_delete_their_account(): void
    {
        $user = User::factory()->create(['role' => 'audiens']);

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response->assertForbidden();

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create(['role' => 'konsultan']);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    private function kodeOtpGantiEmailTerakhir(): string
    {
        $kode = null;

        Mail::assertSent(OtpGantiEmailMail::class, function (OtpGantiEmailMail $mail) use (&$kode) {
            $kode = $mail->kode;

            return true;
        });

        $this->assertNotNull($kode, 'Kode OTP perubahan email tidak ditemukan.');

        return $kode;
    }
}
