<x-app-layout>
    <div class="chat-page">
        <div class="chat-page-container w-full h-full px-0">
            <div class="wa-shell chat-panel flex flex-col lg:flex-row w-full h-full" style="min-height:0; border-radius: 0;">

                {{-- Sidebar daftar chat --}}
                <div class="wa-sidebar flex flex-col {{ $konsultasiAktif ? 'hidden lg:flex' : 'flex' }} w-full lg:w-[280px] xl:w-[280px] lg:min-w-[280px] xl:min-w-[280px] lg:max-w-[280px] min-h-0">
                    <div class="wa-sidebar-header shrink-0">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="text-[#172b45] text-lg font-bold leading-tight tracking-tight">Obrolan</h2>
                                <p class="text-[#64748b] text-xs mt-0.5">Konsultasi Saya</p>
                            </div>
                            <a href="{{ route('audiens.pilih-konsultan') }}"
                               class="lg:hidden shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-xl bg-gradient-to-br from-[#1E3A8A] to-[#2563EB] text-white shadow-md shadow-blue-900/20 hover:brightness-110 transition"
                               title="Konsultasi Baru" aria-label="Konsultasi Baru">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                            </a>
                        </div>
                        <div class="relative mt-3">
                            <span class="absolute inset-y-0 left-3 flex items-center text-[#94A3B8] pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input type="text" id="cari-obrolan-audiens" placeholder="Cari atau mulai chat baru"
                                   class="wa-search w-full pl-9 pr-3 py-2.5 text-sm">
                        </div>
                    </div>

                    <div class="wa-chat-scroll flex-1 min-h-0 overflow-y-auto" id="daftar-obrolan-audiens">
                        @include('partials._daftar-konsultasi', [
                            'konsultasis' => $konsultasis,
                            'sisi' => 'konsultan',
                            'rutePilihKonsultan' => 'audiens.pilih-konsultan',
                            'rutaChat' => 'audiens.konsultasi-saya',
                            'aktifId' => $konsultasiAktif->id ?? null,
                        ])
                    </div>
                </div>

                {{-- Panel chat --}}
                <div class="{{ $konsultasiAktif ? 'flex' : 'hidden lg:flex' }} flex-1 min-w-0 min-h-0 flex-col">
                    @if ($konsultasiAktif)
                        @include('partials._chat-konsultasi', ['konsultasi' => $konsultasiAktif, 'showBack' => true])
                    @else
                        <div class="wa-empty flex-1 flex items-center justify-center text-center p-8 sm:p-12">
                            <div class="max-w-xs">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-gradient-to-br from-[#EFF4FF] to-[#DBE7FE] text-[#1E3A8A] flex items-center justify-center shadow-sm">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8-1.13 0-2.21-.18-3.2-.51L3 21l1.55-3.85C3.57 15.9 3 14.02 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                    </svg>
                                </div>
                                <p class="text-[#172b45] text-lg font-bold mb-1">Konsultasi Saya</p>
                                <p class="text-[#64748b] text-sm leading-relaxed">Pilih percakapan di samping untuk mulai mengirim pesan.</p>
                            </div>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const inputCari = document.getElementById('cari-obrolan-audiens');
            const daftar = document.getElementById('daftar-obrolan-audiens');
            if (inputCari && daftar) {
                inputCari.addEventListener('input', function () {
                    const kata = this.value.trim().toLowerCase();
                    daftar.querySelectorAll('.wa-chat-item').forEach(function (item) {
                        const teks = (item.dataset.cari || item.querySelector('.wa-chat-name')?.textContent || '').toLowerCase();
                        item.style.display = teks.includes(kata) ? '' : 'none';
                    });
                });
            }

            const userId = {{ auth()->id() }};
            if (window.Echo) {
                window.Echo.private(`user.${userId}`)
                    .listen('.AktivitasKonsultasi', () => {
                        window.location.reload();
                    });
            }
        });
    </script>
    @endpush
</x-app-layout>
