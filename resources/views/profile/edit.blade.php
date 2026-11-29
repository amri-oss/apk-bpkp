<x-app-layout>
    @php
        $user   = auth()->user();
        $role   = $user->role;
        $profil = $role === 'konsultan' ? ($user->konsultanProfil ?? null) : null;

        // Foto konsultan dibaca dari profil konsultan (sama seperti di halaman Pilih Konsultan),
        // cadangannya foto di akun user
        $foto = $profil?->foto_profil
            ? asset('storage/' . $profil->foto_profil)
            : ($user->foto_profil ? asset('storage/' . $user->foto_profil) : null);

        $bidang = $profil?->kategori?->nama_kategori;
        $aktif  = $profil ? (bool) $profil->aktif : (bool) ($user->is_active ?? true);

        // Ringkasan umur akun dan aktivitas login terakhir.
        $bergabung     = $user->created_at?->locale('id')->translatedFormat('d F Y');
        $terakhirMasuk = $user->last_login_at?->locale('id')->translatedFormat('d M Y, H:i');

        $roleStyle = [
            'admin'     => 'bg-[#FFE1D6] text-[#D9531E]',
            'konsultan' => 'bg-[#D6E6FA] text-[#2B6CC4]',
            'audiens'   => 'bg-[#EADCF8] text-[#7B3FBF]',
        ];
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Banner --}}
            <div class="page-banner flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Profil Saya</h1>
                    <p class="text-lg">Kelola informasi akun dan keamanan kamu</p>
                </div>

                <nav class="text-sm" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="font-medium text-[#1E3A8A] hover:underline">Dashboard</a>
                    <span class="mx-2 text-gray-400">/</span>
                    <span class="font-semibold text-gray-700">Profil</span>
                </nav>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">

                {{-- Kartu profil (sticky di desktop) --}}
                <aside class="lg:sticky lg:top-32 lg:col-span-1">
                    <div class="overflow-hidden rounded-2xl bg-white shadow-md">
                        <div class="h-24 bg-gradient-to-r from-[#8FB4E0] to-[#00C2FF]"></div>

                        <div class="px-6 pb-6">
                            <div class="-mt-12 flex items-end gap-4">
                                @if ($foto)
                                    <img src="{{ $foto }}" alt="Foto {{ $user->name }}"
                                         class="h-24 w-24 shrink-0 rounded-full border-4 border-white bg-white object-cover shadow-lg">
                                @else
                                    <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-full border-4 border-white bg-[#8FB4E0] text-4xl font-bold text-white shadow-lg">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                @endif

                                <div class="min-w-0 pb-1">
                                    <h2 class="truncate text-xl font-bold text-gray-900">{{ $user->name }}</h2>
                                    <p class="break-all text-sm text-gray-500">{{ $user->email }}</p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <span class="inline-block rounded-full px-4 py-1 text-xs font-bold {{ $roleStyle[$role] ?? 'bg-gray-200 text-gray-600' }}">
                                    {{ ucfirst($role) }}
                                </span>

                                @if ($aktif)
                                    <span class="inline-block rounded-full bg-green-200 px-4 py-1 text-xs font-bold text-green-600">Aktif</span>
                                @else
                                    <span class="inline-block rounded-full bg-red-100 px-4 py-1 text-xs font-bold text-red-600">Nonaktif</span>
                                @endif

                                @if ($user->email_verified_at)
                                    <span class="inline-block rounded-full bg-green-100 px-4 py-1 text-xs font-bold text-green-700">Email terverifikasi</span>
                                @else
                                    <span class="inline-block rounded-full bg-amber-100 px-4 py-1 text-xs font-bold text-amber-700">Email belum terverifikasi</span>
                                @endif

                                @if ($bidang)
                                    <span class="inline-block rounded-full bg-[#D5F3DF] px-4 py-1 text-xs font-bold text-[#2DB35C]">
                                        Bidang {{ $bidang }}
                                    </span>
                                @endif
                            </div>

                            <dl class="mt-4 space-y-2 border-t border-gray-100 pt-4 text-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-gray-500">Bergabung sejak</dt>
                                    <dd class="text-right font-semibold text-gray-800">{{ $bergabung ?? '-' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="text-gray-500">Terakhir masuk</dt>
                                    <dd class="text-right font-semibold text-gray-800">{{ $terakhirMasuk ?? 'Belum tercatat' }}</dd>
                                </div>
                            </dl>

                            <a href="#informasi-profil"
                               class="mt-5 inline-flex w-full items-center justify-center rounded-xl bg-[#0A84FF] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#0070e0]">
                                Edit Profil
                            </a>
                        </div>
                    </div>
                </aside>

                {{-- Form --}}
                <div class="space-y-6 lg:col-span-2">
                    {{-- Informasi profil --}}
                    <div id="informasi-profil" class="rounded-2xl bg-white p-4 shadow-md sm:p-8" style="border-left: 4px solid #00C2FF; scroll-margin-top: 128px;">
                        <div class="max-w-2xl">
                            @include('profile.partials.update-profile-information-form')
                        </div>
                    </div>

                    {{-- Ubah email lewat OTP (bisa dibuka/tutup) --}}
                    <div id="kartu-ubah-email"
                         x-data="{ bukaEmail: {{ (session()->has('ganti_email_otp') || $errors->gantiEmail->any() || in_array(session('status'), ['otp-ganti-email-terkirim', 'email-diubah'], true)) ? 'true' : 'false' }} }"
                         class="overflow-hidden rounded-2xl bg-white shadow-md"
                         style="border-left: 4px solid #7C3AED; scroll-margin-top: 128px;">
                        <button type="button"
                                @click="bukaEmail = !bukaEmail"
                                class="flex w-full items-center justify-between gap-4 p-4 text-left sm:p-8"
                                :aria-expanded="bukaEmail.toString()"
                                aria-controls="form-email">
                            <span class="block">
                                <span class="block text-lg font-bold text-gray-900">Ubah Email</span>
                                <span class="mt-1 block text-sm text-gray-600">Ganti alamat email dengan verifikasi OTP. Email baru harus aktif.</span>
                            </span>
                            <svg :class="bukaEmail ? 'rotate-180' : ''"
                                 class="h-5 w-5 shrink-0 text-gray-500 transition-transform"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div id="form-email" x-show="bukaEmail" x-cloak x-transition class="px-4 pb-4 sm:px-8 sm:pb-8">
                            <div class="max-w-2xl">
                                @include('profile.partials.update-email-form')
                            </div>
                        </div>
                    </div>

                    {{-- Ganti password (bisa dibuka/tutup) --}}
                    <div x-data="{ buka: {{ ($errors->updatePassword->any() || session('status') === 'password-updated') ? 'true' : 'false' }} }"
                         class="overflow-hidden rounded-2xl bg-white shadow-md"
                         style="border-left: 4px solid #0A84FF;">
                        <button type="button"
                                @click="buka = !buka"
                                class="flex w-full items-center justify-between gap-4 p-4 text-left sm:p-8"
                                :aria-expanded="buka.toString()"
                                aria-controls="form-password">
                            <span class="block">
                                <span class="block text-lg font-bold text-gray-900">Ubah Password</span>
                                <span class="mt-1 block text-sm text-gray-600">Gunakan password yang panjang dan sulit ditebak agar akun tetap aman.</span>
                            </span>
                            <svg :class="buka ? 'rotate-180' : ''"
                                 class="h-5 w-5 shrink-0 text-gray-500 transition-transform"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div id="form-password" x-show="buka" x-cloak x-transition class="px-4 pb-4 sm:px-8 sm:pb-8">
                            <div class="max-w-2xl">
                                @include('profile.partials.update-password-form')
                            </div>
                        </div>
                    </div>

                    {{-- Zona bahaya: hanya untuk admin dan konsultan --}}
                    @if ($role !== 'audiens')
                        <div class="rounded-2xl bg-white p-4 shadow-md sm:p-8" style="border-left: 4px solid #DC2626;">
                            <div class="max-w-2xl">
                                @include('profile.partials.delete-user-form')
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
