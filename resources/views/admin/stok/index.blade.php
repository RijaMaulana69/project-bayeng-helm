@extends('layouts.admin')

@section('title', 'Stok Barang')
@section('page-title', 'Stok Barang')

@section('content')
@php
    $sizePriority = ['XS' => 1, 'S' => 2, 'M' => 3, 'L' => 4, 'XL' => 5, 'XXL' => 6, 'ALL SIZE' => 7];

    $activeStatus = $stokFilter ?: 'all';
    $hasRakFilter = $search || $idMerk || ($activeStatus !== 'all');

    $statusTabs = [
        ['id' => 'all',     'label' => 'Semua',   'count' => $totalVarian],
        ['id' => 'habis',   'label' => 'Habis',   'count' => $habisCount],
        ['id' => 'menipis', 'label' => 'Menipis', 'count' => $menipisCount],
        ['id' => 'aman',    'label' => 'Aman',    'count' => $amanCount],
    ];

    if ($perluRestokCount > 0 || $activeStatus === 'kritis_habis') {
        array_splice($statusTabs, 1, 0, [[
            'id' => 'kritis_habis',
            'label' => 'Perlu Ditambah',
            'count' => $perluRestokCount,
        ]]);
    }

    $initialExpandedHelm = ($tab === 'rak' && $helms->count() > 0 && $helms->count() <= 2)
        ? $helms->first()->id_helm
        : null;

    $periodeLabel = match ($periode) {
        'hari_ini'  => 'Hari ini',
        'bulan_ini' => now()->translatedFormat('F Y'),
        'tanggal'   => $tanggal ? \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y') : 'Semua waktu',
        'bulan'     => \Carbon\Carbon::createFromFormat('Y-m', $bulan)->translatedFormat('F Y'),
        default     => 'Semua waktu',
    };
@endphp

<div class="space-y-3.5 w-full"
     x-data="{
        expandedHelm: {{ $initialExpandedHelm ? (int) $initialExpandedHelm : 'null' }},
        sheetOpen: false,
        sheetStep: 'form',
        openedFromList: false,
        showAllSheetVariants: false,
        submitting: false,
        activeHelm: {
            id_helm: '',
            nama_helm: '',
            merk: '',
            gambar: '',
            stok_total: 0,
            varians: []
        },
        item: {
            id_varian: '',
            nama_helm: '',
            merk: '',
            gambar: '',
            warna: '',
            hex: '#cbd5e1',
            ukuran: '',
            stok_sekarang: 0
        },
        jumlah: 1,
        keterangan: '',

        handleHelmClick(helmData) {
            if (window.innerWidth < 768) {
                this.activeHelm = helmData;
                this.showAllSheetVariants = false;
                this.sheetStep = 'variants';
                this.openedFromList = true;
                this.submitting = false;
                this.sheetOpen = true;
            } else {
                this.expandedHelm = (this.expandedHelm === helmData.id_helm) ? null : helmData.id_helm;
            }
        },

        openRestok(data, fromList = false) {
            this.item = data;
            this.jumlah = 1;
            this.keterangan = '';
            this.submitting = false;
            this.openedFromList = fromList;
            this.sheetStep = 'form';
            this.sheetOpen = true;
            this.$nextTick(() => {
                if (this.$refs.jumlahInput && window.innerWidth >= 768) {
                    this.$refs.jumlahInput.focus();
                    this.$refs.jumlahInput.select();
                }
            });
        },

        backToVariants() {
            if (this.submitting) return;
            this.sheetStep = 'variants';
        },

        closeSheet() {
            if (this.submitting) return;
            this.sheetOpen = false;
        },

        ubahJumlah(delta) {
            const current = parseInt(this.jumlah) || 0;
            this.jumlah = Math.min(9999, Math.max(1, current + delta));
        },

        pilihJumlah(val) {
            this.jumlah = Math.min(9999, Math.max(1, parseInt(val) || 1));
        },

        get stokSesudah() {
            const awal = parseInt(this.item.stok_sekarang) || 0;
            const tambah = Math.max(0, parseInt(this.jumlah) || 0);
            return awal + tambah;
        }
     }">

    {{-- Validasi Form Error --}}
    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-xl px-4 py-3 text-xs flex items-start gap-2.5">
            <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500"></i>
            <div>
                <p class="font-semibold">Stok belum tersimpan. Periksa kembali data yang diisi:</p>
                <ul class="list-disc list-inside mt-1 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- 1. Ringkasan Stok --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3">
        <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[11px] font-medium text-slate-500 block">Total Stok</span>
                <p class="text-lg sm:text-xl font-extrabold tracking-tight text-slate-900 mt-0.5 tabular-nums">
                    {{ number_format($totalUnitFisik, 0, ',', '.') }} <span class="text-xs font-normal text-slate-400">pcs</span>
                </p>
                <p class="text-[11px] text-slate-400 mt-0.5">
                    {{ $totalModelHelm }} model &middot; {{ $totalVarian }} varian
                </p>
            </div>
            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-boxes-stacked text-xs"></i>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[11px] font-medium text-slate-500 block">Perlu Ditambah</span>
                <p class="text-lg sm:text-xl font-extrabold tracking-tight mt-0.5 tabular-nums {{ $perluRestokCount > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                    {{ $perluRestokCount }} <span class="text-xs font-normal text-slate-400">varian</span>
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    @if($perluRestokCount > 0)
                        {{ $habisCount }} habis &middot; {{ $menipisCount }} menipis
                    @else
                        Semua ukuran aman
                    @endif
                </p>
            </div>
            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $perluRestokCount > 0 ? 'bg-rose-50 text-rose-500' : 'bg-emerald-50 text-emerald-600' }}">
                <i class="fa-solid {{ $perluRestokCount > 0 ? 'fa-triangle-exclamation' : 'fa-circle-check' }} text-xs"></i>
            </div>
        </div>

        <div class="col-span-2 sm:col-span-1 bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs flex items-center sm:items-start justify-between gap-2">
            <div class="min-w-0 flex sm:block items-baseline justify-between flex-1 gap-2">
                <div>
                    <span class="text-[11px] font-medium text-slate-500 block">Masuk Hari Ini</span>
                    <p class="text-lg sm:text-xl font-extrabold tracking-tight text-slate-900 mt-0.5 tabular-nums">
                        {{ $restokHariIniUnit > 0 ? '+' : '' }}{{ number_format($restokHariIniUnit, 0, ',', '.') }} <span class="text-xs font-normal text-slate-400">pcs</span>
                    </p>
                </div>
                <p class="text-[11px] text-slate-400 sm:mt-0.5">
                    Bulan ini {{ $restokBulanIniUnit > 0 ? '+' . number_format($restokBulanIniUnit, 0, ',', '.') . ' pcs' : '0 pcs' }}
                </p>
            </div>
            <div class="hidden sm:flex w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 items-center justify-center shrink-0">
                <i class="fa-solid fa-arrow-trend-up text-xs"></i>
            </div>
        </div>
    </div>

    {{-- 2. Navigasi Tab Utama --}}
    <div class="grid grid-cols-2 gap-1 p-1 bg-slate-200/70 rounded-xl text-xs font-medium">
        <a href="{{ route('admin.stok.index') }}"
           class="py-2 text-center rounded-lg transition-all flex items-center justify-center gap-1.5 {{ $tab === 'rak' ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Daftar Stok</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] leading-none {{ $tab === 'rak' ? 'bg-slate-900 text-white' : 'bg-slate-300/80 text-slate-700' }}">
                {{ $totalModelHelm }}
            </span>
        </a>

        <a href="{{ route('admin.stok.index', ['tab' => 'riwayat']) }}"
           class="py-2 text-center rounded-lg transition-all flex items-center justify-center gap-1.5 {{ $tab === 'riwayat' ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Riwayat Masuk</span>
            @if($stok_masuks->total() > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] leading-none {{ $tab === 'riwayat' ? 'bg-slate-900 text-white' : 'bg-slate-300/80 text-slate-700' }}">
                    {{ $stok_masuks->total() }}
                </span>
            @endif
        </a>
    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 1: DAFTAR STOK                                                        --}}
    {{-- ========================================================================= --}}
    @if ($tab === 'rak')
        {{-- Pencarian & Filter --}}
        <div class="space-y-2">
            <form method="GET" action="{{ route('admin.stok.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                @if($activeStatus !== 'all')
                    <input type="hidden" name="stok_filter" value="{{ $activeStatus }}">
                @endif

                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari nama helm, merk, warna, atau ukuran..."
                           class="w-full h-9 sm:h-10 pl-9 pr-8 rounded-xl bg-white border border-slate-200/90 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-slate-400 transition-colors">
                    @if($search)
                        <a href="{{ route('admin.stok.index', array_filter(['stok_filter' => $activeStatus !== 'all' ? $activeStatus : null, 'merk' => $idMerk])) }}"
                           class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs p-1"
                           title="Hapus pencarian">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <select name="merk"
                            onchange="this.form.submit()"
                            class="h-9 sm:h-10 px-3 text-xs rounded-xl bg-white border border-slate-200/90 text-slate-700 focus:outline-none focus:border-slate-400 cursor-pointer flex-1 sm:w-44">
                        <option value="all">Semua Merk</option>
                        @foreach ($merks as $m)
                            <option value="{{ $m->id_merk }}" {{ $idMerk == $m->id_merk ? 'selected' : '' }}>
                                {{ $m->nama_merk }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit"
                            class="h-9 sm:h-10 px-4 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition-colors cursor-pointer shrink-0">
                        Cari
                    </button>
                </div>
            </form>

            {{-- Filter Kondisi Stok --}}
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                    @foreach($statusTabs as $st)
                        @php
                            $isActive = ($activeStatus === $st['id']);
                            $stParams = array_filter(['search' => $search, 'merk' => $idMerk]);
                            if ($st['id'] !== 'all') {
                                $stParams['stok_filter'] = $st['id'];
                            }
                        @endphp
                        <a href="{{ route('admin.stok.index', $stParams) }}"
                           class="px-3 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors inline-flex items-center gap-1.5 {{ $isActive ? 'bg-slate-900 text-white font-semibold' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80 font-medium' }}">
                            <span>{{ $st['label'] }}</span>
                            <span class="text-[11px] tabular-nums {{ $isActive ? 'text-slate-300' : ($st['id'] === 'habis' && $st['count'] > 0 ? 'text-rose-600 font-semibold' : ($st['id'] === 'menipis' && $st['count'] > 0 ? 'text-amber-600 font-semibold' : 'text-slate-400')) }}">
                                {{ $st['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>

                @if($hasRakFilter)
                    <a href="{{ route('admin.stok.index') }}"
                       class="text-xs font-medium text-slate-500 hover:text-slate-900 whitespace-nowrap shrink-0 px-1 inline-flex items-center gap-1">
                        <i class="fa-solid fa-xmark text-[10px]"></i>
                        <span>Hapus filter</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Daftar Helm Ringkas (1 List Terpadu — Desktop: Accordion Ringkas, Mobile: Bottom Sheet 2 Langkah) --}}
        @if ($helms->count() > 0)
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-2xs divide-y divide-slate-100 overflow-hidden">
                @foreach ($helms as $helm)
                    @php
                        $merkNama = $helm->merk->nama_merk ?? 'Helm';
                        $kategoriNama = $helm->kategori->nama_kategori ?? null;
                        $habisVarianCount = (int) ($helm->varian_habis_count ?? $helm->varians->where('stok', '<=', 0)->count());
                        $menipisVarianCount = (int) ($helm->varian_menipis_count ?? $helm->varians->where('stok', '>', 0)->where('stok', '<=', 3)->count());

                        $helmTextMatches = $search && (
                            stripos($helm->nama_helm ?? '', $search) !== false ||
                            stripos($merkNama, $search) !== false ||
                            ($kategoriNama && stripos($kategoriNama, $search) !== false)
                        );

                        $allSortedVarians = $helm->varians->sortBy(function ($item) use ($sizePriority, $activeStatus) {
                            $u = strtoupper(trim($item->ukuran));
                            if ($activeStatus === 'menipis') {
                                $urgentRank = ($item->stok > 0 && $item->stok <= 3) ? 0 : ($item->stok <= 0 ? 1 : 2);
                            } else {
                                $urgentRank = $item->stok <= 0 ? 0 : ($item->stok <= 3 ? 1 : 2);
                            }
                            return sprintf('%d-%s-%02d-%s', $urgentRank, strtolower($item->warna), $sizePriority[$u] ?? 99, $u);
                        })->values();

                        $matchingVarians = $allSortedVarians->filter(function ($v) use ($activeStatus, $search, $helmTextMatches) {
                            $statusMatch = match ($activeStatus) {
                                'habis'        => $v->stok <= 0,
                                'menipis'      => $v->stok > 0 && $v->stok <= 3,
                                'kritis_habis' => $v->stok <= 3,
                                'aman'         => $v->stok > 3,
                                default        => true,
                            };

                            if (!$statusMatch) {
                                return false;
                            }

                            if ($search && !$helmTextMatches) {
                                return stripos($v->warna ?? '', $search) !== false ||
                                       stripos($v->ukuran ?? '', $search) !== false;
                            }

                            return true;
                        })->values();

                        $totalVarianHelm = $allSortedVarians->count();
                        $matchingIds = $matchingVarians->pluck('id_varian')->all();
                        $hasHiddenByFilter = $matchingVarians->count() > 0 && $matchingVarians->count() < $totalVarianHelm;

                        $variansPayload = $allSortedVarians->map(function ($v) use ($helm, $merkNama, $warnaColors, $matchingIds) {
                            return [
                                'id_varian' => $v->id_varian,
                                'nama_helm' => $helm->nama_helm,
                                'merk' => $merkNama,
                                'gambar' => $helm->gambar_url,
                                'warna' => $v->warna,
                                'hex' => $warnaColors[$v->warna] ?? '#cbd5e1',
                                'ukuran' => $v->ukuran,
                                'stok_sekarang' => (int) $v->stok,
                                'matched' => in_array($v->id_varian, $matchingIds, true),
                            ];
                        })->values()->all();

                        $helmPayload = [
                            'id_helm' => $helm->id_helm,
                            'nama_helm' => $helm->nama_helm,
                            'merk' => $merkNama,
                            'gambar' => $helm->gambar_url,
                            'stok_total' => (int) $helm->stok,
                            'has_hidden' => $hasHiddenByFilter,
                            'matched_count' => $matchingVarians->count(),
                            'total_count' => $totalVarianHelm,
                            'varians' => $variansPayload,
                        ];
                    @endphp

                    <div x-data="{ showAllDesktopVariants: false }">
                        {{-- Baris Utama Helm (Ringkas, 1 Ketukan) --}}
                        <button type="button"
                                @click="handleHelmClick({{ \Illuminate\Support\Js::from($helmPayload) }})"
                                class="w-full px-3.5 py-2.5 sm:px-4 sm:py-3 flex items-center justify-between gap-3 hover:bg-slate-50/80 active:bg-slate-100/70 transition-colors text-left cursor-pointer"
                                :class="expandedHelm === {{ $helm->id_helm }} ? 'md:bg-slate-50/80' : ''">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <img src="{{ $helm->gambar_url }}"
                                     alt="{{ $helm->nama_helm }}"
                                     class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/80 object-cover shrink-0">

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs sm:text-sm font-bold text-slate-900 truncate">
                                            {{ $helm->nama_helm }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] sm:text-xs text-slate-500 truncate mt-0.5 tabular-nums">
                                        <span class="font-medium text-slate-600">{{ $merkNama }}</span>
                                        <span class="text-slate-300 mx-1">&middot;</span>
                                        Rp {{ number_format($helm->harga_jual, 0, ',', '.') }}
                                        <span class="text-slate-300 mx-1">&middot;</span>
                                        {{ number_format((int) $helm->stok, 0, ',', '.') }} pcs
                                    </p>
                                </div>
                            </div>

                            <div class="shrink-0 flex items-center gap-2.5">
                                <div class="text-right">
                                    @if($activeStatus === 'habis' && $habisVarianCount > 0)
                                        <span class="text-[11px] sm:text-xs font-semibold text-rose-600">
                                            {{ $habisVarianCount }} habis
                                        </span>
                                    @elseif($activeStatus === 'menipis' && $menipisVarianCount > 0)
                                        <span class="text-[11px] sm:text-xs font-semibold text-amber-600">
                                            {{ $menipisVarianCount }} menipis
                                        </span>
                                    @elseif($habisVarianCount > 0 || $menipisVarianCount > 0)
                                        <div class="flex items-center gap-1 text-[11px] sm:text-xs font-semibold">
                                            @if($habisVarianCount > 0)
                                                <span class="text-rose-600">{{ $habisVarianCount }} habis</span>
                                            @endif
                                            @if($habisVarianCount > 0 && $menipisVarianCount > 0)
                                                <span class="text-slate-300">&middot;</span>
                                            @endif
                                            @if($menipisVarianCount > 0)
                                                <span class="text-amber-600">{{ $menipisVarianCount }} menipis</span>
                                            @endif
                                        </div>
                                    @elseif($totalVarianHelm > 0)
                                        <span class="text-[11px] sm:text-xs font-medium text-emerald-600">
                                            Aman
                                        </span>
                                    @else
                                        <span class="text-[11px] text-slate-400">0 varian</span>
                                    @endif
                                </div>

                                {{-- Indikator Buka (Chevron kanan di mobile, bawah/putar di desktop) --}}
                                <span class="md:hidden inline-flex items-center text-[10px] text-slate-400">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </span>
                                <span class="hidden md:inline-flex items-center text-[10px] text-slate-400 transition-transform duration-150"
                                      :class="expandedHelm === {{ $helm->id_helm }} ? 'rotate-180 text-slate-700' : ''">
                                    <i class="fa-solid fa-chevron-down"></i>
                                </span>
                            </div>
                        </button>

                        {{-- Panel Varian Inline Desktop (>= 768px) --}}
                        <div class="hidden md:block bg-slate-50/70 border-t border-slate-100 px-4 py-3"
                             x-show="expandedHelm === {{ $helm->id_helm }}"
                             x-cloak>
                            @if($totalVarianHelm > 0)
                                @php
                                    $desktopDisplayVarians = $hasHiddenByFilter ? $allSortedVarians : $matchingVarians;
                                @endphp
                                <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-1.5">
                                    @foreach($desktopDisplayVarians as $v)
                                        @php
                                            $hex = $warnaColors[$v->warna] ?? '#cbd5e1';
                                            $isZero = $v->stok <= 0;
                                            $isLow = $v->stok > 0 && $v->stok <= 3;
                                            $isMatched = in_array($v->id_varian, $matchingIds, true);

                                            $payload = [
                                                'id_varian' => $v->id_varian,
                                                'nama_helm' => $helm->nama_helm,
                                                'merk' => $merkNama,
                                                'gambar' => $helm->gambar_url,
                                                'warna' => $v->warna,
                                                'hex' => $hex,
                                                'ukuran' => $v->ukuran,
                                                'stok_sekarang' => (int) $v->stok,
                                            ];
                                        @endphp

                                        <button type="button"
                                                @if($hasHiddenByFilter && !$isMatched) x-show="showAllDesktopVariants" x-cloak @endif
                                                @click="openRestok({{ \Illuminate\Support\Js::from($payload) }}, false)"
                                                class="px-2.5 py-2 rounded-lg bg-white border text-left flex items-center justify-between gap-2 transition-colors cursor-pointer group {{ $isZero ? 'border-rose-200 hover:border-rose-400' : ($isLow ? 'border-amber-200 hover:border-amber-400' : 'border-slate-200/80 hover:border-slate-400') }}">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0"
                                                      style="background-color: {{ $hex }}"></span>
                                                <span class="text-xs font-medium text-slate-800 truncate">
                                                    {{ $v->warna }}
                                                </span>
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-700 shrink-0">
                                                    {{ $v->ukuran }}
                                                </span>
                                            </div>

                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <span class="text-[11px] tabular-nums {{ $isZero ? 'text-rose-600 font-semibold' : ($isLow ? 'text-amber-600 font-semibold' : 'text-slate-500 font-medium') }}">
                                                    {{ $isZero ? 'Habis' : $v->stok . ' pcs' }}
                                                </span>
                                                <span class="w-5 h-5 rounded bg-slate-100 group-hover:bg-slate-900 group-hover:text-white text-slate-600 flex items-center justify-center transition-colors">
                                                    <i class="fa-solid fa-plus text-[9px]"></i>
                                                </span>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>

                                @if($hasHiddenByFilter)
                                    <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
                                        <span>Menampilkan {{ $matchingVarians->count() }} dari {{ $totalVarianHelm }} varian</span>
                                        <button type="button"
                                                @click="showAllDesktopVariants = !showAllDesktopVariants"
                                                class="font-semibold text-slate-700 hover:text-slate-900 cursor-pointer">
                                            <span x-text="showAllDesktopVariants ? 'Sembunyikan varian lain' : 'Lihat semua ({{ $totalVarianHelm }})'"></span>
                                        </button>
                                    </div>
                                @endif
                            @else
                                <p class="text-xs text-slate-400">Belum ada varian warna atau ukuran.</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($helms->hasPages())
                <div class="p-3 bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                    {{ $helms->onEachSide(1)->links('partials.pagination-admin') }}
                </div>
            @endif
        @else
            <div class="py-10 px-4 text-center bg-white rounded-xl border border-slate-200/80 shadow-2xs space-y-2">
                <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                    <i class="fa-solid fa-helmet-safety text-sm"></i>
                </div>
                <p class="text-sm font-bold text-slate-800">Helm tidak ditemukan</p>
                <p class="text-xs text-slate-500 max-w-sm mx-auto">
                    Tidak ada helm yang cocok dengan pencarian atau filter yang dipilih.
                </p>
                @if($hasRakFilter)
                    <div class="pt-1">
                        <a href="{{ route('admin.stok.index') }}"
                           class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors">
                            Tampilkan Semua
                        </a>
                    </div>
                @endif
            </div>
        @endif

    {{-- ========================================================================= --}}
    {{-- TAB 2: RIWAYAT STOK MASUK                                                 --}}
    {{-- ========================================================================= --}}
    @elseif ($tab === 'riwayat')
        @php
            $hasRiwayatFilter = $search || ($periode !== 'all');
            $riwayatPeriodeTabs = [
                ['id' => 'all',       'label' => 'Semua'],
                ['id' => 'hari_ini',  'label' => 'Hari Ini'],
                ['id' => 'bulan_ini', 'label' => 'Bulan Ini'],
            ];
        @endphp

        {{-- Pencarian & Filter Periode --}}
        <div class="bg-white p-3 rounded-xl border border-slate-200/90 shadow-2xs space-y-2.5">
            <form method="GET" action="{{ route('admin.stok.index') }}" class="space-y-2">
                <input type="hidden" name="tab" value="riwayat">
                <input type="hidden" name="periode" id="riwayat-periode-input" value="{{ $periode }}">

                <div class="flex items-center gap-1.5">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari helm, warna, catatan, atau kasir..."
                               class="w-full h-9 pl-9 pr-8 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-slate-400 transition-colors">
                        @if($search)
                            <a href="{{ route('admin.stok.index', array_filter(['tab' => 'riwayat', 'periode' => $periode !== 'all' ? $periode : null, 'tanggal' => $periode === 'tanggal' ? $tanggal : null, 'bulan' => $periode === 'bulan' ? $bulan : null])) }}"
                               class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs p-1"
                               title="Hapus pencarian">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        @endif
                    </div>

                    <button type="submit"
                            class="h-9 px-3.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg transition-colors shrink-0 cursor-pointer">
                        Cari
                    </button>

                    @if($hasRiwayatFilter)
                        <a href="{{ route('admin.stok.index', ['tab' => 'riwayat']) }}"
                           class="h-9 px-2.5 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-slate-800 flex items-center justify-center text-xs shrink-0"
                           title="Reset filter">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>

                {{-- Pil Periode + Pilih Tanggal & Bulan --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1.5 border-t border-slate-100">
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                        @foreach($riwayatPeriodeTabs as $pt)
                            @php
                                $isPActive = ($periode === $pt['id']);
                                $pParams = array_filter([
                                    'tab'     => 'riwayat',
                                    'search'  => $search,
                                    'periode' => $pt['id'] !== 'all' ? $pt['id'] : null,
                                ]);
                            @endphp
                            <a href="{{ route('admin.stok.index', $pParams) }}"
                               class="px-2.5 py-1 rounded-lg text-xs whitespace-nowrap transition-colors {{ $isPActive ? 'bg-slate-900 text-white font-semibold' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 font-medium' }}">
                                {{ $pt['label'] }}
                            </a>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-2 sm:flex items-center gap-1.5 shrink-0">
                        <input type="date"
                               name="tanggal"
                               value="{{ $periode === 'tanggal' ? $tanggal : '' }}"
                               aria-label="Pilih tanggal"
                               onchange="document.getElementById('riwayat-periode-input').value = this.value ? 'tanggal' : 'all'; this.form.submit();"
                               class="h-8 px-2.5 text-xs rounded-lg bg-slate-50 border text-slate-700 focus:bg-white focus:outline-none focus:border-slate-400 cursor-pointer {{ $periode === 'tanggal' ? 'border-slate-900 font-semibold bg-white' : 'border-slate-200' }}">

                        <select name="bulan"
                                aria-label="Pilih bulan"
                                onchange="document.getElementById('riwayat-periode-input').value = this.value ? 'bulan' : 'all'; this.form.submit();"
                                class="h-8 px-2.5 text-xs rounded-lg bg-slate-50 border text-slate-700 focus:bg-white focus:outline-none focus:border-slate-400 cursor-pointer {{ $periode === 'bulan' ? 'border-slate-900 font-semibold bg-white' : 'border-slate-200' }}">
                            <option value="">Pilih Bulan</option>
                            @foreach($availableMonths as $ym)
                                @php
                                    $ymLabel = \Carbon\Carbon::createFromFormat('Y-m', $ym)->translatedFormat('F Y');
                                @endphp
                                <option value="{{ $ym }}" {{ $periode === 'bulan' && $bulan === $ym ? 'selected' : '' }}>
                                    {{ $ymLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>
        </div>

        @if ($stok_masuks->count() > 0)
            {{-- Desktop: Tabel Rapi --}}
            <div class="hidden md:block bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-2.5 px-4">Waktu</th>
                            <th class="py-2.5 px-4">Produk Helm</th>
                            <th class="py-2.5 px-4">Varian</th>
                            <th class="py-2.5 px-4">Catatan</th>
                            <th class="py-2.5 px-4">Kasir</th>
                            <th class="py-2.5 px-4 text-right">Masuk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach ($stok_masuks as $stok)
                            @php
                                $hex = $warnaColors[$stok->warna] ?? '#cbd5e1';
                                $kasirName = $stok->user->nama_lengkap ?? ($stok->user->username ?? '-');
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-4 whitespace-nowrap text-slate-500 tabular-nums">
                                    @if($stok->tgl_masuk)
                                        <span class="font-medium text-slate-700 block">
                                            {{ $stok->tgl_masuk->isToday() ? 'Hari ini' : $stok->tgl_masuk->translatedFormat('d M Y') }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">{{ $stok->tgl_masuk->format('H:i') }} WIB</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        @if($stok->helm)
                                            <img src="{{ $stok->helm->gambar_url }}"
                                                 alt=""
                                                 class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-200/80 object-cover shrink-0">
                                        @else
                                            <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-helmet-safety text-xs"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 truncate">{{ $stok->helm->nama_helm ?? 'Helm' }}</p>
                                            @if($stok->helm && $stok->helm->merk)
                                                <p class="text-[11px] text-slate-400 truncate">{{ $stok->helm->merk->nama_merk }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0" style="background-color: {{ $hex }}"></span>
                                        <span class="font-medium text-slate-700">{{ $stok->warna }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">{{ $stok->ukuran }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-slate-500 max-w-[220px] truncate">
                                    {{ $stok->keterangan ?: '-' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-slate-600">
                                    {{ $kasirName }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-right">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold tabular-nums">
                                        +{{ number_format($stok->jumlah) }} pcs
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile: Daftar Terstruktur --}}
            <div class="md:hidden bg-white rounded-xl border border-slate-200/90 shadow-2xs divide-y divide-slate-100 overflow-hidden">
                @foreach ($stok_masuks as $stok)
                    @php
                        $hex = $warnaColors[$stok->warna] ?? '#cbd5e1';
                        $kasirName = $stok->user->nama_lengkap ?? ($stok->user->username ?? null);
                        $waktuText = $stok->tgl_masuk
                            ? ($stok->tgl_masuk->isToday() ? 'Hari ini, ' . $stok->tgl_masuk->format('H:i') : $stok->tgl_masuk->translatedFormat('d M Y, H:i'))
                            : '-';
                    @endphp
                    <div class="p-3 flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5 min-w-0 flex-1">
                            @if($stok->helm)
                                <img src="{{ $stok->helm->gambar_url }}"
                                     alt=""
                                     class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/80 object-cover shrink-0 mt-0.5">
                            @else
                                <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="fa-solid fa-helmet-safety text-xs"></i>
                                </div>
                            @endif

                            <div class="min-w-0 flex-1 space-y-0.5">
                                <p class="text-xs font-bold text-slate-900 truncate">
                                    {{ $stok->helm->nama_helm ?? 'Helm' }}
                                    @if($stok->helm && $stok->helm->merk)
                                        <span class="font-normal text-slate-400">&middot; {{ $stok->helm->merk->nama_merk }}</span>
                                    @endif
                                </p>

                                <div class="flex items-center flex-wrap gap-1.5 text-[11px] text-slate-600">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0" style="background-color: {{ $hex }}"></span>
                                        <span class="font-medium">{{ $stok->warna }}</span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">
                                        {{ $stok->ukuran }}
                                    </span>
                                    @if($stok->keterangan)
                                        <span class="text-slate-400 truncate">&middot; {{ $stok->keterangan }}</span>
                                    @endif
                                </div>

                                <p class="text-[11px] text-slate-400 truncate">
                                    {{ $waktuText }}
                                    @if($kasirName)
                                        &middot; {{ $kasirName }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <span class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold shrink-0 tabular-nums">
                            +{{ number_format($stok->jumlah) }} pcs
                        </span>
                    </div>
                @endforeach
            </div>

            @if ($stok_masuks->hasPages())
                <div class="p-3 bg-white rounded-xl border border-slate-200/90 shadow-2xs">
                    {{ $stok_masuks->onEachSide(1)->links('partials.pagination-admin') }}
                </div>
            @endif
        @else
            <div class="py-12 px-4 text-center bg-white rounded-xl border border-slate-200/90 shadow-2xs space-y-1.5">
                <i class="fa-solid fa-inbox text-2xl text-slate-300 block mb-1"></i>
                <p class="text-sm font-semibold text-slate-700">
                    {{ $hasRiwayatFilter ? 'Tidak ada catatan stok masuk' : 'Belum ada riwayat stok masuk' }}
                </p>
                <p class="text-xs text-slate-400">
                    {{ $hasRiwayatFilter ? 'Tidak ada stok masuk pada ' . strtolower($periodeLabel) . '.' : 'Catatan penambahan stok akan muncul di sini.' }}
                </p>
                @if($hasRiwayatFilter)
                    <div class="pt-1.5">
                        <a href="{{ route('admin.stok.index', ['tab' => 'riwayat']) }}"
                           class="inline-flex items-center h-8 px-3.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors">
                            Lihat Semua
                        </a>
                    </div>
                @endif
            </div>
        @endif
    @endif

    {{-- ========================================================================= --}}
    {{-- SHEET / DIALOG 2 LANGKAH: PILIH VARIAN (MOBILE) -> TAMBAH STOK            --}}
    {{-- ========================================================================= --}}
    <div x-show="sheetOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-slate-900/50"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="closeSheet()">

        <div class="bg-white w-full md:max-w-md rounded-t-2xl md:rounded-2xl border border-slate-200 shadow-xl overflow-hidden max-h-[88vh] flex flex-col"
             @click.outside="closeSheet()"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 translate-y-6 md:translate-y-0 md:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 md:scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-y-0 md:scale-100"
             x-transition:leave-end="opacity-0 translate-y-6 md:translate-y-0 md:scale-95">

            {{-- Garis Tarik Mobile --}}
            <div class="md:hidden pt-2.5 pb-1 flex justify-center shrink-0">
                <span class="w-10 h-1 rounded-full bg-slate-300"></span>
            </div>

            {{-- LANGKAH 1 (Mobile): Pilih Warna & Ukuran --}}
            <template x-if="sheetStep === 'variants'">
                <div class="flex flex-col overflow-hidden flex-1">
                    <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <img :src="activeHelm.gambar"
                                 :alt="activeHelm.nama_helm"
                                 class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/80 object-cover shrink-0">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900 truncate" x-text="activeHelm.nama_helm"></h3>
                                <p class="text-xs text-slate-500 truncate" x-text="activeHelm.merk + ' · Total ' + activeHelm.stok_total + ' pcs'"></p>
                            </div>
                        </div>
                        <button type="button"
                                @click="closeSheet()"
                                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer"
                                aria-label="Tutup">
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>

                    <div class="overflow-y-auto divide-y divide-slate-100 flex-1 pb-[env(safe-area-inset-bottom)]">
                        <template x-if="activeHelm.varians.length === 0">
                            <div class="p-6 text-center text-xs text-slate-400">
                                Belum ada varian warna atau ukuran.
                            </div>
                        </template>

                        <template x-for="v in activeHelm.varians" :key="v.id_varian">
                            <button type="button"
                                    x-show="!activeHelm.has_hidden || showAllSheetVariants || v.matched"
                                    @click="openRestok(v, true)"
                                    class="w-full px-4 py-3 flex items-center justify-between gap-3 active:bg-slate-50 transition-colors text-left cursor-pointer">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-3.5 h-3.5 rounded-full border border-slate-300 shrink-0"
                                          :style="'background-color: ' + v.hex"></span>
                                    <span class="text-sm font-medium text-slate-800 truncate" x-text="v.warna"></span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[11px] font-bold text-slate-700 shrink-0" x-text="v.ukuran"></span>
                                </div>

                                <div class="flex items-center gap-2.5 shrink-0">
                                    <span class="text-xs tabular-nums"
                                          :class="v.stok_sekarang <= 0 ? 'text-rose-600 font-semibold' : (v.stok_sekarang <= 3 ? 'text-amber-600 font-semibold' : 'text-slate-500 font-medium')"
                                          x-text="v.stok_sekarang <= 0 ? 'Habis' : (v.stok_sekarang <= 3 ? 'Sisa ' + v.stok_sekarang + ' pcs' : v.stok_sekarang + ' pcs')"></span>
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 text-xs font-semibold">
                                        + Stok
                                    </span>
                                </div>
                            </button>
                        </template>

                        <template x-if="activeHelm.has_hidden">
                            <div class="px-4 py-2.5 bg-slate-50 flex items-center justify-between text-xs">
                                <span class="text-slate-400" x-text="'Menampilkan ' + activeHelm.matched_count + ' dari ' + activeHelm.total_count + ' varian'"></span>
                                <button type="button"
                                        @click="showAllSheetVariants = !showAllSheetVariants"
                                        class="font-semibold text-slate-700 cursor-pointer"
                                        x-text="showAllSheetVariants ? 'Sembunyikan' : 'Lihat semua'"></button>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            {{-- LANGKAH 2: Form Tambah Stok --}}
            <template x-if="sheetStep === 'form'">
                <div class="flex flex-col overflow-hidden flex-1">
                    {{-- Header Dialog --}}
                    <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <button type="button"
                                    x-show="openedFromList"
                                    @click="backToVariants()"
                                    class="w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer"
                                    aria-label="Kembali pilih varian">
                                <i class="fa-solid fa-arrow-left text-xs"></i>
                            </button>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900">Tambah Stok</h3>
                                <p class="text-xs text-slate-500 truncate" x-text="item.merk + ' · ' + item.nama_helm"></p>
                            </div>
                        </div>
                        <button type="button"
                                @click="closeSheet()"
                                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer"
                                aria-label="Tutup">
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>

                    {{-- Form Tambah Stok --}}
                    <form method="POST"
                          action="{{ route('admin.stok.store') }}"
                          @submit="submitting = true"
                          class="p-4 space-y-4 overflow-y-auto">
                        @csrf
                        <input type="hidden" name="id_varian" :value="item.id_varian">

                        {{-- Varian Terpilih --}}
                        <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <img :src="item.gambar"
                                     :alt="item.nama_helm"
                                     class="w-11 h-11 rounded-lg bg-white border border-slate-200/80 object-cover shrink-0">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-3 h-3 rounded-full border border-slate-300 shrink-0"
                                              :style="'background-color: ' + item.hex"></span>
                                        <span class="text-sm font-bold text-slate-900 truncate" x-text="item.warna"></span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Ukuran <span class="font-bold text-slate-800" x-text="item.ukuran"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="text-[11px] text-slate-500 block">Stok saat ini</span>
                                <span class="text-sm font-extrabold tabular-nums"
                                      :class="item.stok_sekarang <= 0 ? 'text-rose-600' : (item.stok_sekarang <= 3 ? 'text-amber-600' : 'text-slate-900')"
                                      x-text="item.stok_sekarang + ' pcs'"></span>
                            </div>
                        </div>

                        {{-- Jumlah Tambahan --}}
                        <div class="space-y-2.5">
                            <label for="jumlah-restok" class="text-xs font-semibold text-slate-700 block">
                                Jumlah Tambahan
                            </label>

                            <div class="flex items-center gap-2">
                                <button type="button"
                                        @click="ubahJumlah(-1)"
                                        class="w-11 h-11 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 active:bg-slate-200 text-slate-700 flex items-center justify-center text-sm font-bold cursor-pointer shrink-0"
                                        aria-label="Kurangi jumlah">
                                    <i class="fa-solid fa-minus"></i>
                                </button>

                                <input type="number"
                                       id="jumlah-restok"
                                       x-ref="jumlahInput"
                                       name="jumlah"
                                       x-model.number="jumlah"
                                       min="1"
                                       max="9999"
                                       required
                                       class="w-full h-11 px-3 rounded-xl border border-slate-200 bg-white text-center text-base font-extrabold text-slate-900 focus:outline-none focus:border-slate-400 tabular-nums">

                                <button type="button"
                                        @click="ubahJumlah(1)"
                                        class="w-11 h-11 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 active:bg-slate-200 text-slate-700 flex items-center justify-center text-sm font-bold cursor-pointer shrink-0"
                                        aria-label="Tambah jumlah">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </div>

                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="pilihJumlah(3)" :class="jumlah === 3 ? 'bg-slate-900 text-white border-slate-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'" class="px-2.5 py-1 rounded-lg border text-xs font-semibold transition-colors cursor-pointer">3 pcs</button>
                                    <button type="button" @click="pilihJumlah(5)" :class="jumlah === 5 ? 'bg-slate-900 text-white border-slate-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'" class="px-2.5 py-1 rounded-lg border text-xs font-semibold transition-colors cursor-pointer">5 pcs</button>
                                    <button type="button" @click="pilihJumlah(10)" :class="jumlah === 10 ? 'bg-slate-900 text-white border-slate-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'" class="px-2.5 py-1 rounded-lg border text-xs font-semibold transition-colors cursor-pointer">10 pcs</button>
                                    <button type="button" @click="pilihJumlah(12)" :class="jumlah === 12 ? 'bg-slate-900 text-white border-slate-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'" class="px-2.5 py-1 rounded-lg border text-xs font-semibold transition-colors cursor-pointer">12 pcs</button>
                                </div>

                                <p class="text-xs font-medium text-emerald-700">
                                    Setelah ditambah: <strong class="tabular-nums" x-text="stokSesudah"></strong> pcs
                                </p>
                            </div>
                        </div>

                        {{-- Catatan Opsional --}}
                        <div class="space-y-1.5">
                            <label for="keterangan-restok" class="text-xs font-semibold text-slate-700 block">
                                Catatan <span class="text-slate-400 font-normal">(opsional)</span>
                            </label>
                            <input type="text"
                                   id="keterangan-restok"
                                   name="keterangan"
                                   x-model="keterangan"
                                   placeholder="Contoh: Kiriman dari supplier"
                                   maxlength="255"
                                   class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-400">
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                <button type="button" @click="keterangan = 'Kiriman supplier'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] text-slate-600 font-medium cursor-pointer">Kiriman supplier</button>
                                <button type="button" @click="keterangan = 'Barang baru datang'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] text-slate-600 font-medium cursor-pointer">Barang baru datang</button>
                                <button type="button" @click="keterangan = 'Penyesuaian stok'" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] text-slate-600 font-medium cursor-pointer">Penyesuaian stok</button>
                            </div>
                        </div>

                        {{-- Tombol Aksi --}}
                        <div class="flex items-center gap-2 pt-1 pb-[env(safe-area-inset-bottom)]">
                            <button type="button"
                                    @click="closeSheet()"
                                    :disabled="submitting"
                                    class="flex-1 h-10 rounded-xl border border-slate-200 text-slate-700 text-xs sm:text-sm font-semibold hover:bg-slate-50 transition-colors cursor-pointer disabled:opacity-50">
                                Batal
                            </button>
                            <button type="submit"
                                    :disabled="submitting"
                                    class="flex-1 h-10 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-semibold transition-colors cursor-pointer disabled:opacity-60 inline-flex items-center justify-center gap-1.5">
                                <span x-show="!submitting">Simpan Stok</span>
                                <span x-show="submitting" x-cloak>Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </template>
        </div>
    </div>

</div>
@endsection
