<!DOCTYPE html>
<html lang="id" class="h-full bg-[#f8fafc]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | Bayeng Admin</title>

    {{-- Fonts: Plus Jakarta Sans (UI) & JetBrains Mono (Kode Pickup/Order) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    {{-- Icons --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" data-navigate-once></script>

    {{-- Chart.js for Dashboard & Laporan --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" data-navigate-once></script>

    {{-- CSS & JS via Vite (Tailwind v4 tunggal; CDN hanya sebagai fallback jika build/dev server belum tersedia) --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com" data-navigate-once></script>
        <script data-navigate-once>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
                            mono: ['JetBrains Mono', 'ui-monospace', 'monospace'],
                        },
                        colors: {
                            bayeng: {
                                50: '#eff6ff',
                                100: '#dbeafe',
                                200: '#bfdbfe',
                                500: '#3b82f6',
                                600: '#2563eb',
                                700: '#1d4ed8',
                                800: '#1e40af',
                                900: '#1e3a8a',
                            }
                        }
                    }
                }
            }
        </script>
    @endif
    
    <style>
        body { 
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; 
            background-color: #f8fafc; 
            -webkit-font-smoothing: antialiased;
        }
        [x-cloak] { display: none !important; }
        
        /* Modern Slim Scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Navigation active state */
        .sidebar-active {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: 600;
        }
        .sidebar-active i {
            color: #0f172a;
        }

        /* Hide horizontal scrollbar on compact filter pills */
        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* Clean hairline-divided dashboard grids (mobile & desktop) */
        .dash-grid-3 {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
        }
        .dash-grid-3 > * + * {
            border-top: 1px solid #f1f5f9;
        }
        @media (min-width: 768px) {
            .dash-grid-3 {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            .dash-grid-3 > * + * {
                border-top: none;
                border-left: 1px solid #f1f5f9;
            }
        }

        .dash-grid-4 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .dash-grid-4 > * {
            border-top: 1px solid #f1f5f9;
        }
        .dash-grid-4 > *:nth-child(-n+2) {
            border-top: none;
        }
        .dash-grid-4 > *:nth-child(even) {
            border-left: 1px solid #f1f5f9;
        }
        @media (min-width: 1024px) {
            .dash-grid-4 {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
            .dash-grid-4 > * {
                border-top: none;
                border-left: 1px solid #f1f5f9;
            }
            .dash-grid-4 > *:first-child {
                border-left: none;
            }
        }

        /* Chronological status timeline aligned across Pelanggan & Admin */
        .bh-log-row {
            display: flex;
            align-items: stretch;
            gap: 0.75rem;
        }
        .bh-log-time {
            width: 4.5rem;
            text-align: right;
            flex-shrink: 0;
            padding-top: 0.05rem;
        }
        .bh-log-rail {
            position: relative;
            width: 0.875rem;
            display: flex;
            justify-content: center;
            flex-shrink: 0;
        }
        .bh-log-rail::after {
            content: '';
            position: absolute;
            top: 0.85rem;
            bottom: -0.35rem;
            left: 50%;
            width: 1.5px;
            transform: translateX(-50%);
            background-color: #e2e8f0;
        }
        .bh-log-row:last-child .bh-log-rail::after {
            display: none;
        }
        .bh-log-dot {
            width: 0.5rem;
            height: 0.5rem;
            border-radius: 9999px;
            margin-top: 0.3rem;
            position: relative;
            z-index: 2;
            background-color: #cbd5e1;
        }
        .bh-log-dot-active {
            width: 0.5625rem;
            height: 0.5625rem;
            background-color: #2563eb;
            box-shadow: 0 0 0 3px #eff6ff;
        }
        .bh-log-dot-done {
            width: 0.5625rem;
            height: 0.5625rem;
            background-color: #10b981;
            box-shadow: 0 0 0 3px #ecfdf5;
        }
        .bh-log-dot-cancel {
            width: 0.5625rem;
            height: 0.5625rem;
            background-color: #e11d48;
            box-shadow: 0 0 0 3px #fff1f2;
        }
        .bh-log-content {
            flex: 1;
            min-width: 0;
            padding-bottom: 1rem;
        }
        .bh-log-row:last-child .bh-log-content {
            padding-bottom: 0;
        }
    </style>

    @livewireStyles
    @stack('styles')
</head>
<body class="min-h-full text-slate-700 antialiased bg-[#f8fafc]" x-data="{ mobileDrawer: false }">

    @php
        $authUser = Auth::guard('web')->user();
        $isOwner = $authUser ? $authUser->isOwner() : false;
        $isKaryawan = $authUser ? $authUser->isKaryawan() : false;
        $roleLabel = $isOwner ? 'Pemilik Toko' : 'Kasir Gerai';
        $roleBadgeBg = $isOwner ? 'bg-indigo-50 text-indigo-700 border-indigo-200/80' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
    @endphp

    <div class="min-h-screen bg-[#f8fafc]">
        
        {{-- ======================================================== --}}
        {{-- 1. DESKTOP SIDEBAR (Visible on lg: >= 1024px)             --}}
        {{-- ======================================================== --}}
        <aside class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-30 lg:flex lg:flex-col lg:w-64 bg-white border-r border-slate-200/90">
            
            {{-- Brand Section --}}
            <div class="h-14 px-4 flex items-center justify-between border-b border-slate-100">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center text-white shadow-2xs">
                        <i class="fa-solid fa-helmet-safety text-xs"></i>
                    </div>
                    <span class="text-sm font-extrabold tracking-tight text-slate-900 leading-none">
                        Bayeng Helm
                    </span>
                </a>
            </div>

            {{-- Navigation Links --}}
            <nav class="flex-1 px-3 py-4 space-y-6 overflow-y-auto">
                
                {{-- Group 1: Kasir / Karyawan Gerai --}}
                @if(!$isOwner)
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                        Meja Kasir
                    </p>

                    {{-- Beranda --}}
                    <a href="{{ route('admin.dashboard') }}" 
                       class="flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.dashboard') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5">
                            <i class="w-4 text-center fa-solid fa-chart-pie text-slate-400 group-hover:text-slate-600"></i>
                            <span>Beranda</span>
                        </div>
                    </a>

                    {{-- Pesanan --}}
                    <a href="{{ route('admin.pesanan.index') }}" 
                       class="flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.pesanan*') || request()->routeIs('admin.pickup*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5">
                            <i class="w-4 text-center fa-solid fa-receipt text-slate-400 group-hover:text-slate-600"></i>
                            <span>Pesanan</span>
                        </div>
                        @if(($nav_transaksi_count ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                                {{ $nav_transaksi_count }}
                            </span>
                        @endif
                    </a>

                    {{-- Riwayat --}}
                    <a href="{{ route('admin.karyawan.riwayat') }}" 
                       class="flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.karyawan.riwayat*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5">
                            <i class="w-4 text-center fa-solid fa-clock-rotate-left text-slate-400 group-hover:text-slate-600"></i>
                            <span>Riwayat</span>
                        </div>
                    </a>

                    {{-- Stok Barang --}}
                    <a href="{{ route('admin.stok.index') }}" 
                       class="flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.stok*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5">
                            <i class="w-4 text-center fa-solid fa-boxes-stacked text-slate-400 group-hover:text-slate-600"></i>
                            <span>Stok Barang</span>
                        </div>
                        @if(($nav_critical_stock_count ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700" title="{{ $nav_critical_stock_count }} varian menipis/habis">
                                {{ $nav_critical_stock_count }}
                            </span>
                        @endif
                    </a>

                    {{-- Chat Pembeli --}}
                    <a href="{{ route('admin.chat.index') }}" 
                       class="flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.chat*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5">
                            <i class="w-4 text-center fa-solid fa-comments text-slate-400 group-hover:text-slate-600"></i>
                            <span>Chat Pembeli</span>
                        </div>
                        @if(($nav_chat_unread_count ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500 text-white animate-pulse">
                                {{ $nav_chat_unread_count }}
                            </span>
                        @endif
                    </a>
                </div>
                @endif

                {{-- Group 2: Pemilik Toko (Owner) --}}
                @if($isOwner)
                {{-- Bagian 1: Utama --}}
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                        Utama
                    </p>

                    {{-- Beranda --}}
                    <a href="{{ route('admin.dashboard') }}" 
                       class="flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.dashboard') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5">
                            <i class="w-4 text-center fa-solid fa-chart-pie text-slate-400 group-hover:text-slate-600"></i>
                            <span>Beranda</span>
                        </div>
                    </a>

                    {{-- Transaksi --}}
                    <a href="{{ route('admin.owner.transaksi-karyawan.index') }}" 
                       class="flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.owner.transaksi-karyawan*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5">
                            <i class="w-4 text-center fa-solid fa-cash-register text-slate-400 group-hover:text-slate-600"></i>
                            <span>Transaksi</span>
                        </div>
                    </a>


                    {{-- Laporan Penjualan --}}
                    <a href="{{ route('admin.laporan.penjualan') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.owner.laporan*') || request()->routeIs('admin.laporan*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="w-4 text-center fa-solid fa-file-invoice-dollar text-slate-400 group-hover:text-slate-600"></i>
                        <span>Laporan Penjualan</span>
                    </a>
                </div>

                {{-- Bagian 2: Katalog --}}
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                        Katalog
                    </p>

                    {{-- Produk --}}
                    <a href="{{ route('admin.produk.index') }}" 
                       class="flex items-center justify-between px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.produk*') || request()->routeIs('admin.owner.barang-masuk*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5">
                            <i class="w-4 text-center fa-solid fa-helmet-safety text-slate-400 group-hover:text-slate-600"></i>
                            <span>Produk</span>
                        </div>
                        @if(($nav_critical_stock_count ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700" title="{{ $nav_critical_stock_count }} varian menipis/habis">
                                {{ $nav_critical_stock_count }}
                            </span>
                        @endif
                    </a>

                    {{-- Kategori & Merk --}}
                    <a href="{{ route('admin.atribut.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.atribut*') || request()->routeIs('admin.merk*') || request()->routeIs('admin.kategori*') || request()->routeIs('admin.warna*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="w-4 text-center fa-solid fa-tags text-slate-400 group-hover:text-slate-600"></i>
                        <span>Kategori &amp; Merk</span>
                    </a>
                </div>

                {{-- Bagian 3: Toko --}}
                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                        Toko
                    </p>

                    {{-- Karyawan --}}
                    <a href="{{ route('admin.user.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.owner.user*') || request()->routeIs('admin.user*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="w-4 text-center fa-solid fa-users-gear text-slate-400 group-hover:text-slate-600"></i>
                        <span>Karyawan</span>
                    </a>

                    {{-- Riwayat Aktivitas --}}
                    <a href="{{ route('admin.activity-log.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.owner.activity-log*') || request()->routeIs('admin.activity-log*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="w-4 text-center fa-solid fa-clock-rotate-left text-slate-400 group-hover:text-slate-600"></i>
                        <span>Riwayat Aktivitas</span>
                    </a>

                    {{-- Pengaturan --}}
                    <a href="{{ route('admin.pengaturan') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 text-xs rounded-xl transition-colors group {{ request()->routeIs('admin.owner.pengaturan*') || request()->routeIs('admin.pengaturan*') ? 'sidebar-active' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="w-4 text-center fa-solid fa-sliders text-slate-400 group-hover:text-slate-600"></i>
                        <span>Pengaturan</span>
                    </a>
                </div>
                @endif

            </nav>

        </aside>

        {{-- ======================================================== --}}
        {{-- 2. MAIN COLUMN (Topbar + Content + Mobile Bottom Nav)    --}}
        {{-- ======================================================== --}}
        <div class="lg:pl-64 flex flex-col min-h-screen">
            
            {{-- Topbar Header --}}
            <header class="sticky top-0 z-20 h-14 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between shrink-0">
                
                {{-- Left: Page Title + Real-time Clock --}}
                <div class="flex items-center gap-3">
                    <h1 class="text-sm font-bold text-slate-900 tracking-tight">@yield('page-title', 'Dashboard')</h1>
                    
                    {{-- Real-time Digital Clock --}}
                    <div x-data="{ 
                            time: '',
                            updateClock() {
                                const now = new Date();
                                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                                const day = days[now.getDay()];
                                const date = now.getDate();
                                const month = months[now.getMonth()];
                                const year = now.getFullYear();
                                const h = String(now.getHours()).padStart(2, '0');
                                const m = String(now.getMinutes()).padStart(2, '0');
                                this.time = `${day}, ${date} ${month} ${year}, ${h}:${m} WIB`;
                            }
                         }" 
                         x-init="updateClock(); setInterval(() => updateClock(), 1000)"
                         class="hidden sm:inline-flex items-center gap-1.5 text-xs text-slate-500 font-medium">
                        <i class="fa-regular fa-clock text-xs text-slate-400"></i>
                        <span x-text="time"></span>
                    </div>
                </div>

                {{-- Right: Notification + Profile + Logout --}}
                <div class="flex items-center gap-2">
                    {{-- Notification Bell Dropdown --}}
                    @php
                        $notifPickup = $nav_pickup_count ?? 0;
                        $notifPending = $nav_pending_count ?? 0;
                        $notifStock = $nav_critical_stock_count ?? 0;
                        $notifChat = $isOwner ? 0 : ($nav_chat_unread_count ?? 0);
                        $notifTotal = $notifPickup + $notifPending + ($notifStock > 0 ? 1 : 0) + ($notifChat > 0 ? 1 : 0);
                        $notifPickupUrl = $isOwner
                            ? route('admin.owner.transaksi-karyawan.index', ['status' => 'ready'])
                            : route('admin.pesanan.index', ['status' => 'ready']);
                        $notifPendingUrl = $isOwner
                            ? route('admin.owner.transaksi-karyawan.index', ['status' => 'pending'])
                            : route('admin.pesanan.index', ['status' => 'pending']);
                        $notifStockUrl = $isOwner
                            ? route('admin.produk.index', ['stok_filter' => 'kritis_habis'])
                            : route('admin.stok.index', ['stok_filter' => 'kritis_habis']);
                    @endphp
                    <div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
                        <button type="button" 
                                @click="notifOpen = !notifOpen" 
                                class="relative w-9 h-9 rounded-xl flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors cursor-pointer"
                                aria-label="Notifikasi">
                            <i class="fa-regular fa-bell text-base"></i>
                            @if($notifTotal > 0)
                                <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-rose-500 ring-2 ring-white"></span>
                            @endif
                        </button>

                        {{-- Dropdown Panel --}}
                        <div x-show="notifOpen" 
                             x-cloak 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-72 sm:w-80 bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden z-50">
                            <div class="px-3.5 py-2.5 border-b border-slate-100 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-slate-900">Notifikasi</span>
                                    @if($notifTotal > 0)
                                        <span class="px-1.5 py-0.2 rounded-md bg-rose-50 text-rose-700 text-[10px] font-bold border border-rose-200/80 font-mono">
                                            {{ $notifTotal }}
                                        </span>
                                    @endif
                                </div>
                                <button type="button" @click="notifOpen = false" class="text-slate-400 hover:text-slate-600 text-xs cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>

                            <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                                @if($notifPickup > 0)
                                    <a href="{{ $notifPickupUrl }}" @click="notifOpen = false" class="p-3 flex items-start gap-3 hover:bg-slate-50 transition-colors group">
                                        <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 text-xs mt-0.5">
                                            <i class="fa-solid fa-box-open"></i>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-semibold text-slate-800 group-hover:text-blue-600 transition-colors truncate">
                                                {{ $notifPickup }} Pesanan Siap Diambil
                                            </p>
                                            <p class="text-[11px] text-slate-400 mt-0.5">
                                                Menunggu diambil pelanggan di toko
                                            </p>
                                        </div>
                                    </a>
                                @endif

                                @if($notifPending > 0)
                                    <a href="{{ $notifPendingUrl }}" @click="notifOpen = false" class="p-3 flex items-start gap-3 hover:bg-slate-50 transition-colors group">
                                        <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 text-xs mt-0.5">
                                            <i class="fa-solid fa-file-invoice"></i>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-semibold text-slate-800 group-hover:text-blue-600 transition-colors truncate">
                                                {{ $notifPending }} Pembayaran Perlu Dicek
                                            </p>
                                            <p class="text-[11px] text-slate-400 mt-0.5">
                                                Menunggu verifikasi bukti transfer
                                            </p>
                                        </div>
                                    </a>
                                @endif

                                @if($notifStock > 0)
                                    <a href="{{ $notifStockUrl }}" @click="notifOpen = false" class="p-3 flex items-start gap-3 hover:bg-slate-50 transition-colors group">
                                        <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0 text-xs mt-0.5">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-semibold text-slate-800 group-hover:text-blue-600 transition-colors truncate">
                                                {{ $notifStock }} Varian Perlu Restok
                                            </p>
                                            <p class="text-[11px] text-slate-400 mt-0.5">
                                                Stok menipis atau sudah habis
                                            </p>
                                        </div>
                                    </a>
                                @endif

                                @if(!$isOwner && $notifChat > 0)
                                    <a href="{{ route('admin.chat.index') }}" @click="notifOpen = false" class="p-3 flex items-start gap-3 hover:bg-slate-50 transition-colors group">
                                        <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 text-xs mt-0.5">
                                            <i class="fa-solid fa-comments"></i>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-semibold text-slate-800 group-hover:text-blue-600 transition-colors truncate">
                                                {{ $notifChat }} Pesan Baru Pelanggan
                                            </p>
                                            <p class="text-[11px] text-slate-400 mt-0.5">
                                                Menunggu balasan kasir
                                            </p>
                                        </div>
                                    </a>
                                @endif

                                @if($notifTotal === 0)
                                    <div class="py-8 px-4 text-center">
                                        <i class="fa-regular fa-bell-slash text-slate-300 text-lg mb-1 block"></i>
                                        <p class="text-xs text-slate-500">Tidak ada notifikasi baru</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Subtle Vertical Divider --}}
                    <div class="h-5 w-px bg-slate-200 mx-1"></div>

                    {{-- User Profile Dropdown Menu --}}
                    @if($authUser)
                    <div class="relative" x-data="{ userMenu: false }" @click.outside="userMenu = false">
                        <button type="button" 
                                @click="userMenu = !userMenu"
                                class="flex items-center gap-2.5 py-1 px-1.5 sm:px-2 rounded-xl hover:bg-slate-100/80 transition-all cursor-pointer group"
                                :class="{ 'bg-slate-100': userMenu }"
                                aria-label="Menu Pengguna">
                            {{-- Monogram Avatar with Online Dot --}}
                            <div class="relative shrink-0">
                                <div class="w-8 h-8 rounded-full bg-slate-900 text-white font-bold text-xs flex items-center justify-center ring-2 ring-slate-100 shadow-2xs">
                                    {{ strtoupper(substr($authUser->nama_lengkap, 0, 1)) }}
                                </div>
                                <span class="absolute bottom-0 right-0 w-2 h-2 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                            </div>
                            <div class="hidden sm:block text-left leading-tight">
                                <span class="text-xs font-semibold text-slate-800 group-hover:text-blue-600 transition-colors block truncate max-w-[140px]">
                                    {{ $authUser->nama_lengkap }}
                                </span>
                            </div>
                            <span class="hidden sm:inline-flex items-center ml-0.5 text-[9px] text-slate-400 group-hover:text-slate-600 transition-transform duration-200"
                                  :class="{ 'rotate-180': userMenu }">
                                <i class="fa-solid fa-chevron-down"></i>
                            </span>
                        </button>

                        {{-- Dropdown Panel --}}
                        <div x-show="userMenu" 
                             x-cloak 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-56 bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden z-50 py-1 divide-y divide-slate-100">
                            
                            {{-- User Summary Header --}}
                            <div class="px-3.5 py-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-slate-900 truncate">
                                        {{ $authUser->nama_lengkap }}
                                    </p>
                                    <span class="text-[9px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200/80 shrink-0">
                                        Online
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $roleLabel }}
                                </p>
                            </div>

                            {{-- Menu Links --}}
                            <div class="p-1">
                                <a href="{{ route('admin.profil') }}" 
                                   @click="userMenu = false"
                                   class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs font-medium text-slate-700 hover:text-slate-900 hover:bg-slate-50 transition-colors group">
                                    <i class="fa-regular fa-id-badge text-slate-400 group-hover:text-slate-600 text-xs w-4 text-center"></i>
                                    <span>Ubah Profil</span>
                                </a>
                                <a href="{{ route('home') }}" 
                                   target="_blank"
                                   @click="userMenu = false"
                                   class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs font-medium text-slate-700 hover:text-slate-900 hover:bg-slate-50 transition-colors group">
                                    <i class="fa-solid fa-arrow-up-right-from-square text-slate-400 group-hover:text-slate-600 text-xs w-4 text-center"></i>
                                    <span>Lihat Etalase Toko</span>
                                </a>
                            </div>

                            {{-- Logout --}}
                            <div class="p-1">
                                <form action="{{ route('admin.logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" 
                                            class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50/80 transition-colors text-left cursor-pointer group">
                                        <i class="fa-solid fa-arrow-right-from-bracket text-rose-500 text-xs w-4 text-center group-hover:translate-x-0.5 transition-transform"></i>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

            </header>

            {{-- Main Scrollable Content --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-6 pb-28 lg:pb-8">
                <div class="w-full max-w-7xl mx-auto">
                    @yield('content')
                </div>
            </main>

        </div>

    </div>

    {{-- ======================================================== --}}
    {{-- 3. MOBILE FLOATING NAVIGATION DOCK (lg:hidden, iPhone UI) --}}
    {{-- ======================================================== --}}
    @php
        if (!$isOwner) {
            $isHomeActive    = request()->routeIs('admin.dashboard');
            $isPesananActive = request()->routeIs('admin.pesanan*') || request()->routeIs('admin.pickup*');
            $isStokActive    = request()->routeIs('admin.stok*');
            $isChatActive    = request()->routeIs('admin.chat*');
            $isRiwayatActive = request()->routeIs('admin.karyawan.riwayat*');
            $activeNavIdx    = $isHomeActive ? 0 : ($isPesananActive ? 1 : ($isStokActive ? 2 : ($isChatActive ? 3 : ($isRiwayatActive ? 4 : 0))));
        } else {
            $isOwnerHomeActive      = request()->routeIs('admin.dashboard');
            $isOwnerTransaksiActive = request()->routeIs('admin.owner.transaksi-karyawan*');
            $isOwnerProdukActive    = request()->routeIs('admin.produk*') || request()->routeIs('admin.owner.barang-masuk*');
            $isOwnerLaporanActive   = request()->routeIs('admin.owner.laporan*') || request()->routeIs('admin.laporan*');
            $isOwnerExtraActive     = request()->routeIs('admin.atribut*') || request()->routeIs('admin.merk*') || request()->routeIs('admin.kategori*') || request()->routeIs('admin.warna*')
                || request()->routeIs('admin.owner.user*') || request()->routeIs('admin.user*')
                || request()->routeIs('admin.owner.activity-log*') || request()->routeIs('admin.activity-log*')
                || request()->routeIs('admin.owner.pengaturan*') || request()->routeIs('admin.pengaturan*');
            $activeNavIdx = $isOwnerHomeActive ? 0 : ($isOwnerTransaksiActive ? 1 : ($isOwnerProdukActive ? 2 : ($isOwnerLaporanActive ? 3 : ($isOwnerExtraActive ? 4 : 0))));
        }
    @endphp
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-40 px-2.5 sm:px-5 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-2 pointer-events-none">
        <nav aria-label="Navigasi Mobile"
             x-data="{
                 target: {{ $activeNavIdx }},
                 idx: (() => {
                     try {
                         const saved = sessionStorage.getItem('__adminNavFrom');
                         if (saved !== null && !Number.isNaN(Number(saved))) return Number(saved);
                     } catch (e) {}
                     return {{ $activeNavIdx }};
                 })(),
                 animated: false,
                 init() {
                     let from = null;
                     try {
                         const saved = sessionStorage.getItem('__adminNavFrom');
                         if (saved !== null) {
                             from = Number(saved);
                             sessionStorage.removeItem('__adminNavFrom');
                         }
                     } catch (e) {}
                     if (from !== null && !Number.isNaN(from) && from !== this.target) {
                         requestAnimationFrame(() => {
                             requestAnimationFrame(() => {
                                 this.animated = true;
                                 this.idx = this.target;
                             });
                         });
                     } else {
                         requestAnimationFrame(() => { this.animated = true; });
                     }
                 },
                 saveOrigin() {
                     try { sessionStorage.setItem('__adminNavFrom', String(this.target)); } catch (e) {}
                 }
             }"
             style="background-color: rgba(255, 255, 255, 0.78); -webkit-backdrop-filter: blur(32px) saturate(190%); backdrop-filter: blur(32px) saturate(190%); border: 1px solid rgba(15, 23, 42, 0.08); box-shadow: 0 10px 30px rgba(15, 23, 42, 0.10), inset 0 1px 0 rgba(255, 255, 255, 0.92);"
             class="pointer-events-auto w-full max-w-xl mx-auto rounded-full p-1">
            <div class="relative grid grid-cols-5 items-center">
                {{-- Indikator Kapsul Geser Halus ala iPhone --}}
                <span aria-hidden="true"
                      class="pointer-events-none absolute inset-y-0 left-0 w-1/5 rounded-full"
                      :style="`transform: translateX(${idx * 100}%); transition: ${animated ? 'transform 340ms cubic-bezier(0.22, 1, 0.36, 1)' : 'none'}; background-color: rgba(24, 24, 27, 0.085); box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.75);`"></span>

                @if(!$isOwner)
                    <a href="{{ route('admin.dashboard') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isHomeActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <i class="fa-solid fa-house text-[14px] transition-transform duration-200 {{ $isHomeActive ? 'scale-105' : '' }}"></i>
                        <span>Beranda</span>
                    </a>

                    <a href="{{ route('admin.pesanan.index') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isPesananActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <div class="relative">
                            <i class="fa-solid fa-receipt text-[14px] transition-transform duration-200 {{ $isPesananActive ? 'scale-105' : '' }}"></i>
                            @if(($nav_transaksi_count ?? 0) > 0)
                                <span class="absolute -top-1.5 -right-2.5 min-w-[15px] h-[15px] px-1 rounded-full text-[9px] font-bold bg-amber-500 text-white flex items-center justify-center leading-none ring-2 ring-white/90">
                                    {{ $nav_transaksi_count }}
                                </span>
                            @endif
                        </div>
                        <span>Pesanan</span>
                    </a>

                    <a href="{{ route('admin.stok.index') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isStokActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <div class="relative">
                            <i class="fa-solid fa-boxes-stacked text-[14px] transition-transform duration-200 {{ $isStokActive ? 'scale-105' : '' }}"></i>
                            @if(($nav_critical_stock_count ?? 0) > 0)
                                <span class="absolute -top-1.5 -right-2.5 min-w-[15px] h-[15px] px-1 rounded-full text-[9px] font-bold bg-rose-500 text-white flex items-center justify-center leading-none ring-2 ring-white/90">
                                    {{ $nav_critical_stock_count }}
                                </span>
                            @endif
                        </div>
                        <span>Stok</span>
                    </a>

                    <a href="{{ route('admin.chat.index') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isChatActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <div class="relative">
                            <i class="fa-solid fa-comments text-[14px] transition-transform duration-200 {{ $isChatActive ? 'scale-105' : '' }}"></i>
                            @if(($nav_chat_unread_count ?? 0) > 0)
                                <span class="absolute -top-1.5 -right-2.5 min-w-[15px] h-[15px] px-1 rounded-full text-[9px] font-bold bg-rose-500 text-white flex items-center justify-center leading-none ring-2 ring-white/90">
                                    {{ $nav_chat_unread_count }}
                                </span>
                            @endif
                        </div>
                        <span>Chat</span>
                    </a>

                    <a href="{{ route('admin.karyawan.riwayat') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isRiwayatActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <i class="fa-solid fa-clock-rotate-left text-[14px] transition-transform duration-200 {{ $isRiwayatActive ? 'scale-105' : '' }}"></i>
                        <span>Riwayat</span>
                    </a>
                @else
                    <a href="{{ route('admin.dashboard') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isOwnerHomeActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <i class="fa-solid fa-chart-pie text-[14px] transition-transform duration-200 {{ $isOwnerHomeActive ? 'scale-105' : '' }}"></i>
                        <span>Beranda</span>
                    </a>

                    <a href="{{ route('admin.owner.transaksi-karyawan.index') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isOwnerTransaksiActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <i class="fa-solid fa-cash-register text-[14px] transition-transform duration-200 {{ $isOwnerTransaksiActive ? 'scale-105' : '' }}"></i>
                        <span>Transaksi</span>
                    </a>

                    <a href="{{ route('admin.produk.index') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isOwnerProdukActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <div class="relative">
                            <i class="fa-solid fa-helmet-safety text-[14px] transition-transform duration-200 {{ $isOwnerProdukActive ? 'scale-105' : '' }}"></i>
                            @if(($nav_critical_stock_count ?? 0) > 0)
                                <span class="absolute -top-1.5 -right-2.5 min-w-[15px] h-[15px] px-1 rounded-full text-[9px] font-bold bg-rose-500 text-white flex items-center justify-center leading-none ring-2 ring-white/90">
                                    {{ $nav_critical_stock_count }}
                                </span>
                            @endif
                        </div>
                        <span>Produk</span>
                    </a>

                    <a href="{{ route('admin.laporan.penjualan') }}"
                       @click="saveOrigin()"
                       class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isOwnerLaporanActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <i class="fa-solid fa-file-invoice-dollar text-[14px] transition-transform duration-200 {{ $isOwnerLaporanActive ? 'scale-105' : '' }}"></i>
                        <span>Laporan</span>
                    </a>

                    <button type="button"
                            @click="mobileDrawer = true"
                            class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 cursor-pointer {{ $isOwnerExtraActive ? 'text-zinc-900 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                        <i class="fa-solid fa-ellipsis text-[14px] transition-transform duration-200 {{ $isOwnerExtraActive ? 'scale-105' : '' }}"></i>
                        <span>Lainnya</span>
                    </button>
                @endif
            </div>
        </nav>
    </div>

    {{-- ======================================================== --}}
    {{-- 4. MOBILE FLOATING SHEET MENU LAINNYA (Khusus Owner)     --}}
    {{-- ======================================================== --}}
    @if($isOwner)
    <div x-show="mobileDrawer"
         x-cloak
         class="fixed inset-0 z-50 lg:hidden flex items-end justify-center bg-slate-900/30 backdrop-blur-xs px-2.5 pb-[max(0.65rem,env(safe-area-inset-bottom))]"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="mobileDrawer = false">

        <div style="background-color: rgba(255, 255, 255, 0.90); -webkit-backdrop-filter: blur(32px) saturate(190%); backdrop-filter: blur(32px) saturate(190%); border: 1px solid rgba(15, 23, 42, 0.08); box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);"
             class="w-full max-w-xl rounded-[28px] overflow-hidden"
             @click.outside="mobileDrawer = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 scale-95">

            <div class="pt-2.5 pb-1 flex justify-center">
                <span class="w-9 h-1 rounded-full bg-slate-300/80"></span>
            </div>

            <div class="px-4 py-2 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-900 tracking-tight">Menu Lainnya</span>
                <button type="button" @click="mobileDrawer = false" class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer transition-colors">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="p-2 space-y-1 text-xs">
                <a href="{{ route('admin.atribut.index') }}" @click="mobileDrawer = false" class="px-3.5 py-2.5 rounded-2xl flex items-center gap-3 transition-colors {{ request()->routeIs('admin.atribut*') || request()->routeIs('admin.merk*') || request()->routeIs('admin.kategori*') || request()->routeIs('admin.warna*') ? 'bg-zinc-900/10 text-zinc-900 font-semibold' : 'text-slate-700 font-medium hover:bg-slate-100/80' }}">
                    <i class="fa-solid fa-tags w-4 text-center text-xs {{ request()->routeIs('admin.atribut*') || request()->routeIs('admin.merk*') || request()->routeIs('admin.kategori*') || request()->routeIs('admin.warna*') ? 'text-zinc-900' : 'text-slate-400' }}"></i>
                    <span>Kategori &amp; Merk</span>
                </a>
                <a href="{{ route('admin.user.index') }}" @click="mobileDrawer = false" class="px-3.5 py-2.5 rounded-2xl flex items-center gap-3 transition-colors {{ request()->routeIs('admin.owner.user*') || request()->routeIs('admin.user*') ? 'bg-zinc-900/10 text-zinc-900 font-semibold' : 'text-slate-700 font-medium hover:bg-slate-100/80' }}">
                    <i class="fa-solid fa-users-gear w-4 text-center text-xs {{ request()->routeIs('admin.owner.user*') || request()->routeIs('admin.user*') ? 'text-zinc-900' : 'text-slate-400' }}"></i>
                    <span>Karyawan</span>
                </a>
                <a href="{{ route('admin.activity-log.index') }}" @click="mobileDrawer = false" class="px-3.5 py-2.5 rounded-2xl flex items-center gap-3 transition-colors {{ request()->routeIs('admin.owner.activity-log*') || request()->routeIs('admin.activity-log*') ? 'bg-zinc-900/10 text-zinc-900 font-semibold' : 'text-slate-700 font-medium hover:bg-slate-100/80' }}">
                    <i class="fa-solid fa-clock-rotate-left w-4 text-center text-xs {{ request()->routeIs('admin.owner.activity-log*') || request()->routeIs('admin.activity-log*') ? 'text-zinc-900' : 'text-slate-400' }}"></i>
                    <span>Riwayat Aktivitas</span>
                </a>
                <a href="{{ route('admin.pengaturan') }}" @click="mobileDrawer = false" class="px-3.5 py-2.5 rounded-2xl flex items-center gap-3 transition-colors {{ request()->routeIs('admin.owner.pengaturan*') || request()->routeIs('admin.pengaturan*') ? 'bg-zinc-900/10 text-zinc-900 font-semibold' : 'text-slate-700 font-medium hover:bg-slate-100/80' }}">
                    <i class="w-4 fa-solid fa-sliders text-center text-xs {{ request()->routeIs('admin.owner.pengaturan*') || request()->routeIs('admin.pengaturan*') ? 'text-zinc-900' : 'text-slate-400' }}"></i>
                    <span>Pengaturan</span>
                </a>
            </div>
        </div>
    </div>
    @endif

    {{-- Global Floating Notification (Apple Frosted Glass Pill) --}}
    @if(session('success'))
        <div x-data="{ show: true }"
             x-show="show"
             x-init="setTimeout(() => show = false, 3800)"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
             style="z-index: 9999;"
             class="fixed top-16 inset-x-0 lg:left-64 flex justify-center px-4 pointer-events-none">
            <div style="background-color: rgba(255, 255, 255, 0.78); -webkit-backdrop-filter: blur(28px) saturate(180%); backdrop-filter: blur(28px) saturate(180%); border: 1px solid rgba(15, 23, 42, 0.10); box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.9);"
                 class="pointer-events-auto rounded-full px-4 py-1.5 max-w-[92vw] sm:max-w-md">
                <p class="text-xs font-semibold tracking-tight text-slate-900 truncate">
                    {{ session('success') }}
                </p>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div x-data="{ show: true }"
             x-show="show"
             x-init="setTimeout(() => show = false, 4200)"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
             style="z-index: 9999;"
             class="fixed top-16 inset-x-0 lg:left-64 flex justify-center px-4 pointer-events-none">
            <div style="background-color: rgba(255, 255, 255, 0.78); -webkit-backdrop-filter: blur(28px) saturate(180%); backdrop-filter: blur(28px) saturate(180%); border: 1px solid rgba(225, 29, 72, 0.20); box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.9);"
                 class="pointer-events-auto rounded-full px-4 py-1.5 max-w-[92vw] sm:max-w-md">
                <p class="text-xs font-semibold tracking-tight text-rose-700 truncate">
                    {{ session('error') }}
                </p>
            </div>
        </div>
    @endif

    @livewireScripts
    @stack('scripts')
</body>
</html>
