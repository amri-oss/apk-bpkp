<?php

namespace App\Http\Controllers;

use App\Mail\OtpGantiEmailMail;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\OtpRegistrasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Perubahan email akun melalui verifikasi OTP.
 *
 * Email baru belum langsung dipakai. Kode OTP dikirim ke email baru, dan
 * alamat email hanya diganti setelah kode tersebut terbukti valid.
 */
class ProfileEmailController extends Controller
{
    public function __construct(private OtpRegistrasiService $otp)
    {
    }

    /**
     * Mengirim kode OTP ke alamat email baru.
     *
     * @throws ValidationException
     */
    public function kirimOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validateWithBag('gantiEmail', [
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
                Rule::notIn([$user->email]),
            ],
            'current_password' => ['required', 'current_password'],
        ], [
            'email.not_in' => 'Email baru harus berbeda dari email yang sedang dipakai.',
        ]);

        $emailBaru = $validated['email'];

        if (! $this->otp->bolehKirim($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu sering meminta kode OTP. Tunggu beberapa saat lalu coba lagi.',
            ])->errorBag('gantiEmail');
        }

        $kode = $this->otp->buat($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL);

        try {
            Mail::to($emailBaru)->send(
                new OtpGantiEmailMail(
                    nama: $user->name,
                    kode: $kode,
                    emailBaru: $emailBaru,
                    berlakuMenit: OtpRegistrasiService::TTL_MENIT,
                )
            );
        } catch (Throwable $e) {
            $this->otp->lupakan($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL);
            report($e);

            throw ValidationException::withMessages([
                'email' => 'Gagal mengirim kode OTP. Periksa koneksi email lalu coba lagi.',
            ])->errorBag('gantiEmail');
        }

        $this->otp->tandaiTerkirim($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL);

        $request->session()->put('ganti_email_otp', ['email' => $emailBaru]);

        return redirect()
            ->route('profile.edit')
            ->with('status', 'otp-ganti-email-terkirim');
    }

    /**
     * Mengirim ulang kode OTP ke email baru yang masih menunggu verifikasi.
     *
     * @throws ValidationException
     */
    public function kirimUlang(Request $request): RedirectResponse
    {
        $data = $request->session()->get('ganti_email_otp');

        if (! is_array($data) || empty($data['email'])) {
            return redirect()
                ->route('profile.edit')
                ->withErrors(['otp' => 'Sesi perubahan email berakhir. Silakan mulai lagi.'], 'gantiEmail');
        }

        $emailBaru = $data['email'];
        $user = $request->user();

        if (! $this->otp->bolehKirim($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL)) {
            throw ValidationException::withMessages([
                'otp' => 'Tunggu sebentar sebelum meminta kode OTP baru.',
            ])->errorBag('gantiEmail');
        }

        $kode = $this->otp->buat($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL);

        try {
            Mail::to($emailBaru)->send(
                new OtpGantiEmailMail(
                    nama: $user->name,
                    kode: $kode,
                    emailBaru: $emailBaru,
                    berlakuMenit: OtpRegistrasiService::TTL_MENIT,
                )
            );
        } catch (Throwable $e) {
            $this->otp->lupakan($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL);
            report($e);

            throw ValidationException::withMessages([
                'otp' => 'Gagal mengirim kode OTP baru. Coba lagi beberapa saat.',
            ])->errorBag('gantiEmail');
        }

        $this->otp->tandaiTerkirim($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL);

        return redirect()
            ->route('profile.edit')
            ->with('status', 'otp-ganti-email-terkirim');
    }

    /**
     * Memverifikasi OTP lalu mengganti email akun.
     *
     * @throws ValidationException
     */
    public function verifikasi(Request $request): RedirectResponse
    {
        $data = $request->session()->get('ganti_email_otp');

        if (! is_array($data) || empty($data['email'])) {
            return redirect()
                ->route('profile.edit')
                ->withErrors(['otp' => 'Sesi perubahan email berakhir. Silakan mulai lagi.'], 'gantiEmail');
        }

        $request->validateWithBag('gantiEmail', [
            'otp' => ['required', 'digits:6'],
        ]);

        $emailBaru = $data['email'];

        $hasil = $this->otp->cek(
            $emailBaru,
            (string) $request->input('otp'),
            OtpRegistrasiService::KONTEKS_GANTI_EMAIL
        );

        if ($hasil !== OtpRegistrasiService::HASIL_VALID) {
            throw ValidationException::withMessages([
                'otp' => match ($hasil) {
                    OtpRegistrasiService::HASIL_KEDALUWARSA => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode baru.',
                    OtpRegistrasiService::HASIL_TERLALU_BANYAK => 'Terlalu banyak percobaan. Silakan kirim ulang kode baru.',
                    OtpRegistrasiService::HASIL_TIDAK_ADA => 'Kode OTP tidak ditemukan. Silakan kirim ulang kode baru.',
                    default => 'Kode OTP salah. Periksa kembali kode pada email Anda.',
                },
            ])->errorBag('gantiEmail');
        }

        $user = $request->user();

        // Cegah bentrok bila email sudah dipakai akun lain sejak OTP dikirim.
        if (User::where('email', $emailBaru)->whereKeyNot($user->id)->exists()) {
            $request->session()->forget('ganti_email_otp');
            $this->otp->bersihkan($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL);

            throw ValidationException::withMessages([
                'email' => 'Email sudah dipakai akun lain. Silakan gunakan email berbeda.',
            ])->errorBag('gantiEmail');
        }

        $emailLama = $user->email;

        // Email baru sudah terbukti aktif, jadi langsung ditandai terverifikasi.
        $user->forceFill([
            'email' => $emailBaru,
            'email_verified_at' => now(),
        ])->save();

        $request->session()->forget('ganti_email_otp');
        $this->otp->bersihkan($emailBaru, OtpRegistrasiService::KONTEKS_GANTI_EMAIL);

        ActivityLog::catat(
            $user->id,
            'Ubah Email',
            'Mengubah email akun dari '.$emailLama.' menjadi '.$emailBaru
        );

        return redirect()
            ->route('profile.edit')
            ->with('status', 'email-diubah');
    }

    /**
     * Membatalkan permintaan perubahan email yang belum diverifikasi.
     */
    public function batal(Request $request): RedirectResponse
    {
        $data = $request->session()->get('ganti_email_otp');

        if (is_array($data) && ! empty($data['email'])) {
            $this->otp->lupakan($data['email'], OtpRegistrasiService::KONTEKS_GANTI_EMAIL);
        }

        $request->session()->forget('ganti_email_otp');

        return redirect()
            ->route('profile.edit')
            ->with('status', 'ganti-email-dibatalkan');
    }
}
