<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode OTP Perubahan Email</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background-color:#ffffff;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#1d4ed8;padding:24px;text-align:center;">
                            <h1 style="margin:0;font-size:18px;color:#ffffff;">{{ config('app.name') }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 24px;">
                            <p style="margin:0 0 12px;font-size:14px;">Halo {{ $nama }},</p>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                Kami menerima permintaan untuk mengubah alamat email akun Anda menjadi
                                <strong>{{ $emailBaru }}</strong>. Masukkan kode OTP berikut untuk menyelesaikan perubahan:
                            </p>
                            <div style="text-align:center;margin:24px 0;">
                                <span style="display:inline-block;padding:14px 28px;background-color:#eff6ff;border:1px dashed #1d4ed8;border-radius:12px;font-size:30px;font-weight:bold;letter-spacing:8px;color:#1d4ed8;">{{ $kode }}</span>
                            </div>
                            <p style="margin:0 0 8px;font-size:14px;line-height:1.6;">
                                Kode ini berlaku selama <strong>{{ $berlakuMenit }} menit</strong> dan hanya dapat digunakan satu kali.
                            </p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#6b7280;">
                                Jika Anda tidak merasa meminta perubahan email, abaikan email ini.
                                Alamat email akun Anda tidak akan berubah tanpa kode di atas.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 24px;background-color:#f9fafb;text-align:center;">
                            <p style="margin:0;font-size:12px;color:#9ca3af;">Email otomatis, mohon tidak membalas.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
