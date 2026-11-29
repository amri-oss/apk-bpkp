<section>
    <header>
        <h2 class="text-lg font-bold text-gray-900">
            Informasi Profil
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Perbarui data diri akun kamu. Email diubah lewat verifikasi OTP.
        </p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wide text-gray-500">Data Pribadi</h3>
            <p class="mt-1 text-xs text-gray-500">Lengkapi data diri Anda agar profil lebih rapi.</p>
        </div>

        @if (session('status') === 'profile-updated')
            <div class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-green-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    <strong class="font-bold">Tersimpan.</strong>
                    <span class="mt-0.5 block text-xs text-green-700">Perubahan data profil berhasil disimpan.</span>
                </span>
            </div>
        @endif

        @if (session('status') === 'email-diubah')
            <div class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-green-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    <strong class="font-bold">Email akun berhasil diubah dan sudah terverifikasi.</strong>
                    <span class="mt-0.5 block text-xs text-green-700">
                        Gunakan email baru <strong class="break-all">{{ $user->email }}</strong> untuk masuk berikutnya.
                    </span>
                </span>
            </div>
        @endif

        @if ($user->role === 'audiens')
            {{-- Foto profil --}}
            <div>
                <x-input-label for="foto_profil" value="Foto Profil" />

                <div class="mt-2 flex items-center gap-4">
                    @if ($user->foto_profil)
                        <img id="foto-preview" src="{{ asset('storage/' . $user->foto_profil) }}" alt="Foto profil"
                             class="h-20 w-20 shrink-0 rounded-full border-2 border-gray-300 object-cover">
                    @else
                        <img id="foto-preview" src="" alt="Preview foto"
                             class="hidden h-20 w-20 shrink-0 rounded-full border-2 border-gray-300 object-cover">

                        <div id="foto-placeholder"
                             class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-[#8FB4E0] text-3xl font-bold text-white">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="foto_profil"
                                   class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-200">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                Ganti Foto
                            </label>

                            @if ($user->foto_profil)
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-red-50 px-4 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-100">
                                    <input type="checkbox" name="hapus_foto" value="1" class="rounded border-red-300 text-red-600 focus:ring-red-500">
                                    Hapus Foto
                                </label>
                            @endif
                        </div>

                        <input type="file" id="foto_profil" name="foto_profil" accept="image/*" class="sr-only">
                        <p id="foto-nama-file" class="mt-2 truncate text-xs text-gray-500">Belum ada file dipilih.</p>
                    </div>
                </div>

                <p class="mt-2 text-xs text-gray-500">
                    Format JPG atau PNG, maksimal 2 MB. Foto ini terlihat oleh konsultan dan admin.
                </p>

                <x-input-error class="mt-2" :messages="$errors->get('foto_profil')" />
            </div>
        @endif

        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                          style="border-radius: 12px; height: 46px;"
                          :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        @if ($user->role === 'audiens')
            <div>
                <x-input-label for="tanggal_lahir" value="Tanggal Lahir" />
                <x-text-input id="tanggal_lahir" name="tanggal_lahir" type="date" class="mt-1 block w-full"
                              style="border-radius: 12px; height: 46px;"
                              max="{{ now()->subDay()->format('Y-m-d') }}"
                              :value="old('tanggal_lahir', $user->tanggal_lahir ? \Carbon\Carbon::parse($user->tanggal_lahir)->format('Y-m-d') : '')" />
                @if (! old('tanggal_lahir', $user->tanggal_lahir))
                    <p class="mt-1 text-xs text-gray-500">Belum diisi. Lengkapi agar profil Anda lebih rapi.</p>
                @endif
                <x-input-error class="mt-2" :messages="$errors->get('tanggal_lahir')" />
            </div>
        @endif

        <div class="pt-2 border-t border-gray-200">
            <h3 class="text-sm font-bold uppercase tracking-wide text-gray-500">Kontak</h3>
            <p class="mt-1 text-xs text-gray-500">Email dipakai untuk masuk dan menerima kode OTP.</p>
        </div>

        <div>
            <x-input-label for="email-tetap" value="Email" />

            <div id="email-tetap"
                 class="mt-1 flex w-full items-center justify-between gap-3 rounded-xl border border-gray-300 bg-gray-50 px-3"
                 style="height: 46px;">
                <span class="truncate text-sm text-gray-800">{{ $user->email }}</span>

                @if ($user->email_verified_at)
                    <span class="shrink-0 rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-bold text-green-700">Terverifikasi</span>
                @else
                    <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-700">Belum verifikasi</span>
                @endif
            </div>

            <p class="mt-1 text-xs text-gray-500">
                Untuk mengganti email, gunakan kartu <strong>Ubah Email</strong> di bawah.
            </p>
        </div>

        <div class="flex items-center gap-4">
            <button type="submit"
                    style="background: #0A84FF; color: #ffffff; font-weight: 700; font-size: 14px; padding: 10px 28px; border-radius: 12px; border: 0; cursor: pointer;">
                Simpan
            </button>
        </div>
    </form>

    <script>
        // Preview foto dan tampilkan nama file yang dipilih
        (function () {
            const input = document.getElementById('foto_profil');
            if (!input) return;

            const namaFile = document.getElementById('foto-nama-file');

            input.addEventListener('change', function (e) {
                const file = e.target.files[0];

                if (!file) {
                    if (namaFile) namaFile.textContent = 'Belum ada file dipilih.';
                    return;
                }

                if (namaFile) namaFile.textContent = file.name;

                const img = document.getElementById('foto-preview');
                const placeholder = document.getElementById('foto-placeholder');

                if (!img) return;

                img.src = URL.createObjectURL(file);
                img.style.display = 'block';
                if (placeholder) placeholder.style.display = 'none';
            });
        })();
    </script>
</section>