<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OwnerTransaksiController extends Controller
{
    public function index(Request $request)
    {
        $baseQuery = Pesanan::query();

        // 1. Filter Kasir
        $selectedKaryawan = $request->input('karyawan', 'all');
        if ($selectedKaryawan !== 'all' && !empty($selectedKaryawan)) {
            $userObj = is_numeric($selectedKaryawan)
                ? User::find($selectedKaryawan)
                : User::where('username', $selectedKaryawan)->first();
            $targetUsername = $userObj ? $userObj->username : $selectedKaryawan;

            $baseQuery->whereHas('logs', function ($q) use ($targetUsername) {
                $q->where('diubah_oleh', $targetUsername);
            });
        } else {
            $selectedKaryawan = 'all';
        }

        // 2. Filter Metode Bayar
        $allowedMetode = ['tunai', 'qris', 'transfer', 'ewallet'];
        $selectedMetode = strtolower((string) $request->input('metode_bayar', 'all'));
        if (in_array($selectedMetode, $allowedMetode, true)) {
            $baseQuery->where('metode_bayar', $selectedMetode);
        } else {
            $selectedMetode = 'all';
        }

        // 3. Filter Periode (default 'all' agar transaksi sebelumnya langsung terlihat)
        $allowedPeriods = ['today', 'yesterday', '7days', '30days', 'this_month', 'all'];
        $selectedPeriod = $request->input('period', 'all');
        if (!in_array($selectedPeriod, $allowedPeriods, true)) {
            $selectedPeriod = 'all';
        }

        $startDateInput = $request->input('start_date');
        $endDateInput   = $request->input('end_date');
        $now = Carbon::now();

        if (!empty($startDateInput) && !empty($endDateInput)) {
            try {
                $startDate = Carbon::parse($startDateInput)->startOfDay();
                $endDate   = Carbon::parse($endDateInput)->endOfDay();
                if ($startDate->gt($endDate)) {
                    [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
                    $startDateInput = $startDate->toDateString();
                    $endDateInput   = $endDate->toDateString();
                }
                $selectedPeriod = 'custom';
                $baseQuery->whereBetween('created_at', [$startDate, $endDate]);
            } catch (\Throwable $e) {
                $startDateInput = null;
                $endDateInput   = null;
            }
        } else {
            switch ($selectedPeriod) {
                case 'today':
                    $baseQuery->whereDate('created_at', $now->toDateString());
                    break;
                case 'yesterday':
                    $baseQuery->whereDate('created_at', $now->copy()->subDay()->toDateString());
                    break;
                case '7days':
                    $baseQuery->where('created_at', '>=', $now->copy()->subDays(7)->startOfDay());
                    break;
                case '30days':
                    $baseQuery->where('created_at', '>=', $now->copy()->subDays(30)->startOfDay());
                    break;
                case 'this_month':
                    $baseQuery->whereMonth('created_at', $now->month)->whereYear('created_at', $now->year);
                    break;
                case 'all':
                default:
                    break;
            }
        }

        // 4. Pencarian
        $search = $request->filled('search') ? trim($request->search) : null;
        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('no_pesanan', 'like', "%{$search}%")
                  ->orWhere('kode_pickup', 'like', "%{$search}%")
                  ->orWhere('penerima', 'like', "%{$search}%")
                  ->orWhereHas('pelanggan', function ($pq) use ($search) {
                      $pq->where('nama', 'like', "%{$search}%")
                         ->orWhere('telepon', 'like', "%{$search}%");
                  });
            });
        }

        // Hitung jumlah per kelompok status untuk tab cepat (sebelum filter status)
        $rawStatusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            'all'       => (int) $rawStatusCounts->sum(),
            'aktif'     => (int) (
                ($rawStatusCounts['pending'] ?? 0)
                + ($rawStatusCounts['unpaid_pickup'] ?? 0)
                + ($rawStatusCounts['paid'] ?? 0)
                + ($rawStatusCounts['processing'] ?? 0)
                + ($rawStatusCounts['ready'] ?? 0)
            ),
            'completed' => (int) ($rawStatusCounts['completed'] ?? 0),
            'cancelled' => (int) ($rawStatusCounts['cancelled'] ?? 0),
        ];

        // 5. Filter Status
        $selectedStatus = $request->input('status', 'all');
        $query = (clone $baseQuery)->with(['pelanggan', 'details.helm.merk', 'logs']);

        if ($selectedStatus === 'aktif') {
            $query->whereIn('status', ['pending', 'unpaid_pickup', 'paid', 'processing', 'ready']);
        } elseif ($selectedStatus === 'active_pickup') {
            $query->whereIn('status', ['ready', 'unpaid_pickup']);
        } elseif ($selectedStatus === 'diproses') {
            $query->whereIn('status', ['paid', 'processing']);
        } elseif (in_array($selectedStatus, ['pending', 'unpaid_pickup', 'paid', 'processing', 'ready', 'completed', 'cancelled'], true)) {
            $query->where('status', $selectedStatus);
        } else {
            $selectedStatus = 'all';
        }

        // Daftar karyawan untuk filter kasir
        $karyawanUsers = User::where(function ($q) {
            $q->whereHas('role', function ($rq) {
                $rq->whereRaw('LOWER(nama_role) = ?', ['karyawan']);
            })->orWhere('id_role', 2);
        })->orderBy('nama_lengkap')->get();

        $usersByUsername = User::all()->keyBy('username');

        $summaryBase = (clone $query)->setEagerLoads([])->toBase();
        if ($selectedStatus === 'all') {
            $summaryBase->where('status', '!=', 'cancelled');
        }
        $filteredTotalNominal = (float) ($summaryBase->sum('grand_total') ?? 0);

        // Paginasi transaksi
        $pesanans = $query
            ->orderBy('created_at', 'desc')
            ->orderBy('id_pesanan', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.owner.transaksi-karyawan.index', compact(
            'pesanans',
            'statusCounts',
            'filteredTotalNominal',
            'karyawanUsers',
            'usersByUsername',
            'selectedKaryawan',
            'selectedStatus',
            'selectedMetode',
            'selectedPeriod',
            'startDateInput',
            'endDateInput',
            'search'
        ));
    }

    public function show(Pesanan $pesanan)
    {
        $pesanan->load(['pelanggan', 'details.helm.merk', 'logs']);
        $usersByUsername = User::all()->keyBy('username');

        return view('admin.owner.transaksi-karyawan.show', compact('pesanan', 'usersByUsername'));
    }
}
