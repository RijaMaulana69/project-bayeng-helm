@extends('layouts.admin')

@section('title', 'Laporan Penjualan')
@section('page-title', 'Laporan Penjualan')

@section('content')
@php
    $sum = $summary ?? [];
    $grandPesanan  = (int) ($sum['total_pesanan'] ?? 0);
    $grandUnit     = (int) ($sum['total_unit'] ?? 0);
    $grandTotal    = (float) ($sum['total_omzet'] ?? 0);
    $grandModal    = (float) ($sum['total_modal'] ?? 0);
    $grandLaba     = (float) ($sum['total_laba'] ?? 0);
    $marginPercent = (float) ($sum['margin_persen'] ?? 0);
    $aov           = (float) ($sum['aov'] ?? 0);
    $grandTunai    = (float) ($sum['tunai_total'] ?? 0);
    $grandQris     = (float) ($sum['qris_total'] ?? 0);
    $grandTransfer = (float) ($sum['transfer_total'] ?? 0);
    $grandLainnya  = (float) ($sum['lainnya_total'] ?? 0);
    $grandNonTunai = (float) ($sum['non_tunai_total'] ?? 0);
    $unpricedCount = (int) ($sum['unpriced_produk_count'] ?? 0);

    $modalRatio    = $grandTotal > 0 ? round(($grandModal / $grandTotal) * 100, 1) : 0.0;
    $labaPrefix    = $grandLaba < 0 ? '-' : ($grandLaba > 0 ? '+' : '');
    $labaColor     = $grandLaba < 0 ? 'text-rose-600' : ($grandLaba > 0 ? 'text-emerald-600' : 'text-slate-900');

    $pipeline = $pipeline_stats ?? [];
    $cancelledCount = (int) ($pipeline['cancelled'] ?? 0);

    $reportRows = collect($report_data ?? [])->map(function ($row) {
        $omzet   = (float) ($row['total_omzet'] ?? 0);
        $modal   = (float) ($row['total_modal'] ?? 0);
        $laba    = (float) ($row['total_laba'] ?? 0);
        $pesanan = (int) ($row['total_pesanan'] ?? 0);
        $unit    = (int) ($row['total_unit'] ?? 0);
        $margin  = (float) ($row['margin_persen'] ?? 0);
        $tunai   = (float) ($row['tunai_total'] ?? 0);
        $nonTunai= (float) ($row['non_tunai_total'] ?? 0);
        $isZero  = ($omzet <= 0 && $pesanan <= 0);

        return [
            'label'               => $row['label'] ?? '-',
            'pesanan'             => $pesanan,
            'unit'                => $unit,
            'omzet'               => $omzet,
            'modal'               => $modal,
            'labaAbs'             => abs($laba),
            'labaSign'            => $laba < 0 ? '-' : ($laba > 0 ? '+' : ''),
            'labaColor'           => $laba < 0 ? 'text-rose-600' : ($laba > 0 ? 'text-emerald-600' : 'text-slate-400'),
            'margin'              => $margin,
            'tunai'               => $tunai,
            'nonTunai'            => $nonTunai,
            'isZero'              => $isZero,
            'drillLaporanUrl'     => $row['drill_laporan_url'] ?? null,
            'drillTransaksiUrl'   => $row['drill_transaksi_url'] ?? null,
        ];
    });

    $activeRowCount = $reportRows->where('isZero', false)->count();
    $emptyRowCount  = $reportRows->where('isZero', true)->count();

    $periodeLabel = $periode_label ?? match ($jenis_laporan) {
        'harian'  => ($nama_bulan[$bulan] ?? '') . ' ' . $tahun,
        'bulanan' => 'Tahun ' . $tahun,
        'tahunan' => 'Semua Tahun',
        default   => '',
    };

    $periodUnitLabel = match ($jenis_laporan) {
        'harian'  => 'Tanggal',
        'tahunan' => 'Tahun',
        default   => 'Bulan',
    };

    $modes = [
        'bulanan' => 'Per Bulan',
        'harian'  => 'Per Hari',
        'tahunan' => 'Per Tahun',
    ];

    $shortMonths = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $buildModeUrl = function (string $mode) use ($tahun, $bulan) {
        $params = ['jenis_laporan' => $mode];
        if ($mode !== 'tahunan') {
            $params['tahun'] = $tahun;
        }
        if ($mode === 'harian') {
            $params['bulan'] = $bulan;
        }
        return route('admin.laporan.penjualan', $params);
    };

    $exportParams = ['jenis_laporan' => $jenis_laporan];
    if ($jenis_laporan !== 'tahunan') {
        $exportParams['tahun'] = $tahun;
    }
    if ($jenis_laporan === 'harian') {
        $exportParams['bulan'] = $bulan;
    }

    $periodPickerLabel = $jenis_laporan === 'harian'
        ? (($nama_bulan[$bulan] ?? '') . ' ' . $tahun)
        : ('Tahun ' . $tahun);

    $paymentChannels = collect([
        ['label' => 'Tunai', 'amount' => $grandTunai, 'dot' => 'bg-slate-800', 'bar' => 'bg-slate-800'],
        ['label' => 'QRIS', 'amount' => $grandQris, 'dot' => 'bg-blue-600', 'bar' => 'bg-blue-600'],
        ['label' => 'Transfer', 'amount' => $grandTransfer, 'dot' => 'bg-emerald-500', 'bar' => 'bg-emerald-500'],
    ]);
    if ($grandLainnya > 0) {
        $paymentChannels->push(['label' => 'Lainnya', 'amount' => $grandLainnya, 'dot' => 'bg-amber-500', 'bar' => 'bg-amber-500']);
    }

    $growthPct = $comparison['growth_pct'] ?? null;
    $compLabel = $comparison['label'] ?? null;
@endphp

<div class="space-y-4 w-full">

    {{-- 1. Mode, Periode & Ekspor --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 flex-wrap">
        <div class="inline-flex p-1 bg-slate-200/60 rounded-xl w-full sm:w-auto">
            @foreach ($modes as $key => $label)
                <a href="{{ $buildModeUrl($key) }}"
                   class="flex-1 sm:flex-none px-3.5 py-1.5 rounded-lg text-xs whitespace-nowrap transition-all text-center {{ $jenis_laporan === $key ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center justify-between sm:justify-end gap-2 w-full sm:w-auto">
            @if ($jenis_laporan === 'bulanan')
                <div class="relative flex-1 sm:flex-none"
                     x-data="{ open: false }"
                     @click.outside="open = false"
                     @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="w-full sm:w-auto h-9 px-3 rounded-xl bg-white border border-slate-200/90 hover:border-slate-300 text-xs font-semibold text-slate-800 shadow-2xs inline-flex items-center justify-between gap-2.5 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-1.5 truncate">
                            <i class="fa-regular fa-calendar text-slate-400 text-[11px] shrink-0"></i>
                            <span class="tabular-nums">{{ $periodPickerLabel }}</span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-150 shrink-0"
                           :class="{ 'rotate-180': open }"></i>
                    </button>

                    <div x-show="open"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 min-w-[160px] w-full sm:w-44 max-w-[calc(100vw-2rem)] bg-white rounded-xl border border-slate-200 shadow-lg p-1.5 z-40 space-y-0.5">
                        @foreach ($available_years as $year)
                            @php
                                $isYearSelected = ((int) $tahun === (int) $year);
                            @endphp
                            <a href="{{ route('admin.laporan.penjualan', ['jenis_laporan' => 'bulanan', 'tahun' => $year]) }}"
                               @click="open = false"
                               class="flex items-center justify-between px-2.5 py-2 rounded-lg text-xs tabular-nums transition-colors {{ $isYearSelected ? 'bg-slate-100 text-slate-900 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                                <span>Tahun {{ $year }}</span>
                                @if ($isYearSelected)
                                    <i class="fa-solid fa-check text-[10px] text-slate-900"></i>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @elseif ($jenis_laporan === 'harian')
                <div class="relative flex-1 sm:flex-none"
                     x-data="{
                         open: false,
                         pickerYear: {{ (int) $tahun }},
                         baseUrl: '{{ route('admin.laporan.penjualan') }}'
                     }"
                     @click.outside="open = false"
                     @keydown.escape.window="open = false">
                    <button type="button"
                            @click="open = !open; if (open) pickerYear = {{ (int) $tahun }};"
                            :aria-expanded="open"
                            class="w-full sm:w-auto h-9 px-3 rounded-xl bg-white border border-slate-200/90 hover:border-slate-300 text-xs font-semibold text-slate-800 shadow-2xs inline-flex items-center justify-between gap-2.5 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-1.5 truncate">
                            <i class="fa-regular fa-calendar text-slate-400 text-[11px] shrink-0"></i>
                            <span class="truncate">{{ $periodPickerLabel }}</span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-150 shrink-0"
                           :class="{ 'rotate-180': open }"></i>
                    </button>

                    <div x-show="open"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-64 max-w-[calc(100vw-2rem)] bg-white rounded-xl border border-slate-200 shadow-lg p-2.5 z-40 space-y-2.5">
                        <div class="flex items-center justify-between gap-2 px-0.5">
                            <button type="button"
                                    @click="if (pickerYear > 2000) pickerYear--"
                                    aria-label="Tahun sebelumnya"
                                    class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                            </button>
                            <span class="text-xs font-bold text-slate-900 tabular-nums" x-text="pickerYear"></span>
                            <button type="button"
                                    @click="if (pickerYear < 2100) pickerYear++"
                                    aria-label="Tahun berikutnya"
                                    class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </button>
                        </div>

                        <div class="grid grid-cols-3 gap-1">
                            @foreach ($shortMonths as $mNum => $mLabel)
                                <a :href="`${baseUrl}?jenis_laporan=harian&tahun=${pickerYear}&bulan={{ $mNum }}`"
                                   @click="open = false"
                                   :class="pickerYear === {{ (int) $tahun }} && {{ (int) $mNum }} === {{ (int) $bulan }} ? 'bg-slate-900 text-white font-semibold' : 'text-slate-700 hover:bg-slate-100 font-medium'"
                                   class="py-1.5 px-2 rounded-lg text-center text-xs transition-colors">
                                    {{ $mLabel }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <div class="{{ $jenis_laporan === 'tahunan' ? 'grid grid-cols-2 w-full sm:w-auto sm:inline-flex' : 'inline-flex shrink-0' }} items-center rounded-xl border border-slate-200/90 bg-white shadow-2xs divide-x divide-slate-200/80 overflow-hidden h-9">
                <a href="{{ route('admin.laporan.export-pdf', $exportParams) }}"
                   target="_blank"
                   title="Pratinjau PDF"
                   class="h-full px-3 inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition-colors group">
                    <i class="fa-regular fa-file-pdf text-[13px] text-slate-400 group-hover:text-rose-600 transition-colors"></i>
                    <span>PDF</span>
                </a>

                <a href="{{ route('admin.laporan.export-csv', $exportParams) }}"
                   title="Unduh CSV"
                   class="h-full px-3 inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition-colors group">
                    <i class="fa-regular fa-file-lines text-[13px] text-slate-400 group-hover:text-emerald-600 transition-colors"></i>
                    <span>CSV</span>
                </a>
            </div>
        </div>
    </div>

    {{-- 2. Ringkasan Penjualan --}}
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50">
            <span class="text-xs font-bold text-slate-900">{{ $periodeLabel }}</span>

            @if (($growthPct !== null && $compLabel) || $cancelledCount > 0)
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    @if ($growthPct !== null && $compLabel)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-semibold tabular-nums {{ $growthPct >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            <i class="fa-solid {{ $growthPct >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }} text-[10px]"></i>
                            <span>{{ $growthPct >= 0 ? '+' : '' }}{{ number_format($growthPct, 1, ',', '.') }}% vs {{ $compLabel }}</span>
                        </span>
                    @endif

                    @if ($cancelledCount > 0)
                        <span class="text-slate-500 tabular-nums">
                            {{ number_format($cancelledCount, 0, ',', '.') }} batal
                        </span>
                    @endif
                </div>
            @endif
        </div>

        <div class="dash-grid-4">
            <div class="p-3.5 sm:p-4 space-y-1">
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Penjualan</p>
                <p class="text-base sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums truncate">
                    {{ format_rupiah($grandTotal) }}
                </p>
                <p class="text-[11px] text-slate-400 tabular-nums truncate">
                    {{ number_format($grandPesanan, 0, ',', '.') }} pesanan &middot; {{ number_format($grandUnit, 0, ',', '.') }} pcs
                </p>
            </div>

            <div class="p-3.5 sm:p-4 space-y-1">
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Total Modal</p>
                <p class="text-base sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums truncate">
                    {{ format_rupiah($grandModal) }}
                </p>
                <p class="text-[11px] text-slate-400 tabular-nums truncate">
                    @if ($unpricedCount > 0)
                        <span class="text-amber-600 font-medium">{{ $unpricedCount }} produk belum isi modal</span>
                    @elseif ($grandTotal > 0)
                        {{ number_format($modalRatio, 1, ',', '.') }}% dari penjualan
                    @else
                        Modal barang terjual
                    @endif
                </p>
            </div>

            <div class="p-3.5 sm:p-4 space-y-1">
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Laba Kotor</p>
                <p class="text-base sm:text-xl font-bold tracking-tight {{ $labaColor }} tabular-nums truncate">
                    {{ $labaPrefix }}{{ format_rupiah(abs($grandLaba)) }}
                </p>
                <p class="text-[11px] text-slate-400 tabular-nums truncate">
                    Margin {{ number_format($marginPercent, 1, ',', '.') }}%
                </p>
            </div>

            <div class="p-3.5 sm:p-4 space-y-1">
                <p class="text-[11px] sm:text-xs font-medium text-slate-500">Rata-rata Transaksi</p>
                <p class="text-base sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums truncate">
                    {{ format_rupiah($aov) }}
                </p>
                <p class="text-[11px] text-slate-400 truncate">
                    Per pesanan
                </p>
            </div>
        </div>

        @if ($grandTotal > 0)
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/40 space-y-2">
                <div class="h-1.5 w-full rounded-full bg-slate-200/70 overflow-hidden flex">
                    @foreach ($paymentChannels as $ch)
                        @php
                            $pct = ($ch['amount'] / $grandTotal) * 100;
                        @endphp
                        @if ($pct > 0)
                            <div class="h-full {{ $ch['bar'] }}" style="width: {{ number_format($pct, 2, '.', '') }}%;"></div>
                        @endif
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 text-[11px] sm:text-xs">
                    <span class="text-slate-500 font-medium">Metode Pembayaran</span>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 tabular-nums">
                        @foreach ($paymentChannels as $ch)
                            @php
                                $pct = ($ch['amount'] / $grandTotal) * 100;
                            @endphp
                            <div class="inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full {{ $ch['dot'] }} shrink-0"></span>
                                <span class="text-slate-500">{{ $ch['label'] }}</span>
                                <span class="font-semibold text-slate-900">{{ format_rupiah($ch['amount']) }}</span>
                                <span class="text-slate-400">({{ number_format($pct, 0, ',', '.') }}%)</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if ($unpricedCount > 0)
        <div class="px-3.5 py-2.5 rounded-xl bg-amber-50/80 border border-amber-200/80 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-800">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fa-solid fa-circle-info text-amber-600 shrink-0"></i>
                <span>{{ $unpricedCount }} produk terjual belum punya harga modal.</span>
            </div>
            <a href="{{ route('admin.produk.index', ['stok_filter' => 'tanpa_hpp']) }}"
               class="font-semibold text-amber-900 hover:underline inline-flex items-center gap-1 shrink-0">
                <span>Isi Harga Modal</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    @endif

    {{-- 3. Grafik Penjualan & Helm Terlaris --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3"
         x-data="salesReportChart()"
         x-init="initChart()">
        <div class="{{ $top_products->isNotEmpty() ? 'lg:col-span-8' : 'lg:col-span-12' }} bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center gap-2">
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900">Grafik Penjualan</h2>
                    <span class="text-[11px] text-slate-400">&middot; {{ $periodeLabel }}</span>
                </div>

                @if ($grandPesanan > 0)
                    <div class="inline-flex rounded-lg bg-slate-100 p-0.5 border border-slate-200/70 text-[11px] self-start sm:self-auto">
                        <button type="button"
                                @click="switchMetric('omzet')"
                                :class="metric === 'omzet' ? 'bg-white text-slate-900 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-md transition-all cursor-pointer">
                            Penjualan
                        </button>
                        <button type="button"
                                @click="switchMetric('laba')"
                                :class="metric === 'laba' ? 'bg-white text-slate-900 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-md transition-all cursor-pointer">
                            Laba Kotor
                        </button>
                        <button type="button"
                                @click="switchMetric('orders')"
                                :class="metric === 'orders' ? 'bg-white text-slate-900 font-semibold shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-md transition-all cursor-pointer">
                            Pesanan
                        </button>
                    </div>
                @endif
            </div>

            @if ($grandPesanan > 0)
                <div class="relative w-full h-60 sm:h-64">
                    <canvas id="reportChart"></canvas>
                </div>
            @else
                <div class="h-44 flex flex-col items-center justify-center text-center text-xs text-slate-400 space-y-1">
                    <i class="fa-solid fa-chart-column text-xl text-slate-300"></i>
                    <p class="font-semibold text-slate-600">Belum ada penjualan pada {{ $periodeLabel }}</p>
                    <p>Grafik tampil setelah ada transaksi selesai.</p>
                </div>
            @endif
        </div>

        @if ($top_products->isNotEmpty())
            <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900">Helm Terlaris</h2>
                    <span class="text-[11px] text-slate-400">{{ $periodeLabel }}</span>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach ($top_products as $index => $prod)
                        @php
                            $stokSisa = $prod['stok_sisa'];
                        @endphp
                        <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 h-5 rounded-full {{ $index === 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }} text-[10px] font-bold inline-flex items-center justify-center shrink-0">
                                    {{ $index + 1 }}
                                </span>
                                <div class="min-w-0">
                                    @if (!empty($prod['id_helm']))
                                        <a href="{{ route('admin.produk.edit', $prod['id_helm']) }}"
                                           class="font-medium text-slate-900 hover:text-blue-600 transition-colors block truncate">
                                            {{ $prod['nama_helm'] }}
                                        </a>
                                    @else
                                        <span class="font-medium text-slate-900 block truncate">
                                            {{ $prod['nama_helm'] }}
                                        </span>
                                    @endif

                                    <div class="flex items-center gap-1.5 text-[10px] tabular-nums mt-0.5">
                                        <span class="text-slate-400">{{ number_format($prod['kontribusi_persen'], 1, ',', '.') }}% dari total</span>
                                        @if ($stokSisa !== null && $stokSisa <= 3)
                                            <span class="text-slate-300">&middot;</span>
                                            <span class="{{ $stokSisa <= 0 ? 'text-rose-600 font-semibold' : 'text-amber-600 font-semibold' }}">
                                                {{ $stokSisa <= 0 ? 'Stok habis' : 'Sisa ' . $stokSisa }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="text-right shrink-0 tabular-nums">
                                <span class="font-bold text-slate-900 block">
                                    {{ number_format($prod['total_qty'], 0, ',', '.') }} pcs
                                </span>
                                <span class="text-[10px] text-slate-400 block">
                                    {{ format_rupiah($prod['total_subtotal']) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- 4. Rincian Penjualan --}}
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden"
         x-data="{ showEmpty: false }">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 text-xs bg-slate-50/50">
            <h2 class="font-semibold text-slate-800">Rincian per {{ $periodUnitLabel }}</h2>
            @if ($activeRowCount > 0 && $emptyRowCount > 0)
                <button type="button"
                        @click="showEmpty = !showEmpty"
                        class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 cursor-pointer">
                    <span x-text="showEmpty ? 'Hanya yang terisi' : 'Tampilkan semua ({{ $reportRows->count() }})'">
                        Tampilkan semua ({{ $reportRows->count() }})
                    </span>
                </button>
            @else
                <span class="text-[11px] text-slate-400">{{ $periodeLabel }}</span>
            @endif
        </div>

        @if ($activeRowCount > 0)
            {{-- A. Tampilan Mobile --}}
            <div class="md:hidden divide-y divide-slate-100">
                @foreach ($reportRows as $row)
                    @php
                        $primaryUrl = $row['drillLaporanUrl'] ?? $row['drillTransaksiUrl'];
                    @endphp
                    <div @if ($row['isZero']) x-show="showEmpty" x-cloak @endif
                         class="px-3.5 py-3 space-y-1.5 {{ $row['isZero'] ? 'opacity-45' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            @if ($row['pesanan'] > 0 && $primaryUrl)
                                <a href="{{ $primaryUrl }}"
                                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-900 hover:text-blue-600 transition-colors">
                                    <span>{{ $row['label'] }}</span>
                                    <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                                </a>
                            @else
                                <span class="text-xs font-semibold text-slate-700">{{ $row['label'] }}</span>
                            @endif

                            <span class="text-xs font-bold text-slate-900 tabular-nums">
                                {{ format_rupiah($row['omzet']) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-[11px] tabular-nums">
                            <div class="text-slate-500">
                                @if ($row['pesanan'] > 0 && $row['drillTransaksiUrl'])
                                    <a href="{{ $row['drillTransaksiUrl'] }}" class="text-blue-600 font-medium hover:underline">
                                        {{ number_format($row['pesanan'], 0, ',', '.') }} pesanan
                                    </a>
                                @else
                                    <span>{{ number_format($row['pesanan'], 0, ',', '.') }} pesanan</span>
                                @endif
                                <span>&middot; {{ number_format($row['unit'], 0, ',', '.') }} pcs &middot; Modal {{ format_rupiah($row['modal']) }}</span>
                            </div>
                            <span class="font-semibold {{ $row['labaColor'] }} shrink-0">
                                Laba {{ $row['labaSign'] }}{{ format_rupiah($row['labaAbs']) }}
                            </span>
                        </div>

                        @if ($row['tunai'] > 0 || $row['nonTunai'] > 0)
                            <div class="text-[11px] text-slate-400 tabular-nums">
                                Tunai {{ format_rupiah($row['tunai']) }} &middot; Non-Tunai {{ format_rupiah($row['nonTunai']) }}
                            </div>
                        @endif
                    </div>
                @endforeach

                <div class="px-3.5 py-3 bg-slate-50/70 space-y-1 text-xs tabular-nums">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-slate-700">
                            Total ({{ number_format($grandPesanan, 0, ',', '.') }} pesanan &middot; {{ number_format($grandUnit, 0, ',', '.') }} pcs)
                        </span>
                        <span class="font-bold text-slate-900">{{ format_rupiah($grandTotal) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-500">Modal {{ format_rupiah($grandModal) }}</span>
                        <span class="font-semibold {{ $labaColor }}">
                            Laba {{ $labaPrefix }}{{ format_rupiah(abs($grandLaba)) }} ({{ number_format($marginPercent, 1, ',', '.') }}%)
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-400">
                        Tunai {{ format_rupiah($grandTunai) }} &middot; Non-Tunai {{ format_rupiah($grandNonTunai) }}
                    </div>
                </div>
            </div>

            {{-- B. Tampilan Desktop --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50/80 text-slate-400 font-semibold text-[11px] border-b border-slate-100">
                        <tr>
                            <th class="py-2.5 px-4 font-medium">{{ $periodUnitLabel }}</th>
                            <th class="py-2.5 px-4 font-medium text-center">Pesanan</th>
                            <th class="py-2.5 px-4 font-medium text-right">Penjualan</th>
                            <th class="py-2.5 px-4 font-medium text-right">Modal</th>
                            <th class="py-2.5 px-4 font-medium text-right">Laba Kotor</th>
                            <th class="py-2.5 px-4 font-medium text-right">Tunai</th>
                            <th class="py-2.5 px-4 font-medium text-right">Non-Tunai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($reportRows as $row)
                            @php
                                $primaryUrl = $row['drillLaporanUrl'] ?? $row['drillTransaksiUrl'];
                            @endphp
                            <tr @if ($row['isZero']) x-show="showEmpty" x-cloak @endif
                                class="hover:bg-slate-50/60 transition-colors {{ $row['isZero'] ? 'opacity-45' : '' }}">
                                <td class="py-2.5 px-4 font-semibold text-slate-900 whitespace-nowrap">
                                    @if ($row['pesanan'] > 0 && $primaryUrl)
                                        <a href="{{ $primaryUrl }}"
                                           class="inline-flex items-center gap-1.5 text-slate-900 hover:text-blue-600 transition-colors"
                                           title="{{ $row['drillLaporanUrl'] ? 'Lihat rincian periode' : 'Lihat daftar transaksi' }}">
                                            <span>{{ $row['label'] }}</span>
                                            <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                                        </a>
                                    @else
                                        {{ $row['label'] }}
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 text-center tabular-nums whitespace-nowrap">
                                    @if ($row['pesanan'] > 0 && $row['drillTransaksiUrl'])
                                        <a href="{{ $row['drillTransaksiUrl'] }}"
                                           class="font-semibold text-blue-600 hover:underline"
                                           title="Lihat daftar transaksi">
                                            {{ number_format($row['pesanan'], 0, ',', '.') }}
                                        </a>
                                        <span class="block text-[10px] text-slate-400">{{ number_format($row['unit'], 0, ',', '.') }} pcs</span>
                                    @else
                                        <span class="text-slate-400">0</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 text-right tabular-nums font-bold text-slate-900 whitespace-nowrap">
                                    {{ format_rupiah($row['omzet']) }}
                                </td>
                                <td class="py-2.5 px-4 text-right tabular-nums text-slate-500 whitespace-nowrap">
                                    {{ format_rupiah($row['modal']) }}
                                </td>
                                <td class="py-2.5 px-4 text-right tabular-nums whitespace-nowrap">
                                    <span class="font-semibold {{ $row['labaColor'] }} block">
                                        {{ $row['labaSign'] }}{{ format_rupiah($row['labaAbs']) }}
                                    </span>
                                    @if ($row['omzet'] > 0)
                                        <span class="text-[10px] text-slate-400 block">
                                            {{ number_format($row['margin'], 1, ',', '.') }}%
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 text-right tabular-nums text-slate-600 whitespace-nowrap">
                                    {{ format_rupiah($row['tunai']) }}
                                </td>
                                <td class="py-2.5 px-4 text-right tabular-nums text-slate-600 whitespace-nowrap">
                                    {{ format_rupiah($row['nonTunai']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50/80 font-bold border-t border-slate-200 text-slate-900 text-xs">
                        <tr>
                            <td class="py-3 px-4 text-[11px] uppercase tracking-wider">Total</td>
                            <td class="py-3 px-4 text-center tabular-nums">
                                <span>{{ number_format($grandPesanan, 0, ',', '.') }}</span>
                                <span class="block text-[10px] font-normal text-slate-500">{{ number_format($grandUnit, 0, ',', '.') }} pcs</span>
                            </td>
                            <td class="py-3 px-4 text-right tabular-nums text-blue-700">{{ format_rupiah($grandTotal) }}</td>
                            <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ format_rupiah($grandModal) }}</td>
                            <td class="py-3 px-4 text-right tabular-nums {{ $grandLaba < 0 ? 'text-rose-600' : ($grandLaba > 0 ? 'text-emerald-700' : 'text-slate-700') }}">
                                <span>{{ $labaPrefix }}{{ format_rupiah(abs($grandLaba)) }}</span>
                                <span class="block text-[10px] font-normal text-slate-500">{{ number_format($marginPercent, 1, ',', '.') }}%</span>
                            </td>
                            <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ format_rupiah($grandTunai) }}</td>
                            <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ format_rupiah($grandNonTunai) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="px-4 py-2.5 bg-slate-50/50 border-t border-slate-100 text-[11px] text-slate-400">
                Berdasarkan pesanan selesai dan harga modal saat ini.
            </div>
        @else
            <div class="py-12 px-4 text-center text-xs text-slate-400 space-y-1">
                <p class="text-sm font-semibold text-slate-700">Belum ada penjualan selesai</p>
                <p>Belum ada transaksi pada {{ $periodeLabel ?: 'periode ini' }}.</p>
            </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
    (function() {
        let reportChartInstance = null;

        window.salesReportChart = function() {
            return {
                metric: 'omzet',
                labels: {!! json_encode($chart_labels ?? []) !!},
                series: {
                    omzet: {
                        label: 'Penjualan',
                        data: {!! json_encode($chart_data ?? []) !!},
                        bg: 'rgba(37, 99, 235, 0.85)',
                        hover: '#1d4ed8',
                    },
                    laba: {
                        label: 'Laba Kotor',
                        data: {!! json_encode($chart_laba ?? []) !!},
                        bg: 'rgba(16, 185, 129, 0.85)',
                        hover: '#059669',
                    },
                    orders: {
                        label: 'Pesanan Selesai',
                        data: {!! json_encode($chart_orders ?? []) !!},
                        bg: 'rgba(15, 23, 42, 0.85)',
                        hover: '#0f172a',
                    }
                },

                destroy() {
                    if (reportChartInstance) {
                        reportChartInstance.destroy();
                        reportChartInstance = null;
                    }
                },

                initChart() {
                    this.$nextTick(() => {
                        const canvas = document.getElementById('reportChart');
                        if (!canvas || typeof Chart === 'undefined') return;

                        const existing = Chart.getChart(canvas);
                        if (existing) existing.destroy();

                        const current = this.series[this.metric];
                        const ctx = canvas.getContext('2d');

                        reportChartInstance = new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: this.labels,
                                datasets: [{
                                    label: current.label,
                                    data: current.data,
                                    backgroundColor: current.bg,
                                    hoverBackgroundColor: current.hover,
                                    borderRadius: 6,
                                    maxBarThickness: 32,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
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
                                                const activeSeries = this.series[this.metric];
                                                const val = Number(context.raw || 0);
                                                if (this.metric === 'orders') {
                                                    return activeSeries.label + ': ' + val.toLocaleString('id-ID') + ' pesanan';
                                                }
                                                const prefix = val < 0 ? '-Rp ' : 'Rp ';
                                                return activeSeries.label + ': ' + prefix + Math.abs(val).toLocaleString('id-ID');
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        grid: { display: false },
                                        ticks: { font: { size: 10, family: "'Plus Jakarta Sans', sans-serif" }, color: '#64748b' }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        grid: { color: '#f1f5f9' },
                                        ticks: {
                                            font: { size: 9, family: "'Plus Jakarta Sans', sans-serif" },
                                            color: '#64748b',
                                            callback: (value) => {
                                                if (this.metric === 'orders') {
                                                    return Number.isInteger(value) ? value : '';
                                                }
                                                const absVal = Math.abs(value);
                                                const sign = value < 0 ? '-' : '';
                                                if (absVal >= 1000000) return sign + (absVal / 1000000).toFixed(1).replace(/\.0$/, '') + ' jt';
                                                if (absVal >= 1000) return sign + Math.round(absVal / 1000) + ' rb';
                                                return value;
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    });
                },

                switchMetric(nextMetric) {
                    const chart = reportChartInstance || (typeof Chart !== 'undefined' ? Chart.getChart(document.getElementById('reportChart')) : null);
                    if (this.metric === nextMetric || !chart) return;
                    this.metric = nextMetric;
                    const current = this.series[nextMetric];
                    const ds = chart.data.datasets[0];
                    ds.label = current.label;
                    ds.data = current.data;
                    ds.backgroundColor = current.bg;
                    ds.hoverBackgroundColor = current.hover;
                    chart.update();
                }
            };
        };

        document.addEventListener('livewire:navigating', function cleanupReportChart() {
            if (reportChartInstance) {
                reportChartInstance.destroy();
                reportChartInstance = null;
            }
            const canvas = document.getElementById('reportChart');
            if (canvas && typeof Chart !== 'undefined') {
                const c = Chart.getChart(canvas);
                if (c) c.destroy();
            }
        }, { once: true });
    })();
</script>
@endpush
