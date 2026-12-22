@extends('layouts.admin')

@section('title', 'Transaksi')
@section('page-title', 'Transaksi')

@section('content')
@php
    $statusTabs = [
        'all'       => 'Semua',
        'aktif'     => 'Aktif',
        'completed' => 'Selesai',
        'cancelled' => 'Batal',
    ];
    $periodTabs = [
        'all'        => 'Semua',
        'today'      => 'Hari Ini',
        'yesterday'  => 'Kemarin',
        '7days'      => '7 Hari',
        'this_month' => 'Bulan Ini',
        '30days'     => '30 Hari',
    ];
    $activeTabKey = array_key_exists($selectedStatus, $statusTabs) ? $selectedStatus : '';
    $statusLabels = [
        'pending'       => 'Belum Bayar',
        'unpaid_pickup' => 'Bayar di Kasir',
        'paid'          => 'Sudah Dibayar',
        'processing'    => 'Disiapkan',
        'ready'         => 'Siap Diambil',
        'completed'     => 'Selesai',
        'cancelled'     => 'Dibatalkan',
    ];
    $statusClasses = [
        'pending'       => 'bg-amber-50 text-amber-700 border-amber-200/80',
        'unpaid_pickup' => 'bg-blue-50 text-blue-700 border-blue-200/80',
        'paid'          => 'bg-sky-50 text-sky-700 border-sky-200/80',
        'processing'    => 'bg-sky-50 text-sky-700 border-sky-200/80',
        'ready'         => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'completed'     => 'bg-slate-100 text-slate-700 border-slate-200',
        'cancelled'     => 'bg-rose-50 text-rose-700 border-rose-200/80',
    ];
    $hasActiveFilter = ($selectedKaryawan !== 'all')
        || ($selectedStatus !== 'all')
        || ($selectedMetode !== 'all')
        || ($selectedPeriod !== 'all')
        || !empty($startDateInput)
        || !empty($endDateInput)
        || !empty($search);
@endphp

<div class="space-y-4 w-full">

    {{-- 1. Tab Kelompok Status Owner --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="inline-flex p-1 bg-slate-200/60 rounded-xl w-full sm:w-auto">
            @foreach ($statusTabs as $sKey => $sLabel)
                @php
                    $isStatusActive = ($activeTabKey === $sKey);
                    $countVal = $statusCounts[$sKey] ?? 0;
                    $tabParams = array_filter([
                        'status'       => $sKey !== 'all' ? $sKey : null,
                        'karyawan'     => $selectedKaryawan !== 'all' ? $selectedKaryawan : null,
                        'metode_bayar' => $selectedMetode !== 'all' ? $selectedMetode : null,
                        'period'       => ($selectedPeriod !== 'all' && $selectedPeriod !== 'custom') ? $selectedPeriod : null,
                        'start_date'   => $startDateInput ?: null,
                        'end_date'     => $endDateInput ?: null,
                        'search'       => $search ?: null,
                    ]);
                @endphp
                <a href="{{ route('admin.owner.transaksi-karyawan.index', $tabParams) }}" wire:navigate
                   class="flex-1 sm:flex-none px-3.5 py-1.5 rounded-lg text-xs whitespace-nowrap transition-all inline-flex items-center justify-center gap-1.5 {{ $isStatusActive ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                    <span>{{ $sLabel }}</span>
                    <span class="text-[11px] tabular-nums {{ $isStatusActive ? 'text-slate-500' : 'text-slate-400' }}">({{ number_format($countVal, 0, ',', '.') }})</span>
                </a>
            @endforeach
        </div>
    </div>

    {{-- 2. Filter Periode, Kasir, Status, Metode & Pencarian --}}
    <div class="bg-white p-3 rounded-xl border border-slate-200/90 shadow-2xs space-y-2.5">
        <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-0.5 text-xs">
            @foreach ($periodTabs as $pKey => $pLabel)
                @php
                    $isPeriodActive = ($selectedPeriod === $pKey);
                    $periodParams = array_filter([
                        'period'       => $pKey !== 'all' ? $pKey : null,
                        'status'       => $selectedStatus !== 'all' ? $selectedStatus : null,
                        'karyawan'     => $selectedKaryawan !== 'all' ? $selectedKaryawan : null,
                        'metode_bayar' => $selectedMetode !== 'all' ? $selectedMetode : null,
                        'search'       => $search ?: null,
                    ]);
                @endphp
                <a href="{{ route('admin.owner.transaksi-karyawan.index', $periodParams) }}" wire:navigate
                   class="px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-colors shrink-0 {{ $isPeriodActive ? 'bg-slate-900 text-white font-semibold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900 font-medium' }}">
                    {{ $pLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.owner.transaksi-karyawan.index') }}" class="space-y-2 text-xs pt-2 border-t border-slate-100">
            @if ($selectedPeriod !== 'all' && $selectedPeriod !== 'custom')
                <input type="hidden" name="period" value="{{ $selectedPeriod }}">
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                <select name="karyawan"
                        onchange="this.form.submit()"
                        class="h-9 px-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900 cursor-pointer">
                    <option value="all" {{ $selectedKaryawan === 'all' ? 'selected' : '' }}>Semua Kasir</option>
                    @foreach ($karyawanUsers as $kUser)
                        <option value="{{ $kUser->username }}" {{ $selectedKaryawan === $kUser->username ? 'selected' : '' }}>
                            {{ $kUser->nama_lengkap ?? $kUser->username }}
                        </option>
                    @endforeach
                </select>

                <select name="status"
                        onchange="this.form.submit()"
                        class="h-9 px-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900 cursor-pointer">
                    <option value="all" {{ $selectedStatus === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="aktif" {{ $selectedStatus === 'aktif' ? 'selected' : '' }}>Semua Aktif</option>
                    <option value="pending" {{ $selectedStatus === 'pending' ? 'selected' : '' }}>Belum Bayar</option>
                    <option value="diproses" {{ $selectedStatus === 'diproses' ? 'selected' : '' }}>Perlu Disiapkan (Bayar/Proses)</option>
                    <option value="active_pickup" {{ $selectedStatus === 'active_pickup' ? 'selected' : '' }}>Antrean Ambil (Kasir/Lunas)</option>
                    <option value="unpaid_pickup" {{ $selectedStatus === 'unpaid_pickup' ? 'selected' : '' }}>Bayar di Kasir</option>
                    <option value="paid" {{ $selectedStatus === 'paid' ? 'selected' : '' }}>Sudah Dibayar</option>
                    <option value="processing" {{ $selectedStatus === 'processing' ? 'selected' : '' }}>Disiapkan</option>
                    <option value="ready" {{ $selectedStatus === 'ready' ? 'selected' : '' }}>Siap Diambil</option>
                    <option value="completed" {{ $selectedStatus === 'completed' ? 'selected' : '' }}>Selesai</option>
                    <option value="cancelled" {{ $selectedStatus === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                </select>

                <select name="metode_bayar"
                        onchange="this.form.submit()"
                        class="h-9 px-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900 cursor-pointer">
                    <option value="all" {{ $selectedMetode === 'all' ? 'selected' : '' }}>Semua Metode</option>
                    <option value="tunai" {{ $selectedMetode === 'tunai' ? 'selected' : '' }}>Tunai</option>
                    <option value="qris" {{ $selectedMetode === 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="transfer" {{ $selectedMetode === 'transfer' ? 'selected' : '' }}>Transfer</option>
                    <option value="ewallet" {{ $selectedMetode === 'ewallet' ? 'selected' : '' }}>E-Wallet</option>
                </select>

                <div class="grid grid-cols-2 gap-1.5">
                    <input type="date"
                           name="start_date"
                           value="{{ $startDateInput }}"
                           title="Tanggal mulai"
                           class="h-9 px-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900">
                    <input type="date"
                           name="end_date"
                           value="{{ $endDateInput }}"
                           title="Tanggal selesai"
                           class="h-9 px-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari no. pesanan, nama pelanggan, atau kode ambil..."
                           class="w-full h-9 pl-9 pr-8 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-slate-900 transition-colors">
                    @if ($search)
                        <a href="{{ route('admin.owner.transaksi-karyawan.index', array_filter(['period' => $selectedPeriod !== 'all' && $selectedPeriod !== 'custom' ? $selectedPeriod : null, 'status' => $selectedStatus !== 'all' ? $selectedStatus : null, 'karyawan' => $selectedKaryawan !== 'all' ? $selectedKaryawan : null, 'metode_bayar' => $selectedMetode !== 'all' ? $selectedMetode : null, 'start_date' => $startDateInput, 'end_date' => $endDateInput])) }}"
                           class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs"
                           title="Hapus pencarian">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @endif
                </div>

                <button type="submit"
                        class="h-9 px-3.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs transition-colors cursor-pointer shrink-0">
                    Terapkan
                </button>

                @if ($hasActiveFilter)
                    <a href="{{ route('admin.owner.transaksi-karyawan.index') }}"
                       class="h-9 w-9 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 hover:text-slate-800 flex items-center justify-center text-xs shrink-0"
                       title="Reset filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- 3. Daftar Transaksi --}}
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs bg-slate-50/50">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-semibold text-slate-700 tabular-nums">
                    {{ number_format($pesanans->total(), 0, ',', '.') }} transaksi{{ $hasActiveFilter ? ' ditemukan' : '' }}
                </span>
                <span class="text-slate-300">&middot;</span>
                <span class="font-bold text-slate-900 tabular-nums">
                    Total {{ format_rupiah($filteredTotalNominal) }}
                </span>
                @if ($selectedPeriod === 'custom' && $startDateInput && $endDateInput)
                    <span class="text-slate-300">&middot;</span>
                    <span class="text-[11px] text-slate-500 tabular-nums">
                        {{ \Carbon\Carbon::parse($startDateInput)->translatedFormat('d M Y') }}@if($startDateInput !== $endDateInput) - {{ \Carbon\Carbon::parse($endDateInput)->translatedFormat('d M Y') }}@endif
                    </span>
                @endif
            </div>
            @if ($pesanans->lastPage() > 1)
                <span class="text-slate-400 text-[11px] tabular-nums">
                    Halaman {{ $pesanans->currentPage() }} dari {{ $pesanans->lastPage() }}
                </span>
            @endif
        </div>

        @if ($pesanans->count() > 0)
            {{-- A. Tampilan Mobile --}}
            <div class="md:hidden divide-y divide-slate-100">
                @foreach ($pesanans as $pesanan)
                    @php
                        $staffLog = $pesanan->logs->first(function ($l) {
                            return !in_array(strtolower($l->diubah_oleh ?? ''), ['pelanggan', 'system', '']);
                        });
                        $kasirUser = $staffLog ? ($usersByUsername[$staffLog->diubah_oleh] ?? null) : null;
                        $kasirNama = $kasirUser ? ($kasirUser->nama_lengkap ?? $kasirUser->username) : ($staffLog->diubah_oleh ?? null);
                        $firstDetail = $pesanan->details->first();
                        $otherCount = max(0, $pesanan->details->count() - 1);
                        $statusBadgeClass = $statusClasses[$pesanan->status] ?? 'bg-slate-50 text-slate-600 border-slate-200';
                        $statusBadgeLabel = $statusLabels[$pesanan->status] ?? $pesanan->status_label;
                    @endphp
                    <a href="{{ route('admin.owner.transaksi-karyawan.show', $pesanan->id_pesanan) }}"
                       class="block px-3.5 py-3 hover:bg-slate-50/70 transition-colors space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-xs text-slate-900 truncate">
                                {{ $pesanan->no_pesanan }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold border shrink-0 {{ $statusBadgeClass }}">
                                {{ $statusBadgeLabel }}
                            </span>
                        </div>

                        <div class="min-w-0 space-y-0.5">
                            <p class="text-xs font-semibold text-slate-800 truncate">
                                {{ $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pelanggan Umum') }}
                            </p>
                            <p class="text-[11px] text-slate-500 truncate">
                                {{ $firstDetail ? ($firstDetail->qty . 'x ' . ($firstDetail->helm->nama_helm ?? 'Helm')) : 'Tidak ada item' }}
                                @if ($otherCount > 0)
                                    <span class="text-slate-400">+{{ $otherCount }} lainnya</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-0.5 text-[11px]">
                            <span class="text-slate-400 truncate tabular-nums">
                                {{ $pesanan->created_at ? $pesanan->created_at->translatedFormat('d M, H:i') : '-' }}
                                &middot; {{ $pesanan->metode_bayar_label }}
                                @if ($kasirNama)
                                    &middot; {{ $kasirNama }}
                                @endif
                            </span>
                            <span class="font-bold text-slate-900 text-xs tabular-nums shrink-0">
                                {{ format_rupiah($pesanan->grand_total) }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- B. Tampilan Desktop --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50/80 text-slate-400 font-semibold text-[11px] border-b border-slate-100">
                        <tr>
                            <th class="py-2.5 px-4 font-medium">Pesanan</th>
                            <th class="py-2.5 px-4 font-medium">Pelanggan</th>
                            <th class="py-2.5 px-4 font-medium">Kasir</th>
                            <th class="py-2.5 px-4 font-medium">Pembayaran</th>
                            <th class="py-2.5 px-4 font-medium">Status</th>
                            <th class="py-2.5 px-4 font-medium text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($pesanans as $pesanan)
                            @php
                                $staffLog = $pesanan->logs->first(function ($l) {
                                    return !in_array(strtolower($l->diubah_oleh ?? ''), ['pelanggan', 'system', '']);
                                });
                                $kasirUser = $staffLog ? ($usersByUsername[$staffLog->diubah_oleh] ?? null) : null;
                                $kasirNama = $kasirUser ? ($kasirUser->nama_lengkap ?? $kasirUser->username) : ($staffLog->diubah_oleh ?? null);
                                $firstDetail = $pesanan->details->first();
                                $otherCount = max(0, $pesanan->details->count() - 1);
                                $statusBadgeClass = $statusClasses[$pesanan->status] ?? 'bg-slate-50 text-slate-600 border-slate-200';
                                $statusBadgeLabel = $statusLabels[$pesanan->status] ?? $pesanan->status_label;
                            @endphp
                            <tr onclick="window.location='{{ route('admin.owner.transaksi-karyawan.show', $pesanan->id_pesanan) }}'"
                                class="hover:bg-slate-50/70 transition-colors cursor-pointer group">
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <a href="{{ route('admin.owner.transaksi-karyawan.show', $pesanan->id_pesanan) }}"
                                       onclick="event.stopPropagation()"
                                       class="font-mono font-bold text-xs text-slate-900 group-hover:text-blue-600 transition-colors block">
                                        {{ $pesanan->no_pesanan }}
                                    </a>
                                    <span class="text-[11px] text-slate-400 tabular-nums mt-0.5 block">
                                        {{ $pesanan->created_at ? $pesanan->created_at->translatedFormat('d M Y, H:i') : '-' }}
                                    </span>
                                </td>

                                <td class="py-3 px-4 min-w-0">
                                    <div class="font-semibold text-slate-900">
                                        {{ $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pelanggan Umum') }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $firstDetail ? ($firstDetail->qty . 'x ' . ($firstDetail->helm->nama_helm ?? 'Helm')) : 'Tidak ada item' }}
                                        @if ($firstDetail)
                                            <span class="text-slate-400">({{ $firstDetail->warna }}, {{ $firstDetail->ukuran }})</span>
                                        @endif
                                        @if ($otherCount > 0)
                                            <span class="text-slate-400">+{{ $otherCount }} lainnya</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($kasirNama)
                                        <span class="text-slate-700 font-medium">{{ $kasirNama }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td class="py-3 px-4 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5 text-slate-700 font-medium">
                                        <span>{{ $pesanan->metode_bayar_label }}</span>
                                        @if ($pesanan->bukti_bayar)
                                            <i class="fa-regular fa-image text-[11px] text-blue-600" title="Ada bukti bayar"></i>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold border inline-block {{ $statusBadgeClass }}">
                                        {{ $statusBadgeLabel }}
                                    </span>
                                </td>

                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <span class="font-bold text-slate-900 tabular-nums">
                                        {{ format_rupiah($pesanan->grand_total) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-12 px-4 text-center text-slate-400 space-y-1.5">
                <p class="text-sm font-semibold text-slate-700">
                    {{ $hasActiveFilter ? 'Transaksi tidak ditemukan' : 'Belum ada transaksi' }}
                </p>
                <p class="text-xs text-slate-400">
                    {{ $hasActiveFilter ? 'Coba ubah filter atau kata kunci pencarian.' : 'Pesanan yang masuk akan tercatat di sini.' }}
                </p>
                @if ($hasActiveFilter)
                    <div class="pt-2">
                        <a href="{{ route('admin.owner.transaksi-karyawan.index') }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition-colors">
                            <i class="fa-solid fa-rotate-left text-[10px]"></i>
                            <span>Reset Filter</span>
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- 4. Pagination --}}
    @if ($pesanans->hasPages())
        <div class="bg-white p-2 sm:p-3 rounded-xl border border-slate-200/90 shadow-2xs">
            {{ $pesanans->onEachSide(1)->links('partials.pagination-admin') }}
        </div>
    @endif

</div>
@endsection
