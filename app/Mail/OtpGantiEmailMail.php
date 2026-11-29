<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpGantiEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nama,
        public string $kode,
        public string $emailBaru,
        public int $berlakuMenit = 10,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode OTP Perubahan Email Akun',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-ganti-email',
        );
    }
}
