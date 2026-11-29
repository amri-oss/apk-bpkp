@php
    $user = Auth::user();
    $role = $user->role;

    $menus = [
        'admin' => [
            ['label' => 'Dashboard',          'route' => 'admin.dashboard',              'active' => 'admin.dashboard'],
            ['label' => 'Kategori Konsultan', 'route' => 'admin.kategori.index',         'active' => 'admin.kategori.*'],
            ['label' => 'Topik Konsultasi',   'route' => 'admin.topik.index',            'active' => 'admin.topik.*'],
            ['label' => 'Kelola Konsultan',   'route' => 'admin.konsultan-profil.index', 'active' => 'admin.konsultan-profil.*'],
            ['label' => 'Akun Pengguna',      'route' => 'admin.users.index',            'active' => 'admin.users.*'],
            ['label' => 'Cetak Laporan',      'route' => 'admin.laporan.index',          'active' => 'admin.laporan.*'],
            ['label' => 'Pantau Percakapan',  'route' => 'admin.pemantauan.index',       'active' => 'admin.pemantauan.*'],
        ],
        'konsultan' => [
            ['label' => 'Dashboard', 'route' => 'konsultan.dashboard', 'active' => 'konsultan.dashboard'],
            ['label' => 'Obrolan',   'route' => 'konsultan.obrolan',   'active' => 'konsultan.obrolan', 'params' => ['daftar' => 1]],
        ],
        'audiens' => [
            ['label' => 'Dashboard',       'route' => 'audiens.dashboard',       'active' => 'audiens.dashboard'],
            ['label' => 'Pilih Konsultan', 'route' => 'audiens.pilih-konsultan', 'active' => 'audiens.pilih-konsultan'],
            ['label' => 'Konsultasi Saya', 'route' => 'audiens.konsultasi-saya', 'active' => 'audiens.konsultasi-saya', 'params' => ['daftar' => 1]],
        ],
    ];

    $menuItems = $menus[$role] ?? $menus['audiens'];

    $profilKonsultan = $role === 'konsultan' ? ($user->konsultanProfil ?? null) : null;
    $fotoNav = $profilKonsultan?->foto_profil
        ? asset('storage/' . $profilKonsultan->foto_profil)
        : ($user->foto_profil ? asset('storage/' . $user->foto_profil) : null);

    $roleLabel = match ($role) {
        'admin' => 'Admin',
        'konsultan' => 'Konsultan',
        'audiens' => 'Audiens',
        default => ucfirst((string) $role),
    };

    // Notifikasi chat masuk (hanya untuk peserta konsultasi)
    $totalBelumDibaca = 0;
    $ringkasanNotif = collect();

    // Notifikasi respon konsultasi: disetujui, ditolak, atau selesai.
    // Gabungan notifikasi respon dan pesan, diurutkan berdasarkan timestamp.
    $daftarNotifikasi = collect();
    $jumlahNotifBelumDibaca = 0;

    // Versi aktivitas dipakai polling ringan agar status/respon konsultasi
    // langsung tampil tanpa perlu refresh manual.
    $versiAktivitas = null;
    $versiPesan = null;

    // Hanya halaman daftar obrolan yang memantau pesan masuk.
    $pantauPesan = request()->routeIs('audiens.konsultasi-saya', 'konsultan.obrolan');

    if ($role !== 'admin') {
        $queryBelumDibaca = \App\Models\Pesan::belumDibacaOleh($user);
        $totalBelumDibaca = (clone $queryBelumDibaca)->count();

        if ($totalBelumDibaca > 0) {
            $ringkasan = (clone $queryBelumDibaca)
                ->selectRaw('pesans.konsultasi_id as konsultasi_id, COUNT(*) as jumlah, MAX(pesans.created_at) as terakhir')
                ->groupBy('pesans.konsultasi_id')
                ->orderByRaw('MAX(pesans.created_at) DESC')
                ->limit(5)
                ->get();

            $daftarKonsultasi = \App\Models\Konsultasi::with(['audiens', 'konsultan'])
                ->whereIn('id', $ringkasan->pluck('konsultasi_id'))
                ->get()
                ->keyBy('id');

            $ringkasanNotif = $ringkasan->map(function ($baris) use ($daftarKonsultasi, $role) {
                $konsultasi = $daftarKonsultasi->get($baris->konsultasi_id);

                if (!$konsultasi) {
                    return null;
                }

                $lawan = $role === 'konsultan' ? $konsultasi->audiens : $konsultasi->konsultan;

                return [
                    'jenis' => 'pesan',
                    'dibaca' => false,
                    'nama' => $lawan->name ?? 'Pengguna',
                    'inisial' => strtoupper(substr($lawan->name ?? '?', 0, 1)),
                    'label' => $konsultasi->label_konsultasi,
                    'jumlah' => (int) $baris->jumlah,
                    'waktu' => \Illuminate\Support\Carbon::parse($baris->terakhir),
                    'url' => $role === 'konsultan'
                        ? route('konsultan.obrolan', $konsultasi->id)
                        : route('audiens.konsultasi-saya', $konsultasi->id),
                ];
            })->filter()->values();
        }

        $semuaKonsultasi = \App\Models\Konsultasi::with(['audiens', 'konsultan'])
            ->withMax(['pesans' => function ($query) use ($user) {
                // Hanya pesan masuk yang dihitung untuk versi pesan.
                $query->where('pengirim_id', '!=', $user->id);
            }], 'id')
            ->where(function ($query) use ($user, $role) {
                if ($role === 'konsultan') {
                    $query->where('konsultan_id', $user->id)
                        ->where('disembunyikan_oleh_konsultan', false);
                } else {
                    $query->where('audiens_id', $user->id)
                        ->where('disembunyikan_oleh_audiens', false);
                }
            })
            ->get();

        $versiAktivitas = \App\Models\Konsultasi::versiAktivitasDari($semuaKonsultasi);
        $versiPesan = \App\Models\Konsultasi::versiPesanDari($semuaKonsultasi);

        // Penanda respon sudah dibaca (tabel konsultasi_respon_dibaca, bukan session)
        $petaResponDibaca = \App\Models\Konsultasi::petaResponDibaca($user->id);

        // Tampilkan respon terbaru (7 hari terakhir) agar tidak menumpuk
        // dengan konsultasi lama yang sudah selesai.
        $semuaRespon = $semuaKonsultasi
            ->filter(function ($konsultasi) use ($role) {
                if (!in_array($konsultasi->status, ['berlangsung', 'selesai'], true)) {
                    return false;
                }

                if (!$konsultasi->updated_at || $konsultasi->updated_at->lt(now()->subDays(7))) {
                    return false;
                }

                // Konsultan tidak perlu notifikasi atas persetujuan/penolakan
                // yang ia lakukan sendiri. Hanya penandaan selesai oleh audiens
                // yang relevan untuknya.
                if ($role === 'konsultan' && $konsultasi->jenisRespon() !== 'selesai') {
                    return false;
                }

                return true;
            })
            ->sortByDesc('updated_at')
            ->map(function ($konsultasi) use ($user, $role, $petaResponDibaca) {
                $jenis = $konsultasi->jenisRespon();

                $warna = match ($jenis) {
                    'disetujui' => 'biru',
                    'ditolak' => 'merah',
                    default => 'abu',
                };

                $keterangan = $role === 'konsultan'
                    ? match ($jenis) {
                        'disetujui' => 'Anda menyetujui permintaan ini',
                        'ditolak' => 'Anda menolak permintaan ini',
                        default => 'Audiens menandai konsultasi selesai',
                    }
                    : match ($jenis) {
                        'disetujui' => 'Permintaan Anda disetujui konsultan',
                        'ditolak' => 'Permintaan Anda ditolak konsultan',
                        default => 'Konsultasi telah diselesaikan',
                    };

                return [
                    'jenis' => 'respon',
                    'dibaca' => ($petaResponDibaca[$konsultasi->id] ?? null) === $konsultasi->kunciRespon(),
                    'judul' => $konsultasi->judulRespon(),
                    'label' => $konsultasi->label_konsultasi,
                    'warna' => $warna,
                    'keterangan' => $keterangan,
                    'alasan' => $jenis === 'ditolak' ? $konsultasi->alasan_tolak : null,
                    'waktu' => $konsultasi->updated_at,
                    'url' => $role === 'konsultan'
                        ? route('konsultan.obrolan', $konsultasi->id)
                        : route('audiens.konsultasi-saya', $konsultasi->id),
                ];
            })
            ->values();

        // Gabungkan respon konsultasi dan pesan belum dibaca, lalu urutkan
        // sesuai timestamp terbaru agar tampil sebagai satu daftar notifikasi.
        $daftarNotifikasi = $semuaRespon
            ->concat($ringkasanNotif)
            ->sortByDesc(fn ($notif) => $notif['waktu']->getTimestamp())
            ->take(10)
            ->values();

        $jumlahResponBelumDibaca = $semuaRespon
            ->where('dibaca', false)
            ->count();

        $jumlahNotifBelumDibaca = $totalBelumDibaca + $jumlahResponBelumDibaca;
    }
@endphp

<style>
    .nav-biru-item {
        display: block;
        padding: 15px 18px;
        color: #dce6f0;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: .015em;
        text-decoration: none;
        white-space: nowrap;
        border-bottom: 2px solid transparent;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .nav-biru-item:hover { background: rgba(255,255,255,.06); color: #ffffff; }
    .nav-biru-item.aktif { background: rgba(255,255,255,.07); color: #ffffff; border-bottom-color: var(--app-accent); }
</style>

<nav x-data="{ mobileOpen: false, notifOpen: false, profileOpen: false }"
     @click.outside="mobileOpen = false; notifOpen = false; profileOpen = false"
     @keydown.escape.window="mobileOpen = false; notifOpen = false; profileOpen = false"
     class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/95 backdrop-blur">

    {{-- Top bar --}}
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
        {{-- Logo --}}
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 no-underline">
            <img src="{{ asset('images/logo-bpkp.png') }}" alt="Logo BPKP" class="h-9 w-auto shrink-0 sm:h-10">
            <div class="min-w-0 hidden sm:block">
                <p class="truncate text-sm font-bold leading-tight text-slate-900">BPKP Perwakilan Sulawesi Selatan</p>
                <p class="text-[11px] font-medium tracking-wide text-slate-500">LONTARA</p>
            </div>
        </a>

        {{-- Right actions --}}
        <div class="flex items-center gap-2 sm:gap-3">
            {{-- Notifications --}}
            <div class="relative">
                <button type="button"
                        @click="notifOpen = !notifOpen; profileOpen = false"
                        class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-[#60A5FA]/50 hover:text-[#1E3A8A] focus:outline-none focus:ring-2 focus:ring-[#60A5FA]/30"
                        aria-haspopup="menu" :aria-expanded="notifOpen.toString()" aria-label="Notifikasi">
                    @if ($jumlahNotifBelumDibaca > 0)
                        <span class="absolute -right-1 -top-1 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white">
                            {{ $jumlahNotifBelumDibaca > 99 ? '99+' : $jumlahNotifBelumDibaca }}
                        </span>
                    @endif
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                    </svg>
                </button>

                <div x-cloak x-show="notifOpen"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] origin-top-right rounded-2xl border border-slate-200 bg-white shadow-xl ring-1 ring-black/5"
                     style="display:none" role="menu">
                    <div class="border-b border-slate-100 px-4 py-3">
                        <h6 class="text-sm font-semibold text-slate-900">Notifikasi</h6>
                    </div>
                    <div class="max-h-80 overflow-auto py-1">
                        @forelse ($daftarNotifikasi as $notif)
                            <a href="{{ $notif['url'] }}"
                               data-jenis="{{ $notif['jenis'] }}"
                               data-dibaca="{{ $notif['dibaca'] ? '1' : '0' }}"
                               class="flex items-start gap-3 px-4 py-2.5 transition {{ $notif['dibaca'] ? 'bg-white hover:bg-slate-50' : 'bg-slate-100 hover:bg-slate-200' }}">
                                @if ($notif['jenis'] === 'respon')
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full
                                        {{ $notif['warna'] === 'biru' ? 'bg-blue-50 text-[#1E3A8A]' : ($notif['warna'] === 'merah' ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-600') }}">
                                        @if ($notif['warna'] === 'merah')
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        @elseif ($notif['warna'] === 'biru')
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        @else
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-slate-900">{{ $notif['judul'] }}</p>
                                        <p class="mt-0.5 truncate text-[11px] font-semibold text-[#1E3A8A]">ID Konsul: {{ $notif['label'] }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ $notif['keterangan'] }}
                                            · {{ $notif['waktu']->isToday() ? $notif['waktu']->format('H:i') : $notif['waktu']->format('d/m') }}
                                        </p>
                                        @if ($notif['alasan'])
                                            <p class="mt-1 line-clamp-2 rounded-md bg-red-50 px-2 py-1 text-[11px] text-red-700">
                                                Alasan: {{ $notif['alasan'] }}
                                            </p>
                                        @endif
                                    </div>
                                @else
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#1E3A8A]/10 text-sm font-semibold text-[#1E3A8A]">
                                        {{ $notif['inisial'] }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $notif['nama'] }}</p>
                                        <p class="mt-0.5 truncate text-[11px] font-semibold text-[#1E3A8A]">ID Konsul: {{ $notif['label'] }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ $notif['jumlah'] }} pesan belum dibaca
                                            · {{ $notif['waktu']->isToday() ? $notif['waktu']->format('H:i') : $notif['waktu']->format('d/m') }}
                                        </p>
                                    </div>
                                    <span class="mt-1 inline-flex h-[18px] min-w-[18px] shrink-0 items-center justify-center rounded-full bg-[#1E3A8A] px-1 text-[10px] font-bold leading-none text-white">
                                        {{ $notif['jumlah'] > 99 ? '99+' : $notif['jumlah'] }}
                                    </span>
                                @endif
                            </a>
                        @empty
                            <div class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#1E3A8A]/10 text-[#1E3A8A]">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-900">Belum ada notifikasi baru</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Aktivitas terbaru akan muncul di sini.</p>
                                </div>
                            </div>
                        @endforelse
                    </div>
                    <div class="border-t border-slate-100 px-4 py-2.5 text-center">
                        @if ($daftarNotifikasi->isNotEmpty())
                            <a href="{{ $role === 'konsultan' ? route('konsultan.obrolan', ['daftar' => 1]) : route('audiens.konsultasi-saya', ['daftar' => 1]) }}"
                               class="text-xs font-semibold text-[#1E3A8A] hover:underline">Lihat semua obrolan</a>
                        @else
                            <span class="text-xs font-medium text-slate-400">Pusat notifikasi</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Profile dropdown --}}
            <div class="relative hidden sm:block">
                <button type="button"
                        @click="profileOpen = !profileOpen; notifOpen = false"
                        class="flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 shadow-sm transition hover:border-[#60A5FA]/50 focus:outline-none focus:ring-2 focus:ring-[#60A5FA]/30"
                        aria-haspopup="menu" :aria-expanded="profileOpen.toString()" aria-label="Menu profil">
                    <span class="relative h-9 w-9 shrink-0 overflow-hidden rounded-full bg-slate-200">
                        @if ($fotoNav)
                            <img src="{{ $fotoNav }}" alt="{{ $user->name }}" class="h-full w-full object-cover" onerror="this.remove()">
                        @endif
                        <span class="absolute inset-0 flex items-center justify-center text-sm font-semibold text-[#1E3A8A]">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    </span>
                    <span class="hidden max-w-[140px] truncate text-sm font-semibold text-slate-800 md:block">{{ $user->name }}</span>
                    <svg class="h-4 w-4 text-slate-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div x-cloak x-show="profileOpen"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-75"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 mt-2 w-64 origin-top-right rounded-2xl border border-slate-200 bg-white shadow-xl ring-1 ring-black/5"
                     style="display:none" role="menu">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-3">
                        <span class="relative h-10 w-10 shrink-0 overflow-hidden rounded-full bg-slate-200">
                            @if ($fotoNav)
                                <img src="{{ $fotoNav }}" alt="{{ $user->name }}" class="h-full w-full object-cover" onerror="this.remove()">
                            @endif
                            <span class="absolute inset-0 flex items-center justify-center text-sm font-semibold text-[#1E3A8A]">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $roleLabel }}</p>
                        </div>
                    </div>
                    <div class="py-1">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 hover:text-[#1E3A8A]">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                            Profile
                        </a>
                    </div>
                    <div class="border-t border-slate-100 p-2">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-100">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3.25h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21.25h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                                Log Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Mobile hamburger --}}
            <button type="button"
                    @click="mobileOpen = !mobileOpen; notifOpen = false; profileOpen = false"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-[#60A5FA]/50 hover:text-[#1E3A8A] sm:hidden"
                    aria-label="Menu">
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <path :class="{'hidden': mobileOpen, 'inline-flex': !mobileOpen}" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    <path :class="{'hidden': !mobileOpen, 'inline-flex': mobileOpen}" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Role menu bar (desktop) --}}
    <div class="hidden sm:block" style="background: var(--app-brand); box-shadow: 0 2px 6px rgba(15,23,42,0.12);">
        <div class="mx-auto flex max-w-7xl flex-wrap px-6 lg:px-8">
            @foreach ($menuItems as $item)
                <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                   class="nav-biru-item {{ request()->routeIs($item['active']) ? 'aktif' : '' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Mobile menu --}}
    <div x-cloak x-show="mobileOpen"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         class="absolute left-0 right-0 top-full border-t border-white/10 shadow-xl sm:hidden"
         style="display:none; background: var(--app-brand); max-height: calc(100dvh - 74px); overflow-y: auto;">
        @foreach ($menuItems as $item)
            <a href="{{ route($item['route'], $item['params'] ?? []) }}"
               class="nav-biru-item {{ request()->routeIs($item['active']) ? 'aktif' : '' }}">
                {{ $item['label'] }}
            </a>
        @endforeach

        <div style="border-top: 1px solid rgba(255,255,255,0.2); padding: 12px 0;">
            <div class="flex items-center gap-3 px-6 pb-3 text-white">
                <span class="relative h-10 w-10 shrink-0 overflow-hidden rounded-full bg-white/15">
                    @if ($fotoNav)
                        <img src="{{ $fotoNav }}" alt="{{ $user->name }}" class="h-full w-full object-cover" onerror="this.remove()">
                    @endif
                    <span class="absolute inset-0 flex items-center justify-center text-sm font-semibold text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                </span>
                <div class="min-w-0">
                    <div class="truncate text-sm font-bold">{{ $user->name }}</div>
                    <div class="truncate text-xs opacity-80">{{ $user->email }}</div>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="nav-biru-item">Profile</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-biru-item w-full text-left" style="background:none;border:0;cursor:pointer;">
                    Log Out
                </button>
            </form>
        </div>
    </div>
</nav>

@if ($role !== 'admin')
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const versiAwal = @json($versiAktivitas);
            const versiPesanAwal = @json($versiPesan);
            const pantauPesan = @json($pantauPesan);
            let versiTerakhir = versiAwal;
            let versiPesanTerakhir = versiPesanAwal;
            let sedangMemeriksa = false;

            // Polling ringan: bila status/alasan tolak konsultasi berubah,
            // halaman dimuat ulang otomatis sehingga notifikasi dan isi
            // obrolan (termasuk balasan otomatis konsultan) langsung tampil.
            // Di halaman daftar obrolan, pesan masuk juga memicu muat ulang
            // agar preview dan notifikasi baru muncul tanpa refresh manual.
            async function periksaAktivitas() {
                if (document.hidden || sedangMemeriksa) return;

                sedangMemeriksa = true;
                try {
                    const res = await fetch('{{ route('aktivitas-konsultasi.versi') }}', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!res.ok) return;

                    const data = await res.json();

                    if (Array.isArray(data.mengetik)) {
                        document.querySelectorAll('.wa-chat-item[data-konsultasi-id]').forEach(function (item) {
                            const id = parseInt(item.dataset.konsultasiId, 10);
                            const sedangMengetik = data.mengetik.includes(id);
                            const preview = item.querySelector('.wa-chat-preview-text');
                            const typing = item.querySelector('.wa-chat-typing');
                            if (preview && typing) {
                                preview.classList.toggle('hidden', sedangMengetik);
                                typing.classList.toggle('hidden', !sedangMengetik);
                            }
                        });
                    }

                    if (data && data.versi && data.versi !== versiTerakhir) {
                        versiTerakhir = data.versi;
                        window.location.reload();
                        return;
                    }

                    if (pantauPesan && data && data.versi_pesan && data.versi_pesan !== versiPesanTerakhir) {
                        versiPesanTerakhir = data.versi_pesan;

                        // Panel chat punya polling pesan sendiri. Saat percakapan
                        // terbuka, jangan muat ulang agar isi ketikan tidak hilang.
                        if (!document.getElementById('chat-box')) {
                            window.location.reload();
                        }
                    }
                } catch (e) {
                    /* silent: koneksi terputus sementara */
                } finally {
                    sedangMemeriksa = false;
                }
            }

            setInterval(periksaAktivitas, 5000);

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) periksaAktivitas();
            });
        });
    </script>
    @endpush
@endif
