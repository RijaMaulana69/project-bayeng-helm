<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Helm;
use App\Models\Pesanan;
use App\Models\StokMasuk;
use App\Models\VarianHelm;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private function resolveOwnerPeriodMeta(string $selectedPeriod): array
    {
        $now = Carbon::now();

        return match ($selectedPeriod) {
            'today' => [
                'label'      => 'Hari Ini (' . $now->translatedFormat('d M') . ')',
                'start'      => $now->copy()->startOfDay(),
                'end'        => $now->copy()->endOfDay(),
                'prev_start' => $now->copy()->subDay()->startOfDay(),
                'prev_end'   => $now->copy()->subDay()->endOfDay(),
                'comp_label' => 'kemarin',
                'report_url' => route('admin.laporan.penjualan', ['jenis_laporan' => 'harian', 'tahun' => $now->year, 'bulan' => $now->month]),
            ],
            'yesterday' => [
                'label'      => 'Kemarin (' . $now->copy()->subDay()->translatedFormat('d M') . ')',
                'start'      => $now->copy()->subDay()->startOfDay(),
                'end'        => $now->copy()->subDay()->endOfDay(),
                'prev_start' => $now->copy()->subDays(2)->startOfDay(),
                'prev_end'   => $now->copy()->subDays(2)->endOfDay(),
                'comp_label' => $now->copy()->subDays(2)->translatedFormat('d M'),
                'report_url' => route('admin.laporan.penjualan', ['jenis_laporan' => 'harian', 'tahun' => $now->copy()->subDay()->year, 'bulan' => $now->copy()->subDay()->month]),
            ],
            '7days' => [
                'label'      => '7 Hari Terakhir',
                'start'      => $now->copy()->subDays(6)->startOfDay(),
                'end'        => $now->copy()->endOfDay(),
                'prev_start' => $now->copy()->subDays(13)->startOfDay(),
                'prev_end'   => $now->copy()->subDays(7)->endOfDay(),
                'comp_label' => '7 hari sebelumnya',
                'report_url' => route('admin.laporan.penjualan', ['jenis_laporan' => 'harian', 'tahun' => $now->year, 'bulan' => $now->month]),
            ],
            '30days' => [
                'label'      => '30 Hari Terakhir',
                'start'      => $now->copy()->subDays(29)->startOfDay(),
                'end'        => $now->copy()->endOfDay(),
                'prev_start' => $now->copy()->subDays(59)->startOfDay(),
                'prev_end'   => $now->copy()->subDays(30)->endOfDay(),
                'comp_label' => '30 hari sebelumnya',
                'report_url' => route('admin.laporan.penjualan', ['jenis_laporan' => 'harian', 'tahun' => $now->year, 'bulan' => $now->month]),
            ],
            'this_month' => [
                'label'      => $now->translatedFormat('F Y'),
                'start'      => $now->copy()->startOfMonth(),
                'end'        => $now->copy()->endOfMonth(),
                'prev_start' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
                'prev_end'   => $now->copy()->subMonthNoOverflow()->endOfMonth(),
                'comp_label' => $now->copy()->subMonthNoOverflow()->translatedFormat('M Y'),
                'report_url' => route('admin.laporan.penjualan', ['jenis_laporan' => 'harian', 'tahun' => $now->year, 'bulan' => $now->month]),
            ],
            default => [
                'label'      => 'Semua Waktu',
                'start'      => null,
                'end'        => null,
                'prev_start' => null,
                'prev_end'   => null,
                'comp_label' => null,
                'report_url' => route('admin.laporan.penjualan', ['jenis_laporan' => 'tahunan']),
            ],
        };
    }

    private function buildOwnerChartForPeriod(string $selectedPeriod): array
    {
        $now = Carbon::now();
        $labels = [];
        $omzet = [];
        $orders = [];

        if ($selectedPeriod === 'all') {
            $subtitle = 'Tahun ' . $now->year;
            $monthlyData = Pesanan::where('status', 'completed')
                ->whereYear('created_at', $now->year)
                ->selectRaw('MONTH(created_at) as bulan, COUNT(*) as total_pesanan, SUM(grand_total) as total_omzet')
                ->groupByRaw('MONTH(created_at)')
                ->get()
                ->keyBy('bulan');

            $bulanNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            for ($m = 1; $m <= 12; $m++) {
                $row = $monthlyData->get($m);
                $labels[] = $bulanNames[$m];
                $omzet[] = $row ? (float) $row->total_omzet : 0.0;
                $orders[] = $row ? (int) $row->total_pesanan : 0;
            }

            return compact('subtitle', 'labels', 'omzet', 'orders');
        }

        if ($selectedPeriod === 'this_month') {
            $subtitle = $now->translatedFormat('F Y');
            $daysInMonth = $now->daysInMonth;
            $dailyData = Pesanan::where('status', 'completed')
                ->whereYear('created_at', $now->year)
                ->whereMonth('created_at', $now->month)
                ->selectRaw('DAY(created_at) as hari, COUNT(*) as total_pesanan, SUM(grand_total) as total_omzet')
                ->groupByRaw('DAY(created_at)')
                ->get()
                ->keyBy('hari');

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $row = $dailyData->get($d);
                $labels[] = (string) $d;
                $omzet[] = $row ? (float) $row->total_omzet : 0.0;
                $orders[] = $row ? (int) $row->total_pesanan : 0;
            }

            return compact('subtitle', 'labels', 'omzet', 'orders');
        }

        $daysCount = $selectedPeriod === '30days' ? 30 : 7;
        $subtitle = $daysCount === 30 ? '30 hari terakhir' : '7 hari terakhir';
        $rangeStart = $now->copy()->subDays($daysCount - 1)->startOfDay();

        $dailyData = Pesanan::where('status', 'completed')
            ->where('created_at', '>=', $rangeStart)
            ->selectRaw('DATE(created_at) as tgl, COUNT(*) as total_pesanan, SUM(grand_total) as total_omzet')
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy('tgl');

        for ($i = $daysCount - 1; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dateStr = $day->format('Y-m-d');
            $row = $dailyData->get($dateStr);
            $labels[] = $daysCount === 30 ? $day->format('j/n') : $day->translatedFormat('d M');
            $omzet[] = $row ? (float) $row->total_omzet : 0.0;
            $orders[] = $row ? (int) $row->total_pesanan : 0;
        }

        return compact('subtitle', 'labels', 'omzet', 'orders');
    }

    public function index(Request $request)
    {
        $user = Auth::guard('web')->user();
        if ($user) {
            $user->update(['last_active' => now()]);
        }

        $isOwner = $user ? $user->isOwner() : false;

        // 1. Operational Real-time Counts (Shared by both roles)
        $unpaidPickupScope = function ($q) {
            $q->where('status', 'unpaid_pickup')
                ->orWhere(fn ($sub) => $sub->where('status', 'ready')->where('metode_bayar', 'tunai'));
        };
        $readyPickupScope = function ($q) {
            $q->where('status', 'ready')
                ->where(fn ($sub) => $sub->whereNull('metode_bayar')->orWhere('metode_bayar', '!=', 'tunai'));
        };

        $pickup_ready_count = Pesanan::where($readyPickupScope)->count();
        $pickup_unpaid_count = Pesanan::where($unpaidPickupScope)->count();
        $pesanan_siap_ambil = $pickup_ready_count + $pickup_unpaid_count;
        $pesanan_perlu_disiapkan = Pesanan::whereIn('status', ['paid', 'processing'])->count();
        $pesanan_pending_count = Pesanan::where('status', 'pending')->count();
        $pesanan_hari_ini = Pesanan::whereDate('created_at', today())->count();
        $total_pesanan = Pesanan::count();
        $total_produk = Helm::count();
        $total_varian = VarianHelm::count();

        $activePickupBase = Pesanan::whereIn('status', ['ready', 'unpaid_pickup'])->whereNotNull('batas_ambil');
        $pesanan_lewat_batas_ambil = (clone $activePickupBase)->whereDate('batas_ambil', '<', today())->count();
        $pesanan_batas_hari_ini = (clone $activePickupBase)->whereDate('batas_ambil', today())->count();

        // 2. Realistic Inventory Tracking (Variant Level: <= 3 kritis, <= 0 habis)
        $varian_habis_count = VarianHelm::where('stok', '<=', 0)->count();
        $varian_menipis_count = VarianHelm::where('stok', '>', 0)->where('stok', '<=', 3)->count();
        $total_stok_kritis = $varian_habis_count + $varian_menipis_count;

        $stok_kritis_model_count = Helm::whereHas('varians', fn ($q) => $q->where('stok', '<=', 3))->count();
        $stok_habis_model_count = Helm::whereHas('varians', fn ($q) => $q->where('stok', '<=', 0))->count();
        $stok_menipis_model_count = Helm::whereHas('varians', fn ($q) => $q->where('stok', '>', 0)->where('stok', '<=', 3))->count();

        $stok_kritis_varian = VarianHelm::with(['helm.merk'])
            ->where('stok', '<=', 3)
            ->orderBy('stok', 'asc')
            ->orderBy('id_varian', 'asc')
            ->take(6)
            ->get();

        $owner_stok_habis = $isOwner
            ? VarianHelm::with(['helm.merk'])
                ->where('stok', '<=', 0)
                ->orderBy('id_varian', 'asc')
                ->take(6)
                ->get()
            : collect();

        $owner_stok_menipis = $isOwner
            ? VarianHelm::with(['helm.merk'])
                ->where('stok', '>', 0)
                ->where('stok', '<=', 3)
                ->orderBy('stok', 'asc')
                ->orderBy('id_varian', 'asc')
                ->take(6)
                ->get()
            : collect();

        $buildStokKritisHelmQuery = function (string $mode) {
            $variantConstraint = match ($mode) {
                'habis'   => fn ($q) => $q->where('stok', '<=', 0),
                'menipis' => fn ($q) => $q->where('stok', '>', 0)->where('stok', '<=', 3),
                default   => fn ($q) => $q->where('stok', '<=', 3),
            };

            $query = Helm::whereHas('varians', $variantConstraint)
                ->with(['merk', 'varians' => function ($q) use ($variantConstraint) {
                    $variantConstraint($q);
                    $q->orderBy('stok', 'asc')->orderBy('id_varian', 'asc');
                }])
                ->withCount([
                    'varians as varian_habis_count' => fn ($q) => $q->where('stok', '<=', 0),
                    'varians as varian_menipis_count' => fn ($q) => $q->where('stok', '>', 0)->where('stok', '<=', 3),
                ]);

            if ($mode === 'menipis') {
                return $query->orderByDesc('varian_menipis_count')->orderBy('id_helm', 'desc');
            }

            return $query->orderByDesc('varian_habis_count')
                ->orderByDesc('varian_menipis_count')
                ->orderBy('id_helm', 'desc');
        };

        $ownerLimit = $isOwner ? 5 : 6;
        $stok_kritis_helm = $buildStokKritisHelmQuery('all')->take($ownerLimit)->get();
        $stok_habis_helm = $buildStokKritisHelmQuery('habis')->take($ownerLimit)->get();
        $stok_menipis_helm = $buildStokKritisHelmQuery('menipis')->take($ownerLimit)->get();
        $stok_menipis = Helm::where('stok', '<', 5)->orderBy('stok')->take(5)->get();

        // 3. Recent Orders & Operational Pickup Queue
        $pesanan_pickup = Pesanan::with(['pelanggan', 'details.helm'])
            ->whereIn('status', ['ready', 'unpaid_pickup'])
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $pesanan_pickup_unpaid = !$isOwner
            ? Pesanan::with(['pelanggan', 'details.helm'])
                ->where($unpaidPickupScope)
                ->orderBy('created_at', 'desc')
                ->take(6)
                ->get()
            : collect();

        $pesanan_pickup_ready = !$isOwner
            ? Pesanan::with(['pelanggan', 'details.helm'])
                ->where($readyPickupScope)
                ->orderBy('created_at', 'desc')
                ->take(6)
                ->get()
            : collect();

        $pesanan_terbaru = Pesanan::with(['pelanggan', 'details.helm.merk'])
            ->orderBy('created_at', 'desc')
            ->take($isOwner ? 5 : 6)
            ->get();

        $owner_orders_aktif = $isOwner
            ? Pesanan::with(['pelanggan', 'details.helm.merk'])
                ->whereIn('status', ['pending', 'unpaid_pickup', 'paid', 'processing', 'ready'])
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get()
            : collect();

        $owner_orders_completed = $isOwner
            ? Pesanan::with(['pelanggan', 'details.helm.merk'])
                ->where('status', 'completed')
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get()
            : collect();

        // 3b. Daily Cashier Summary Metrics (Exclusively computed for Karyawan)
        $kasir_selesai_hari_ini = 0;
        $kas_tunai_hari_ini_count = 0;
        $non_tunai_hari_ini_count = 0;
        $helm_terjual_hari_ini = 0;
        $order_hari_ini_kasir = 0;
        $order_hari_ini_online = 0;

        if (!$isOwner) {
            $selesaiHariIniBase = Pesanan::where('status', 'completed')->whereDate('created_at', today());
            $kasir_selesai_hari_ini = (clone $selesaiHariIniBase)->count();
            $kas_tunai_hari_ini_count = (clone $selesaiHariIniBase)->where('metode_bayar', 'tunai')->count();
            $non_tunai_hari_ini_count = (clone $selesaiHariIniBase)
                ->where(fn ($q) => $q->whereNull('metode_bayar')->orWhere('metode_bayar', '!=', 'tunai'))
                ->count();

            $selesaiHariIniIds = (clone $selesaiHariIniBase)->pluck('id_pesanan');
            $helm_terjual_hari_ini = $selesaiHariIniIds->isNotEmpty()
                ? (int) DetailPesanan::whereIn('id_pesanan', $selesaiHariIniIds)->sum('qty')
                : 0;

            $orderHariIniBase = Pesanan::whereDate('created_at', today());
            $order_hari_ini_kasir = (clone $orderHariIniBase)->where('metode_bayar', 'tunai')->count();
            $order_hari_ini_online = (clone $orderHariIniBase)
                ->where(fn ($q) => $q->whereNull('metode_bayar')->orWhere('metode_bayar', '!=', 'tunai'))
                ->count();
        }

        // 4. Financial & Analytics Data (Exclusively computed for Owner)
        $omzet_hari_ini = (float) Pesanan::where('status', 'completed')->whereDate('created_at', today())->sum('grand_total');
        $omzet_bulan = (float) Pesanan::where('status', 'completed')->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('grand_total');

        $selected_period = 'today';
        $periode_label = 'Hari Ini (' . now()->translatedFormat('d M') . ')';
        $period_total_pesanan = 0;
        $period_completed_pesanan = 0;
        $period_aktif_pesanan = 0;
        $period_cancelled_pesanan = 0;
        $period_omzet = 0.0;
        $period_modal = 0.0;
        $period_laba = 0.0;
        $period_margin = 0.0;
        $period_unit_terjual = 0;
        $period_unpriced_count = 0;
        $period_aov = 0.0;
        $period_growth_pct = null;
        $period_comp_label = null;
        $period_report_url = route('admin.laporan.penjualan');
        $owner_nilai_stok = 0.0;
        $owner_total_stok_fisik = 0;
        $owner_restok_bulan_kali = 0;
        $owner_restok_bulan_unit = 0;
        $owner_restok_bulan_nilai = 0.0;
        $owner_pesanan_aktif_count = 0;
        $owner_pesanan_aktif_nilai = 0.0;
        $owner_chart = ['subtitle' => '', 'labels' => [], 'omzet' => [], 'orders' => []];
        $chart_labels = [];
        $chart_values = [];
        $chart_orders = [];
        $daily_labels = [];
        $daily_values = [];
        $daily_orders = [];

        if ($isOwner) {
            $owner_total_stok_fisik = (int) VarianHelm::where('stok', '>', 0)->sum('stok');
            $owner_nilai_stok = (float) (Helm::selectRaw('COALESCE(SUM(CASE WHEN stok > 0 THEN harga_awal * stok ELSE 0 END), 0) as total')->value('total') ?? 0);

            $bmAgg = StokMasuk::whereMonth('tgl_masuk', now()->month)
                ->whereYear('tgl_masuk', now()->year)
                ->selectRaw('COUNT(*) as total_kali, COALESCE(SUM(jumlah), 0) as total_unit, COALESCE(SUM(jumlah * COALESCE(harga_awal, 0)), 0) as total_nilai')
                ->first();
            $owner_restok_bulan_kali = (int) ($bmAgg->total_kali ?? 0);
            $owner_restok_bulan_unit = (int) ($bmAgg->total_unit ?? 0);
            $owner_restok_bulan_nilai = (float) ($bmAgg->total_nilai ?? 0);

            $aktifAgg = Pesanan::whereIn('status', ['pending', 'unpaid_pickup', 'paid', 'processing', 'ready'])
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(grand_total), 0) as total_nilai')
                ->first();
            $owner_pesanan_aktif_count = (int) ($aktifAgg->total_count ?? 0);
            $owner_pesanan_aktif_nilai = (float) ($aktifAgg->total_nilai ?? 0);

            $validPeriods = ['today', 'yesterday', '7days', '30days', 'this_month', 'all'];
            $requestedPeriod = $request->query('period');
            $selected_period = ($requestedPeriod && in_array($requestedPeriod, $validPeriods, true))
                ? $requestedPeriod
                : '30days';

            $meta = $this->resolveOwnerPeriodMeta($selected_period);
            $periode_label = $meta['label'];
            $period_comp_label = $meta['comp_label'];
            $period_report_url = $meta['report_url'];

            $periodQuery = Pesanan::query();
            if ($meta['start'] && $meta['end']) {
                $periodQuery->whereBetween('created_at', [$meta['start'], $meta['end']]);
            }

            $statusCounts = (clone $periodQuery)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $period_total_pesanan = (int) $statusCounts->sum();
            $period_completed_pesanan = (int) ($statusCounts['completed'] ?? 0);
            $period_cancelled_pesanan = (int) ($statusCounts['cancelled'] ?? 0);
            $period_aktif_pesanan = (int) (
                ($statusCounts['pending'] ?? 0)
                + ($statusCounts['unpaid_pickup'] ?? 0)
                + ($statusCounts['paid'] ?? 0)
                + ($statusCounts['processing'] ?? 0)
                + ($statusCounts['ready'] ?? 0)
            );

            $completedOrders = (clone $periodQuery)
                ->with('details.helm')
                ->where('status', 'completed')
                ->get();

            $period_omzet = (float) $completedOrders->sum('grand_total');
            $unpricedIds = [];

            foreach ($completedOrders as $order) {
                foreach ($order->details as $detail) {
                    $qty = (int) $detail->qty;
                    $hargaAwal = (float) ($detail->helm->harga_awal ?? 0);
                    $period_unit_terjual += $qty;
                    $period_modal += $hargaAwal * $qty;

                    if ($hargaAwal <= 0 && $detail->id_helm) {
                        $unpricedIds[$detail->id_helm] = true;
                    }
                }
            }

            $period_unpriced_count = count($unpricedIds);
            $period_laba = $period_omzet - $period_modal;
            $period_margin = $period_omzet > 0 ? round(($period_laba / $period_omzet) * 100, 1) : 0.0;
            $period_aov = $period_completed_pesanan > 0 ? ($period_omzet / $period_completed_pesanan) : 0.0;

            if ($meta['prev_start'] && $meta['prev_end']) {
                $prevOmzet = (float) Pesanan::where('status', 'completed')
                    ->whereBetween('created_at', [$meta['prev_start'], $meta['prev_end']])
                    ->sum('grand_total');

                if ($prevOmzet > 0) {
                    $period_growth_pct = round((($period_omzet - $prevOmzet) / $prevOmzet) * 100, 1);
                }
            }

            $owner_chart = $this->buildOwnerChartForPeriod($selected_period);
            $chart_labels = $owner_chart['labels'];
            $chart_values = $owner_chart['omzet'];
            $chart_orders = $owner_chart['orders'];
        }

        return view('admin.dashboard', compact(
            'user',
            'isOwner',
            'selected_period',
            'periode_label',
            'period_total_pesanan',
            'period_completed_pesanan',
            'period_aktif_pesanan',
            'period_cancelled_pesanan',
            'period_omzet',
            'period_modal',
            'period_laba',
            'period_margin',
            'period_unit_terjual',
            'period_unpriced_count',
            'period_aov',
            'period_growth_pct',
            'period_comp_label',
            'period_report_url',
            'owner_nilai_stok',
            'owner_total_stok_fisik',
            'owner_restok_bulan_kali',
            'owner_restok_bulan_unit',
            'owner_restok_bulan_nilai',
            'owner_pesanan_aktif_count',
            'owner_pesanan_aktif_nilai',
            'owner_chart',
            'pickup_ready_count',
            'pickup_unpaid_count',
            'pesanan_siap_ambil',
            'pesanan_perlu_disiapkan',
            'pesanan_pending_count',
            'pesanan_hari_ini',
            'omzet_hari_ini',
            'omzet_bulan',
            'total_pesanan',
            'total_produk',
            'total_varian',
            'varian_habis_count',
            'varian_menipis_count',
            'total_stok_kritis',
            'stok_kritis_model_count',
            'stok_habis_model_count',
            'stok_menipis_model_count',
            'stok_kritis_varian',
            'owner_stok_habis',
            'owner_stok_menipis',
            'stok_kritis_helm',
            'stok_habis_helm',
            'stok_menipis_helm',
            'stok_menipis',
            'chart_labels',
            'chart_values',
            'chart_orders',
            'daily_labels',
            'daily_values',
            'daily_orders',
            'pesanan_terbaru',
            'owner_orders_aktif',
            'owner_orders_completed',
            'pesanan_pickup',
            'pesanan_pickup_unpaid',
            'pesanan_pickup_ready',
            'kasir_selesai_hari_ini',
            'kas_tunai_hari_ini_count',
            'non_tunai_hari_ini_count',
            'helm_terjual_hari_ini',
            'order_hari_ini_kasir',
            'order_hari_ini_online',
            'pesanan_lewat_batas_ambil',
            'pesanan_batas_hari_ini'
        ));
    }
}
