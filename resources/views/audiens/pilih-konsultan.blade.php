<x-app-layout>

    {{-- Hero (gambar gedung + floating card) --}}
    <div class="relative">
        <div class="relative w-full h-80 sm:h-96 overflow-hidden">
            <img src="{{ asset('images/gedung-bpkp.jpg') }}" alt="Gedung BPKP" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-r from-black/60 via-black/30 to-transparent flex items-center">
                <div class="max-w-6xl mx-auto px-6 w-full">
                    <h1 class="text-white text-2xl sm:text-3xl font-bold mb-2">
                        Selamat datang, {{ Auth::user()->name }}!
                    </h1>
                    <p class="text-white/90 text-base sm:text-lg">
                        Pilih konsultan dan mulai konsultasi
                    </p>
                </div>
            </div>
        </div>

        {{-- Kartu putih mengambang berisi pencarian, filter, dan daftar konsultan --}}
        <div class="max-w-6xl mx-auto px-4 sm:px-6 -mt-16 relative z-10 pb-10">
            <div class="bg-white rounded-3xl shadow-xl shadow-slate-900/5 ring-1 ring-slate-900/5 p-4 sm:p-7">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 tracking-tight">Daftar Konsultan</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pilih konsultan sesuai bidang yang kamu butuhkan.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 self-start sm:self-auto rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#1E3A8A]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        {{ $konsultans->count() }} konsultan tersedia
                    </span>
                </div>

                <form action="{{ route('audiens.pilih-konsultan') }}" method="GET" class="flex flex-col sm:flex-row gap-2.5 mb-6">
                    @if (request('kategori_id'))
                        <input type="hidden" name="kategori_id" value="{{ request('kategori_id') }}">
                    @endif
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-4 flex items-center text-slate-400 pointer-events-none">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama konsultan..."
                            class="w-full border border-slate-200 bg-slate-50/70 rounded-2xl pl-11 pr-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-300 focus:ring-4 focus:ring-blue-500/10 transition">
                    </div>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-[#1E3A8A] to-[#2563EB] hover:brightness-110 active:brightness-95 text-white font-semibold text-sm px-6 py-3 rounded-2xl shrink-0 shadow-md shadow-blue-900/20 transition">
                        Cari
                    </button>
                </form>

                {{-- Banner deskripsi kategori aktif --}}
                @php
                    $kategoriAktif = $kategoris->firstWhere('id', (int) request('kategori_id'));
                @endphp
                @if ($kategoriAktif && $kategoriAktif->keterangan)
                    <div class="mb-6 rounded-2xl bg-blue-50/80 border border-blue-100 text-blue-800 text-sm px-4 py-3">
                        <span class="font-semibold">{{ $kategoriAktif->nama_kategori }}:</span>
                        {{ $kategoriAktif->keterangan }}
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-4" x-data="konsulModal()">
                    @forelse ($konsultans as $kp)
                        @php
                            $topikBidang = $topiks->where('kategori_id', $kp->kategori_id);
                            $fotoKonsultan = $kp->foto_profil ? asset('storage/' . $kp->foto_profil) : null;
                            $topikOptions = $topikBidang->map(fn($t) => ['id' => $t->id, 'nama' => $t->nama_topik])->values();
                        @endphp
                        <div class="group flex flex-col h-full bg-white rounded-2xl border border-slate-200/80 overflow-hidden hover:border-blue-200 hover:shadow-xl hover:shadow-slate-900/5 hover:-translate-y-0.5 transition duration-200">
                            <div class="p-3 sm:p-4 flex flex-col items-center text-center flex-1">
                                <div class="relative w-full max-w-[120px] sm:max-w-[136px] mb-3">
                                    <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#1E3A8A]/10 to-[#60A5FA]/20 blur-[1px]"></div>
                                    @if ($fotoKonsultan)
                                        <img src="{{ $fotoKonsultan }}" alt="{{ $kp->user->name }}"
                                            style="width:100%;aspect-ratio:1/1;object-fit:contain;object-position:center;"
                                            class="relative rounded-2xl bg-slate-50 ring-1 ring-white shadow-sm"
                                            onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.classList.remove('hidden');this.nextElementSibling.classList.add('flex');">
                                        <div style="width:100%;aspect-ratio:1/1;"
                                            class="hidden relative rounded-2xl bg-gradient-to-br from-[#EFF4FF] to-[#DBE7FE] items-center justify-center text-[#1E3A8A] font-bold text-2xl">
                                            {{ strtoupper(substr($kp->user->name, 0, 1)) }}
                                        </div>
                                    @else
                                        <div style="width:100%;aspect-ratio:1/1;"
                                            class="relative rounded-2xl bg-gradient-to-br from-[#EFF4FF] to-[#DBE7FE] flex items-center justify-center text-[#1E3A8A] font-bold text-2xl">
                                            {{ strtoupper(substr($kp->user->name, 0, 1)) }}
                                        </div>
                                    @endif
                                </div>
                                <p class="font-semibold text-slate-900 text-sm leading-snug line-clamp-2 min-h-[2.5rem]">{{ $kp->user->name }}</p>
                                <span class="inline-flex items-center rounded-full bg-blue-50 text-[#1E3A8A] text-[11px] font-semibold px-2.5 py-0.5 mt-1.5 max-w-full truncate">
                                    Bidang {{ $kp->kategori->nama_kategori }}
                                </span>
                            </div>
                            <div class="px-3 pb-3 sm:px-4 sm:pb-4">
                                <button type="button"
                                    @click="bukaKonsul({
                                        action: @js(route('audiens.konsultasi.store', $kp->user->id)),
                                        nama: @js($kp->user->name),
                                        bidang: @js($kp->kategori->nama_kategori),
                                        foto: @js($fotoKonsultan),
                                        inisial: @js(strtoupper(substr($kp->user->name, 0, 1))),
                                        topiks: @js($topikOptions),
                                    })"
                                    class="w-full inline-flex items-center justify-center gap-1.5 bg-[#1E3A8A] hover:bg-[#2563EB] active:bg-[#1E3A8A] text-white text-xs sm:text-sm font-semibold py-2.5 rounded-xl shadow-sm shadow-blue-900/10 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8-1.13 0-2.21-.18-3.2-.51L3 21l1.55-3.85C3.57 15.9 3 14.02 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                    </svg>
                                    Konsul
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center">
                            <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <p class="text-slate-700 font-semibold">Konsultan tidak ditemukan</p>
                            <p class="text-slate-500 text-sm mt-1">Coba gunakan kata kunci lain atau ubah filter pencarian.</p>
                        </div>
                    @endforelse

                    {{-- Popup form konsultasi --}}
                    <div x-cloak x-show="open" class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4" aria-modal="true" role="dialog">
                        <div class="absolute inset-0 bg-black/50" @click="tutup()"></div>
                        <div class="relative bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[92dvh] overflow-y-auto" @click.stop>
                            <div class="sticky top-0 bg-white px-5 py-4 border-b border-slate-100 flex items-center justify-between rounded-t-3xl z-10">
                                <div class="flex items-center gap-3 min-w-0">
                                    <template x-if="foto">
                                        <img :src="foto" :alt="nama" class="w-10 h-10 rounded-full object-cover bg-gray-100 shrink-0">
                                    </template>
                                    <template x-if="!foto">
                                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm shrink-0" x-text="inisial"></div>
                                    </template>
                                    <div class="min-w-0">
                                        <h3 class="text-base font-bold text-gray-900 truncate" x-text="nama"></h3>
                                        <p class="text-xs text-blue-600 font-medium truncate" x-text="'Bidang ' + bidang"></p>
                                    </div>
                                </div>
                                <button type="button" @click="tutup()" class="shrink-0 inline-flex items-center justify-center w-9 h-9 rounded-full text-gray-500 hover:bg-gray-100 transition" aria-label="Tutup">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            <form :action="action" method="POST" class="p-5">
                                @csrf
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Topik konsultasi <span class="text-red-600">*</span></label>
                                        <select name="topik_id" x-model="topikId" required @change="topikLainnya = (topikId === 'lainnya')"
                                            class="w-full text-sm border border-slate-200 bg-slate-50/60 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:bg-white focus:border-blue-300 focus:ring-4 focus:ring-blue-500/10">
                                            <option value="">-- Pilih topik --</option>
                                            <template x-for="t in topiks" :key="t.id">
                                                <option :value="t.id" x-text="t.nama"></option>
                                            </template>
                                            <option value="lainnya">Lainnya...</option>
                                        </select>
                                        @error('topik_id')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div x-show="topikId === 'lainnya'" x-cloak>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Topik lainnya <span class="text-red-600">*</span></label>
                                        <input type="text" name="topik_lainnya" x-model="topikLainnyaText" :required="topikId === 'lainnya'" maxlength="255"
                                            placeholder="Tulis topik Anda..."
                                            class="w-full text-sm border border-slate-200 bg-slate-50/60 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:bg-white focus:border-blue-300 focus:ring-4 focus:ring-blue-500/10">
                                        @error('topik_lainnya')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Deskripsi konsultasi <span class="text-red-600">*</span></label>
                                        <textarea name="deskripsi" x-model="deskripsi" rows="4" required maxlength="2000"
                                            placeholder="Jelaskan pertanyaan atau masalah yang ingin dikonsultasikan..."
                                            class="w-full text-sm border border-slate-200 bg-slate-50/60 rounded-xl px-3 py-2.5 text-slate-800 resize-y min-h-[110px] focus:outline-none focus:bg-white focus:border-blue-300 focus:ring-4 focus:ring-blue-500/10"></textarea>
                                        @error('deskripsi')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div class="flex gap-2 mt-5">
                                    <button type="button" @click="tutup()" class="flex-1 px-4 py-2.5 rounded-xl text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 transition">Batal</button>
                                    <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-[#1E3A8A] to-[#2563EB] hover:brightness-110 shadow-sm transition">Kirim Konsultasi</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function konsulModal() {
            return {
                open: false,
                action: '',
                nama: '',
                bidang: '',
                foto: null,
                inisial: '',
                topiks: [],
                topikId: '',
                topikLainnya: false,
                topikLainnyaText: '',
                deskripsi: '',
                bukaKonsul(data) {
                    this.action = data.action;
                    this.nama = data.nama;
                    this.bidang = data.bidang;
                    this.foto = data.foto;
                    this.inisial = data.inisial;
                    this.topiks = data.topiks || [];
                    this.topikId = '';
                    this.topikLainnya = false;
                    this.topikLainnyaText = '';
                    this.deskripsi = '';
                    this.open = true;
                },
                tutup() {
                    this.open = false;
                }
            };
        }
    </script>
    @endpush

</x-app-layout>