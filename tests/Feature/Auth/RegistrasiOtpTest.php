<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpRegistrasiMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrasiOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_verification_page_requires_pending_registration(): void
    {
        $this->get(route('register.otp.form'))
            ->assertRedirect(route('register'));
    }

    public function test_wrong_otp_does_not_create_account(): void
    {
        Mail::fake();
        $this->daftar();

        $response = $this->post(route('register.otp.verify'), [
            'otp' => '000000',
        ]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_otp_must_be_six_digits(): void
    {
        Mail::fake();
        $this->daftar();

        $response = $this->post(route('register.otp.verify'), [
            'otp' => '12345',
        ]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_otp_is_rejected_after_ten_minutes(): void
    {
        Mail::fake();
        $this->daftar();
        $kode = $this->kodeOtpTerakhir();

        $this->travel(11)->minutes();

        $response = $this->post(route('register.otp.verify'), [
            'otp' => $kode,
        ]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_otp_is_invalidated_after_five_wrong_attempts(): void
    {
        Mail::fake();
        $this->daftar();
        $kode = $this->kodeOtpTerakhir();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register.otp.verify'), ['otp' => '000000'])
                ->assertSessionHasErrors('otp');
        }

        $response = $this->post(route('register.otp.verify'), ['otp' => $kode]);

        $response->assertSessionHasErrors('otp');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_resend_is_blocked_by_cooldown(): void
    {
        Mail::fake();
        $this->daftar();

        $response = $this->post(route('register.otp.resend'));

        $response->assertSessionHasErrors('otp');
        Mail::assertSentTimes(OtpRegistrasiMail::class, 1);
    }

    public function test_resend_sends_new_code_after_cooldown(): void
    {
        Mail::fake();
        $this->daftar();

        $this->travel(61)->seconds();

        $response = $this->post(route('register.otp.resend'));

        $response->assertSessionHas('status');
        Mail::assertSentTimes(OtpRegistrasiMail::class, 2);
    }

    public function test_cancel_clears_pending_registration(): void
    {
        Mail::fake();
        $this->daftar();

        $this->post(route('register.otp.cancel'))
            ->assertRedirect(route('register'));

        $this->get(route('register.otp.form'))
            ->assertRedirect(route('register'));
    }

    public function test_registration_email_send_failure_is_reported_to_user(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP down'));

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    private function daftar(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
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
