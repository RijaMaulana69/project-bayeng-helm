@extends('layouts.admin')

@section('title', 'Beranda')
@section('page-title', 'Beranda')

@section('content')

{{-- ========================================================================= --}}
{{-- A. DASHBOARD KASIR / KARYAWAN (OPERASIONAL HARIAN GERAI)                  --}}
{{-- ========================================================================= --}}
@if(!$isOwner)
<div class="space-y-4 w-full">

    {{-- 1. Cek Kode Pickup --}}
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 sm:p-4 space-y-2.5">
        <label for="pickup_input_karyawan" class="block text-xs sm:text-sm font-bold text-slate-900">
            Cek Kode Pickup
        </label>

        <form action="{{ route('admin.pickup.validasi') }}" method="POST" class="flex items-center gap-2">
            @csrf
            <div class="relative flex-1 min-w-0">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-barcode text-sm"></i>
                </span>
                <input type="text"
                       id="pickup_input_karyawan"
                       name="kode_pickup"
                       placeholder="Contoh: PKP-449362"
                       required
                       autocomplete="off"
                       class="w-full h-11 pl-10 pr-4 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-slate-900 focus:outline-none uppercase font-mono font-semibold tracking-wider text-slate-900 transition-colors placeholder:normal-case placeholder:font-sans placeholder:font-normal placeholder:tracking-normal placeholder:text-slate-400">
            </div>
            <button type="submit"
                    class="h-11 px-4 sm:px-5 rounded-xl bg-slate-900 hover:bg-slate-800 active:bg-slate-950 text-white text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-1.5 shadow-2xs transition-colors cursor-pointer shrink-0">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                <span>Cek Kode</span>
            </button>
        </form>
    </section>

    {{-- 2. Ringkasan Hari Ini (Statis Tanpa Aksi) --}}
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between gap-2">
            <h2 class="text-xs font-semibold text-slate-700">Ringkasan Hari Ini</h2>
            <span class="text-[11px] font-medium text-slate-400 tabular-nums">
                {{ now()->translatedFormat('l, d M Y') }}
            </span>
        </div>

        <div class="dash-grid-4">
            {{-- 1. Penjualan Selesai --}}
            <div class="p-3.5 sm:p-4 space-y-1">
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Penjualan Selesai</p>
                <p class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums truncate">
                    {{ format_rupiah($omzet_hari_ini) }}
                </p>
                <p class="text-[11px] text-slate-500 tabular-nums truncate">
                    {{ number_format($kas_tunai_hari_ini_count, 0, ',', '.') }} tunai &middot; {{ number_format($non_tunai_hari_ini_count, 0, ',', '.') }} non-tunai
                </p>
            </div>

            {{-- 2. Helm Terjual --}}
            <div class="p-3.5 sm:p-4 space-y-1">
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Helm Terjual</p>
                <p class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($helm_terjual_hari_ini, 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">pcs</span>
                </p>
                <p class="text-[11px] text-slate-500 tabular-nums truncate">
                    Dari {{ number_format($kasir_selesai_hari_ini, 0, ',', '.') }} transaksi
                </p>
            </div>

            {{-- 3. Pesanan Masuk --}}
            <div class="p-3.5 sm:p-4 space-y-1">
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Pesanan Masuk</p>
                <p class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($pesanan_hari_ini, 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">pesanan</span>
                </p>
                <p class="text-[11px] text-slate-500 tabular-nums truncate">
                    {{ number_format($order_hari_ini_kasir, 0, ',', '.') }} bayar di kasir &middot; {{ number_format($order_hari_ini_online, 0, ',', '.') }} non-tunai
                </p>
            </div>

            {{-- 4. Lewat Batas Ambil --}}
            <div class="p-3.5 sm:p-4 space-y-1">
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Lewat Batas Ambil</p>
                <p class="text-lg sm:text-xl font-bold tracking-tight tabular-nums {{ $pesanan_lewat_batas_ambil > 0 ? 'text-amber-600' : 'text-slate-900' }}">
                    {{ number_format($pesanan_lewat_batas_ambil, 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">pesanan</span>
                </p>
                <p class="text-[11px] tabular-nums truncate {{ $pesanan_lewat_batas_ambil > 0 ? 'text-amber-700 font-medium' : 'text-slate-500' }}">
                    @if($pesanan_lewat_batas_ambil > 0)
                        Melewati batas 3 hari
                    @else
                        {{ number_format($pesanan_batas_hari_ini, 0, ',', '.') }} berakhir hari ini
                    @endif
                </p>
            </div>
        </div>
    </section>

    {{-- 3. Dua Kolom Utama: Antrean Ambil di Toko & Stok Perlu Diisi --}}
    @php
        $pickupTabs = [
            'all' => [
                'label' => 'Semua',
                'count' => $pesanan_siap_ambil,
                'items' => $pesanan_pickup,
                'empty_title' => 'Belum ada antrean',
                'empty_desc' => 'Semua pesanan siap ambil sudah dilayani.',
                'url' => route('admin.pesanan.index', ['status' => 'ready']),
                'count_class' => 'text-slate-400',
            ],
            'unpaid' => [
                'label' => 'Bayar Kasir',
                'count' => $pickup_unpaid_count,
                'items' => $pesanan_pickup_unpaid,
                'empty_title' => 'Tidak ada tagihan di kasir',
                'empty_desc' => 'Semua pesanan siap ambil sudah dibayar online.',
                'url' => route('admin.pesanan.index', ['status' => 'ready', 'metode_bayar' => 'tunai']),
                'count_class' => $pickup_unpaid_count > 0 ? 'text-amber-600 font-semibold' : 'text-slate-400',
            ],
            'ready' => [
                'label' => 'Lunas',
                'count' => $pickup_ready_count,
                'items' => $pesanan_pickup_ready,
                'empty_title' => 'Belum ada pesanan lunas',
                'empty_desc' => 'Pesanan lunas yang siap diambil akan muncul di sini.',
                'url' => route('admin.pesanan.index', ['status' => 'ready']),
                'count_class' => $pickup_ready_count > 0 ? 'text-emerald-600 font-semibold' : 'text-slate-400',
            ],
        ];

        $stokTabs = [
            'all' => [
                'label' => 'Semua',
                'variant_count' => $total_stok_kritis,
                'model_count' => $stok_kritis_model_count,
                'items' => $stok_kritis_helm,
                'stok_filter' => 'kritis_habis',
                'empty_title' => 'Semua stok aman',
                'empty_desc' => 'Semua varian memiliki stok di atas 3 pcs.',
                'count_class' => 'text-slate-400',
            ],
            'habis' => [
                'label' => 'Habis',
                'variant_count' => $varian_habis_count,
                'model_count' => $stok_habis_model_count,
                'items' => $stok_habis_helm,
                'stok_filter' => 'habis',
                'empty_title' => 'Tidak ada stok habis',
                'empty_desc' => 'Semua varian masih tersedia.',
                'count_class' => $varian_habis_count > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400',
            ],
            'menipis' => [
                'label' => 'Menipis',
                'variant_count' => $varian_menipis_count,
                'model_count' => $stok_menipis_model_count,
                'items' => $stok_menipis_helm,
                'stok_filter' => 'menipis',
                'empty_title' => 'Tidak ada stok menipis',
                'empty_desc' => 'Tidak ada varian tersisa 1–3 pcs.',
                'count_class' => $varian_menipis_count > 0 ? 'text-amber-600 font-semibold' : 'text-slate-400',
            ],
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        {{-- Antrean Ambil di Toko (7 Cols) --}}
        <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden"
                 x-data="{ pickupFilter: 'all', showAllRows: false }">
            <div class="px-4 py-3.5 border-b border-slate-100 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900 truncate">Antrean Ambil di Toko</h2>
                        <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-slate-100 text-slate-700 tabular-nums shrink-0">
                            {{ number_format($pesanan_siap_ambil, 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 truncate">
                        @if($pesanan_siap_ambil > 0)
                            <span class="font-medium text-amber-700 tabular-nums">{{ number_format($pickup_unpaid_count, 0, ',', '.') }} bayar di kasir</span>
                            <span class="text-slate-300 mx-1">&middot;</span>
                            <span class="font-medium text-emerald-700 tabular-nums">{{ number_format($pickup_ready_count, 0, ',', '.') }} lunas</span>
                        @else
                            Belum ada pelanggan menunggu di kasir
                        @endif
                    </p>
                </div>

                <a href="{{ route('admin.pesanan.index', ['status' => 'ready']) }}"
                   class="text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 shrink-0 pt-0.5 transition-colors">
                    <span>Lihat Semua</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </a>
            </div>

            {{-- Filter Pill Ringkas --}}
            <div class="hide-scrollbar px-4 py-2.5 bg-slate-50/50 border-b border-slate-100 flex items-center gap-1.5 overflow-x-auto">
                @foreach ($pickupTabs as $tabKey => $cfg)
                    <button type="button"
                            @click="pickupFilter = '{{ $tabKey }}'"
                            :class="pickupFilter === '{{ $tabKey }}' ? 'bg-slate-900 text-white font-semibold border-slate-900' : 'bg-white text-slate-600 hover:bg-slate-100 border-slate-200/80 font-medium'"
                            class="px-3 py-1 rounded-full border text-xs whitespace-nowrap transition-colors inline-flex items-center gap-1.5 cursor-pointer shrink-0">
                        <span>{{ $cfg['label'] }}</span>
                        <span class="text-[11px] tabular-nums"
                              :class="pickupFilter === '{{ $tabKey }}' ? 'text-slate-300' : '{{ $cfg['count_class'] }}'">
                            {{ number_format($cfg['count'], 0, ',', '.') }}
                        </span>
                    </button>
                @endforeach
            </div>

            @foreach ($pickupTabs as $tabKey => $cfg)
                <div x-show="pickupFilter === '{{ $tabKey }}'" @if($tabKey !== 'all') x-cloak @endif>
                    <div class="divide-y divide-slate-100">
                        @forelse ($cfg['items'] as $idx => $pesanan)
                            @php
                                $firstDetail = $pesanan->details->first();
                                $itemsSummary = $firstDetail ? ($firstDetail->helm->nama_helm ?? ($firstDetail->nama_helm ?? 'Helm')) : 'Produk';
                                $qty = (int) ($firstDetail->qty ?? 1);
                                $variantParts = array_values(array_filter([
                                    ($firstDetail && $firstDetail->warna && $firstDetail->warna !== '-') ? $firstDetail->warna : null,
                                    ($firstDetail && $firstDetail->ukuran && $firstDetail->ukuran !== '-') ? $firstDetail->ukuran : null,
                                ]));
                                $variantLabel = count($variantParts) > 0 ? ' (' . implode(', ', $variantParts) . ')' : '';
                                $extraCount = max(0, $pesanan->details->count() - 1);
                                $isCashOnPickup = ($pesanan->status === 'unpaid_pickup' || $pesanan->metode_bayar === 'tunai');
                                $customerName = $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pelanggan');
                            @endphp
                            <a href="{{ route('admin.pesanan.show', $pesanan->id_pesanan) }}"
                               @if($tabKey === 'all') x-show="showAllRows || {{ $idx }} < 6" @if($idx >= 6) x-cloak @endif @endif
                               class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/80 active:bg-slate-100/60 transition-colors group">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/70 overflow-hidden shrink-0">
                                        @if($firstDetail && $firstDetail->helm)
                                            <img src="{{ $firstDetail->helm->gambar_url }}"
                                                 alt="{{ $itemsSummary }}"
                                                 class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-slate-400">
                                                <i class="fa-solid fa-helmet-safety text-xs"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="font-mono font-bold text-[11px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 group-hover:bg-blue-50 group-hover:text-blue-700 transition-colors shrink-0">
                                                {{ $pesanan->kode_pickup ?: $pesanan->no_pesanan }}
                                            </span>
                                            <span class="text-xs sm:text-sm font-semibold text-slate-900 truncate">
                                                {{ $customerName }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] sm:text-xs text-slate-500 truncate">
                                            {{ $qty }}x {{ $itemsSummary }}{{ $variantLabel }}{{ $extraCount > 0 ? ' +' . $extraCount . ' lainnya' : '' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="shrink-0 flex items-center gap-2.5">
                                    <div class="text-right space-y-0.5">
                                        <p class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums whitespace-nowrap">
                                            {{ format_rupiah($pesanan->grand_total) }}
                                        </p>
                                        @if(!$isCashOnPickup)
                                            <p class="inline-flex items-center justify-end gap-1 text-[11px] font-semibold text-emerald-700 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Lunas</span>
                                            </p>
                                        @else
                                            <p class="inline-flex items-center justify-end gap-1 text-[11px] font-semibold text-amber-700 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                <span>Bayar Kasir</span>
                                            </p>
                                        @endif
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-slate-500 transition-colors shrink-0"></i>
                                </div>
                            </a>
                        @empty
                            <div class="p-8 text-center text-xs text-slate-400 space-y-1.5">
                                <i class="fa-solid fa-circle-check text-2xl text-slate-300 block"></i>
                                <p class="text-sm font-semibold text-slate-700">{{ $cfg['empty_title'] }}</p>
                                <p class="text-xs text-slate-400">{{ $cfg['empty_desc'] }}</p>
                            </div>
                        @endforelse
                    </div>

                    @if($cfg['items']->count() > 0 || $cfg['count'] > 0)
                        <div class="px-4 py-2.5 bg-slate-50/60 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                            @if($tabKey === 'all' && $cfg['items']->count() > 6)
                                <button type="button"
                                        @click="showAllRows = !showAllRows"
                                        class="font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
                                    <span x-text="showAllRows ? 'Tampilkan 6 teratas' : 'Lihat {{ $cfg['items']->count() }} terbaru'"></span>
                                </button>
                            @else
                                <span class="text-slate-500 tabular-nums">
                                    {{ $cfg['items']->count() }} dari {{ number_format($cfg['count'], 0, ',', '.') }} pesanan
                                </span>
                            @endif

                            <a href="{{ $cfg['url'] }}"
                               class="font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 ml-auto shrink-0">
                                <span>Lihat Semua ({{ number_format($cfg['count'], 0, ',', '.') }})</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </section>

        {{-- Stok Perlu Diisi (5 Cols) --}}
        <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden"
                 x-data="{ stokFilter: 'all' }">
            <div class="px-4 py-3.5 border-b border-slate-100 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900 truncate">Stok Perlu Diisi</h2>
                        @if($total_stok_kritis > 0)
                            <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-rose-50 text-rose-600 tabular-nums shrink-0">
                                {{ number_format($total_stok_kritis, 0, ',', '.') }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 shrink-0">
                                Aman
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 truncate tabular-nums">
                        @if($total_stok_kritis > 0)
                            {{ number_format($total_stok_kritis, 0, ',', '.') }} varian di {{ number_format($stok_kritis_model_count, 0, ',', '.') }} model (&le; 3 pcs)
                        @else
                            Semua varian memiliki stok aman
                        @endif
                    </p>
                </div>

                <a href="{{ route('admin.stok.index', ['stok_filter' => 'kritis_habis']) }}"
                   class="text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 shrink-0 pt-0.5 transition-colors">
                    <span>Lihat Stok</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </a>
            </div>

            {{-- Filter Kondisi Stok --}}
            <div class="hide-scrollbar px-4 py-2.5 bg-slate-50/50 border-b border-slate-100 flex items-center gap-1.5 overflow-x-auto">
                @foreach ($stokTabs as $tabKey => $cfg)
                    <button type="button"
                            @click="stokFilter = '{{ $tabKey }}'"
                            :class="stokFilter === '{{ $tabKey }}' ? 'bg-slate-900 text-white font-semibold border-slate-900' : 'bg-white text-slate-600 hover:bg-slate-100 border-slate-200/80 font-medium'"
                            class="px-3 py-1 rounded-full border text-xs whitespace-nowrap transition-colors inline-flex items-center gap-1.5 cursor-pointer shrink-0">
                        <span>{{ $cfg['label'] }}</span>
                        <span class="text-[11px] tabular-nums"
                              :class="stokFilter === '{{ $tabKey }}' ? 'text-slate-300' : '{{ $cfg['count_class'] }}'">
                            {{ number_format($cfg['variant_count'], 0, ',', '.') }}
                        </span>
                    </button>
                @endforeach
            </div>

            @foreach ($stokTabs as $tabKey => $cfg)
                <div x-show="stokFilter === '{{ $tabKey }}'" @if($tabKey !== 'all') x-cloak @endif>
                    <div class="divide-y divide-slate-100">
                        @forelse ($cfg['items'] as $helm)
                            @php
                                $habisCount = (int) ($helm->varian_habis_count ?? 0);
                                $menipisCount = (int) ($helm->varian_menipis_count ?? 0);
                                $sampleVarians = $helm->varians->take(2)->map(function ($v) {
                                    $stokVal = max(0, (int) $v->stok);
                                    return $v->warna . ' ' . $v->ukuran . ' (' . $stokVal . ')';
                                })->join(', ');
                                $extraVariansCount = max(0, $helm->varians->count() - 2);
                            @endphp
                            <a href="{{ route('admin.stok.index', ['search' => $helm->nama_helm, 'stok_filter' => $cfg['stok_filter']]) }}"
                               class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/80 active:bg-slate-100/60 transition-colors group">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/70 overflow-hidden shrink-0">
                                        <img src="{{ $helm->gambar_url }}"
                                             alt="{{ $helm->nama_helm }}"
                                             class="w-full h-full object-cover">
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <p class="text-xs sm:text-sm font-semibold text-slate-900 group-hover:text-blue-600 transition-colors truncate">
                                            {{ $helm->nama_helm }}
                                        </p>
                                        <p class="text-[11px] sm:text-xs text-slate-500 truncate">
                                            {{ $sampleVarians }}{{ $extraVariansCount > 0 ? ' +' . $extraVariansCount . ' varian' : '' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="shrink-0 flex items-center gap-2.5">
                                    <div class="text-right tabular-nums space-y-0.5">
                                        @if($tabKey === 'habis')
                                            <p class="inline-flex items-center justify-end gap-1 text-xs font-bold text-rose-600 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                <span>{{ $habisCount }} habis</span>
                                            </p>
                                        @elseif($tabKey === 'menipis')
                                            <p class="inline-flex items-center justify-end gap-1 text-xs font-bold text-amber-600 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                <span>{{ $menipisCount }} menipis</span>
                                            </p>
                                        @elseif($habisCount > 0 && $menipisCount > 0)
                                            <p class="text-xs font-bold text-rose-600 whitespace-nowrap leading-tight">{{ $habisCount }} habis</p>
                                            <p class="text-[11px] font-medium text-amber-600 whitespace-nowrap leading-tight">{{ $menipisCount }} menipis</p>
                                        @elseif($habisCount > 0)
                                            <p class="inline-flex items-center justify-end gap-1 text-xs font-bold text-rose-600 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                <span>{{ $habisCount }} habis</span>
                                            </p>
                                        @else
                                            <p class="inline-flex items-center justify-end gap-1 text-xs font-bold text-amber-600 whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                <span>{{ $menipisCount }} menipis</span>
                                            </p>
                                        @endif
                                    </div>
                                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-slate-500 transition-colors shrink-0"></i>
                                </div>
                            </a>
                        @empty
                            <div class="p-8 text-center text-xs text-slate-400 space-y-1.5">
                                <i class="fa-solid fa-circle-check text-2xl text-emerald-500 block"></i>
                                <p class="text-sm font-semibold text-slate-700">{{ $cfg['empty_title'] }}</p>
                                <p class="text-xs text-slate-400">{{ $cfg['empty_desc'] }}</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="px-4 py-2.5 bg-slate-50/60 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                        <span class="text-slate-500 tabular-nums">
                            {{ $cfg['items']->count() }} dari {{ number_format($cfg['model_count'], 0, ',', '.') }} model
                        </span>
                        <a href="{{ route('admin.stok.index', ['stok_filter' => $cfg['stok_filter']]) }}"
                           class="font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 ml-auto shrink-0">
                            <span>Isi Stok ({{ number_format($cfg['variant_count'], 0, ',', '.') }})</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </section>

    </div>

</div>

{{-- ========================================================================= --}}
{{-- B. DASHBOARD OWNER (RINGKASAN PEMILIK TOKO)                               --}}
{{-- ========================================================================= --}}
@else
@php
    $ownerPeriods = [
        'today'      => 'Hari Ini',
        'yesterday'  => 'Kemarin',
        '7days'      => '7 Hari',
        '30days'     => '30 Hari',
        'this_month' => 'Bulan Ini',
        'all'        => 'Semua',
    ];

    $hasChartActivity = collect($owner_chart['omzet'] ?? [])->sum() > 0
        || collect($owner_chart['orders'] ?? [])->sum() > 0;

    $labaPrefix = $period_laba < 0 ? '-' : ($period_laba > 0 ? '+' : '');
    $labaColor  = $period_laba < 0 ? 'text-rose-600' : ($period_laba > 0 ? 'text-emerald-600' : 'text-slate-900');

    $ownerOrderTabs = [
        'all' => [
            'label'       => 'Semua',
            'items'       => $pesanan_terbaru,
            'empty_title' => 'Tidak ada transaksi',
            'more_url'    => route('admin.owner.transaksi-karyawan.index'),
        ],
        'aktif' => [
            'label'       => 'Aktif',
            'items'       => $owner_orders_aktif,
            'empty_title' => 'Tidak ada pesanan aktif',
            'more_url'    => route('admin.owner.transaksi-karyawan.index', ['status' => 'aktif']),
        ],
        'completed' => [
            'label'       => 'Selesai',
            'items'       => $owner_orders_completed,
            'empty_title' => 'Belum ada transaksi selesai',
            'more_url'    => route('admin.owner.transaksi-karyawan.index', ['status' => 'completed']),
        ],
    ];

    $ownerStokTabs = [
        'all' => [
            'label'       => 'Semua',
            'items'       => $stok_kritis_helm,
            'filter'      => 'kritis_habis',
            'empty_title' => 'Semua stok aman',
        ],
        'habis' => [
            'label'       => 'Habis',
            'items'       => $stok_habis_helm,
            'filter'      => 'habis',
            'empty_title' => 'Tidak ada stok habis',
        ],
        'menipis' => [
            'label'       => 'Menipis',
            'items'       => $stok_menipis_helm,
            'filter'      => 'menipis',
            'empty_title' => 'Tidak ada stok menipis',
        ],
    ];

    $statusBadgeMap = [
        'pending'       => ['label' => 'Belum Bayar',    'class' => 'bg-amber-50 text-amber-700 border-amber-200/80'],
        'unpaid_pickup' => ['label' => 'Bayar di Kasir', 'class' => 'bg-blue-50 text-blue-700 border-blue-200/80'],
        'paid'          => ['label' => 'Sudah Dibayar',  'class' => 'bg-sky-50 text-sky-700 border-sky-200/80'],
        'processing'    => ['label' => 'Disiapkan',      'class' => 'bg-sky-50 text-sky-700 border-sky-200/80'],
        'ready'         => ['label' => 'Siap Diambil',   'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80'],
        'completed'     => ['label' => 'Selesai',        'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'cancelled'     => ['label' => 'Dibatalkan',     'class' => 'bg-rose-50 text-rose-700 border-rose-200/80'],
    ];
@endphp

<script>
    (function() {
        let ownerChartInstance = null;

        window.dashboardHub = function() {
            return {
                activeMetric: 'omzet',
                labels: {!! json_encode($owner_chart['labels'] ?? []) !!},
                series: {
                    omzet: {
                        label: 'Penjualan',
                        data: {!! json_encode($owner_chart['omzet'] ?? []) !!},
                        bg: 'rgba(37, 99, 235, 0.85)',
                        hover: '#1d4ed8',
                    },
                    orders: {
                        label: 'Pesanan Selesai',
                        data: {!! json_encode($owner_chart['orders'] ?? []) !!},
                        bg: 'rgba(16, 185, 129, 0.85)',
                        hover: '#059669',
                    }
                },

                init() {
                    this.$nextTick(() => {
                        this.initChart();
                    });
                },

                destroy() {
                    if (ownerChartInstance) {
                        ownerChartInstance.destroy();
                        ownerChartInstance = null;
                    }
                },

                initChart() {
                    const canvas = document.getElementById('salesChart');
                    if (!canvas || typeof Chart === 'undefined') return;

                    const existingChart = Chart.getChart(canvas);
                    if (existingChart) existingChart.destroy();

                    const ctx = canvas.getContext('2d');
                    const current = this.series[this.activeMetric];

                    ownerChartInstance = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: this.labels,
                            datasets: [{
                                label: current.label,
                                data: current.data,
                                backgroundColor: current.bg,
                                hoverBackgroundColor: current.hover,
                                borderRadius: 6,
                                maxBarThickness: 28,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: 240,
                                easing: 'easeOutQuart'
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: '#0f172a',
                                    titleFont: { size: 11, weight: 'bold', family: "'Plus Jakarta Sans', sans-serif" },
                                    bodyFont: { size: 11, family: "'Plus Jakarta Sans', sans-serif" },
                                    padding: 8,
                                    cornerRadius: 6,
                                    callbacks: {
                                        label: (context) => {
                                            const activeSeries = this.series[this.activeMetric];
                                            const val = Number(context.raw || 0);
                                            if (this.activeMetric === 'omzet') {
                                                return activeSeries.label + ': Rp ' + val.toLocaleString('id-ID');
                                            }
                                            return activeSeries.label + ': ' + val.toLocaleString('id-ID') + ' transaksi';
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: {
                                        font: { size: 10, family: "'Plus Jakarta Sans', sans-serif" },
                                        color: '#64748b',
                                        maxRotation: 0,
                                        autoSkipPadding: 8,
                                    }
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#f1f5f9' },
                                    ticks: {
                                        font: { size: 10, family: "'Plus Jakarta Sans', sans-serif" },
                                        color: '#64748b',
                                        callback: (val) => {
                                            if (this.activeMetric === 'omzet') {
                                                if (val >= 1000000) return (val / 1000000).toFixed(1).replace(/\.0$/, '') + ' jt';
                                                if (val >= 1000) return Math.round(val / 1000) + ' rb';
                                                return val;
                                            }
                                            return Number.isInteger(val) ? val : '';
                                        }
                                    }
                                }
                            }
                        }
                    });
                },

                switchMetric(metric) {
                    const chart = ownerChartInstance || (typeof Chart !== 'undefined' ? Chart.getChart(document.getElementById('salesChart')) : null);
                    if (this.activeMetric === metric || !chart) return;
                    this.activeMetric = metric;
                    const current = this.series[metric];
                    const ds = chart.data.datasets[0];
                    ds.label = current.label;
                    ds.data = current.data;
                    ds.backgroundColor = current.bg;
                    ds.hoverBackgroundColor = current.hover;
                    chart.update();
                }
            };
        };

        document.addEventListener('livewire:navigating', function cleanupChart() {
            if (ownerChartInstance) {
                ownerChartInstance.destroy();
                ownerChartInstance = null;
            }
            const canvas = document.getElementById('salesChart');
            if (canvas && typeof Chart !== 'undefined') {
                const c = Chart.getChart(canvas);
                if (c) c.destroy();
            }
        }, { once: true });
    })();
</script>

<div class="space-y-4 w-full" x-data="dashboardHub()">

    {{-- 1. Ringkasan Toko (3 Kartu Kompak & Responsif) --}}
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="dash-grid-3">
            {{-- Nilai Stok --}}
            <a href="{{ route('admin.produk.index') }}"
               class="px-4 py-3 sm:py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors group">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Nilai Stok</p>
                    <p class="text-[11px] text-slate-400 md:hidden mt-0.5 tabular-nums">
                        {{ number_format($total_produk, 0, ',', '.') }} produk &middot; {{ number_format($owner_total_stok_fisik, 0, ',', '.') }} pcs
                    </p>
                    <p class="hidden md:block text-lg font-bold text-slate-900 tabular-nums mt-0.5 truncate">
                        {{ format_rupiah($owner_nilai_stok) }}
                    </p>
                    <p class="hidden md:block text-[11px] text-slate-400 mt-0.5 tabular-nums truncate">
                        {{ number_format($total_produk, 0, ',', '.') }} produk &middot; {{ number_format($owner_total_stok_fisik, 0, ',', '.') }} pcs
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="md:hidden text-sm font-bold text-slate-900 tabular-nums">
                        {{ format_rupiah($owner_nilai_stok) }}
                    </span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-slate-500 transition-colors"></i>
                </div>
            </a>

            {{-- Barang Masuk --}}
            <a href="{{ route('admin.produk.index', ['tab' => 'barang-masuk', 'period' => 'this_month']) }}"
               class="px-4 py-3 sm:py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors group">
                @php
                    $bmMainText = $owner_restok_bulan_nilai > 0
                        ? format_rupiah($owner_restok_bulan_nilai)
                        : number_format($owner_restok_bulan_unit, 0, ',', '.') . ' pcs';
                    $bmSubText = $owner_restok_bulan_unit > 0
                        ? 'Bulan ini · ' . number_format($owner_restok_bulan_unit, 0, ',', '.') . ' pcs'
                        : 'Bulan ini · kosong';
                @endphp
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Barang Masuk</p>
                    <p class="text-[11px] text-slate-400 md:hidden mt-0.5 tabular-nums">
                        {{ $bmSubText }}
                    </p>
                    <p class="hidden md:block text-lg font-bold text-slate-900 tabular-nums mt-0.5 truncate">
                        {{ $bmMainText }}
                    </p>
                    <p class="hidden md:block text-[11px] text-slate-400 mt-0.5 tabular-nums truncate">
                        {{ $bmSubText }}
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="md:hidden text-sm font-bold text-slate-900 tabular-nums">
                        {{ $bmMainText }}
                    </span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-slate-500 transition-colors"></i>
                </div>
            </a>

            {{-- Pesanan Aktif --}}
            <a href="{{ route('admin.owner.transaksi-karyawan.index', ['status' => 'aktif', 'period' => 'all']) }}"
               class="px-4 py-3 sm:py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors group">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Pesanan Aktif</p>
                    <p class="text-[11px] text-slate-400 md:hidden mt-0.5 tabular-nums">
                        {{ $owner_pesanan_aktif_count > 0 ? format_rupiah($owner_pesanan_aktif_nilai) : 'Tidak ada' }}
                    </p>
                    <p class="hidden md:block text-lg font-bold text-slate-900 tabular-nums mt-0.5 truncate">
                        {{ number_format($owner_pesanan_aktif_count, 0, ',', '.') }} pesanan
                    </p>
                    <p class="hidden md:block text-[11px] text-slate-400 mt-0.5 tabular-nums truncate">
                        {{ $owner_pesanan_aktif_count > 0 ? format_rupiah($owner_pesanan_aktif_nilai) : 'Tidak ada' }}
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="md:hidden text-sm font-bold text-slate-900 tabular-nums">
                        {{ number_format($owner_pesanan_aktif_count, 0, ',', '.') }} pesanan
                    </span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-slate-500 transition-colors"></i>
                </div>
            </a>
        </div>
    </section>

    {{-- 2. Performa Penjualan & Grafik --}}
    <section class="space-y-3">
        <div class="flex items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <h2 class="text-sm font-bold text-slate-900">Penjualan</h2>

                @if ($period_growth_pct !== null && $period_comp_label)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold tabular-nums {{ $period_growth_pct >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                        <i class="fa-solid {{ $period_growth_pct >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }} text-[10px]"></i>
                        <span>{{ $period_growth_pct >= 0 ? '+' : '' }}{{ number_format($period_growth_pct, 1, ',', '.') }}% vs {{ $period_comp_label }}</span>
                    </span>
                @endif
            </div>

            {{-- Mobile: Dropdown Periode Clean --}}
            <div class="relative sm:hidden shrink-0"
                 x-data="{ periodOpen: false }"
                 @click.outside="periodOpen = false"
                 @keydown.escape.window="periodOpen = false">
                <button type="button"
                        @click="periodOpen = !periodOpen"
                        :aria-expanded="periodOpen"
                        class="h-8 px-2.5 rounded-xl bg-white border border-slate-200/90 text-xs font-semibold text-slate-800 shadow-2xs inline-flex items-center gap-2 cursor-pointer">
                    <i class="fa-regular fa-calendar text-slate-400 text-[11px]"></i>
                    <span>{{ $ownerPeriods[$selected_period] ?? '30 Hari' }}</span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-150"
                       :class="{ 'rotate-180': periodOpen }"></i>
                </button>

                <div x-show="periodOpen"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="absolute right-0 mt-1.5 w-40 bg-white rounded-xl border border-slate-200 shadow-lg p-1 z-40 space-y-0.5">
                    @foreach ($ownerPeriods as $key => $label)
                        <a href="{{ route('admin.dashboard', ['period' => $key]) }}"
                           @click="periodOpen = false"
                           class="flex items-center justify-between px-2.5 py-2 rounded-lg text-xs transition-colors {{ $selected_period === $key ? 'bg-slate-100 text-slate-900 font-semibold' : 'text-slate-600 hover:bg-slate-50 font-medium' }}">
                            <span>{{ $label }}</span>
                            @if ($selected_period === $key)
                                <i class="fa-solid fa-check text-[10px] text-slate-900"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Desktop: Segmented Periode --}}
            <div class="hidden sm:inline-flex items-center gap-1 p-1 bg-slate-200/60 rounded-xl shrink-0">
                @foreach ($ownerPeriods as $key => $label)
                    <a href="{{ route('admin.dashboard', ['period' => $key]) }}"
                       class="px-2.5 py-1.5 rounded-lg text-xs whitespace-nowrap transition-all {{ $selected_period === $key ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- 4 KPI Keuangan Periode Terpilih --}}
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="dash-grid-4">
                {{-- Penjualan --}}
                <div class="p-3.5 sm:p-4 space-y-1">
                    <p class="text-[11px] sm:text-xs font-medium text-slate-500 truncate">Penjualan</p>
                    <p class="text-base sm:text-xl font-bold text-slate-900 tracking-tight tabular-nums truncate">
                        {{ format_rupiah($period_omzet) }}
                    </p>
                    <p class="text-[11px] text-slate-400 tabular-nums truncate">
                        {{ $period_completed_pesanan > 0 ? number_format($period_completed_pesanan, 0, ',', '.') . ' selesai · ' . number_format($period_unit_terjual, 0, ',', '.') . ' pcs' : 'Belum ada' }}
                    </p>
                </div>

                {{-- Laba Kotor --}}
                <div class="p-3.5 sm:p-4 space-y-1">
                    <p class="text-[11px] sm:text-xs font-medium text-slate-500 truncate">Laba Kotor</p>
                    <p class="text-base sm:text-xl font-bold tracking-tight tabular-nums truncate {{ $labaColor }}">
                        {{ $labaPrefix }}{{ format_rupiah(abs($period_laba)) }}
                    </p>
                    <p class="text-[11px] text-slate-400 tabular-nums truncate">
                        Margin {{ number_format($period_margin, 1, ',', '.') }}%
                        @if ($period_unpriced_count > 0)
                            <span class="text-amber-600 font-medium">&middot; {{ $period_unpriced_count }} tanpa modal</span>
                        @endif
                    </p>
                </div>

                {{-- Rata-rata --}}
                <div class="p-3.5 sm:p-4 space-y-1">
                    <p class="text-[11px] sm:text-xs font-medium text-slate-500 truncate">Rata-rata</p>
                    <p class="text-base sm:text-xl font-bold text-slate-900 tracking-tight tabular-nums truncate">
                        {{ format_rupiah($period_aov) }}
                    </p>
                    <p class="text-[11px] text-slate-400 truncate tabular-nums">
                        {{ $period_completed_pesanan > 0 ? 'Per transaksi' : 'Belum ada' }}
                    </p>
                </div>

                {{-- Pesanan Masuk --}}
                <div class="p-3.5 sm:p-4 space-y-1">
                    <p class="text-[11px] sm:text-xs font-medium text-slate-500 truncate">Pesanan Masuk</p>
                    <p class="text-base sm:text-xl font-bold text-slate-900 tracking-tight tabular-nums">
                        {{ number_format($period_total_pesanan, 0, ',', '.') }}
                    </p>
                    <p class="text-[11px] text-slate-400 truncate tabular-nums">
                        @if ($period_aktif_pesanan > 0 || $period_cancelled_pesanan > 0)
                            {{ number_format($period_aktif_pesanan, 0, ',', '.') }} aktif &middot; {{ number_format($period_cancelled_pesanan, 0, ',', '.') }} batal
                        @elseif ($period_total_pesanan > 0)
                            Semua selesai
                        @else
                            Belum ada
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- Grafik Penjualan --}}
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-baseline gap-2 min-w-0">
                    <h3 class="text-sm font-bold text-slate-900 truncate">Grafik Penjualan</h3>
                    @if (!empty($owner_chart['subtitle']))
                        <span class="text-[11px] text-slate-400 shrink-0">{{ $owner_chart['subtitle'] }}</span>
                    @endif
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    @if ($hasChartActivity)
                        <div class="inline-flex rounded-lg bg-slate-100 p-0.5 border border-slate-200/70 text-[11px]">
                            <button type="button"
                                    @click="switchMetric('omzet')"
                                    :class="activeMetric === 'omzet' ? 'bg-white text-slate-900 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2 py-1 rounded-md transition-all cursor-pointer">
                                Penjualan
                            </button>
                            <button type="button"
                                    @click="switchMetric('orders')"
                                    :class="activeMetric === 'orders' ? 'bg-white text-slate-900 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2 py-1 rounded-md transition-all cursor-pointer">
                                Pesanan
                            </button>
                        </div>
                    @endif

                    <a href="{{ $period_report_url }}"
                       class="text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 transition-colors shrink-0">
                        <span>Laporan</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>
            </div>

            @if ($hasChartActivity)
                <div class="h-56 sm:h-64 w-full">
                    <canvas id="salesChart"></canvas>
                </div>
            @else
                <div class="py-8 text-center text-xs text-slate-400">
                    Belum ada penjualan pada periode ini
                </div>
            @endif
        </div>
    </section>

    {{-- 3. Transaksi Terbaru & Stok Menipis --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        {{-- Transaksi Terbaru --}}
        <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden"
                 x-data="{
                     orderTab: 'all',
                     moreUrls: {
                         all: '{{ $ownerOrderTabs['all']['more_url'] }}',
                         aktif: '{{ $ownerOrderTabs['aktif']['more_url'] }}',
                         completed: '{{ $ownerOrderTabs['completed']['more_url'] }}'
                     }
                 }">
            <div class="px-4 py-3 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-900">Transaksi Terbaru</h3>
                    <a :href="moreUrls[orderTab]"
                       href="{{ route('admin.owner.transaksi-karyawan.index') }}"
                       class="sm:hidden text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 transition-colors shrink-0">
                        <span>Semua</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-3">
                    <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs w-full sm:w-auto">
                        @foreach ($ownerOrderTabs as $tabKey => $tabCfg)
                            <button type="button"
                                    @click="orderTab = '{{ $tabKey }}'"
                                    :class="orderTab === '{{ $tabKey }}' ? 'bg-white text-slate-900 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="flex-1 sm:flex-none px-2.5 py-1 rounded-md transition-all cursor-pointer text-center">
                                {{ $tabCfg['label'] }}
                            </button>
                        @endforeach
                    </div>

                    <a :href="moreUrls[orderTab]"
                       href="{{ route('admin.owner.transaksi-karyawan.index') }}"
                       class="hidden sm:inline-flex text-xs font-semibold text-blue-600 hover:text-blue-700 items-center gap-1 transition-colors shrink-0">
                        <span>Semua</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>
            </div>

            @foreach ($ownerOrderTabs as $tabKey => $tabCfg)
                <div x-show="orderTab === '{{ $tabKey }}'" @if($tabKey !== 'all') x-cloak @endif>
                    <div class="divide-y divide-slate-100">
                        @forelse ($tabCfg['items'] as $pesanan)
                            @php
                                $badge = $statusBadgeMap[$pesanan->status] ?? [
                                    'label' => $pesanan->status_label,
                                    'class' => 'bg-slate-50 text-slate-600 border-slate-200',
                                ];
                                $firstDetail = $pesanan->details->first();
                                $itemsSummary = $firstDetail ? ($firstDetail->helm->nama_helm ?? ($firstDetail->nama_helm ?? 'Helm')) : 'Produk';
                                $extraCount = max(0, $pesanan->details->count() - 1);
                                $isOverdue = in_array($pesanan->status, ['ready', 'unpaid_pickup'], true)
                                    && $pesanan->batas_ambil
                                    && $pesanan->batas_ambil->lt(today());
                            @endphp
                            <a href="{{ route('admin.owner.transaksi-karyawan.show', $pesanan->id_pesanan) }}"
                               class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors group">
                                <div class="min-w-0 space-y-1 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-xs sm:text-sm font-semibold text-slate-900 group-hover:text-blue-600 transition-colors truncate">
                                            {{ $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pelanggan') }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold border {{ $badge['class'] }} shrink-0">
                                            {{ $badge['label'] }}
                                        </span>
                                        @if ($isOverdue)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/80 shrink-0">
                                                Lewat batas
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-[11px] sm:text-xs text-slate-400 truncate tabular-nums">
                                        {{ $itemsSummary }}{{ $extraCount > 0 ? ' +' . $extraCount : '' }}
                                        &middot; {{ $pesanan->created_at ? $pesanan->created_at->translatedFormat('d M, H:i') : '-' }}
                                        &middot; {{ $pesanan->metode_bayar_label }}
                                    </p>
                                </div>

                                <div class="shrink-0 flex items-center gap-2">
                                    <span class="text-xs sm:text-sm font-bold text-slate-900 tabular-nums whitespace-nowrap">
                                        {{ format_rupiah($pesanan->grand_total) }}
                                    </span>
                                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-slate-500 transition-colors shrink-0"></i>
                                </div>
                            </a>
                        @empty
                            <div class="py-10 px-4 text-center text-xs text-slate-400">
                                {{ $tabCfg['empty_title'] }}
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Stok Menipis --}}
        <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden"
                 x-data="{
                     stokTab: 'all',
                     kelolaUrls: {
                         all: '{{ route('admin.produk.index', ['stok_filter' => $ownerStokTabs['all']['filter']]) }}',
                         habis: '{{ route('admin.produk.index', ['stok_filter' => $ownerStokTabs['habis']['filter']]) }}',
                         menipis: '{{ route('admin.produk.index', ['stok_filter' => $ownerStokTabs['menipis']['filter']]) }}'
                     }
                 }">
            <div class="px-4 py-3 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <h3 class="text-sm font-bold text-slate-900 truncate">Stok Menipis</h3>
                        @if ($total_stok_kritis > 0)
                            <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-rose-50 text-rose-600 tabular-nums shrink-0">
                                {{ number_format($total_stok_kritis, 0, ',', '.') }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 shrink-0">
                                Aman
                            </span>
                        @endif
                    </div>
                    <a :href="kelolaUrls[stokTab]"
                       href="{{ route('admin.produk.index', ['stok_filter' => 'kritis_habis']) }}"
                       class="sm:hidden text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 shrink-0">
                        <span>Kelola</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-2.5">
                    <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs w-full sm:w-auto">
                        @foreach ($ownerStokTabs as $sKey => $sCfg)
                            <button type="button"
                                    @click="stokTab = '{{ $sKey }}'"
                                    :class="stokTab === '{{ $sKey }}' ? 'bg-white text-slate-900 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="flex-1 sm:flex-none px-2 py-1 rounded-md transition-all cursor-pointer tabular-nums text-center">
                                {{ $sCfg['label'] }}
                            </button>
                        @endforeach
                    </div>

                    <a :href="kelolaUrls[stokTab]"
                       href="{{ route('admin.produk.index', ['stok_filter' => 'kritis_habis']) }}"
                       class="hidden sm:inline-flex text-xs font-semibold text-blue-600 hover:text-blue-700 items-center gap-1 transition-colors shrink-0">
                        <span>Kelola</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>
            </div>

            @foreach ($ownerStokTabs as $sKey => $sCfg)
                <div x-show="stokTab === '{{ $sKey }}'" @if($sKey !== 'all') x-cloak @endif>
                    <div class="divide-y divide-slate-100">
                        @forelse ($sCfg['items'] as $helm)
                            @php
                                $habisCount = (int) ($helm->varian_habis_count ?? 0);
                                $menipisCount = (int) ($helm->varian_menipis_count ?? 0);
                                $firstVarian = $helm->varians->first();
                                $firstLabel = $firstVarian
                                    ? ($firstVarian->warna . ' ' . $firstVarian->ukuran . ($firstVarian->stok > 0 ? ' (' . $firstVarian->stok . ')' : ''))
                                    : '-';
                                $otherVarians = max(0, $helm->varians->count() - 1);
                            @endphp
                            <a href="{{ route('admin.produk.edit', $helm->id_helm) }}"
                               class="px-4 py-3 flex items-center gap-3 hover:bg-slate-50/70 transition-colors group">
                                <div class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0">
                                    @if ($helm->gambar_url)
                                        <img src="{{ $helm->gambar_url }}" alt="{{ $helm->nama_helm }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-slate-400">
                                            <i class="fa-solid fa-helmet-safety text-xs"></i>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0">
                                    <p class="text-xs sm:text-sm font-semibold text-slate-900 group-hover:text-blue-600 transition-colors truncate">
                                        {{ $helm->nama_helm }}
                                    </p>
                                    <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5 truncate">
                                        {{ $firstLabel }}{{ $otherVarians > 0 ? ' +' . $otherVarians . ' varian' : '' }}
                                    </p>
                                </div>

                                <div class="shrink-0 tabular-nums">
                                    @if ($sKey === 'habis' || ($sKey === 'all' && $habisCount > 0))
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 inline-block">
                                            {{ $habisCount }} habis
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 inline-block">
                                            {{ $menipisCount }} menipis
                                        </span>
                                    @endif
                                </div>
                            </a>
                        @empty
                            <div class="py-10 px-4 text-center text-xs text-slate-400">
                                {{ $sCfg['empty_title'] }}
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach

            <div class="px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span class="tabular-nums">{{ number_format($varian_habis_count, 0, ',', '.') }} habis &middot; {{ number_format($varian_menipis_count, 0, ',', '.') }} menipis</span>
                <a href="{{ route('admin.produk.index', ['tab' => 'barang-masuk']) }}"
                   class="font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 shrink-0">
                    <span>Barang Masuk</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </section>

    </div>

</div>
@endif

@endsection
