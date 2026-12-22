@extends('layouts.pelanggan')
@section('title', ($toko?->nama_toko ?: 'Bayeng Putra Helm') . ' - Toko Helm Resmi Kuningan')

@section('content')
@php
    $tokoNama = $toko?->nama_toko ?: 'Bayeng Putra Helm';
    $tokoAlamat = trim((string) ($toko?->alamat ?? '')) ?: 'Jl. RE Martadinata No. 49, Kuningan';
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($tokoNama . ', ' . $tokoAlamat);
    $heroProduct = $latestHelms->first();
@endphp

<div class="bg-[#f6f7f9] pb-8 space-y-5 sm:space-y-6">

    {{-- 1. HERO CAROUSEL BANNER + 4 HIGHLIGHT RINGKAS (Gaya Fast-Commerce Shopee Mall) --}}
    <section class="bg-white border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-2.5 sm:px-6 lg:px-8 pt-3 sm:pt-4 pb-4 space-y-3">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
                {{-- Slider Utama (8 Kolom Desktop) --}}
                <div class="lg:col-span-8 relative rounded-2xl overflow-hidden bg-slate-900 bh-hero-slide flex"
                     x-data="{
                         active: 0,
                         total: 3,
                         timer: null,
                         start() {
                             this.stop();
                             this.timer = setInterval(() => { this.next(); }, 5500);
                         },
                         stop() { clearInterval(this.timer); },
                         next() { this.active = (this.active + 1) % this.total; },
                         prev() { this.active = (this.active - 1 + this.total) % this.total; },
                         destroy() { this.stop(); }
                     }"
                     x-init="start()"
                     @mouseenter="stop()"
                     @mouseleave="start()">

                    {{-- Slide 1: Gerai Resmi --}}
                    <div x-show="active === 0"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         class="relative w-full p-5 pb-8 sm:p-6 flex flex-col justify-center">
                        <img src="{{ asset('assets/home.jpeg') }}" alt="{{ $tokoNama }}" class="absolute inset-0 w-full h-full object-cover">
                        <div class="absolute inset-0 bh-hero-grad-1"></div>

                        <div class="relative z-10 max-w-md space-y-2.5 my-2">
                            <h1 class="text-lg sm:text-2xl font-extrabold text-white tracking-tight leading-snug">
                                Pesan Online, Coba &amp; Ambil di Gerai Kuningan
                            </h1>
                            <p class="text-xs text-slate-100 leading-relaxed">
                                Cek stok helm asli berstandar SNI secara langsung, amankan ukuranmu sekarang.
                            </p>
                            <div class="pt-1 flex flex-wrap items-center gap-2">
                                <a href="{{ route('katalog') }}" wire:navigate
                                   class="h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold inline-flex items-center gap-1.5 transition-colors shadow-2xs">
                                    <span>Belanja Sekarang</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                                <button type="button"
                                        @click="$dispatch('open-store-chat')"
                                        class="h-9 px-3.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                    <i class="fa-regular fa-comment-dots text-xs"></i>
                                    <span>Chat Kasir</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Slide 2: Koleksi Baru Masuk --}}
                    <div x-show="active === 1" x-cloak
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         class="relative w-full p-5 pb-8 sm:p-6 flex items-center justify-between gap-4 bh-hero-grad-2">
                        <div class="max-w-md space-y-2.5 z-10">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/10 border border-white/20 text-[11px] font-semibold text-white">
                                Koleksi Terbaru
                            </span>
                            <h2 class="text-lg sm:text-2xl font-extrabold text-white tracking-tight leading-snug">
                                Pilihan Full Face, Half Face &amp; Retro Terlengkap
                            </h2>
                            <p class="text-xs text-slate-100 leading-relaxed">
                                Stok ukuran M, L, hingga XL terpantau langsung. Bayar di toko saat pengambilan.
                            </p>
                            <div class="pt-1">
                                <a href="{{ route('katalog', ['sort' => 'terbaru']) }}" wire:navigate
                                   class="h-9 px-4 rounded-xl bg-white text-blue-700 hover:bg-blue-50 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
                                    <span>Lihat Baru Masuk</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                        @if($heroProduct)
                            <div class="hidden sm:flex w-36 h-36 rounded-2xl bg-white/10 border border-white/20 p-2 shrink-0 items-center justify-center">
                                <img src="{{ $heroProduct->gambar_url }}" alt="{{ $heroProduct->nama_helm }}" class="w-full h-full object-cover rounded-xl">
                            </div>
                        @endif
                    </div>

                    {{-- Slide 3: Paling Laris --}}
                    <div x-show="active === 2" x-cloak
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         class="relative w-full p-5 pb-8 sm:p-6 flex flex-col justify-center bh-hero-grad-3">
                        <div class="max-w-md space-y-2.5 z-10">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-500 text-white text-[11px] font-semibold">
                                Favorit Pelanggan
                            </span>
                            <h2 class="text-lg sm:text-2xl font-extrabold text-white tracking-tight leading-snug">
                                Helm Terlaris Siap Diambil Hari Ini
                            </h2>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Pesan online agar stok tidak kehabisan, lalu fitting langsung di {{ $tokoNama }}.
                            </p>
                            <div class="pt-1">
                                <a href="{{ route('katalog', ['sort' => 'terlaris']) }}" wire:navigate
                                   class="h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
                                    <span>Cek Produk Terlaris</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Kontrol Carousel --}}
                    <button type="button"
                            @click="prev()"
                            aria-label="Slide sebelumnya"
                            class="hidden sm:flex absolute left-2.5 top-1/2 -translate-y-1/2 z-20 w-8 h-8 rounded-full bg-slate-900/50 hover:bg-slate-900/80 text-white items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-chevron-left text-xs"></i>
                    </button>
                    <button type="button"
                            @click="next()"
                            aria-label="Slide berikutnya"
                            class="hidden sm:flex absolute right-2.5 top-1/2 -translate-y-1/2 z-20 w-8 h-8 rounded-full bg-slate-900/50 hover:bg-slate-900/80 text-white items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </button>

                    <div style="bottom: 0.75rem;" class="absolute left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5">
                        <template x-for="i in total" :key="i">
                            <button type="button"
                                    @click="active = i - 1"
                                    :aria-label="'Slide ' + i"
                                    class="h-1.5 rounded-full transition-all cursor-pointer"
                                    :class="active === i - 1 ? 'w-5 bg-white' : 'w-1.5 bg-white/40'"></button>
                        </template>
                    </div>
                </div>

                {{-- 2 Kartu Samping Desktop (Hanya Grid Informasi, Tanpa Aksi Navigasi) --}}
                <div class="hidden lg:flex lg:col-span-4 flex-col gap-3">
                    <div class="flex-1 rounded-2xl bg-blue-50/80 border border-blue-200/80 p-4 flex items-center justify-between gap-3">
                        <div class="space-y-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Pilihan Utama</span>
                            <p class="text-sm font-bold text-slate-900">Helm Paling Laris</p>
                            <p class="text-[11px] text-slate-500">Produk favorit pilihan pelanggan</p>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-fire text-base"></i>
                        </div>
                    </div>

                    <div class="flex-1 rounded-2xl bg-slate-50 border border-slate-200/80 p-4 flex items-center justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Ambil di Tempat</span>
                            <p class="text-sm font-bold text-slate-900 truncate">{{ $tokoNama }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $tokoAlamat }}</p>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-blue-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-location-dot text-base"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Strip 4 Highlight Singkat --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3 pt-1">
                <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                    <i class="fa-solid fa-shield-halved text-blue-600 text-sm shrink-0"></i>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 truncate">Produk 100% SNI</span>
                </div>
                <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                    <i class="fa-solid fa-boxes-stacked text-blue-600 text-sm shrink-0"></i>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 truncate">Stok Real-Time</span>
                </div>
                <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                    <i class="fa-solid fa-store text-blue-600 text-sm shrink-0"></i>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 truncate">Coba Ukuran di Toko</span>
                </div>
                <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                    <i class="fa-solid fa-wallet text-blue-600 text-sm shrink-0"></i>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 truncate">Bisa Bayar di Kasir</span>
                </div>
            </div>

        </div>
    </section>

    <div class="max-w-7xl mx-auto px-2.5 sm:px-6 lg:px-8 space-y-5 sm:space-y-5">

        {{-- 2. KATEGORI HELM CLEAN --}}
        @if($kategoris->isNotEmpty())
            <section class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900">Kategori Helm</h2>
                    <a href="{{ route('katalog') }}" wire:navigate class="text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1">
                        <span>Lihat Semua</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>

                <div class="bh-cat-list hide-scrollbar pb-0.5">
                    @foreach($kategoris as $kat)
                        <a href="{{ route('katalog', ['kategori_filter' => $kat->id_kategori]) }}" wire:navigate
                           class="flex items-center justify-between gap-2.5 p-2.5 sm:p-3 rounded-xl bg-white border border-slate-200/90 hover:border-blue-400 hover:bg-blue-50/50 shadow-2xs transition-all group min-w-0">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-slate-50 overflow-hidden flex items-center justify-center shrink-0">
                                    @if(!empty($kat->sample_gambar_url))
                                        <img src="{{ $kat->sample_gambar_url }}" alt="{{ $kat->nama_kategori }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                    @else
                                        <i class="{{ $kat->icon ?: 'fa-solid fa-helmet-safety' }} text-blue-600 text-xs"></i>
                                    @endif
                                </div>
                                <span class="text-xs font-semibold text-slate-800 group-hover:text-blue-600 truncate">
                                    {{ $kat->nama_kategori }}
                                </span>
                            </div>
                            <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-blue-600 shrink-0 transition-colors"></i>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 3. STRIP MEREK RESMI --}}
        @if($merks->isNotEmpty())
            <section class="flex items-center gap-2 overflow-x-auto hide-scrollbar py-0.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 shrink-0 pr-1">Merek:</span>
                @foreach($merks as $merk)
                    <a href="{{ route('katalog', ['merk_filter' => $merk->id_merk]) }}" wire:navigate
                       class="shrink-0 h-8 px-3.5 rounded-full bg-white border border-slate-200/90 hover:border-blue-500 hover:text-blue-600 text-xs font-semibold text-slate-700 inline-flex items-center gap-2 shadow-2xs transition-colors">
                        @if($merk->logo_url)
                            <img src="{{ $merk->logo_url }}" alt="{{ $merk->nama_merk }}" class="w-4 h-4 rounded-full object-contain">
                        @endif
                        <span>{{ $merk->nama_merk }}</span>
                        <span class="text-[10px] text-slate-400 tabular-nums">{{ (int) $merk->helms_count }}</span>
                    </a>
                @endforeach
            </section>
        @endif

        {{-- 4. ETALASE PRODUK BER-TAB DINAMIS (Tanpa Search/Filter Katalog) --}}
        @if(count($etalaseTabs) > 0)
            <section class="space-y-3.5" x-data="{ activeTab: '{{ $etalaseTabs[0]['key'] }}' }">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-2 sm:px-4 sm:py-2.5 flex items-center justify-between gap-3 shadow-2xs">
                    <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar">
                        @foreach($etalaseTabs as $tab)
                            <button type="button"
                                    @click="activeTab = '{{ $tab['key'] }}'"
                                    class="shrink-0 h-8 px-3.5 rounded-xl text-xs font-semibold transition-all cursor-pointer"
                                    :class="activeTab === '{{ $tab['key'] }}' ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'">
                                {{ $tab['label'] }}
                            </button>
                        @endforeach
                    </div>

                    @foreach($etalaseTabs as $tab)
                        <a x-show="activeTab === '{{ $tab['key'] }}'"
                           x-cloak
                           href="{{ $tab['url'] }}" wire:navigate
                           class="shrink-0 text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 pr-1">
                            <span class="hidden sm:inline">Lihat Semua</span>
                            <span class="sm:hidden">Semua</span>
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </a>
                    @endforeach
                </div>

                @foreach($etalaseTabs as $tab)
                    <div x-show="activeTab === '{{ $tab['key'] }}'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-cloak
                         class="bh-helm-grid bh-helm-grid-wide">
                        @foreach($tab['items'] as $helm)
                            @include('livewire.partials.helm-card', [
                                'helm' => $helm,
                                'warnaHexMap' => $warnaHexMap,
                                'soldCount' => $soldMap[$helm->id_helm] ?? 0,
                                'showBestBadge' => $tab['bestBadge'],
                            ])
                        @endforeach
                    </div>
                @endforeach
            </section>
        @endif

        {{-- 5. STRIP LOKASI GERAI RINGKAS --}}
        <section id="lokasi-gerai" style="scroll-margin-top: 6rem;" x-data="{ copied: false }">
            <div class="bg-white rounded-2xl border border-slate-200/80 px-4 py-3.5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start sm:items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-store text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 truncate">{{ $tokoNama }}</p>
                        <p class="text-[11px] text-slate-500 truncate mt-0.5">
                            {{ $tokoAlamat }} &middot; Buka tiap hari 08.00–21.00 WIB
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button"
                            @click="try { navigator.clipboard?.writeText({{ \Illuminate\Support\Js::from($tokoAlamat) }}); } catch (e) {} copied = true; setTimeout(() => copied = false, 2000)"
                            class="h-8 px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                        <i class="fa-regular text-[11px]" :class="copied ? 'fa-check text-emerald-600' : 'fa-copy text-slate-400'"></i>
                        <span x-text="copied ? 'Tersalin' : 'Salin Alamat'">Salin Alamat</span>
                    </button>

                    <a href="{{ $mapsUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="h-8 px-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <i class="fa-solid fa-map-location-dot text-[11px]"></i>
                        <span>Buka Maps</span>
                    </a>
                </div>
            </div>
        </section>

    </div>

</div>
@endsection
