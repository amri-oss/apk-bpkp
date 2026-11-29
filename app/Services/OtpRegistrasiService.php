<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Penyimpanan dan verifikasi OTP berbasis cache.
 *
 * Dipakai untuk pendaftaran audiens dan untuk perubahan email pada halaman profil.
 * Tiap keperluan memakai namespace kunci sendiri, sehingga OTP pendaftaran
 * tidak bisa dipakai untuk mengganti email dan sebaliknya.
 *
 * Tidak mengubah struktur database. Kode OTP disimpan dalam bentuk hash,
 * sehingga bocornya isi cache tidak langsung membuka kode asli.
 */
class OtpRegistrasiService
{
    public const KONTEKS_REGISTRASI = 'registrasi';

    public const KONTEKS_GANTI_EMAIL = 'ganti-email';

    public const TTL_MENIT = 10;

    public const MAKS_PERCOBAAN = 5;

    public const JEDA_KIRIM_DETIK = 60;

    public const MAKS_KIRIM_PER_JENDELA = 5;

    public const JENDELA_KIRIM_MENIT = 15;

    public const HASIL_VALID = 'valid';

    public const HASIL_SALAH = 'salah';

    public const HASIL_KEDALUWARSA = 'kedaluwarsa';

    public const HASIL_TERLALU_BANYAK = 'terlalu_banyak';

    public const HASIL_TIDAK_ADA = 'tidak_ada';

    /**
     * Membuat kode OTP baru untuk email tertentu.
     *
     * @return string Kode OTP 6 digit dalam bentuk plaintext (hanya untuk dikirim via email).
     */
    public function buat(string $email, string $konteks = self::KONTEKS_REGISTRASI): string
    {
        $kode = (string) random_int(100000, 999999);

        Cache::put($this->kunciOtp($email, $konteks), [
            'hash' => Hash::make($kode),
            'percobaan' => 0,
            'kedaluwarsa' => now()->addMinutes(self::TTL_MENIT)->timestamp,
        ], now()->addMinutes(self::TTL_MENIT));

        return $kode;
    }

    /**
     * Memeriksa kode OTP yang dimasukkan pengguna.
     *
     * @return string Salah satu konstanta HASIL_*.
     */
    public function cek(string $email, string $kode, string $konteks = self::KONTEKS_REGISTRASI): string
    {
        $kunci = $this->kunciOtp($email, $konteks);
        $data = Cache::get($kunci);

        if (! is_array($data)) {
            return self::HASIL_TIDAK_ADA;
        }

        if (now()->timestamp > (int) $data['kedaluwarsa']) {
            Cache::forget($kunci);

            return self::HASIL_KEDALUWARSA;
        }

        if ((int) $data['percobaan'] >= self::MAKS_PERCOBAAN) {
            Cache::forget($kunci);

            return self::HASIL_TERLALU_BANYAK;
        }

        if (! Hash::check($kode, $data['hash'])) {
            $data['percobaan'] = (int) $data['percobaan'] + 1;

            if ($data['percobaan'] >= self::MAKS_PERCOBAAN) {
                Cache::forget($kunci);

                return self::HASIL_TERLALU_BANYAK;
            }

            $sisaDetik = max(1, (int) $data['kedaluwarsa'] - now()->timestamp);
            Cache::put($kunci, $data, now()->addSeconds($sisaDetik));

            return self::HASIL_SALAH;
        }

        Cache::forget($kunci);

        return self::HASIL_VALID;
    }

    /**
     * Menentukan apakah pengguna boleh meminta OTP baru.
     */
    public function bolehKirim(string $email, string $konteks = self::KONTEKS_REGISTRASI): bool
    {
        if (Cache::has($this->kunciJeda($email, $konteks))) {
            return false;
        }

        return $this->jumlahKirim($email, $konteks) < self::MAKS_KIRIM_PER_JENDELA;
    }

    /**
     * Mencatat bahwa OTP sudah dikirim (cooldown + kuota pengiriman).
     */
    public function tandaiTerkirim(string $email, string $konteks = self::KONTEKS_REGISTRASI): void
    {
        Cache::put(
            $this->kunciJeda($email, $konteks),
            true,
            now()->addSeconds(self::JEDA_KIRIM_DETIK)
        );

        $kunciJumlah = $this->kunciJumlah($email, $konteks);
        $jumlah = $this->jumlahKirim($email, $konteks) + 1;

        Cache::put(
            $kunciJumlah,
            $jumlah,
            now()->addMinutes(self::JENDELA_KIRIM_MENIT)
        );
    }

    /**
     * Menghapus OTP yang tersimpan (misalnya ketika pengiriman email gagal).
     */
    public function lupakan(string $email, string $konteks = self::KONTEKS_REGISTRASI): void
    {
        Cache::forget($this->kunciOtp($email, $konteks));
    }

    /**
     * Membersihkan seluruh data OTP dan penghitung setelah verifikasi berhasil.
     */
    public function bersihkan(string $email, string $konteks = self::KONTEKS_REGISTRASI): void
    {
        Cache::forget($this->kunciOtp($email, $konteks));
        Cache::forget($this->kunciJeda($email, $konteks));
        Cache::forget($this->kunciJumlah($email, $konteks));
    }

    private function jumlahKirim(string $email, string $konteks): int
    {
        return (int) Cache::get($this->kunciJumlah($email, $konteks), 0);
    }

    private function kunciOtp(string $email, string $konteks): string
    {
        return 'otp:'.$konteks.':'.sha1(mb_strtolower(trim($email)));
    }

    private function kunciJeda(string $email, string $konteks): string
    {
        return 'otp:'.$konteks.':jeda:'.sha1(mb_strtolower(trim($email)));
    }

    private function kunciJumlah(string $email, string $konteks): string
    {
        return 'otp:'.$konteks.':jumlah:'.sha1(mb_strtolower(trim($email)));
    }
}
