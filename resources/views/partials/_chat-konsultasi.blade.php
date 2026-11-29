<div class="chat-panel wa-main flex flex-col h-full w-full overflow-hidden" style="display: flex; flex-direction: column; height: 100%; min-height: 0;">
    @php
        $audiensMenungguPersetujuan = auth()->id() === $konsultasi->audiens_id
            && $konsultasi->status === 'menunggu';
        $konsultanBelumKonfirmasi = auth()->id() === $konsultasi->konsultan_id
            && $konsultasi->status === 'menunggu';
        $lawanNama = auth()->user()->id === $konsultasi->audiens_id ? $konsultasi->konsultan->name : $konsultasi->audiens->name;
        $lawanInisial = strtoupper(substr($lawanNama, 0, 1));
        $statusLabel = match($konsultasi->status) {
            'menunggu' => 'Menunggu',
            'berlangsung' => 'Aktif',
            'selesai' => 'Selesai',
            default => ucfirst($konsultasi->status),
        };
        $statusColor = match($konsultasi->status) {
            'berlangsung' => 'text-emerald-600',
            'menunggu' => 'text-amber-600',
            'selesai' => 'text-slate-500',
            default => 'text-slate-500',
        };
        $statusDot = match($konsultasi->status) {
            'berlangsung' => 'bg-emerald-500',
            'menunggu' => 'bg-amber-500',
            'selesai' => 'bg-slate-400',
            default => 'bg-slate-400',
        };
        $disclaimerKonsultasi = 'Disclaimer: Jawaban dalam konsultasi online ini merupakan pendapat normatif dan tidak mewakili sikap resmi BPKP. Pendapat resmi hanya dapat disampaikan melalui surat resmi sesuai ketentuan peraturan perundang-undangan yang berlaku.';
    @endphp

    <div class="wa-main-header px-3 sm:px-5 py-2.5 shrink-0">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                @if ($showBack ?? false)
                    <a href="{{ auth()->user()->role === 'konsultan' ? route('konsultan.obrolan', ['daftar' => 1]) : route('audiens.konsultasi-saya', ['daftar' => 1]) }}"
                       class="sm:hidden shrink-0 inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-xl text-[#64748b] hover:bg-[#F4F7FB] transition"
                       aria-label="Kembali ke daftar">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </a>
                @endif
                <div class="relative shrink-0">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-gradient-to-br from-[#1E3A8A] to-[#3B82F6] text-white flex items-center justify-center font-semibold text-sm shadow-sm">
                        {{ $lawanInisial }}
                    </div>
                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-white {{ $statusDot }}"></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 min-w-0">
                        <h2 class="wa-title font-bold text-[15px] sm:text-base leading-tight truncate">{{ $lawanNama }}</h2>
                        @if ($konsultasi->topik || $konsultasi->topik_lainnya)
                            <span class="hidden sm:inline-flex text-[11px] font-semibold bg-[#EFF4FF] text-[#1E3A8A] px-2 py-0.5 rounded-full whitespace-nowrap max-w-[220px] truncate">
                                {{ $konsultasi->topik->nama_topik ?? $konsultasi->topik_lainnya }}
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 mt-1 min-w-0">
                        <span class="inline-flex items-center gap-1.5 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full {{ $statusDot }}"></span>
                            <span id="status-obrolan" class="text-[11px] {{ $statusColor }} font-semibold" data-status-label="{{ $statusLabel }}">{{ $statusLabel }}</span>
                        </span>
                        <span class="text-[11px] text-[#94A3B8] truncate">
                            ID <span class="font-semibold text-[#64748b]">{{ $konsultasi->label_konsultasi }}</span>
                        </span>
                    </div>
                </div>
            </div>

            @if (!in_array($konsultasi->status, ['menunggu', 'selesai'], true))
                <div class="hidden sm:flex items-center gap-1 shrink-0">
                    <form action="{{ route('konsultasi.selesai', $konsultasi->id) }}" method="POST"
                          onsubmit="return confirm('Tandai konsultasi ini sebagai selesai?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="wa-action-btn wa-action-btn-success inline-flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Tandai Selesai
                        </button>
                    </form>
                </div>
            @endif
        </div>

        @if ($konsultasi->topik || $konsultasi->topik_lainnya)
            <div class="sm:hidden mt-2">
                <span class="inline-flex text-[11px] font-semibold bg-[#EFF4FF] text-[#1E3A8A] px-2 py-0.5 rounded-full max-w-full truncate">
                    {{ $konsultasi->topik->nama_topik ?? $konsultasi->topik_lainnya }}
                </span>
            </div>
        @endif

        @if (!in_array($konsultasi->status, ['menunggu', 'selesai'], true))
            <div class="flex sm:hidden items-center gap-2 mt-2.5 pt-2.5 border-t border-[#EEF2F8]">
                <form action="{{ route('konsultasi.selesai', $konsultasi->id) }}" method="POST" class="flex-1"
                      onsubmit="return confirm('Tandai konsultasi ini sebagai selesai?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-[#1E3A8A] bg-[#EFF4FF] hover:bg-[#DBE7FE] px-3 py-2 rounded-xl transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Tandai Selesai
                    </button>
                </form>
            </div>
        @endif
    </div>

    <div class="wa-thread flex-1 overflow-y-auto px-3 sm:px-5 py-3 flex flex-col gap-2 min-h-0" id="chat-box" style="flex: 1 1 0%; min-height: 0;">

        <div class="flex justify-center my-1">
            <div class="max-w-[92%] sm:max-w-[80%] rounded-2xl border border-amber-200/70 bg-amber-50/90 px-3.5 py-2 text-[11px] sm:text-xs leading-relaxed text-amber-800 text-center shadow-sm">
                {{ $disclaimerKonsultasi }}
            </div>
        </div>

        @if ($konsultasi->topik || $konsultasi->topik_lainnya)
            <div class="flex justify-center mb-1">
                <div class="wa-topic-chip rounded-full px-3 py-1.5 text-[11px] sm:text-xs font-semibold">
                    Topik: {{ $konsultasi->topik->nama_topik ?? $konsultasi->topik_lainnya }}
                </div>
            </div>
        @endif

        @foreach ($konsultasi->pesans as $pesan)
            <div id="pesan-{{ $pesan->id }}"
                class="w-full flex items-end gap-2 group {{ $pesan->pengirim_id === auth()->id() ? 'justify-end' : 'justify-start' }}"
                data-id="{{ $pesan->id }}"
                data-isi="{{ $pesan->isi_pesan }}"
                data-nama="{{ $pesan->pengirim->name }}"
                data-milik-sendiri="{{ $pesan->pengirim_id === auth()->id() ? '1' : '0' }}">

                @if (!$audiensMenungguPersetujuan && !$konsultanBelumKonfirmasi && $konsultasi->status !== 'selesai')
                    <button class="btn-reply shrink-0 w-8 h-8 flex items-center justify-center rounded-xl bg-white border border-[#E6EDF6] text-[#64748b] opacity-0 group-hover:opacity-100 hover:text-[#1E3A8A] hover:border-[#BFDBFE] shadow-sm transition text-base">
                        ↩
                    </button>
                @endif

                <div class="pesan-bubble max-w-[85%] sm:max-w-[68%] lg:max-w-[55%] px-3 py-2 select-none {{ $pesan->pengirim_id === auth()->id() ? 'wa-bubble-out' : 'wa-bubble-in' }}"
                    style="-webkit-touch-callout: none; -webkit-user-select: none; touch-action: pan-y;">

                    @if ($pesan->balasKe)
                        <div class="mb-2 pl-2.5 py-1.5 border-l-[3px] rounded-lg {{ $pesan->pengirim_id === auth()->id() ? 'border-white/40 bg-white/10' : 'border-[#BFDBFE] bg-[#F4F7FB]' }} text-xs">
                            <p class="font-semibold {{ $pesan->pengirim_id === auth()->id() ? 'text-white' : 'text-[#1E3A8A]' }}">{{ $pesan->balasKe->pengirim->name }}</p>
                            <p class="truncate {{ $pesan->pengirim_id === auth()->id() ? 'text-white/80' : 'text-[#64748b]' }}">{{ $pesan->balasKe->isi_pesan }}</p>
                        </div>
                    @endif

                    @if ($pesan->file_path)
                        @php $isImage = str_starts_with((string) $pesan->file_tipe, 'image/'); @endphp
                        @if ($isImage)
                            <a href="{{ asset('storage/' . $pesan->file_path) }}" target="_blank" class="block mb-2">
                                <img src="{{ asset('storage/' . $pesan->file_path) }}" alt="{{ $pesan->file_nama }}"
                                     class="rounded-xl max-w-[240px] max-h-[240px] w-auto h-auto object-cover"
                                     loading="lazy">
                            </a>
                        @else
                            <a href="{{ asset('storage/' . $pesan->file_path) }}" target="_blank"
                                class="flex items-center gap-2 mb-2 px-3 py-2 rounded-xl {{ $pesan->pengirim_id === auth()->id() ? 'bg-white/15 hover:bg-white/20' : 'bg-[#F4F7FB] hover:bg-[#E9EFF7]' }} transition">
                                <span>📎</span>
                                <span class="text-xs truncate {{ $pesan->pengirim_id === auth()->id() ? 'text-white' : 'text-[#172b45]' }}">{{ $pesan->file_nama }}</span>
                            </a>
                        @endif
                    @endif

                    @if ($pesan->isi_pesan)
                        <p class="text-[14px] leading-relaxed pesan-isi whitespace-pre-wrap break-words">{{ $pesan->isi_pesan }}</p>
                    @endif
                    <p class="text-[10px] wa-bubble-meta mt-1 text-right">
                        {{ $pesan->created_at->format('H:i') }}
                        @if ($pesan->pengirim_id === auth()->id())
                            <span class="status-baca {{ $pesan->dibaca_at ? 'text-[#93c5fd]' : '' }}">{{ $pesan->dibaca_at ? ' ✓✓' : ' ✓' }}</span>
                        @endif
                    </p>
                </div>
            </div>
        @endforeach
    </div>

    @if ($audiensMenungguPersetujuan)
        <div class="border-t border-[#E6EDF6] bg-white px-5 py-4 text-center shrink-0" style="flex-shrink: 0;">
            <div class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1 text-[11px] font-semibold text-amber-700">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                Menunggu persetujuan
            </div>
            <p class="mt-2 text-sm font-semibold text-[#172b45]">Menunggu persetujuan konsultan</p>
            <p class="mt-1 text-xs text-[#64748b] leading-relaxed">Deskripsi konsultasi Anda sudah dikirim. Kolom pesan akan tersedia setelah konsultasi diterima.</p>
        </div>
    @elseif ($konsultanBelumKonfirmasi)
        <div class="border-t border-[#E6EDF6] bg-white px-4 sm:px-5 py-4 shrink-0" style="flex-shrink: 0;" x-data="{ tolakOpen: false, alasanTolak: '' }">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl bg-[#FFFBEB] border border-amber-200/70 px-3.5 py-3">
                <div>
                    <p class="text-sm font-semibold text-[#172b45] flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        Konfirmasi Permintaan Konsultasi
                    </p>
                    <p class="mt-1 text-xs text-[#64748b] leading-relaxed">Anda hanya dapat melihat pesan permintaan ini. Silakan konfirmasi untuk mulai merespon dan membalas pesan.</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="tolakOpen = true; $nextTick(() => $refs.alasanTolak.focus())"
                        class="px-4 py-2 bg-white border border-red-200 hover:bg-red-50 text-red-600 text-xs font-semibold rounded-xl transition">
                        Tolak
                    </button>
                    <form action="{{ route('konsultasi.terima', $konsultasi->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                            class="px-4 py-2 bg-gradient-to-r from-[#1E3A8A] to-[#2563EB] hover:brightness-110 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                            Terima Permintaan
                        </button>
                    </form>
                </div>
            </div>

            <div x-cloak x-show="tolakOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" aria-modal="true" role="dialog">
                <div class="absolute inset-0 bg-black/50" @click="tolakOpen = false"></div>
                <div class="relative bg-white w-full max-w-md rounded-2xl shadow-xl p-6" @click.stop>
                    <h3 class="text-lg font-bold text-gray-900">Tolak Permintaan Konsultasi</h3>
                    <p class="text-sm text-gray-600 mt-1">Anda akan menolak permintaan dari <span class="font-semibold">{{ $konsultasi->audiens->name }}</span>.</p>
                    <form action="{{ route('konsultasi.tolak', $konsultasi->id) }}" method="POST" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <label class="block text-sm font-medium text-gray-700 mb-1">Alasan penolakan <span class="text-red-500">*</span></label>
                        <textarea name="alasan_tolak" x-ref="alasanTolak" x-model="alasanTolak" required rows="4" maxlength="1000"
                            class="w-full rounded-xl border-gray-300 focus:border-red-500 focus:ring-red-500 text-sm"
                            placeholder="Tuliskan alasan penolakan agar audiens memahami keputusan Anda..."></textarea>
                        <div class="flex justify-end gap-2 mt-4">
                            <button type="button" @click="tolakOpen = false" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-red-600 hover:bg-red-700">Tolak Konsultasi</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @else
        @if ($konsultasi->status === 'selesai')
            <div class="px-3 sm:px-5 pt-2 pb-3 wa-input-bar shrink-0" style="flex-shrink: 0;">
                <div class="max-w-3xl mx-auto rounded-2xl border border-[#E6EDF6] bg-white px-3.5 py-3 shadow-sm">
                    <div class="flex items-center justify-center gap-2.5 text-sm font-medium text-[#475569] text-center">
                        <span class="w-8 h-8 shrink-0 rounded-xl bg-[#F4F7FB] text-[#64748b] flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </span>
                        <span class="text-left leading-snug">Konsultasi ini sudah selesai. Anda tidak dapat mengirim pesan lagi.</span>
                    </div>
                    <div class="mt-2.5 rounded-xl border border-amber-200/70 bg-amber-50/90 px-3 py-2 text-[11px] sm:text-xs leading-relaxed text-amber-800 text-center">
                        {{ $disclaimerKonsultasi }}
                    </div>
                    @if ($konsultasi->alasan_tolak)
                        <div class="mt-2 rounded-xl border border-red-200 bg-red-50 text-red-700 px-3 py-2 text-xs sm:text-sm">
                            <span class="font-semibold">Alasan penolakan:</span> {{ $konsultasi->alasan_tolak }}
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="wa-input-bar px-3 sm:px-5 py-3 shrink-0" style="flex-shrink: 0;">
                <div id="file-preview" class="hidden mb-2.5 bg-[#F4F7FB] border border-[#E6EDF6] border-l-[3px] border-l-[#1E3A8A] px-3 py-2 rounded-xl flex justify-between items-center gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 shrink-0 rounded-lg bg-white border border-[#E6EDF6] text-[#1E3A8A] flex items-center justify-center">
                            <svg id="file-preview-ikon-dokumen" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 3v5a1 1 0 001 1h5" />
                            </svg>
                            <svg id="file-preview-ikon-gambar" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p id="file-preview-jenis" class="text-[10px] font-semibold uppercase tracking-wide text-[#94A3B8]">Dokumen PDF</p>
                            <p class="text-xs text-[#1E3A8A] truncate" id="file-preview-nama"></p>
                        </div>
                    </div>
                    <button type="button" id="btn-batal-file" class="shrink-0 text-[#94A3B8] hover:text-red-500 text-sm ml-1 transition">✕</button>
                </div>

                <div id="reply-preview" class="hidden mb-2.5 bg-[#F4F7FB] border border-[#E6EDF6] border-l-[3px] border-l-[#1E3A8A] px-3 py-2 rounded-xl flex justify-between items-start">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-[#1E3A8A]" id="reply-nama"></p>
                        <p class="text-xs text-[#64748b] truncate" id="reply-isi"></p>
                    </div>
                    <button type="button" id="btn-batal-reply" class="text-[#94A3B8] hover:text-red-500 text-sm ml-2 shrink-0 transition">✕</button>
                </div>

                <form id="form-pesan" class="flex gap-2 items-center max-w-4xl mx-auto">
                    <div class="relative shrink-0" x-data="{ lampiranOpen: false }"
                         @click.outside="lampiranOpen = false"
                         @keydown.escape.window="lampiranOpen = false">
                        <button type="button" id="btn-lampiran"
                            @click="lampiranOpen = !lampiranOpen"
                            :class="lampiranOpen ? 'text-[#1E3A8A] border-[#BFDBFE] bg-white' : ''"
                            class="w-11 h-11 flex items-center justify-center rounded-xl bg-[#F4F7FB] border border-[#E6EDF6] text-[#64748b] hover:text-[#1E3A8A] hover:border-[#BFDBFE] hover:bg-white transition"
                            title="Lampirkan file" aria-label="Lampirkan file" aria-haspopup="true" :aria-expanded="lampiranOpen">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                            </svg>
                        </button>

                        <div x-cloak x-show="lampiranOpen"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="absolute bottom-full left-0 mb-2 w-64 rounded-2xl border border-[#E6EDF6] bg-white p-1.5 shadow-xl shadow-slate-900/10 z-30">
                            <p class="px-2.5 pt-1 pb-1.5 text-[10px] font-semibold uppercase tracking-wide text-[#94A3B8]">Pilih jenis lampiran</p>

                            <button type="button" @click="lampiranOpen = false; pilihLampiran('dokumen')"
                                class="w-full flex items-start gap-3 rounded-xl px-2.5 py-2 text-left hover:bg-[#F4F7FB] transition">
                                <span class="w-9 h-9 shrink-0 rounded-lg bg-red-50 text-red-500 flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 3v5a1 1 0 001 1h5" />
                                    </svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-semibold text-[#172b45]">Dokumen</span>
                                    <span class="block text-[11px] text-[#94A3B8]">PDF, maksimal 5 MB</span>
                                </span>
                            </button>

                            <button type="button" @click="lampiranOpen = false; pilihLampiran('gambar')"
                                class="w-full flex items-start gap-3 rounded-xl px-2.5 py-2 text-left hover:bg-[#F4F7FB] transition">
                                <span class="w-9 h-9 shrink-0 rounded-lg bg-blue-50 text-[#2563EB] flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-semibold text-[#172b45]">Gambar</span>
                                    <span class="block text-[11px] text-[#94A3B8]">JPG/JPEG/PNG, maksimal 500 KB</span>
                                </span>
                            </button>
                        </div>

                        <input type="file" id="input-file" class="hidden" accept=".pdf,application/pdf">
                    </div>
                    <input type="text" id="input-pesan" autocomplete="off"
                        class="wa-input flex-1 rounded-2xl px-4 py-3 text-sm"
                        placeholder="Tulis pesan...">
                    <button type="submit"
                        class="wa-send-btn w-11 h-11 shrink-0 flex items-center justify-center rounded-2xl transition"
                        aria-label="Kirim pesan">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 11.5l18-7-7 18-2.5-7.5L3 11.5z" />
                        </svg>
                    </button>
                </form>

                <p id="error-lampiran" class="hidden max-w-4xl mx-auto mt-2 text-xs font-medium text-red-600"></p>
            </div>
        @endif
    @endif

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const konsultasiId = {{ $konsultasi->id }};
        const statusSelesai = {{ $konsultasi->status === 'selesai' ? 'true' : 'false' }};
        const urlMengetik = '{{ route('konsultasi.mengetik', $konsultasi->id) }}';

        window.retryGambar = function (img) {
            const percobaan = parseInt(img.dataset.percobaan || '0', 10);
            if (percobaan >= 5) return;

            img.dataset.percobaan = percobaan + 1;
            setTimeout(() => {
                const urlAsli = img.src.split('?')[0];
                img.src = urlAsli + '?retry=' + Date.now();
            }, 1000);
        };
        const userId = {{ auth()->id() }};
        const namaSaya = '{{ auth()->user()->name }}';
        const chatBox = document.getElementById('chat-box');
        const form = document.getElementById('form-pesan');
        const input = document.getElementById('input-pesan');
        const inputFile = document.getElementById('input-file');
        const filePreview = document.getElementById('file-preview');
        const filePreviewNama = document.getElementById('file-preview-nama');
        const filePreviewJenis = document.getElementById('file-preview-jenis');
        const filePreviewIkonDokumen = document.getElementById('file-preview-ikon-dokumen');
        const filePreviewIkonGambar = document.getElementById('file-preview-ikon-gambar');
        const errorLampiran = document.getElementById('error-lampiran');
        const btnBatalFile = document.getElementById('btn-batal-file');
        const btnHapusSemuaList = document.querySelectorAll('[data-hapus-semua]');
        if (!form) {
            if (window.Echo) {
                window.Echo.private(`konsultasi.${konsultasiId}`)
                    .listen('.PesanDikirim', (e) => {
                        if (e.pengirim_id !== userId) window.location.reload();
                    });
                window.Echo.private(`user.${userId}`)
                    .listen('.AktivitasKonsultasi', (e) => {
                        if (e && e.tipe === 'pesan' && Number(e.konsultasi_id) === Number(konsultasiId)) {
                            return;
                        }
                        window.location.reload();
                    });
            }
            return;
        }
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        // Perbarui ceklis dua pada bubble milik sendiri.
        // hinggaId = ID pesan terakhir yang sudah dibaca lawan bicara.
        function tandaiBubbleTerbaca(hinggaId) {
            document.querySelectorAll('[data-milik-sendiri="1"]').forEach(function (el) {
                const id = parseInt(el.dataset.id, 10);
                if (isNaN(id)) return;
                if (hinggaId !== undefined && id > hinggaId) return;

                const status = el.querySelector('.status-baca');
                if (!status) return;

                status.textContent = ' ✓✓';
                status.classList.add('text-[#93c5fd]');
            });
        }

        // Kabari server bahwa pesan lawan bicara sudah dilihat (ceklis dua untuk pengirim).
        async function tandaiDibacaKeServer() {
            try {
                await fetch(`/konsultasi/${konsultasiId}/dibaca`, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
            } catch (e) { /* silent */ }
        }

        const replyPreview = document.getElementById('reply-preview');
        const replyNama = document.getElementById('reply-nama');
        const replyIsi = document.getElementById('reply-isi');
        const btnBatalReply = document.getElementById('btn-batal-reply');

        let replyTarget = null;

        function setReply(id, isi, nama) {
            replyTarget = { id, isi, nama };
            replyNama.textContent = 'Membalas ' + nama;
            replyIsi.textContent = isi || '[File]';
            replyPreview.classList.remove('hidden');
            input.focus();
        }

        function batalReply() {
            replyTarget = null;
            replyPreview.classList.add('hidden');
        }

        btnBatalReply.addEventListener('click', batalReply);

        // Aturan lampiran: PDF maksimal 5 MB, gambar JPG/JPEG/PNG maksimal 500 KB.
        const BATAS_LAMPIRAN = {
            dokumen: {
                accept: '.pdf,application/pdf',
                ekstensi: ['pdf'],
                maksKb: 5120,
                label: 'Dokumen PDF maksimal 5 MB',
                jenis: 'Dokumen PDF',
            },
            gambar: {
                accept: '.jpg,.jpeg,.png,image/jpeg,image/png',
                ekstensi: ['jpg', 'jpeg', 'png'],
                maksKb: 512,
                label: 'Gambar JPG/JPEG/PNG maksimal 500 KB',
                jenis: 'Gambar',
            },
        };
        let jenisLampiran = 'dokumen';

        window.pilihLampiran = function (jenis) {
            const aturan = BATAS_LAMPIRAN[jenis];
            if (!aturan) return;

            jenisLampiran = jenis;
            inputFile.accept = aturan.accept;
            inputFile.value = '';
            inputFile.click();
        };

        function formatUkuranFile(bytes) {
            if (bytes >= 1024 * 1024) {
                return (bytes / (1024 * 1024)).toFixed(1).replace('.0', '') + ' MB';
            }
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        function tampilkanErrorLampiran(pesan) {
            if (!errorLampiran) return;
            errorLampiran.textContent = pesan;
            errorLampiran.classList.remove('hidden');
        }

        function sembunyikanErrorLampiran() {
            if (!errorLampiran) return;
            errorLampiran.textContent = '';
            errorLampiran.classList.add('hidden');
        }

        function sembunyikanPreviewFile() {
            filePreview.classList.add('hidden');
            filePreviewNama.textContent = '';
        }

        function fileLampiranValid(file) {
            const aturan = BATAS_LAMPIRAN[jenisLampiran];
            const ekstensi = (file.name.split('.').pop() || '').toLowerCase();

            if (!aturan.ekstensi.includes(ekstensi)) {
                tampilkanErrorLampiran('Format file tidak didukung. ' + aturan.label + '.');
                return false;
            }

            if (file.size > aturan.maksKb * 1024) {
                tampilkanErrorLampiran('Ukuran file terlalu besar. ' + aturan.label + '.');
                return false;
            }

            sembunyikanErrorLampiran();
            return true;
        }

        inputFile.addEventListener('change', function () {
            const file = inputFile.files[0];

            if (!file) {
                sembunyikanPreviewFile();
                return;
            }

            if (!fileLampiranValid(file)) {
                inputFile.value = '';
                sembunyikanPreviewFile();
                return;
            }

            const aturan = BATAS_LAMPIRAN[jenisLampiran];
            filePreviewJenis.textContent = aturan.jenis;
            filePreviewNama.textContent = file.name + ' · ' + formatUkuranFile(file.size);
            filePreviewIkonDokumen.classList.toggle('hidden', jenisLampiran !== 'dokumen');
            filePreviewIkonGambar.classList.toggle('hidden', jenisLampiran !== 'gambar');
            filePreview.classList.remove('hidden');
        });

        btnBatalFile.addEventListener('click', function () {
            inputFile.value = '';
            sembunyikanPreviewFile();
            sembunyikanErrorLampiran();
        });

        function isGambarFile(tipe, nama) {
            if (tipe && tipe.startsWith('image/')) return true;
            if (nama) {
                const ext = nama.split('.').pop().toLowerCase();
                return ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext);
            }
            return false;
        }

        function buatBubble(id, isiPesan, waktu, pengirimId, namaPengirim, balasKe, fileUrl, fileNama, fileTipe, dibaca) {
            const milikSendiri = pengirimId === userId;

            const wrapper = document.createElement('div');
            wrapper.id = `pesan-${id}`;
            wrapper.className = 'w-full flex items-end gap-2 group ' +
                (milikSendiri ? 'justify-end' : 'justify-start');
            wrapper.dataset.id = id;
            wrapper.dataset.isi = isiPesan || '';
            wrapper.dataset.nama = namaPengirim;
            wrapper.dataset.milikSendiri = milikSendiri ? '1' : '0';

            const btnReply = document.createElement('button');
            btnReply.className = 'btn-reply shrink-0 w-8 h-8 flex items-center justify-center rounded-xl bg-white border border-[#E6EDF6] text-[#64748b] opacity-0 group-hover:opacity-100 hover:text-[#1E3A8A] hover:border-[#BFDBFE] shadow-sm transition text-base';
            btnReply.textContent = '↩';
            btnReply.addEventListener('click', () => setReply(id, isiPesan, namaPengirim));
            wrapper.appendChild(btnReply);

            const inner = document.createElement('div');
            inner.className = 'pesan-bubble max-w-[85%] sm:max-w-[68%] lg:max-w-[55%] px-3 py-2 select-none ' +
                (milikSendiri ? 'wa-bubble-out' : 'wa-bubble-in');
            inner.style.webkitTouchCallout = 'none';
            inner.style.webkitUserSelect = 'none';
            inner.style.touchAction = 'pan-y';

            if (balasKe) {
                const kutipan = document.createElement('div');
                kutipan.className = 'mb-2 pl-2.5 py-1.5 border-l-[3px] rounded-lg ' +
                    (milikSendiri ? 'border-white/40 bg-white/10' : 'border-[#BFDBFE] bg-[#F4F7FB]') + ' text-xs';
                const pNama = document.createElement('p');
                pNama.className = 'font-semibold ' + (milikSendiri ? 'text-white' : 'text-[#1E3A8A]');
                pNama.textContent = balasKe.pengirim_nama;
                const pIsi = document.createElement('p');
                pIsi.className = 'truncate ' + (milikSendiri ? 'text-white/80' : 'text-[#64748b]');
                pIsi.textContent = balasKe.isi_pesan || '[File]';
                kutipan.appendChild(pNama);
                kutipan.appendChild(pIsi);
                inner.appendChild(kutipan);
            }

            if (fileUrl) {
                const isImage = (fileTipe || '').startsWith('image/');
                if (isImage) {
                    const a = document.createElement('a');
                    a.href = fileUrl;
                    a.target = '_blank';
                    a.className = 'block mb-2';
                    const img = document.createElement('img');
                    img.src = fileUrl;
                    img.alt = fileNama || 'Gambar';
                    img.className = 'rounded-xl max-w-[240px] max-h-[240px] w-auto h-auto object-cover';
                    img.loading = 'lazy';
                    a.appendChild(img);
                    inner.appendChild(a);
                } else {
                    const a = document.createElement('a');
                    a.href = fileUrl;
                    a.target = '_blank';
                    a.className = 'flex items-center gap-2 mb-2 px-3 py-2 rounded-xl transition ' +
                        (milikSendiri ? 'bg-white/15 hover:bg-white/20' : 'bg-[#F4F7FB] hover:bg-[#E9EFF7]');
                    const span1 = document.createElement('span');
                    span1.textContent = '📎';
                    const span2 = document.createElement('span');
                    span2.className = 'text-xs truncate ' + (milikSendiri ? 'text-white' : 'text-[#172b45]');
                    span2.textContent = fileNama || 'File';
                    a.appendChild(span1);
                    a.appendChild(span2);
                    inner.appendChild(a);
                }
            }

            if (isiPesan) {
                const p1 = document.createElement('p');
                p1.className = 'text-[14px] leading-relaxed pesan-isi whitespace-pre-wrap break-words';
                p1.textContent = isiPesan;
                inner.appendChild(p1);
            }

            const p2 = document.createElement('p');
            p2.className = 'text-[10px] wa-bubble-meta mt-1 text-right';
            p2.textContent = waktu;
            if (milikSendiri) {
                const statusBaca = document.createElement('span');
                statusBaca.className = 'status-baca' + (dibaca ? ' text-[#93c5fd]' : '');
                statusBaca.textContent = dibaca ? ' ✓✓' : ' ✓';
                p2.appendChild(statusBaca);
            }
            inner.appendChild(p2);

            wrapper.appendChild(inner);

            if (milikSendiri) {
                pasangEventHapus(wrapper);
            } else {
                pasangEventKlikKananReply(wrapper);
            }
            pasangEventSwipeReply(wrapper);

            chatBox.appendChild(wrapper);
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        async function hapusPesan(id) {
            if (!confirm('Hapus pesan ini?')) return;

            await fetch(`/konsultasi/${konsultasiId}/pesan/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Socket-ID': window.Echo.socketId(),
                },
            });

            const el = document.getElementById(`pesan-${id}`);
            if (el) el.remove();
        }

        function pasangEventHapus(el) {
            let sudahDiproses = false;
            let timerTekan;

            function prosesHapus() {
                if (sudahDiproses) return;
                sudahDiproses = true;
                hapusPesan(el.dataset.id);
                setTimeout(() => { sudahDiproses = false; }, 1500);
            }

            el.addEventListener('contextmenu', function (e) {
                e.preventDefault();
                e.stopPropagation();
                prosesHapus();
            });

            el.addEventListener('touchstart', function () {
                timerTekan = setTimeout(() => {
                    prosesHapus();
                }, 600);
            }, { passive: true });

            el.addEventListener('touchend', function () {
                clearTimeout(timerTekan);
            });

            el.addEventListener('touchmove', function () {
                clearTimeout(timerTekan);
            });
        }

        function pasangEventKlikKananReply(el) {
            el.addEventListener('contextmenu', function (e) {
                e.preventDefault();
                e.stopPropagation();
                setReply(el.dataset.id, el.dataset.isi, el.dataset.nama);
            });
        }

        function pasangEventSwipeReply(el) {
            const bubble = el.querySelector('.pesan-bubble');
            let startX = 0;
            let startY = 0;
            let geser = false;

            el.addEventListener('touchstart', function (e) {
                startX = e.touches[0].clientX;
                startY = e.touches[0].clientY;
                geser = false;
            }, { passive: true });

            el.addEventListener('touchmove', function (e) {
                const deltaX = e.touches[0].clientX - startX;
                const deltaY = e.touches[0].clientY - startY;

                if (Math.abs(deltaX) > Math.abs(deltaY) && deltaX > 10) {
                    geser = true;
                    const geseran = Math.min(deltaX, 60);
                    bubble.style.transform = `translateX(${geseran}px)`;
                }
            }, { passive: true });

            el.addEventListener('touchend', function () {
                bubble.style.transform = '';
                if (geser) {
                    setReply(el.dataset.id, el.dataset.isi, el.dataset.nama);
                }
                geser = false;
            });
        }

        document.querySelectorAll('[data-id]').forEach(function (el) {
            if (el.dataset.milikSendiri === '1') {
                pasangEventHapus(el);
            } else {
                pasangEventKlikKananReply(el);
            }
            pasangEventSwipeReply(el);

            const btnReply = el.querySelector('.btn-reply');
            if (btnReply) {
                btnReply.addEventListener('click', () => setReply(el.dataset.id, el.dataset.isi, el.dataset.nama));
            }
        });

        if (btnHapusSemuaList.length) {
            btnHapusSemuaList.forEach((btn) => {
                btn.addEventListener('click', async () => {
                    if (!confirm('Hapus SEMUA chat di percakapan ini (hanya untuk kamu)? Tindakan ini tidak bisa dibatalkan.')) return;

                    await fetch(`/konsultasi/${konsultasiId}/pesan`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Socket-ID': window.Echo.socketId(),
                        },
                    });

                    chatBox.innerHTML = '';
                });
            });
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (statusSelesai) return;

            const isiPesan = input.value.trim();
            const file = inputFile.files[0] || null;

            if (!isiPesan && !file) return;

            const balasKeIdSaatIni = replyTarget ? replyTarget.id : null;
            const balasKeSaatIni = replyTarget ? { isi_pesan: replyTarget.isi, pengirim_nama: replyTarget.nama } : null;

            input.value = '';
            inputFile.value = '';
            filePreview.classList.add('hidden');
            batalReply();

            // Optimistic UI: tampilkan pesan langsung sebelum server merespons
            const tempId = 'temp-' + Date.now();
            const tempFileUrl = file ? URL.createObjectURL(file) : null;
            const tempFileNama = file ? file.name : null;
            const tempFileTipe = file ? file.type : null;
            buatBubble(tempId, isiPesan, 'Baru saja', userId, namaSaya, balasKeSaatIni, tempFileUrl, tempFileNama, tempFileTipe);

            const formData = new FormData();
            if (isiPesan) formData.append('isi_pesan', isiPesan);
            if (balasKeIdSaatIni) formData.append('balas_ke_id', balasKeIdSaatIni);
            if (file) formData.append('file', file);

            try {
                const res = await fetch(`/konsultasi/${konsultasiId}/pesan`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Socket-ID': window.Echo.socketId(),
                    },
                    body: formData,
                });
                let data = null;
                try {
                    data = await res.json();
                } catch (e) {
                    data = null;
                }

                if (res.ok && data && data.success) {
                    // Ganti bubble sementara dengan data dari server
                    const tempEl = document.getElementById(`pesan-${tempId}`);
                    if (tempEl) tempEl.remove();
                    buatBubble(data.id, isiPesan, 'Baru saja', userId, namaSaya, data.balas_ke || balasKeSaatIni, data.file_url, data.file_nama, data.file_tipe);
                } else {
                    // Gagal kirim: buang bubble sementara, kembalikan isi pesan dan
                    // lampiran, lalu tampilkan alasan dari server (mis. file terlalu besar).
                    const tempEl = document.getElementById(`pesan-${tempId}`);
                    if (tempEl) tempEl.remove();

                    if (isiPesan && !input.value) {
                        input.value = isiPesan;
                    }

                    if (file && !inputFile.files.length) {
                        try {
                            const dt = new DataTransfer();
                            dt.items.add(file);
                            inputFile.files = dt.items;
                            inputFile.dispatchEvent(new Event('change'));
                        } catch (e) { /* abaikan */ }
                    }

                    const daftarError = data && data.errors ? Object.values(data.errors)[0] : null;
                    const pesanError = (data && (data.message || (daftarError && daftarError[0])))
                        || 'Pesan gagal dikirim. Silakan coba lagi.';
                    tampilkanErrorLampiran(pesanError);
                }
            } catch (err) {
                console.error('Gagal mengirim:', err);
                // Biarkan bubble sementara tetap ada
            }
        });

        if (window.Echo) {
            window.Echo.private(`konsultasi.${konsultasiId}`)
                .listen('.PesanDikirim', (e) => {
                    if (e.pengirim_id === userId) return;
                    buatBubble(e.id, e.isi_pesan, e.waktu, e.pengirim_id, e.pengirim_nama, e.balas_ke, e.file_url, e.file_nama, e.file_tipe);
                    tandaiDibacaKeServer();
                })
                .listen('.PesanDibaca', (e) => {
                    if (e.pembaca_id === userId) return;
                    tandaiBubbleTerbaca();
                });

            window.Echo.private(`user.${userId}`)
                .listen('.AktivitasKonsultasi', (e) => {
                    if (e && e.tipe === 'pesan' && Number(e.konsultasi_id) === Number(konsultasiId)) {
                        return;
                    }
                    window.location.reload();
                });
        }

        function gulirKeBawah(force) {
            if (!chatBox) return;
            const dekatBawah = (chatBox.scrollHeight - chatBox.scrollTop - chatBox.clientHeight) < 120;
            if (force || dekatBawah) chatBox.scrollTop = chatBox.scrollHeight;
        }

        gulirKeBawah(true);
        requestAnimationFrame(() => gulirKeBawah(true));
        setTimeout(() => gulirKeBawah(true), 120);
        setTimeout(() => gulirKeBawah(true), 450);
        window.addEventListener('load', () => gulirKeBawah(true));

        // Polling fallback: pesan baru terlihat tanpa refresh (Reverb mungkin tidak aktif)
        let lastId = 0;
        document.querySelectorAll('#chat-box [data-id]').forEach(el => {
            const v = parseInt(el.dataset.id, 10);
            if (!isNaN(v) && v > lastId) lastId = v;
        });

        const statusObrolan = document.getElementById('status-obrolan');
        function tampilkanStatusMengetik(sedangMengetik) {
            if (!statusObrolan) return;
            if (sedangMengetik) {
                statusObrolan.textContent = 'sedang mengetik...';
                statusObrolan.classList.remove('text-[#1E3A8A]', 'text-[#b45309]', 'text-[#64748b]');
                statusObrolan.classList.add('text-[#00a884]');
            } else {
                statusObrolan.textContent = statusObrolan.dataset.statusLabel || statusObrolan.textContent;
                statusObrolan.classList.remove('text-[#00a884]');
                statusObrolan.classList.add('{{ $statusColor }}');
            }
        }

        let terakhirKirimMengetik = 0;
        async function kirimStatusMengetik() {
            const sekarang = Date.now();
            if (sekarang - terakhirKirimMengetik < 2500) return;
            terakhirKirimMengetik = sekarang;
            try {
                await fetch(urlMengetik, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
            } catch (e) { /* silent */ }
        }

        if (input && !statusSelesai) {
            input.addEventListener('input', function () {
                if (this.value.trim() !== '') kirimStatusMengetik();
            });
        }

        async function pollPesan() {
            if (document.hidden) return;
            try {
                const res = await fetch(`/konsultasi/${konsultasiId}/pesan?after=${lastId}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.status && data.status !== '{{ $konsultasi->status }}') {
                    window.location.reload();
                    return;
                }
                tampilkanStatusMengetik(!!data.lawan_mengetik);
                if (Array.isArray(data.pesans)) {
                    let adaPesanMasuk = false;
                    data.pesans.forEach(p => {
                        if (document.getElementById(`pesan-${p.id}`)) {
                            if (p.id > lastId) lastId = p.id;
                            return;
                        }
                        buatBubble(p.id, p.isi_pesan, p.waktu, p.pengirim_id, p.pengirim_nama, p.balas_ke, p.file_url, p.file_nama, p.file_tipe, p.pengirim_id === userId ? p.dibaca : false);
                        if (p.pengirim_id !== userId) adaPesanMasuk = true;
                        if (p.id > lastId) lastId = p.id;
                    });
                    if (data.pesans.length) gulirKeBawah(false);
                    if (adaPesanMasuk) {
                        tampilkanStatusMengetik(false);
                        tandaiDibacaKeServer();
                    }
                }
                if (typeof data.dibaca_hingga === 'number') {
                    tandaiBubbleTerbaca(data.dibaca_hingga);
                }
            } catch (e) { /* silent */ }
        }

        setInterval(pollPesan, 4000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) pollPesan(); });
    });
</script>
@endpush
