<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpRegistrasiMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Kirim OTP');
    }

    public function test_registration_sends_otp_without_creating_account(): void
    {
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('register.otp.form'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        Mail::assertSent(OtpRegistrasiMail::class, function (OtpRegistrasiMail $mail) {
            return $mail->hasTo('test@example.com');
        });
    }

    public function test_new_users_can_register_after_verifying_otp(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $kode = $this->kodeOtpTerakhir();

        $response = $this->post(route('register.otp.verify'), [
            'otp' => $kode,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('audiens.dashboard'));

        $user = User::where('email', 'test@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('audiens', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Cache::missing('otp:registrasi:'.sha1('test@example.com')));
    }

    public function test_role_cannot_be_escalated_through_registration_form(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'konsultan',
        ]);

        $this->post(route('register.otp.verify'), [
            'otp' => $this->kodeOtpTerakhir(),
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role' => 'audiens',
        ]);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registered_user_can_login_with_original_password(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->post(route('register.otp.verify'), [
            'otp' => $this->kodeOtpTerakhir(),
        ]);

        $this->post(route('logout'));

        $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
    }

    private function kodeOtpTerakhir(): string
    {
        $kode = null;

        Mail::assertSent(OtpRegistrasiMail::class, function (OtpRegistrasiMail $mail) use (&$kode) {
            $kode = $mail->kode;

            return true;
        });

        $this->assertNotNull($kode, 'Kode OTP tidak ditemukan pada email yang dikirim.');

        return $kode;
    }
}
