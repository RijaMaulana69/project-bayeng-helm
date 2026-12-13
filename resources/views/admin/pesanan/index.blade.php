@extends('layouts.admin')

@section('title', 'Transaksi')
@section('page-title', 'Transaksi')

@section('content')
<div class="space-y-4 w-full">

    @php
        $currentStatus = request('status', 'all');
        $currentMetode = request('metode_bayar', 'all');
        $searchQuery   = request('search', '');
        $hasFilters    = ($currentStatus && $currentStatus !== 'all') || ($currentMetode && $currentMetode !== 'all') || !empty($searchQuery);
        $isOwner       = auth('web')->user()?->isOwner() ?? false;
    @endphp

    {{-- 1. Atas: Validasi Kode Pickup & Ringkasan Hari Ini --}}
    <div class="grid grid-cols-1 {{ $isOwner ? '' : 'lg:grid-cols-12' }} gap-3.5">

        {{-- Validasi Pickup Cepat --}}
        <div class="{{ $isOwner ? '' : 'lg:col-span-5' }} bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Validasi Kode Pickup</h2>
                <p class="text-xs text-slate-500 mt-0.5">Masukkan kode dari pembeli saat mengambil helm di toko.</p>
            </div>

            <div>
                <form method="POST" action="{{ route('admin.pickup.validasi') }}" class="flex items-center gap-2">
                    @csrf
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-barcode text-sm"></i>
                        </span>
                        <input type="text"
                               name="kode_pickup"
                               class="w-full h-10 pl-10 pr-3.5 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-slate-400 focus:outline-none uppercase font-mono tracking-wider transition-colors placeholder:normal-case placeholder:font-sans placeholder:tracking-normal placeholder:text-slate-400"
                               placeholder="Masukkan kode pickup..."
                               value="{{ old('kode_pickup') }}"
                               autocomplete="off"
                               required>
                    </div>
                    <button type="submit"
                            class="h-10 px-4 sm:px-5 rounded-xl bg-slate-900 hover:bg-slate-800 active:bg-slate-950 text-white text-xs sm:text-sm font-semibold inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                        Validasi
                    </button>
                </form>
                @error('kode_pickup')
                    <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Rekap Pendapatan Hari Ini --}}
        <div class="{{ $isOwner ? 'grid grid-cols-1 md:grid-cols-2 gap-3.5' : 'lg:col-span-7' }}">
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-medium text-slate-500 block">Pendapatan Hari Ini</span>
                        <p class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5 tabular-nums">
                            {{ format_rupiah($rekapPendapatan['hari_ini']['total']) }}
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 shrink-0 tabular-nums">
                        {{ $rekapPendapatan['hari_ini']['count'] }} pesanan
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                    <div>
                        <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Tunai Toko</span>
                            <span class="text-slate-400 tabular-nums">({{ $rekapPendapatan['hari_ini']['tunai_count'] }}x)</span>
                        </div>
                        <p class="text-sm font-bold text-slate-800 mt-0.5 tabular-nums">
                            {{ format_rupiah($rekapPendapatan['hari_ini']['tunai']) }}
                        </p>
                    </div>

                    <div>
                        <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            <span>Online / QRIS</span>
                            <span class="text-slate-400 tabular-nums">({{ $rekapPendapatan['hari_ini']['online_count'] }}x)</span>
                        </div>
                        <p class="text-sm font-bold text-slate-800 mt-0.5 tabular-nums">
                            {{ format_rupiah($rekapPendapatan['hari_ini']['online']) }}
                        </p>
                    </div>
                </div>
            </div>

            @if($isOwner)
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-medium text-slate-500 block">Pendapatan Bulan Ini</span>
                        <p class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5 tabular-nums">
                            {{ format_rupiah($rekapPendapatan['bulan_ini']['total']) }}
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 shrink-0 tabular-nums">
                        {{ $rekapPendapatan['bulan_ini']['count'] }} pesanan
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                    <div>
                        <span class="text-[11px] text-slate-500 block">Akumulasi Tunai</span>
                        <p class="text-sm font-bold text-slate-800 mt-0.5 tabular-nums">
                            {{ format_rupiah($rekapPendapatan['bulan_ini']['tunai']) }}
                        </p>
                    </div>

                    <div>
                        <span class="text-[11px] text-slate-500 block">Akumulasi Online</span>
                        <p class="text-sm font-bold text-slate-800 mt-0.5 tabular-nums">
                            {{ format_rupiah($rekapPendapatan['bulan_ini']['online']) }}
                        </p>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- 2. Filter Status & Pencarian --}}
    <div class="space-y-2.5">
        {{-- Pil Status Pesanan --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0">
            @php
                $tabs = [
                    ['id' => 'all',        'label' => 'Semua',            'count' => $statusCounts['all'] ?? 0,        'dot' => null],
                    ['id' => 'ready',      'label' => 'Siap Diambil',     'count' => $statusCounts['ready'] ?? 0,      'dot' => 'bg-blue-500'],
                    ['id' => 'pending',    'label' => 'Perlu Verifikasi', 'count' => $statusCounts['pending'] ?? 0,    'dot' => 'bg-amber-500'],
                    ['id' => 'paid',       'label' => 'Sudah Bayar',      'count' => $statusCounts['paid'] ?? 0,       'dot' => 'bg-emerald-500'],
                    ['id' => 'processing', 'label' => 'Sedang Disiapkan', 'count' => $statusCounts['processing'] ?? 0, 'dot' => 'bg-indigo-500'],
                    ['id' => 'completed',  'label' => 'Selesai',          'count' => $statusCounts['completed'] ?? 0,  'dot' => null],
                    ['id' => 'cancelled',  'label' => 'Dibatalkan',       'count' => $statusCounts['cancelled'] ?? 0,  'dot' => null],
                ];
            @endphp
            @foreach($tabs as $tab)
                @php
                    $isActive = ($currentStatus === $tab['id']) || ($tab['id'] === 'all' && (!$currentStatus || $currentStatus === 'all'));
                @endphp
                <a href="{{ route('admin.pesanan.index', array_merge(request()->except('status', 'page'), ['status' => $tab['id']])) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors inline-flex items-center gap-1.5 {{ $isActive ? 'bg-slate-900 text-white font-semibold' : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50 border border-slate-200/80 font-medium' }}">
                    @if(!$isActive && $tab['dot'] && $tab['count'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full {{ $tab['dot'] }}"></span>
                    @endif
                    <span>{{ $tab['label'] }}</span>
                    <span class="text-[11px] tabular-nums {{ $isActive ? 'text-slate-300' : 'text-slate-400' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Pencarian & Filter Pembayaran --}}
        <form method="GET" action="{{ route('admin.pesanan.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            @if($currentStatus && $currentStatus !== 'all')
                <input type="hidden" name="status" value="{{ $currentStatus }}">
            @endif

            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text"
                       name="search"
                       value="{{ $searchQuery }}"
                       placeholder="Cari no. pesanan, nama pembeli, atau kode pickup..."
                       class="w-full h-10 pl-9 pr-8 bg-white border border-slate-200/90 rounded-xl text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-slate-400 transition-colors">
                @if($searchQuery)
                    <a href="{{ route('admin.pesanan.index', array_filter(['status' => $currentStatus !== 'all' ? $currentStatus : null, 'metode_bayar' => $currentMetode !== 'all' ? $currentMetode : null])) }}"
                       class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs p-1"
                       title="Hapus pencarian">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <select name="metode_bayar"
                        onchange="this.form.submit()"
                        class="flex-1 sm:w-44 h-10 px-3 bg-white border border-slate-200/90 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:border-slate-400 cursor-pointer transition-colors">
                    <option value="all" {{ ($currentMetode === 'all' || !$currentMetode) ? 'selected' : '' }}>Semua Pembayaran</option>
                    <option value="tunai" {{ $currentMetode === 'tunai' ? 'selected' : '' }}>Bayar di Toko (Tunai)</option>
                    <option value="transfer" {{ $currentMetode === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="qris" {{ $currentMetode === 'qris' ? 'selected' : '' }}>QRIS</option>
                </select>

                <button type="submit"
                        class="h-10 px-4 bg-slate-900 hover:bg-slate-800 active:bg-slate-950 text-white text-xs font-semibold rounded-xl transition-colors cursor-pointer shrink-0">
                    Cari
                </button>

                @if($hasFilters)
                    <a href="{{ route('admin.pesanan.index') }}"
                       class="h-10 px-3 bg-white border border-slate-200/90 hover:bg-slate-50 text-slate-600 hover:text-slate-900 text-xs font-medium rounded-xl transition-colors inline-flex items-center justify-center gap-1.5 shrink-0"
                       title="Reset filter">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                        <span class="hidden sm:inline">Reset</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- 3. Daftar Transaksi --}}
    @if ($pesanans->count() > 0)

        {{-- A. TAMPILAN MOBILE --}}
        <div class="md:hidden space-y-2.5">
            @foreach ($pesanans as $pesanan)
                @php
                    $customerName  = $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pelanggan Umum');
                    $customerPhone = $pesanan->pelanggan->telepon ?? ($pesanan->pelanggan->no_hp ?? ($pesanan->telepon ?? null));
                    $firstDetail   = $pesanan->details->first();
                    $extraItems    = $pesanan->details->count() - 1;
                    $waktuLabel    = $pesanan->created_at->isToday()
                        ? 'Hari ini, ' . $pesanan->created_at->format('H:i')
                        : $pesanan->created_at->translatedFormat('d M Y, H:i');

                    $metodeLabel = match($pesanan->metode_bayar) {
                        'tunai'    => 'Bayar di Toko',
                        'transfer' => 'Transfer Bank',
                        'qris'     => 'QRIS',
                        default    => ucfirst($pesanan->metode_bayar ?? 'Online'),
                    };

                    [$statusText, $statusPill] = match(true) {
                        in_array($pesanan->status, ['ready', 'unpaid_pickup']) => ['Siap Diambil', 'bg-blue-50 text-blue-700'],
                        $pesanan->status === 'pending'    => ['Perlu Verifikasi', 'bg-amber-50 text-amber-700'],
                        $pesanan->status === 'paid'       => ['Sudah Bayar', 'bg-emerald-50 text-emerald-700'],
                        $pesanan->status === 'processing' => ['Sedang Disiapkan', 'bg-indigo-50 text-indigo-700'],
                        $pesanan->status === 'completed'  => ['Selesai', 'bg-slate-100 text-slate-600'],
                        $pesanan->status === 'cancelled'  => ['Dibatalkan', 'bg-rose-50 text-rose-600'],
                        default => [ucfirst($pesanan->status), 'bg-slate-100 text-slate-600'],
                    };
                @endphp

                <a href="{{ route('admin.pesanan.show', $pesanan->id_pesanan) }}"
                   class="block bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-2xs hover:border-slate-300 active:bg-slate-50/70 transition-all space-y-3">

                    {{-- Baris Atas: No. Pesanan + Status --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ $pesanan->no_pesanan }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $waktuLabel }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0 {{ $statusPill }}">
                            {{ $statusText }}
                        </span>
                    </div>

                    {{-- Baris Tengah: Thumbnail Helm + Pembeli + Item --}}
                    <div class="flex items-center gap-3">
                        @if($firstDetail && $firstDetail->helm)
                            <img src="{{ $firstDetail->helm->gambar_url }}"
                                 alt=""
                                 class="w-11 h-11 rounded-xl bg-slate-50 border border-slate-200/70 object-cover shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-helmet-safety text-sm"></i>
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-slate-900 truncate">
                                {{ $customerName }}
                                @if($customerPhone)
                                    <span class="font-normal text-slate-400">&middot; {{ $customerPhone }}</span>
                                @endif
                            </p>
                            @if($firstDetail)
                                @php
                                    $helmName = $firstDetail->helm->nama_helm ?? ($firstDetail->nama_helm ?? 'Helm');
                                    $variantParts = array_filter([$firstDetail->warna, $firstDetail->ukuran]);
                                    $variantText = implode(', ', $variantParts);
                                @endphp
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">
                                    {{ $firstDetail->qty ?? 1 }}x {{ $helmName }}{{ $variantText ? ' (' . $variantText . ')' : '' }}
                                    @if($extraItems > 0)
                                        <span class="text-slate-400">+{{ $extraItems }} lagi</span>
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- Baris Bawah: Pickup / Metode + Harga --}}
                    <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @if($pesanan->kode_pickup)
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] font-semibold shrink-0">
                                    {{ $pesanan->kode_pickup }}
                                </span>
                            @endif
                            <span class="text-[11px] text-slate-500 truncate">{{ $metodeLabel }}</span>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="text-sm font-bold text-slate-900 tabular-nums">
                                {{ format_rupiah($pesanan->grand_total) }}
                            </span>
                            <i class="fa-solid fa-chevron-right text-[10px] text-slate-300"></i>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- B. TAMPILAN DESKTOP --}}
        <div class="hidden md:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-slate-500 text-[11px] font-semibold">
                            <th class="py-3 px-4">Transaksi</th>
                            <th class="py-3 px-4">Pembeli</th>
                            <th class="py-3 px-4">Pesanan</th>
                            <th class="py-3 px-4">Pembayaran</th>
                            <th class="py-3 px-4 text-right">Total</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($pesanans as $pesanan)
                            @php
                                $customerName  = $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pelanggan Umum');
                                $customerPhone = $pesanan->pelanggan->telepon ?? ($pesanan->pelanggan->no_hp ?? ($pesanan->telepon ?? null));
                                $firstDetail   = $pesanan->details->first();
                                $extraItems    = $pesanan->details->count() - 1;
                                $waktuLabel    = $pesanan->created_at->isToday()
                                    ? 'Hari ini, ' . $pesanan->created_at->format('H:i')
                                    : $pesanan->created_at->translatedFormat('d M Y, H:i');

                                $metodeLabel = match($pesanan->metode_bayar) {
                                    'tunai'    => 'Bayar di Toko',
                                    'transfer' => 'Transfer Bank',
                                    'qris'     => 'QRIS',
                                    default    => ucfirst($pesanan->metode_bayar ?? 'Online'),
                                };

                                [$statusText, $statusPill] = match(true) {
                                    in_array($pesanan->status, ['ready', 'unpaid_pickup']) => ['Siap Diambil', 'bg-blue-50 text-blue-700'],
                                    $pesanan->status === 'pending'    => ['Perlu Verifikasi', 'bg-amber-50 text-amber-700'],
                                    $pesanan->status === 'paid'       => ['Sudah Bayar', 'bg-emerald-50 text-emerald-700'],
                                    $pesanan->status === 'processing' => ['Sedang Disiapkan', 'bg-indigo-50 text-indigo-700'],
                                    $pesanan->status === 'completed'  => ['Selesai', 'bg-slate-100 text-slate-600'],
                                    $pesanan->status === 'cancelled'  => ['Dibatalkan', 'bg-rose-50 text-rose-600'],
                                    default => [ucfirst($pesanan->status), 'bg-slate-100 text-slate-600'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                {{-- 1. Transaksi & Kode Pickup --}}
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <a href="{{ route('admin.pesanan.show', $pesanan->id_pesanan) }}"
                                       class="font-semibold text-slate-900 hover:text-blue-600 transition-colors block">
                                        {{ $pesanan->no_pesanan }}
                                    </a>
                                    <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1.5">
                                        <span>{{ $waktuLabel }}</span>
                                        @if($pesanan->kode_pickup)
                                            <span class="px-1.5 py-0.2 rounded bg-slate-100 font-mono text-[10px] text-slate-600 font-semibold">
                                                {{ $pesanan->kode_pickup }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- 2. Pembeli --}}
                                <td class="py-3.5 px-4 max-w-[180px]">
                                    <p class="font-medium text-slate-900 truncate">{{ $customerName }}</p>
                                    @if($customerPhone)
                                        <p class="text-[11px] text-slate-400 font-mono truncate mt-0.5">{{ $customerPhone }}</p>
                                    @endif
                                </td>

                                {{-- 3. Pesanan --}}
                                <td class="py-3.5 px-4 max-w-[240px]">
                                    @if($firstDetail)
                                        @php
                                            $helmName = $firstDetail->helm->nama_helm ?? ($firstDetail->nama_helm ?? 'Helm');
                                            $variantParts = array_filter([$firstDetail->warna, $firstDetail->ukuran]);
                                            $variantText = implode(', ', $variantParts);
                                        @endphp
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            @if($firstDetail->helm)
                                                <img src="{{ $firstDetail->helm->gambar_url }}"
                                                     alt=""
                                                     class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-200/70 object-cover shrink-0">
                                            @endif
                                            <div class="min-w-0">
                                                <p class="text-slate-800 truncate">
                                                    <span class="font-semibold text-slate-900">{{ $firstDetail->qty ?? 1 }}x</span> {{ $helmName }}
                                                </p>
                                                <p class="text-[11px] text-slate-400 truncate mt-0.5">
                                                    {{ $variantText ?: 'Standar' }}
                                                    @if($extraItems > 0)
                                                        <span class="text-slate-500">&middot; +{{ $extraItems }} lagi</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-slate-400 italic">Tanpa rincian</span>
                                    @endif
                                </td>

                                {{-- 4. Pembayaran --}}
                                <td class="py-3.5 px-4 whitespace-nowrap text-slate-600">
                                    {{ $metodeLabel }}
                                </td>

                                {{-- 5. Total --}}
                                <td class="py-3.5 px-4 text-right font-bold text-slate-900 whitespace-nowrap tabular-nums">
                                    {{ format_rupiah($pesanan->grand_total) }}
                                </td>

                                {{-- 6. Status --}}
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $statusPill }}">
                                        {{ $statusText }}
                                    </span>
                                </td>

                                {{-- 7. Aksi --}}
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.pesanan.show', $pesanan->id_pesanan) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200/80 rounded-lg transition-colors">
                                        <span>Detail</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pagination --}}
        @if ($pesanans->hasPages())
            <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs">
                {{ $pesanans->onEachSide(1)->links('partials.pagination-admin') }}
            </div>
        @endif

    @else
        {{-- Empty State --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center shadow-2xs space-y-2">
            <div class="w-11 h-11 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                <i class="fa-solid fa-receipt text-base"></i>
            </div>
            <p class="text-sm font-bold text-slate-800">
                {{ $hasFilters ? 'Tidak ada transaksi yang cocok' : 'Belum ada transaksi masuk' }}
            </p>
            <p class="text-xs text-slate-400 max-w-sm mx-auto">
                {{ $hasFilters ? 'Coba ubah status, metode bayar, atau kata kunci pencarian.' : 'Pesanan dari pembeli akan muncul di sini.' }}
            </p>
            @if($hasFilters)
                <div class="pt-2">
                    <a href="{{ route('admin.pesanan.index') }}"
                       class="h-9 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                        <span>Reset Filter</span>
                    </a>
                </div>
            @endif
        </div>
    @endif

</div>
@endsection
