<x-guest-layout>

    <div class="min-h-screen flex items-center justify-center bg-gray-100 px-4">
        <div class="w-full max-w-3xl bg-white rounded-3xl shadow-xl overflow-hidden flex flex-col sm:flex-row-reverse">

            {{-- Panel kanan (tampil di kiri berkat flex-row-reverse): logo --}}
            <div class="sm:w-1/2 flex flex-col items-center justify-center gap-4 p-10 border-b sm:border-b-0 sm:border-l border-gray-200">
                <img src="{{ asset('images/logo-bpkp.png') }}" alt="Logo BPKP" class="w-32 h-auto">
                <p class="text-sm font-semibold text-gray-700 text-center">Aplikasi Konsultasi Online</p>
            </div>

            {{-- Panel kiri: verifikasi OTP --}}
            <div class="sm:w-1/2 p-8 sm:p-10">
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Verifikasi Email</h1>
                <p class="text-sm text-gray-600 mb-6">
                    Masukkan kode OTP 6 digit yang kami kirim ke
                    <span class="font-semibold text-gray-800">{{ $email }}</span>.
                </p>

                @if (session('status'))
                    <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->has('email'))
                    <div class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
                        {{ $errors->first('email') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('register.otp.verify') }}">
                    @csrf

                    <div>
                        <x-input-label for="otp" :value="__('Kode OTP')" />
                        <x-text-input
                            id="otp"
                            class="block w-full mt-1 text-center text-2xl tracking-[0.5em] font-semibold"
                            type="text"
                            name="otp"
                            :value="old('otp')"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            autocomplete="one-time-code"
                            required
                            autofocus
                        />
                        <x-input-error :messages="$errors->get('otp')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-between mt-6">
                        <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('register') }}">
                            {{ __('Ubah data pendaftaran') }}
                        </a>

                        <x-primary-button class="bg-blue-600 hover:bg-blue-700">
                            {{ __('Verifikasi & Daftar') }}
                        </x-primary-button>
                    </div>
                </form>

                <div class="mt-6 pt-4 border-t border-gray-200 flex items-center justify-between gap-3">
                    <form method="POST" action="{{ route('register.otp.resend') }}">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-blue-600 hover:text-blue-700 underline">
                            {{ __('Kirim ulang OTP') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('register.otp.cancel') }}">
                        @csrf
                        <button type="submit" class="text-sm text-gray-500 hover:text-gray-700 underline">
                            {{ __('Batalkan pendaftaran') }}
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>

</x-guest-layout>
