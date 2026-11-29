@php
    $emailMenunggu = session('ganti_email_otp.email');
    $statusEmail = session('status');
@endphp

<section class="space-y-5">
    @if ($statusEmail === 'email-diubah')
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
            Email akun berhasil diubah dan sudah terverifikasi.
        </div>
    @endif

    @if ($emailMenunggu)
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            Kode OTP sudah dikirim ke <strong class="break-all">{{ $emailMenunggu }}</strong>.
            Kode berlaku {{ \App\Services\OtpRegistrasiService::TTL_MENIT }} menit.
        </div>

        <form method="post" action="{{ route('profile.email.verify') }}" class="space-y-5">
            @csrf

            <div>
                <x-input-label for="otp_ganti_email" value="Kode OTP" />
                <x-text-input id="otp_ganti_email" name="otp" type="text"
                              class="mt-1 block w-full text-center font-bold tracking-[0.5em]"
                              style="border-radius: 12px; height: 52px; font-size: 18px;"
                              inputmode="numeric" maxlength="6" pattern="[0-9]{6}"
                              placeholder="______" required autofocus autocomplete="one-time-code" />
                <x-input-error :messages="$errors->gantiEmail->get('otp')" class="mt-2" />
            </div>

            <button type="submit"
                    style="background: #0A84FF; color: #ffffff; font-weight: 700; font-size: 14px; padding: 10px 28px; border-radius: 12px; border: 0; cursor: pointer;">
                Verifikasi &amp; Ganti Email
            </button>
        </form>

        <div class="flex flex-wrap items-center gap-2 border-t border-gray-200 pt-4">
            <form method="post" action="{{ route('profile.email.resend') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                    Kirim Ulang Kode
                </button>
            </form>

            <form method="post" action="{{ route('profile.email.cancel') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center rounded-xl px-4 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-50">
                    Batalkan
                </button>
            </form>
        </div>
    @else
        <form method="post" action="{{ route('profile.email.otp') }}" class="space-y-5">
            @csrf

            <div>
                <x-input-label for="email_baru" value="Email Baru" />
                <x-text-input id="email_baru" name="email" type="email"
                              class="mt-1 block w-full" style="border-radius: 12px; height: 46px;"
                              :value="old('email')" required autocomplete="email" />
                <x-input-error :messages="$errors->gantiEmail->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email_password" value="Password Saat Ini" />
                <x-text-input id="email_password" name="current_password" type="password"
                              class="mt-1 block w-full" style="border-radius: 12px; height: 46px;"
                              required autocomplete="current-password" />
                <x-input-error :messages="$errors->gantiEmail->get('current_password')" class="mt-2" />
            </div>

            <p class="text-xs text-gray-500">
                Kode OTP dikirim ke email baru. Email akun hanya berubah setelah kode dimasukkan dengan benar.
            </p>

            <button type="submit"
                    style="background: #0A84FF; color: #ffffff; font-weight: 700; font-size: 14px; padding: 10px 28px; border-radius: 12px; border: 0; cursor: pointer;">
                Kirim Kode OTP
            </button>
        </form>
    @endif
</section>
