<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use App\Models\Toko;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    private function getNamaBulan(): array
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
    }

    private function getNamaBulanPendek(): array
    {
        return [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
    }

    private function parseFilterParams(Request $request): array
    {
        $allowedJenis = ['harian', 'bulanan', 'tahunan'];
        $jenisLaporan = $request->input('jenis_laporan', 'bulanan');
        if (!in_array($jenisLaporan, $allowedJenis, true)) {
            $jenisLaporan = 'bulanan';
        }

        $tahun = (int) $request->input('tahun', date('Y'));
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $bulan = max(1, min(12, (int) $request->input('bulan', date('n'))));

        return [$jenisLaporan, $tahun, $bulan];
    }

    private function formatPeriodeLabel(string $jenisLaporan, int $tahun, int $bulan): string
    {
        $namaBulan = $this->getNamaBulan();

        return match ($jenisLaporan) {
            'harian'  => ($namaBulan[$bulan] ?? (string) $bulan) . " {$tahun}",
            'bulanan' => "Tahun {$tahun}",
            default   => 'Semua Tahun',
        };
    }

    private function formatExportSlug(string $jenisLaporan, int $tahun, int $bulan): string
    {
        return match ($jenisLaporan) {
            'harian'  => sprintf('%04d-%02d', $tahun, $bulan),
            'bulanan' => (string) $tahun,
            default   => 'semua-tahun',
        };
    }

    private function summarizeOrders(Collection $orders): array
    {
        $omzet = (float) $orders->sum('grand_total');
        $modal = 0.0;
        $totalUnit = 0;
        $unpricedHelmIds = [];

        foreach ($orders as $order) {
            foreach ($order->details as $detail) {
                $qty = (int) $detail->qty;
                $hargaAwal = (float) ($detail->helm->harga_awal ?? 0);
                $totalUnit += $qty;
                $modal += $hargaAwal * $qty;

                if ($hargaAwal <= 0 && $detail->id_helm) {
                    $unpricedHelmIds[$detail->id_helm] = true;
                }
            }
        }

        $tunaiTotal = 0.0;
        $tunaiCount = 0;
        $qrisTotal = 0.0;
        $qrisCount = 0;
        $transferTotal = 0.0;
        $transferCount = 0;
        $lainnyaTotal = 0.0;
        $lainnyaCount = 0;

        foreach ($orders as $order) {
            $amount = (float) $order->grand_total;
            $method = strtolower((string) ($order->metode_bayar ?? ''));

            if ($method === 'tunai') {
                $tunaiTotal += $amount;
                $tunaiCount++;
            } elseif ($method === 'qris') {
                $qrisTotal += $amount;
                $qrisCount++;
            } elseif ($method === 'transfer') {
                $transferTotal += $amount;
                $transferCount++;
            } else {
                $lainnyaTotal += $amount;
                $lainnyaCount++;
            }
        }

        $totalPesanan = $orders->count();
        $laba = $omzet - $modal;
        $nonTunaiTotal = $qrisTotal + $transferTotal + $lainnyaTotal;

        return [
            'total_pesanan'         => $totalPesanan,
            'total_unit'            => $totalUnit,
            'total_omzet'           => $omzet,
            'total_modal'           => $modal,
            'total_laba'            => $laba,
            'margin_persen'         => $omzet > 0 ? round(($laba / $omzet) * 100, 1) : 0.0,
            'aov'                   => $totalPesanan > 0 ? ($omzet / $totalPesanan) : 0.0,
            'tunai_total'           => $tunaiTotal,
            'tunai_count'           => $tunaiCount,
            'qris_total'            => $qrisTotal,
            'qris_count'            => $qrisCount,
            'transfer_total'        => $transferTotal,
            'transfer_count'        => $transferCount,
            'lainnya_total'         => $lainnyaTotal,
            'lainnya_count'         => $lainnyaCount,
            'non_tunai_total'       => $nonTunaiTotal,
            'unpriced_produk_count' => count($unpricedHelmIds),
        ];
    }

    private function getTopProducts(Collection $orders, float $totalOmzet, int $limit = 5): Collection
    {
        $completedOrderIds = $orders->pluck('id_pesanan');
        if ($completedOrderIds->isEmpty()) {
            return collect();
        }

        $rows = DetailPesanan::with(['helm:id_helm,nama_helm,stok,harga_awal'])
            ->whereIn('id_pesanan', $completedOrderIds)
            ->select(
                'id_helm',
                DB::raw('MAX(nama_helm) as snapshot_nama'),
                DB::raw('SUM(qty) as total_qty'),
                DB::raw('SUM(subtotal) as total_subtotal')
            )
            ->groupBy('id_helm')
            ->orderByDesc('total_qty')
            ->orderByDesc('total_subtotal')
            ->limit($limit)
            ->get();

        return $rows->map(function ($row) use ($totalOmzet) {
            $subtotal = (float) $row->total_subtotal;
            $kontribusi = $totalOmzet > 0 ? min(100.0, round(($subtotal / $totalOmzet) * 100, 1)) : 0.0;

            return [
                'id_helm'           => $row->id_helm,
                'nama_helm'         => $row->helm->nama_helm ?? $row->snapshot_nama ?? 'Helm',
                'stok_sisa'         => $row->helm ? (int) $row->helm->stok : null,
                'total_qty'         => (int) $row->total_qty,
                'total_subtotal'    => $subtotal,
                'kontribusi_persen' => $kontribusi,
            ];
        });
    }

    private function getPeriodComparison(string $jenisLaporan, int $tahun, int $bulan, float $currentOmzet): ?array
    {
        if ($jenisLaporan === 'tahunan') {
            return null;
        }

        $namaBulanPendek = $this->getNamaBulanPendek();

        if ($jenisLaporan === 'harian') {
            $prevDate = Carbon::createFromDate($tahun, $bulan, 1)->subMonth();
            $prevYear = (int) $prevDate->year;
            $prevMonth = (int) $prevDate->month;
            $prevLabel = ($namaBulanPendek[$prevMonth] ?? $prevMonth) . ' ' . $prevYear;

            $agg = Pesanan::where('status', 'completed')
                ->whereYear('created_at', $prevYear)
                ->whereMonth('created_at', $prevMonth)
                ->selectRaw('COUNT(*) as total_pesanan, COALESCE(SUM(grand_total), 0) as total_omzet')
                ->first();
        } else {
            $prevYear = $tahun - 1;
            $prevLabel = (string) $prevYear;

            $agg = Pesanan::where('status', 'completed')
                ->whereYear('created_at', $prevYear)
                ->selectRaw('COUNT(*) as total_pesanan, COALESCE(SUM(grand_total), 0) as total_omzet')
                ->first();
        }

        $prevOmzet = (float) ($agg->total_omzet ?? 0);
        $prevPesanan = (int) ($agg->total_pesanan ?? 0);
        $growthPct = $prevOmzet > 0
            ? round((($currentOmzet - $prevOmzet) / $prevOmzet) * 100, 1)
            : null;

        return [
            'label'      => $prevLabel,
            'omzet'      => $prevOmzet,
            'pesanan'    => $prevPesanan,
            'growth_pct' => $growthPct,
        ];
    }

    private function getPeriodPipelineStats(string $jenisLaporan, int $tahun, int $bulan): array
    {
        $query = Pesanan::query();

        if ($jenisLaporan === 'harian') {
            $query->whereYear('created_at', $tahun)->whereMonth('created_at', $bulan);
            $rangeStart = Carbon::createFromDate($tahun, $bulan, 1)->toDateString();
            $rangeEnd = Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();
        } elseif ($jenisLaporan === 'bulanan') {
            $query->whereYear('created_at', $tahun);
            $rangeStart = "{$tahun}-01-01";
            $rangeEnd = "{$tahun}-12-31";
        } else {
            $rangeStart = null;
            $rangeEnd = null;
        }

        $counts = $query->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalMasuk = (int) $counts->sum();
        $cancelled = (int) ($counts['cancelled'] ?? 0);
        $completed = (int) ($counts['completed'] ?? 0);
        $aktif = (int) (
            ($counts['pending'] ?? 0)
            + ($counts['unpaid_pickup'] ?? 0)
            + ($counts['paid'] ?? 0)
            + ($counts['processing'] ?? 0)
            + ($counts['ready'] ?? 0)
        );

        return [
            'total_masuk' => $totalMasuk,
            'completed'   => $completed,
            'aktif'       => $aktif,
            'cancelled'   => $cancelled,
            'cancel_rate' => $totalMasuk > 0 ? round(($cancelled / $totalMasuk) * 100, 1) : 0.0,
            'start_date'  => $rangeStart,
            'end_date'    => $rangeEnd,
        ];
    }

    private function resolveLogoBase64(?Toko $toko): ?string
    {
        $candidates = [];
        if ($toko && !empty($toko->logo)) {
            $candidates[] = public_path($toko->logo);
            $candidates[] = public_path('assets/' . $toko->logo);
            $candidates[] = public_path('uploads/toko/' . $toko->logo);
            $candidates[] = public_path('storage/' . $toko->logo);
        }
        $candidates[] = public_path('assets/logo.png');

        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp'        => 'image/webp',
                    'gif'         => 'image/gif',
                    default       => 'image/png',
                };
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }

        return null;
    }

    private function buildReportData(string $jenisLaporan, int|string $tahun, ?int $bulan = null): array
    {
        $namaBulan = $this->getNamaBulan();
        $namaBulanPendek = $this->getNamaBulanPendek();

        $reportData = [];
        $chartLabels = [];
        $chartOmzet = [];
        $chartLaba = [];
        $chartOrders = [];

        // 1. Mode Per Hari (Rincian per Tanggal dalam 1 Bulan)
        if ($jenisLaporan === 'harian') {
            $bulan = max(1, min(12, $bulan ? (int) $bulan : (int) date('n')));
            $tahun = $tahun ? (int) $tahun : (int) date('Y');
            $daysInMonth = Carbon::createFromDate($tahun, $bulan, 1)->daysInMonth;

            $orders = Pesanan::with('details.helm')
                ->where('status', 'completed')
                ->whereYear('created_at', $tahun)
                ->whereMonth('created_at', $bulan)
                ->get();

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dayOrders = $orders->filter(fn ($order) => (int) $order->created_at->format('j') === $d);
                $summary = $this->summarizeOrders($dayOrders);
                $dayDate = Carbon::createFromDate($tahun, $bulan, $d)->toDateString();

                $reportData[] = array_merge([
                    'label'               => sprintf('%02d %s', $d, $namaBulanPendek[$bulan] ?? ''),
                    'hari'                => $d,
                    'start_date'          => $dayDate,
                    'end_date'            => $dayDate,
                    'drill_laporan_url'   => null,
                    'drill_transaksi_url' => route('admin.owner.transaksi-karyawan.index', [
                        'status'     => 'completed',
                        'start_date' => $dayDate,
                        'end_date'   => $dayDate,
                    ]),
                ], $summary);

                $chartLabels[] = (string) $d;
                $chartOmzet[] = $summary['total_omzet'];
                $chartLaba[] = $summary['total_laba'];
                $chartOrders[] = $summary['total_pesanan'];
            }

            return [$reportData, $chartLabels, $chartOmzet, $chartLaba, $chartOrders, $orders];
        }

        // 2. Mode Per Bulan (Rincian 12 Bulan dalam 1 Tahun)
        if ($jenisLaporan === 'bulanan') {
            $tahun = $tahun ? (int) $tahun : (int) date('Y');
            $orders = Pesanan::with('details.helm')
                ->where('status', 'completed')
                ->whereYear('created_at', $tahun)
                ->get();

            for ($m = 1; $m <= 12; $m++) {
                $monthOrders = $orders->filter(fn ($order) => (int) $order->created_at->format('n') === $m);
                $summary = $this->summarizeOrders($monthOrders);
                $monthStart = Carbon::createFromDate($tahun, $m, 1);
                $startDate = $monthStart->toDateString();
                $endDate = $monthStart->copy()->endOfMonth()->toDateString();

                $reportData[] = array_merge([
                    'label'               => $namaBulan[$m],
                    'bulan'               => $m,
                    'start_date'          => $startDate,
                    'end_date'            => $endDate,
                    'drill_laporan_url'   => route('admin.laporan.penjualan', [
                        'jenis_laporan' => 'harian',
                        'tahun'         => $tahun,
                        'bulan'         => $m,
                    ]),
                    'drill_transaksi_url' => route('admin.owner.transaksi-karyawan.index', [
                        'status'     => 'completed',
                        'start_date' => $startDate,
                        'end_date'   => $endDate,
                    ]),
                ], $summary);

                $chartLabels[] = $namaBulanPendek[$m];
                $chartOmzet[] = $summary['total_omzet'];
                $chartLaba[] = $summary['total_laba'];
                $chartOrders[] = $summary['total_pesanan'];
            }

            return [$reportData, $chartLabels, $chartOmzet, $chartLaba, $chartOrders, $orders];
        }

        // 3. Mode Per Tahun (Rekap Historis Tahun ke Tahun)
        $orders = Pesanan::with('details.helm')
            ->where('status', 'completed')
            ->orderBy('created_at')
            ->get();

        $groupedYears = $orders->groupBy(fn ($order) => $order->created_at->format('Y'));

        if ($groupedYears->isEmpty()) {
            $groupedYears = collect([date('Y') => collect()]);
        }

        foreach ($groupedYears as $yearKey => $yearOrders) {
            $summary = $this->summarizeOrders($yearOrders);
            $startDate = "{$yearKey}-01-01";
            $endDate = "{$yearKey}-12-31";

            $reportData[] = array_merge([
                'label'               => 'Tahun ' . $yearKey,
                'tahun'               => $yearKey,
                'start_date'          => $startDate,
                'end_date'            => $endDate,
                'drill_laporan_url'   => route('admin.laporan.penjualan', [
                    'jenis_laporan' => 'bulanan',
                    'tahun'         => (int) $yearKey,
                ]),
                'drill_transaksi_url' => route('admin.owner.transaksi-karyawan.index', [
                    'status'     => 'completed',
                    'start_date' => $startDate,
                    'end_date'   => $endDate,
                ]),
            ], $summary);

            $chartLabels[] = (string) $yearKey;
            $chartOmzet[] = $summary['total_omzet'];
            $chartLaba[] = $summary['total_laba'];
            $chartOrders[] = $summary['total_pesanan'];
        }

        return [$reportData, $chartLabels, $chartOmzet, $chartLaba, $chartOrders, $orders];
    }

    public function penjualan(Request $request)
    {
        [$jenisLaporan, $tahun, $bulan] = $this->parseFilterParams($request);

        [$reportData, $chartLabels, $chartOmzet, $chartLaba, $chartOrders, $periodOrders] = $this->buildReportData($jenisLaporan, $tahun, $bulan);

        $availableYears = Pesanan::where('status', 'completed')
            ->selectRaw('DISTINCT YEAR(created_at) as tahun')
            ->pluck('tahun')
            ->map(fn ($y) => (int) $y)
            ->push($tahun)
            ->push((int) date('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        $summary = $this->summarizeOrders($periodOrders);
        $topProducts = $this->getTopProducts($periodOrders, $summary['total_omzet'], 5);
        $comparison = $this->getPeriodComparison($jenisLaporan, $tahun, $bulan, $summary['total_omzet']);
        $pipelineStats = $this->getPeriodPipelineStats($jenisLaporan, $tahun, $bulan);
        $periodeLabel = $this->formatPeriodeLabel($jenisLaporan, $tahun, $bulan);

        return view('admin.laporan.penjualan', [
            'jenis_laporan'  => $jenisLaporan,
            'tahun'          => $tahun,
            'bulan'          => $bulan,
            'periode_label'  => $periodeLabel,
            'nama_bulan'     => $this->getNamaBulan(),
            'summary'        => $summary,
            'comparison'     => $comparison,
            'pipeline_stats' => $pipelineStats,
            'chart_labels'   => $chartLabels,
            'chart_data'     => $chartOmzet,
            'chart_laba'     => $chartLaba,
            'chart_orders'   => $chartOrders,
            'report_data'    => $reportData,
            'available_years'=> $availableYears,
            'top_products'   => $topProducts,
        ]);
    }

    public function exportPdf(Request $request)
    {
        [$jenisLaporan, $tahun, $bulan] = $this->parseFilterParams($request);

        [, , , , , $periodOrders] = $this->buildReportData($jenisLaporan, $tahun, $bulan);
        $periodOrders->loadMissing('pelanggan');
        $toko = Toko::first();

        $namaBulan = $this->getNamaBulan();
        $periode = $this->formatPeriodeLabel($jenisLaporan, $tahun, $bulan);

        // Kelompokkan transaksi selesai per bulan secara kronologis
        $monthlyGroups = $periodOrders
            ->sortBy('created_at')
            ->groupBy(fn ($order) => $order->created_at ? $order->created_at->format('Y-m') : 'lainnya')
            ->map(function ($orders, $ymKey) use ($namaBulan) {
                $label = 'Lainnya';
                if ($ymKey !== 'lainnya' && str_contains($ymKey, '-')) {
                    [$y, $m] = explode('-', $ymKey);
                    $label = ($namaBulan[(int) $m] ?? $m) . ' ' . $y;
                }

                return [
                    'label'   => $label,
                    'orders'  => $orders->values(),
                    'summary' => $this->summarizeOrders($orders),
                ];
            })
            ->values();

        $totalSummary = $this->summarizeOrders($periodOrders);
        $logoBase64 = $this->resolveLogoBase64($toko);
        $user = Auth::guard('web')->user();

        $pdf = Pdf::loadView('admin.laporan.pdf', [
            'jenis_laporan'  => $jenisLaporan,
            'tahun'          => $tahun,
            'bulan'          => $bulan,
            'periode'        => $periode,
            'monthly_groups' => $monthlyGroups,
            'pengaturan'     => $toko,
            'summary'        => $totalSummary,
            'total_pesanan'  => (int) $totalSummary['total_pesanan'],
            'total_unit'     => (int) $totalSummary['total_unit'],
            'total_omzet'    => (float) $totalSummary['total_omzet'],
            'total_modal'    => (float) $totalSummary['total_modal'],
            'total_laba'     => (float) $totalSummary['total_laba'],
            'total_tunai'    => (float) $totalSummary['tunai_total'],
            'total_qris'     => (float) $totalSummary['qris_total'],
            'total_transfer' => (float) $totalSummary['transfer_total'],
            'total_lainnya'  => (float) $totalSummary['lainnya_total'],
            'total_non_tunai'=> (float) $totalSummary['non_tunai_total'],
            'logo_base64'    => $logoBase64,
            'user'           => $user,
            'tanggal_cetak'  => now()->translatedFormat('d M Y, H:i') . ' WIB',
        ]);

        $pdf->setPaper('a4', 'portrait');

        if ($user) {
            ActivityLog::log('export_pdf', "Buka pratinjau PDF laporan penjualan ({$periode})", 'user', $user->id_user, $user->username);
        }

        $periodSlug = $this->formatExportSlug($jenisLaporan, $tahun, $bulan);
        $filename = "laporan-penjualan-{$jenisLaporan}-{$periodSlug}.pdf";

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    public function exportCsv(Request $request)
    {
        [$jenisLaporan, $tahun, $bulan] = $this->parseFilterParams($request);

        [$reportData, , , , , $periodOrders] = $this->buildReportData($jenisLaporan, $tahun, $bulan);
        $totalSummary = $this->summarizeOrders($periodOrders);
        $toko = Toko::first();
        $user = Auth::guard('web')->user();

        $periodeLabel = $this->formatPeriodeLabel($jenisLaporan, $tahun, $bulan);
        $kolomPeriode = match ($jenisLaporan) {
            'harian'  => 'Tanggal',
            'tahunan' => 'Tahun',
            default   => 'Bulan',
        };

        if ($user) {
            ActivityLog::log('export_csv', "Unduh CSV laporan penjualan {$jenisLaporan} ({$periodeLabel})", 'user', $user->id_user, $user->username);
        }

        $periodSlug = $this->formatExportSlug($jenisLaporan, $tahun, $bulan);
        $filename = "laporan-penjualan-{$jenisLaporan}-{$periodSlug}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $totalOmzet = (float) $totalSummary['total_omzet'];

        $callback = function () use ($reportData, $kolomPeriode, $toko, $user, $periodeLabel, $totalSummary, $totalOmzet) {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM untuk kompatibilitas Microsoft Excel
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Metadata Toko & Laporan
            fputcsv($file, [strtoupper($toko->nama_toko ?? 'Bayeng Putra Helm')], ',', '"', '\\');
            fputcsv($file, ['Alamat: ' . ($toko->alamat ?? 'Jl. RE Martadinata No.49, Cijoho, Kuningan, Jawa Barat')], ',', '"', '\\');
            fputcsv($file, ['Telepon: ' . ($toko->telepon ?? '089664269624')], ',', '"', '\\');
            fwrite($file, "\r\n");
            fputcsv($file, ['LAPORAN PENJUALAN', strtoupper($periodeLabel)], ',', '"', '\\');
            fputcsv($file, ['Catatan', 'Berdasarkan pesanan selesai; harga modal sesuai data produk saat ekspor'], ',', '"', '\\');
            fputcsv($file, ['Tanggal Ekspor', now()->format('d/m/Y H:i:s') . ' WIB'], ',', '"', '\\');
            fputcsv($file, ['Dicetak Oleh', ($user->nama_lengkap ?? $user->username ?? 'Administrator')], ',', '"', '\\');
            fwrite($file, "\r\n");

            // Header Kolom
            fputcsv($file, [
                'No',
                $kolomPeriode,
                'Pesanan Selesai',
                'Helm Terjual (pcs)',
                'Penjualan (Rp)',
                'Total Modal (Rp)',
                'Laba Kotor (Rp)',
                'Margin (%)',
                'Tunai (Rp)',
                'QRIS (Rp)',
                'Transfer (Rp)',
                'Non-Tunai Total (Rp)',
                'Kontribusi (%)',
            ], ',', '"', '\\');

            // Baris Data
            $no = 1;
            foreach ($reportData as $row) {
                $omzet = (float) $row['total_omzet'];
                $modal = (float) ($row['total_modal'] ?? 0);
                $laba = (float) ($row['total_laba'] ?? 0);
                $margin = (float) ($row['margin_persen'] ?? 0);
                $tunai = (float) ($row['tunai_total'] ?? 0);
                $qris = (float) ($row['qris_total'] ?? 0);
                $transfer = (float) ($row['transfer_total'] ?? 0);
                $nonTunai = (float) ($row['non_tunai_total'] ?? 0);
                $kontribusi = $totalOmzet > 0 ? number_format(($omzet / $totalOmzet) * 100, 1, ',', '') . '%' : '0,0%';

                fputcsv($file, [
                    $no++,
                    $row['label'],
                    $row['total_pesanan'],
                    $row['total_unit'] ?? 0,
                    number_format($omzet, 0, ',', '.'),
                    number_format($modal, 0, ',', '.'),
                    number_format($laba, 0, ',', '.'),
                    number_format($margin, 1, ',', '') . '%',
                    number_format($tunai, 0, ',', '.'),
                    number_format($qris, 0, ',', '.'),
                    number_format($transfer, 0, ',', '.'),
                    number_format($nonTunai, 0, ',', '.'),
                    $kontribusi,
                ], ',', '"', '\\');
            }

            // Total Keseluruhan
            fwrite($file, "\r\n");
            fputcsv($file, [
                'TOTAL',
                'KESELURUHAN',
                $totalSummary['total_pesanan'],
                $totalSummary['total_unit'],
                number_format($totalOmzet, 0, ',', '.'),
                number_format($totalSummary['total_modal'], 0, ',', '.'),
                number_format($totalSummary['total_laba'], 0, ',', '.'),
                number_format($totalSummary['margin_persen'], 1, ',', '') . '%',
                number_format($totalSummary['tunai_total'], 0, ',', '.'),
                number_format($totalSummary['qris_total'], 0, ',', '.'),
                number_format($totalSummary['transfer_total'], 0, ',', '.'),
                number_format($totalSummary['non_tunai_total'], 0, ',', '.'),
                $totalOmzet > 0 ? '100,0%' : '0,0%',
            ], ',', '"', '\\');

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
