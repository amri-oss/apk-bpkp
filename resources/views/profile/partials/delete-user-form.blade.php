<section class="space-y-4">
    <header>
        <h3 class="text-base font-bold text-red-700">Hapus Akun</h3>

        <p class="mt-1 text-sm text-gray-600">
            Setelah akun dihapus, seluruh data akun termasuk riwayat konsultasi dan pesan akan
            dihapus permanen dan tidak bisa dikembalikan.
        </p>
    </header>

    <button type="button"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
            class="inline-flex items-center rounded-xl border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-600 transition hover:bg-red-50">
        Hapus Akun Saya
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-gray-900">
                Yakin ingin menghapus akun?
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Tindakan ini permanen. Seluruh data akun, riwayat konsultasi, dan pesan akan dihapus
                dan tidak bisa dikembalikan. Masukkan password untuk mengonfirmasi.
            </p>

            <div class="mt-6">
                <x-input-label for="password_hapus_akun" value="Password" class="sr-only" />

                <x-text-input
                    id="password_hapus_akun"
                    name="password"
                    type="password"
                    class="mt-1 block w-full"
                    style="border-radius: 12px; height: 46px;"
                    placeholder="Password saat ini"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2">
                <button type="button"
                        x-on:click="$dispatch('close')"
                        class="inline-flex items-center rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                    Batal
                </button>

                <button type="submit"
                        class="inline-flex items-center rounded-xl bg-red-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-red-700">
                    Ya, Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
