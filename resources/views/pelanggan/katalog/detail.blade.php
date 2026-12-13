@extends('layouts.pelanggan')
@section('title', $helm->nama_helm . ' - Bayeng Putra Helm')

@section('content')
@php
    $tokoNama = $toko?->nama_toko ?: 'Bayeng Putra Helm';
    $tokoAlamat = trim((string) ($toko?->alamat ?? ''));
    $totalStok = (int) $helm->stok;
@endphp

<div class="bg-[#f6f7f9] min-h-screen py-3 sm:py-6 pb-24 lg:pb-10" x-data="{ zoomOpen: false }">

    <div class="max-w-7xl mx-auto px-2.5 sm:px-6 lg:px-8 space-y-4 sm:space-y-5">

        {{-- Tata Letak 3 Zona E-Commerce (Galeri Kiri | Info & Varian Tengah | Kartu Beli Kanan) --}}
        <section class="bh-pdp-wrap">

            {{-- Zona 1: Foto Galeri Produk --}}
            <div class="bh-pdp-sticky space-y-2.5">
                <div class="bg-white rounded-2xl border border-slate-200/90 p-2 sm:p-3 shadow-2xs">
                    <button type="button"
                            @click="zoomOpen = true"
                            class="bh-pdp-photo rounded-xl bg-slate-50 overflow-hidden relative group cursor-pointer block"
                            aria-label="Perbesar foto {{ $helm->nama_helm }}">
                        <img src="{{ $helm->gambar_url }}"
                             alt="{{ $helm->nama_helm }}"
                             class="group-hover:scale-105 transition-transform duration-300">

                        @if($totalStok <= 0)
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-slate-900/90 text-white text-xs font-semibold">
                                Stok Habis
                            </span>
                        @endif

                        <span style="bottom: 0.625rem; right: 0.625rem;"
                              class="flex items-center justify-center w-8 h-8 rounded-full bg-white/90 border border-slate-200/80 text-slate-600 absolute shadow-2xs">
                            <i class="fa-solid fa-magnifying-glass-plus text-xs"></i>
                        </span>
                    </button>
                </div>

                {{-- Strip Jaminan Singkat (Desktop) --}}
                <div class="hidden lg:grid grid-cols-2 gap-2 text-[11px] font-medium text-slate-600">
                    <div class="bg-white rounded-xl border border-slate-200/80 px-3 py-2 flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-blue-600 shrink-0"></i>
                        <span class="truncate">SNI Resmi</span>
                    </div>
                    <div class="bg-white rounded-xl border border-slate-200/80 px-3 py-2 flex items-center gap-2">
                        <i class="fa-solid fa-store text-blue-600 shrink-0"></i>
                        <span class="truncate">Coba di Gerai</span>
                    </div>
                </div>
            </div>

            {{-- Zona 2 & 3: Info Produk + Varian + Spesifikasi + Kartu Atur Jumlah --}}
            <div class="min-w-0">
                <livewire:add-to-cart-button
                    :helm="$helm"
                    :sold-count="$soldCount ?? 0"
                    :toko-nama="$tokoNama"
                    :toko-alamat="$tokoAlamat" />
            </div>

        </section>

        {{-- Produk Terkait --}}
        @if(isset($related) && $related->count() > 0)
            <section class="pt-2 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Produk Terkait</h2>
                    <a href="{{ route('katalog', ['kategori_filter' => $helm->id_kategori]) }}"
                       class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 transition-colors">
                        <span>Lihat semua</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>

                <div class="bh-helm-grid bh-helm-grid-wide">
                    @foreach($related as $rel)
                        @include('livewire.partials.helm-card', [
                            'helm' => $rel,
                            'warnaHexMap' => $warnaHexMap ?? [],
                            'soldCount' => $soldMap[$rel->id_helm] ?? 0,
                            'showBestBadge' => false,
                        ])
                    @endforeach
                </div>
            </section>
        @endif

    </div>

    {{-- Modal Zoom Foto --}}
    <div x-show="zoomOpen"
         x-transition.opacity.duration.150ms
         x-cloak
         @click="zoomOpen = false"
         @keydown.escape.window="if (zoomOpen) zoomOpen = false"
         style="z-index: 80;"
         class="fixed inset-0 bg-slate-900/90 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-label="Foto {{ $helm->nama_helm }}">
        <button type="button"
                @click="zoomOpen = false"
                class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer"
                aria-label="Tutup foto">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>

        <img src="{{ $helm->gambar_url }}"
             alt="{{ $helm->nama_helm }}"
             @click.stop
             style="max-height: 85dvh;"
             class="max-w-full rounded-2xl bg-white object-contain shadow-2xl">
    </div>

</div>
@endsection
