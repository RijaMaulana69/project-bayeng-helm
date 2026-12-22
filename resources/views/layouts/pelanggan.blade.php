<!DOCTYPE html>
<html lang="id" class="h-full scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bayeng Putra Helm') | Toko Helm Terpercaya Kuningan</title>

    {{-- Fonts: Plus Jakarta Sans (UI) & JetBrains Mono (Kode Pickup/Order) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Font Awesome 6 --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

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

    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" data-navigate-once></script>

    <style>
        body { 
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; 
            background-color: #f8fafc;
            -webkit-font-smoothing: antialiased;
        }
        [x-cloak] { display: none !important; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Professional Nav Underline */
        .nav-link { position: relative; padding-bottom: 4px; }
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: #2563eb;
            transition: width 0.2s ease;
        }
        .nav-link.active::after { width: 100%; }

        /* Glassmorphism Refined */
        .glass-nav {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        }

        /* Storefront E-Commerce Layout & Mobile Safe-Area Helpers */
        .bh-body-safe {
            padding-bottom: calc(5.25rem + env(safe-area-inset-bottom));
        }
        @media (min-width: 768px) {
            .bh-body-safe { padding-bottom: 0; }
        }
        .bh-sticky-bottom {
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
        }
        .bh-min-h-0 { min-height: 0; }
        .bh-backdrop {
            background-color: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
        }
        .bh-sheet-panel {
            max-height: 85dvh;
        }
        .bh-chat-launcher-dock {
            bottom: calc(5.25rem + env(safe-area-inset-bottom));
        }
        @media (min-width: 768px) {
            .bh-chat-launcher-dock { bottom: 1.5rem; }
        }
        .bh-chat-launcher-bar {
            bottom: calc(4.75rem + env(safe-area-inset-bottom));
        }
        @media (min-width: 1024px) {
            .bh-chat-launcher-bar { bottom: 1.5rem; }
        }
        .bh-chat-launcher-btn {
            width: 3rem;
            height: 3rem;
            padding: 0;
            justify-content: center;
            border-radius: 1rem;
        }
        @media (min-width: 640px) {
            .bh-chat-launcher-btn {
                width: auto;
                height: auto;
                padding: 0.45rem 0.875rem 0.45rem 0.5rem;
                border-radius: 9999px;
            }
        }
        .bh-chat-badge {
            position: absolute;
            top: -0.35rem;
            right: -0.35rem;
            box-shadow: 0 0 0 2px #ffffff;
        }
        @media (min-width: 640px) {
            .bh-chat-badge {
                position: static;
                box-shadow: none;
            }
        }
        .bh-chat-overlay {
            position: fixed;
            inset: 0;
            z-index: 75;
            display: flex;
            align-items: flex-end;
        }
        @media (min-width: 640px) {
            .bh-chat-overlay {
                inset: auto;
                bottom: 1.25rem;
                right: 1.5rem;
                display: block;
            }
        }
        .bh-chat-window {
            position: relative;
            width: 100%;
            height: 88dvh;
            max-height: calc(100dvh - 0.75rem);
            border-top-left-radius: 1.25rem;
            border-top-right-radius: 1.25rem;
            box-shadow: 0 24px 60px -12px rgba(15, 23, 42, 0.28);
        }
        @media (min-width: 640px) {
            .bh-chat-window {
                width: 392px;
                height: 552px;
                max-height: calc(100vh - 2.25rem);
                border-radius: 1rem;
                border: 1px solid rgba(226, 232, 240, 0.95);
            }
        }
        .bh-chat-input-wrap {
            display: flex;
            align-items: flex-end;
            gap: 0.5rem;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            padding: 0.375rem 0.5rem;
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .bh-chat-input-wrap:focus-within {
            background-color: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .bh-hero-slide {
            min-height: 220px;
        }
        @media (min-width: 640px) {
            .bh-hero-slide { min-height: 260px; }
        }
        .bh-hero-grad-1 {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.92) 0%, rgba(15, 23, 42, 0.72) 55%, rgba(15, 23, 42, 0.35) 100%);
        }
        .bh-hero-grad-2 {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 55%, #0f172a 100%);
        }
        .bh-hero-grad-3 {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 55%, #172554 100%);
        }
        .bh-cat-list {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: minmax(136px, 1fr);
            gap: 0.625rem;
            overflow-x: auto;
        }
        @media (min-width: 768px) {
            .bh-cat-list {
                grid-auto-columns: minmax(0, 1fr);
                gap: 0.75rem;
                overflow-x: visible;
            }
        }
        .bh-search-box {
            display: flex;
            align-items: center;
            width: 100%;
            border-radius: 0.75rem;
            background-color: rgba(241, 245, 249, 0.9);
            border: 1px solid rgba(226, 232, 240, 0.9);
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .bh-search-box:focus-within {
            background-color: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .bh-sidebar {
            position: sticky;
            top: 5.75rem;
            max-height: calc(100vh - 7rem);
            overflow-y: auto;
        }
        .bh-quick-cart-btn {
            width: 1.625rem;
            height: 1.625rem;
            font-size: 0.625rem;
            opacity: 1;
            transition: opacity 0.15s ease, background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }
        @media (min-width: 640px) {
            .bh-quick-cart-btn {
                width: 2rem;
                height: 2rem;
                font-size: 0.75rem;
                opacity: 0;
            }
            .group:hover .bh-quick-cart-btn,
            .bh-quick-cart-btn:focus { opacity: 1; }
        }
        .bh-helm-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
        }
        @media (min-width: 350px) {
            .bh-helm-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 0.5rem;
            }
        }
        @media (min-width: 640px) {
            .bh-helm-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 0.75rem;
            }
        }
        @media (min-width: 768px) {
            .bh-helm-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .bh-helm-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }
        @media (min-width: 1280px) {
            .bh-helm-grid-wide {
                grid-template-columns: repeat(6, minmax(0, 1fr));
            }
        }
        .bh-card {
            transition: border-color 0.15s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }
        .bh-card:hover {
            box-shadow: 0 8px 20px -4px rgba(15, 23, 42, 0.1);
        }
        .bh-card-media {
            aspect-ratio: 5 / 4;
        }
        @media (min-width: 640px) {
            .bh-card-media {
                aspect-ratio: 1 / 1;
            }
        }
        .bh-card-badge {
            top: 0.375rem;
            left: 0.375rem;
            padding: 0.125rem 0.375rem;
            font-size: 0.5625rem;
            line-height: 1.2;
        }
        @media (min-width: 640px) {
            .bh-card-badge {
                top: 0.5rem;
                left: 0.5rem;
                padding: 0.125rem 0.5rem;
                font-size: 0.625rem;
            }
        }
        .bh-card-body {
            padding: 0.45rem 0.5rem 0.55rem;
            gap: 0.25rem;
        }
        @media (min-width: 640px) {
            .bh-card-body {
                padding: 0.75rem;
                gap: 0.5rem;
            }
        }
        .bh-card-stack {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
            min-width: 0;
        }
        @media (min-width: 640px) {
            .bh-card-stack {
                gap: 0.25rem;
            }
        }
        .bh-card-meta {
            font-size: 0.5625rem;
            line-height: 1.2;
        }
        @media (min-width: 640px) {
            .bh-card-meta {
                font-size: 0.625rem;
            }
        }
        .bh-card-title {
            font-size: 0.6875rem;
            line-height: 1.3;
        }
        @media (min-width: 640px) {
            .bh-card-title {
                font-size: 0.75rem;
                line-height: 1.375;
            }
        }
        .bh-card-dot {
            width: 0.5rem;
            height: 0.5rem;
        }
        @media (min-width: 640px) {
            .bh-card-dot {
                width: 0.625rem;
                height: 0.625rem;
            }
        }
        .bh-card-foot {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
            padding-top: 0.125rem;
        }
        @media (min-width: 640px) {
            .bh-card-foot {
                flex-direction: row;
                align-items: baseline;
                justify-content: space-between;
                gap: 0.375rem;
            }
        }
        .bh-card-price {
            font-size: 0.75rem;
            line-height: 1.2;
        }
        @media (min-width: 640px) {
            .bh-card-price {
                font-size: 0.875rem;
                line-height: 1.25;
            }
        }
        .bh-pdp-photo {
            width: 100%;
            height: 14rem;
        }
        .bh-pdp-photo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        @media (min-width: 640px) {
            .bh-pdp-photo {
                height: 17.5rem;
            }
        }
        @media (min-width: 1024px) {
            .bh-pdp-photo {
                height: auto;
                aspect-ratio: 1 / 1;
            }
            .bh-pdp-photo img {
                object-fit: cover;
            }
        }
        .bh-pdp-wrap {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
        }
        @media (min-width: 1024px) {
            .bh-pdp-wrap {
                grid-template-columns: 4fr 8fr;
                gap: 1.5rem;
                align-items: start;
            }
        }
        .bh-pdp-inner {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.25rem;
        }
        @media (min-width: 1024px) {
            .bh-pdp-inner {
                grid-template-columns: 5fr 3.5fr;
                gap: 1.5rem;
                align-items: start;
            }
        }
        .bh-pdp-sticky {
            position: static;
        }
        @media (min-width: 1024px) {
            .bh-pdp-sticky {
                position: sticky;
                top: 5.5rem;
            }
        }
        .bh-order-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
        }
        @media (min-width: 1024px) {
            .bh-order-grid {
                grid-template-columns: 7fr 4.5fr;
                gap: 1.5rem;
                align-items: start;
            }
        }
        .bh-step-node {
            width: 1.5rem;
            height: 1.5rem;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.625rem;
            position: relative;
            z-index: 2;
        }
        .bh-step-node-done {
            background-color: #10b981;
            color: #ffffff;
        }
        .bh-step-node-active {
            background-color: #2563eb;
            color: #ffffff;
            box-shadow: 0 0 0 4px #eff6ff;
        }
        .bh-step-node-todo {
            background-color: #ffffff;
            color: #94a3b8;
            border: 1.5px solid #cbd5e1;
        }
        .bh-step-line {
            position: absolute;
            top: calc(0.75rem - 1px);
            left: calc(50% + 0.75rem);
            right: calc(-50% + 0.75rem);
            height: 2px;
            z-index: 1;
        }
        .bh-log-row {
            display: flex;
            align-items: stretch;
            gap: 0.75rem;
        }
        .bh-log-content {
            flex: 1;
            min-width: 0;
            padding-bottom: 0.875rem;
        }
        .bh-log-row:last-child .bh-log-content {
            padding-bottom: 0;
        }
        .bh-log-time {
            width: 3.5rem;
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
        .bh-notif-panel {
            position: absolute;
            top: calc(100% + 0.625rem);
            right: -2.75rem;
            width: min(21.5rem, calc(100vw - 1.5rem));
            max-height: min(26rem, calc(100dvh - 5.5rem));
            z-index: 70;
            background-color: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 1rem;
            box-shadow: 0 18px 40px -10px rgba(15, 23, 42, 0.16), 0 4px 12px -2px rgba(15, 23, 42, 0.08);
            transform-origin: top right;
            animation: bhPopIn 0.15s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .bh-notif-arrow {
            position: absolute;
            top: -6.5px;
            right: 3.5rem;
            width: 12px;
            height: 12px;
            background-color: #ffffff;
            border-top: 1px solid rgba(226, 232, 240, 0.95);
            border-left: 1px solid rgba(226, 232, 240, 0.95);
            transform: rotate(45deg);
            z-index: 1;
            pointer-events: none;
        }
        @media (min-width: 640px) {
            .bh-notif-panel {
                right: -3.75rem;
            }
            .bh-notif-arrow {
                right: 4.625rem;
            }
        }
        @media (min-width: 768px) {
            .bh-notif-panel {
                right: -0.5rem;
                width: 22rem;
                max-height: 27rem;
            }
            .bh-notif-arrow {
                right: 1.375rem;
            }
        }
        .bh-notif-inner {
            position: relative;
            z-index: 2;
            border-radius: calc(1rem - 1px);
            overflow: hidden;
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            max-height: inherit;
        }
        @media (max-width: 1023px) {
            .bh-launcher-desktop-only { display: none !important; }
        }
        @keyframes bhPopIn {
            from {
                opacity: 0;
                transform: translateY(-4px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        .bh-notif-scroll {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
        }
    </style>

    @livewireStyles
    @stack('styles')
</head>
<body class="flex flex-col min-h-screen bh-body-safe text-slate-800 bg-[#f6f7f9] selection:bg-blue-600 selection:text-white"
      x-data="{ scrolled: false }"
      @scroll.window="scrolled = (window.pageYOffset > 16)">

    @php
        $tokoNama = $nav_toko?->nama_toko ?: 'Bayeng Putra Helm';
        $tokoAlamat = trim((string) ($nav_toko?->alamat ?? '')) ?: 'Jl. RE Martadinata No. 49, Kuningan';
        $showCatalogSearch = request()->routeIs(
            'home',
            'katalog',
            'katalog.detail',
            'pelanggan.katalog',
            'pelanggan.katalog.detail'
        );
        $showMobileFilter = request()->routeIs('katalog', 'pelanggan.katalog');
        $currentRouteName = (string) optional(request()->route())->getName();
    @endphp

    {{-- Sticky E-Commerce Header (Menggunakan sticky agar konten di bawahnya tidak pernah tenggelam) --}}
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/90 transition-all duration-200"
            :class="scrolled ? 'shadow-sm' : ''">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8">

            {{-- Baris Utama Header --}}
            <div class="h-14 md:h-16 flex items-center justify-between gap-3 lg:gap-5">

                {{-- Kiri: Brand & Navigasi --}}
                <div class="flex items-center gap-5 shrink-0">
                    <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2.5">
                        <div class="flex items-center justify-center w-8 h-8 md:w-9 md:h-9 text-white bg-blue-600 rounded-xl shadow-2xs">
                            <i class="text-sm fa-solid fa-helmet-safety"></i>
                        </div>
                        <div class="leading-tight">
                            <span class="block text-sm md:text-base font-extrabold tracking-tight text-slate-900">
                                Bayeng <span class="text-blue-600">Helm</span>
                            </span>
                            <span class="hidden sm:block text-[10px] font-medium text-slate-400">Kuningan</span>
                        </div>
                    </a>

                    <nav class="hidden md:flex items-center gap-4 lg:gap-5 text-xs font-semibold">
                        <a href="{{ route('home') }}" wire:navigate class="transition-colors {{ request()->routeIs('home') ? 'text-blue-600' : 'text-slate-600 hover:text-slate-900' }}">Beranda</a>
                        <a href="{{ route('katalog') }}" wire:navigate class="transition-colors {{ request()->routeIs('katalog*') ? 'text-blue-600' : 'text-slate-600 hover:text-slate-900' }}">Katalog</a>
                    </nav>
                </div>

                {{-- Tengah: Search Bar Katalog (Hanya di Beranda, Katalog & Detail Produk) --}}
                <div class="hidden md:flex flex-1 flex-col justify-center max-w-2xl min-w-0">
                    @if($showCatalogSearch)
                        <form action="{{ route('katalog') }}" method="GET" class="bh-search-box h-10 px-1.5">
                            <button type="submit"
                                    class="w-8 h-8 rounded-lg text-slate-400 hover:text-blue-600 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                                    aria-label="Cari helm">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="m20 20-3.5-3.5"></path>
                                </svg>
                            </button>
                            <input type="text"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Cari helm full face, half face, KYT, INK..."
                                   class="w-full h-full bg-transparent pr-3 text-xs text-slate-900 placeholder:text-slate-400 outline-none">
                        </form>
                    @endif
                </div>

                {{-- Kanan: Aksi Pembeli --}}
                <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                    @auth('pelanggan')
                        @livewire('notification-dropdown')

                        <a href="{{ route('pelanggan.cart') }}" wire:navigate class="relative text-slate-500 hover:text-blue-600 transition-colors" title="Keranjang Belanja">
                            @livewire('cart-counter')
                        </a>

                        <div class="hidden md:block relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button"
                                    @click="open = !open"
                                    class="flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-full hover:bg-slate-50 transition-colors border border-slate-200 cursor-pointer">
                                <div class="flex items-center justify-center w-7 h-7 text-[11px] font-bold text-white bg-blue-600 rounded-full uppercase">
                                    {{ substr(Auth::guard('pelanggan')->user()->nama, 0, 1) }}
                                </div>
                                <span class="text-xs font-semibold text-slate-700 max-w-[140px] truncate hidden lg:inline">
                                    {{ Auth::guard('pelanggan')->user()->nama }}
                                </span>
                                <i class="fa-solid fa-chevron-down text-[9px] text-slate-400"></i>
                            </button>
                            <div x-show="open" x-cloak
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 class="absolute right-0 z-50 w-48 mt-2 overflow-hidden bg-white border border-slate-200/90 rounded-2xl shadow-xl py-1">
                                <a href="{{ route('pelanggan.profil') }}" wire:navigate class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    <i class="fa-regular fa-user text-slate-400 w-3.5 text-center"></i>
                                    <span>Profil Saya</span>
                                </a>
                                <a href="{{ route('pelanggan.pesanan') }}" wire:navigate class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 border-b border-slate-100">
                                    <i class="fa-solid fa-receipt text-slate-400 w-3.5 text-center"></i>
                                    <span>Pesanan Saya</span>
                                </a>
                                <form action="{{ route('pelanggan.logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                                        <i class="fa-solid fa-arrow-right-from-bracket w-3.5 text-center"></i>
                                        <span>Keluar Akun</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('pelanggan.cart') }}"
                           class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-slate-600 hover:text-blue-600 hover:bg-slate-100/80 transition-all"
                           title="Keranjang Belanja">
                            <i class="fa-solid fa-cart-shopping text-base"></i>
                        </a>
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('pelanggan.login') }}" class="px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-blue-600 hover:bg-slate-100/80 transition-colors">Masuk</a>
                            <a href="{{ route('pelanggan.register') }}" class="px-3.5 py-1.5 sm:px-4 sm:py-2 text-xs font-bold text-white bg-blue-600 rounded-xl hover:bg-blue-700 transition-all shadow-2xs">Daftar</a>
                        </div>
                    @endauth
                </div>
            </div>

            {{-- Baris Search Mobile (Hanya di Beranda, Katalog & Detail Produk; Filter hanya di Katalog) --}}
            @if($showCatalogSearch)
                <div class="md:hidden pb-2.5 flex items-center gap-2"
                     x-data="{ filterCount: 0 }"
                     @katalog-filter-count.window="filterCount = Number($event.detail?.count || 0)">
                    <form action="{{ route('katalog') }}" method="GET" class="bh-search-box h-9 px-1 flex-1 min-w-0">
                        <button type="submit"
                                class="w-7 h-7 rounded-lg text-slate-400 hover:text-blue-600 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                                aria-label="Cari helm">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m20 20-3.5-3.5"></path>
                            </svg>
                        </button>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Cari merk atau tipe helm..."
                               class="w-full h-full bg-transparent pr-2.5 text-sm sm:text-xs text-slate-900 placeholder:text-slate-400 outline-none">
                    </form>
                    @if($showMobileFilter)
                        <button type="button"
                                @click="$dispatch('open-katalog-filter')"
                                class="h-9 px-3 rounded-xl border text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-colors cursor-pointer"
                                :class="filterCount > 0 ? 'bg-blue-50 border-blue-600 text-blue-700' : 'bg-slate-100 border-transparent hover:bg-slate-200 text-slate-700'"
                                aria-label="Buka filter katalog">
                            <i class="fa-solid fa-sliders text-xs text-blue-600"></i>
                            <span>Filter</span>
                            <span x-show="filterCount > 0"
                                  x-text="filterCount"
                                  x-cloak
                                  class="min-w-[16px] h-4 px-1 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center leading-none tabular-nums"></span>
                        </button>
                    @endif
                </div>
            @endif

        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-grow">
        @yield('content')
    </main>

    {{-- Mobile Floating Navigation Dock (iPhone Style) --}}
    @unless(request()->routeIs('katalog.detail') || request()->routeIs('pelanggan.cart') || request()->routeIs('cart') || request()->routeIs('pelanggan.checkout*'))
    @php
        $isCustHome    = request()->routeIs('home');
        $isCustKatalog = request()->routeIs('katalog*');
        $isCustPesanan = request()->routeIs('pelanggan.pesanan*');
        $isCustProfil  = request()->routeIs('pelanggan.profil*') || request()->routeIs('pelanggan.login');
        $custNavIdx    = $isCustHome ? 0 : ($isCustKatalog ? 1 : ($isCustPesanan ? 2 : ($isCustProfil ? 3 : 0)));
    @endphp
    <div class="fixed bottom-0 inset-x-0 z-40 px-2.5 sm:px-5 pb-[max(0.5rem,env(safe-area-inset-bottom))] pt-2 md:hidden pointer-events-none">
        <nav aria-label="Navigasi Pelanggan"
             x-data="{
                 target: {{ $custNavIdx }},
                 idx: {{ $custNavIdx }},
                 animated: false,
                 init() {
                     let from = null;
                     try {
                         const raw = sessionStorage.getItem('cust_nav_from');
                         sessionStorage.removeItem('cust_nav_from');
                         if (raw !== null) from = parseInt(raw, 10);
                     } catch (e) {}
                     if (Number.isInteger(from) && from !== this.target) {
                         this.idx = from;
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
                     try { sessionStorage.setItem('cust_nav_from', String(this.target)); } catch (e) {}
                 }
             }"
             style="background-color: rgba(255, 255, 255, 0.78); -webkit-backdrop-filter: blur(32px) saturate(190%); backdrop-filter: blur(32px) saturate(190%); border: 1px solid rgba(15, 23, 42, 0.08); box-shadow: 0 10px 30px rgba(15, 23, 42, 0.10), inset 0 1px 0 rgba(255, 255, 255, 0.92);"
             class="pointer-events-auto w-full max-w-xl mx-auto rounded-full p-1">
            <div class="relative grid grid-cols-4 items-center">
                <span aria-hidden="true"
                      class="pointer-events-none absolute inset-y-0 left-0 w-1/4 rounded-full"
                      :style="`transform: translateX(${idx * 100}%); transition: ${animated ? 'transform 340ms cubic-bezier(0.22, 1, 0.36, 1)' : 'none'}; background-color: rgba(37, 99, 235, 0.10); box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.75);`"></span>

                <a href="{{ route('home') }}" wire:navigate
                   @click="saveOrigin()"
                   class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isCustHome ? 'text-blue-600 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                    <i class="fa-solid fa-house text-[14px] transition-transform duration-200 {{ $isCustHome ? 'scale-105' : '' }}"></i>
                    <span>Beranda</span>
                </a>
                <a href="{{ route('katalog') }}" wire:navigate
                   @click="saveOrigin()"
                   class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isCustKatalog ? 'text-blue-600 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                    <i class="fa-solid fa-compass text-[14px] transition-transform duration-200 {{ $isCustKatalog ? 'scale-105' : '' }}"></i>
                    <span>Katalog</span>
                </a>
                <a href="{{ route('pelanggan.pesanan') }}" @if(auth('pelanggan')->check()) wire:navigate @endif
                   @click="saveOrigin()"
                   class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isCustPesanan ? 'text-blue-600 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                    <i class="fa-solid fa-receipt text-[14px] transition-transform duration-200 {{ $isCustPesanan ? 'scale-105' : '' }}"></i>
                    <span>Pesanan Saya</span>
                </a>
                <a href="{{ auth('pelanggan')->check() ? route('pelanggan.profil') : route('pelanggan.login') }}" @if(auth('pelanggan')->check()) wire:navigate @endif
                   @click="saveOrigin()"
                   class="relative z-10 flex flex-col items-center justify-center gap-0.5 py-1.5 px-1 rounded-full text-[10px] tracking-tight leading-none transition-all duration-200 active:scale-95 {{ $isCustProfil ? 'text-blue-600 font-semibold' : 'text-slate-500 font-medium hover:text-zinc-800' }}">
                    <i class="fa-solid fa-user text-[14px] transition-transform duration-200 {{ $isCustProfil ? 'scale-105' : '' }}"></i>
                    <span>{{ auth('pelanggan')->check() ? 'Profil' : 'Masuk' }}</span>
                </a>
            </div>
        </nav>
    </div>
    @endunless

    {{-- Footer (E-commerce Style ala Tokopedia/Shopee/Blibli) --}}
    <footer class="hidden md:block bg-slate-900 text-slate-400 pt-12 pb-8 mt-16 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-6 grid grid-cols-12 gap-8 pb-10 border-b border-slate-800 text-xs">

            {{-- Col 1: Store Branding & Address --}}
            <div class="col-span-4 space-y-3">
                <div class="flex items-center gap-2 text-white">
                    <div class="w-7 h-7 rounded-lg bg-blue-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-helmet-safety"></i>
                    </div>
                    <span class="font-black text-sm tracking-tight uppercase">{{ $tokoNama }}</span>
                </div>
                <p class="text-[11px] text-slate-400 leading-relaxed">
                    {{ $tokoAlamat }}. Pesan stok helm langsung lewat website, lalu ambil dan coba ukurannya di gerai kami.
                </p>
            </div>

            {{-- Col 2: Belanja & Layanan --}}
            <div class="col-span-3 space-y-3">
                <p class="font-bold text-white text-[11px] uppercase tracking-wider">Layanan Pelanggan</p>
                <ul class="space-y-2 text-[11px]">
                    <li><a href="{{ route('katalog') }}" wire:navigate class="hover:text-white transition-colors">Katalog Helm</a></li>
                    <li><a href="{{ route('pelanggan.pesanan') }}" @if(auth('pelanggan')->check()) wire:navigate @endif class="hover:text-white transition-colors">Pesanan Saya</a></li>
                    <li><a href="{{ route('home') }}#lokasi-gerai" class="hover:text-white transition-colors">Lokasi &amp; Jam Buka Gerai</a></li>
                    <li><button type="button" @click="$dispatch('open-store-chat')" class="hover:text-white transition-colors cursor-pointer">Chat dengan Kasir</button></li>
                </ul>
            </div>

            {{-- Col 3: Keamanan & Jaminan --}}
            <div class="col-span-2 space-y-3">
                <p class="font-bold text-white text-[11px] uppercase tracking-wider">Jaminan Toko</p>
                <ul class="space-y-2 text-[11px]">
                    <li class="flex items-center gap-1.5 text-slate-300">
                        <i class="fa-solid fa-check text-blue-500 text-[10px]"></i>
                        <span>100% SNI</span>
                    </li>
                    <li class="flex items-center gap-1.5 text-slate-300">
                        <i class="fa-solid fa-check text-blue-500 text-[10px]"></i>
                        <span>Garansi</span>
                    </li>
                    <li class="flex items-center gap-1.5 text-slate-300">
                        <i class="fa-solid fa-check text-blue-500 text-[10px]"></i>
                        <span>Banyak Pilihan</span>
                    </li>
                </ul>
            </div>

            {{-- Col 4: Metode Bayar & Kontak Kasir --}}
            <div class="col-span-3 space-y-3">
                <p class="font-bold text-white text-[11px] uppercase tracking-wider">Pembayaran di Gerai</p>
                <p class="text-[10px] text-slate-400">Terima pembayaran tunai atau non-tunai saat penyerahan helm:</p>
                <div class="flex flex-wrap gap-1.5 pt-1">
                    <span class="px-2 py-1 rounded bg-slate-800 text-slate-300 text-[10px] font-bold border border-slate-700">QRIS</span>
                    <span class="px-2 py-1 rounded bg-slate-800 text-slate-300 text-[10px] font-bold border border-slate-700">BCA</span>
                    <span class="px-2 py-1 rounded bg-slate-800 text-slate-300 text-[10px] font-bold border border-slate-700">Mandiri</span>
                    <span class="px-2 py-1 rounded bg-slate-800 text-slate-300 text-[10px] font-bold border border-slate-700">Tunai</span>
                </div>
                <div class="pt-2">
                    <a href="{{ route('admin.login') }}" class="text-[10px] text-slate-600 hover:text-slate-400 transition-colors inline-flex items-center gap-1">
                        <i class="fa-solid fa-user-lock"></i>
                        <span>Portal Admin</span>
                    </a>
                </div>
            </div>

        </div>
    </footer>

    {{-- Global Flash Toast (Sonner-style Alpine + Tailwind) --}}
    @include('partials.flash-toast', ['topOffset' => 'top-16'])

    {{-- Quick View Modal Global --}}
    @livewire('quick-view-helm')

    {{-- Global Customer Chat Widget --}}
    @livewire('customer-chat-widget', ['routeName' => $currentRouteName])

    @livewireScripts
    @stack('scripts')
</body>
</html>
