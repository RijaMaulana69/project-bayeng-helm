<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Helm;
use App\Models\Merk;
use App\Models\StokMasuk;
use App\Models\VarianHelm;
use App\Models\Warna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $rawTab = $request->get('tab', 'rak');
        $tab = ($rawTab === 'riwayat') ? 'riwayat' : 'rak';

        $search = $request->filled('search') ? trim($request->search) : null;
        $idMerk = $request->filled('merk') && $request->merk !== 'all' ? $request->merk : null;
        $stokFilter = $request->get('stok_filter', $request->get('filter', 'all'));

        // Ringkasan Stok Rak (berbasis varian fisik)
        $totalModelHelm   = Helm::count();
        $totalVarian      = VarianHelm::count();
        $totalUnitFisik   = (int) VarianHelm::sum('stok');
        $habisCount       = VarianHelm::where('stok', '<=', 0)->count();
        $menipisCount     = VarianHelm::where('stok', '>', 0)->where('stok', '<=', 3)->count();
        $amanCount        = VarianHelm::where('stok', '>', 3)->count();
        $perluRestokCount = $habisCount + $menipisCount;

        // Ringkasan stok masuk hari ini & bulan ini
        $restokHariIniUnit = (int) StokMasuk::whereDate('tgl_masuk', today())->sum('jumlah');
        $restokHariIniKali = (int) StokMasuk::whereDate('tgl_masuk', today())->count();
        $restokBulanIniUnit = (int) StokMasuk::whereYear('tgl_masuk', now()->year)
            ->whereMonth('tgl_masuk', now()->month)
            ->sum('jumlah');
        $restokBulanIniKali = (int) StokMasuk::whereYear('tgl_masuk', now()->year)
            ->whereMonth('tgl_masuk', now()->month)
            ->count();

        $rawPeriode = $request->get('periode', 'all');
        $periode = in_array($rawPeriode, ['all', 'hari_ini', 'bulan_ini', 'tanggal', 'bulan'], true) ? $rawPeriode : 'all';
        $tanggal = $request->filled('tanggal') && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->tanggal)
            ? $request->tanggal
            : null;
        if ($periode === 'tanggal' && !$tanggal) {
            $periode = 'all';
        }
        $bulan = $request->filled('bulan') && preg_match('/^\d{4}-\d{2}$/', $request->bulan)
            ? $request->bulan
            : now()->format('Y-m');
        if ($periode === 'bulan' && !$request->filled('bulan')) {
            $periode = 'bulan_ini';
        }

        $availableMonths = StokMasuk::whereNotNull('tgl_masuk')
            ->orderByDesc('tgl_masuk')
            ->pluck('tgl_masuk')
            ->map(fn($dt) => $dt->format('Y-m'))
            ->push(now()->format('Y-m'))
            ->when($periode === 'bulan', fn($c) => $c->push($bulan))
            ->unique()
            ->sortDesc()
            ->values();

        $merks = Merk::orderBy('nama_merk')->get();
        $warnaColors = Warna::pluck('kode_hex', 'nama_warna');

        // Query Helm + Variannya
        $query = Helm::with([
            'merk',
            'kategori',
            'varians' => fn($q) => $q->orderBy('warna')->orderBy('id_varian'),
        ])->withCount([
            'varians',
            'varians as varian_habis_count' => fn($q) => $q->where('stok', '<=', 0),
            'varians as varian_menipis_count' => fn($q) => $q->where('stok', '>', 0)->where('stok', '<=', 3),
        ]);

        if ($search && $tab === 'rak') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_helm', 'like', "%{$search}%")
                  ->orWhereHas('merk', fn($qm) => $qm->where('nama_merk', 'like', "%{$search}%"))
                  ->orWhereHas('kategori', fn($qk) => $qk->where('nama_kategori', 'like', "%{$search}%"))
                  ->orWhereHas('varians', function ($qv) use ($search) {
                      $qv->where('warna', 'like', "%{$search}%")
                         ->orWhere('ukuran', 'like', "%{$search}%");
                  });
            });
        }

        if ($idMerk && $tab === 'rak') {
            $query->where('id_merk', $idMerk);
        }

        if ($stokFilter === 'habis') {
            $query->whereHas('varians', fn($q) => $q->where('stok', '<=', 0));
        } elseif ($stokFilter === 'menipis') {
            $query->whereHas('varians', fn($q) => $q->where('stok', '>', 0)->where('stok', '<=', 3));
        } elseif ($stokFilter === 'kritis_habis') {
            $query->whereHas('varians', fn($q) => $q->where('stok', '<=', 3));
        } elseif ($stokFilter === 'aman') {
            $query->whereHas('varians')
                  ->whereDoesntHave('varians', fn($q) => $q->where('stok', '<=', 3));
        }

        // Prioritaskan helm dengan varian habis / menipis di urutan teratas
        $helms = $query->orderByDesc('varian_habis_count')
            ->orderByDesc('varian_menipis_count')
            ->orderBy('id_helm', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Riwayat stok masuk (tanpa informasi HPP / modal)
        $riwayatQuery = StokMasuk::with(['helm.merk', 'user']);

        if ($periode === 'hari_ini') {
            $riwayatQuery->whereDate('tgl_masuk', today());
        } elseif ($periode === 'bulan_ini') {
            $riwayatQuery->whereYear('tgl_masuk', now()->year)
                ->whereMonth('tgl_masuk', now()->month);
        } elseif ($periode === 'tanggal' && $tanggal) {
            $riwayatQuery->whereDate('tgl_masuk', $tanggal);
        } elseif ($periode === 'bulan' && preg_match('/^(\d{4})-(\d{2})$/', $bulan, $m)) {
            $riwayatQuery->whereYear('tgl_masuk', (int) $m[1])
                ->whereMonth('tgl_masuk', (int) $m[2]);
        }

        if ($search && $tab === 'riwayat') {
            $riwayatQuery->where(function ($q) use ($search) {
                $q->where('warna', 'like', "%{$search}%")
                  ->orWhere('ukuran', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%")
                  ->orWhereHas('helm', function ($qh) use ($search) {
                      $qh->where('nama_helm', 'like', "%{$search}%")
                         ->orWhereHas('merk', fn($qm) => $qm->where('nama_merk', 'like', "%{$search}%"));
                  })
                  ->orWhereHas('user', fn($qu) => $qu->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $riwayatTotalUnit = (int) (clone $riwayatQuery)->sum('jumlah');
        $riwayatTotalKali = (int) (clone $riwayatQuery)->count();

        $stok_masuks = $riwayatQuery
            ->orderBy('id_stok_masuk', 'desc')
            ->paginate(15, ['*'], 'riwayat_page')
            ->withQueryString();

        return view('admin.stok.index', compact(
            'tab',
            'search',
            'idMerk',
            'stokFilter',
            'periode',
            'tanggal',
            'bulan',
            'merks',
            'warnaColors',
            'totalModelHelm',
            'totalVarian',
            'totalUnitFisik',
            'habisCount',
            'menipisCount',
            'amanCount',
            'perluRestokCount',
            'restokHariIniUnit',
            'restokHariIniKali',
            'restokBulanIniUnit',
            'restokBulanIniKali',
            'availableMonths',
            'riwayatTotalUnit',
            'riwayatTotalKali',
            'helms',
            'stok_masuks'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_varian'  => 'required|exists:varian_helm,id_varian',
            'jumlah'     => 'required|integer|min:1|max:9999',
            'keterangan' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();

        try {
            $varian = VarianHelm::findOrFail($request->id_varian);
            $helm = Helm::findOrFail($varian->id_helm);

            // Tambah stok fisik varian
            $varian->increment('stok', $request->jumlah);

            // Sinkronkan stok helm induk dengan penjumlahan seluruh variannya
            $totalStokHelm = VarianHelm::where('id_helm', $helm->id_helm)->sum('stok');
            $helm->update(['stok' => $totalStokHelm]);

            // Catat log riwayat stok masuk
            $user = Auth::guard('web')->user();

            StokMasuk::create([
                'id_helm'    => $helm->id_helm,
                'warna'      => $varian->warna,
                'ukuran'     => $varian->ukuran,
                'id_user'    => $user->id_user,
                'jumlah'     => $request->jumlah,
                'harga_awal' => $helm->harga_awal,
                'harga_jual' => $helm->harga_jual,
                'tgl_masuk'  => now(),
                'keterangan' => filled($request->keterangan) ? trim($request->keterangan) : 'Penambahan stok',
            ]);

            ActivityLog::log(
                'add_stok',
                "Tambah stok +{$request->jumlah} pcs {$helm->nama_helm} ({$varian->warna}, {$varian->ukuran}) oleh {$user->nama_lengkap}",
                'user',
                $user->id_user,
                $user->username
            );

            DB::commit();

            return redirect()->back()
                ->with('success', "Stok {$helm->nama_helm} ({$varian->warna}, {$varian->ukuran}) bertambah {$request->jumlah} pcs.");
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->route('admin.stok.index')
                ->with('error', 'Gagal menambahkan stok: ' . $e->getMessage());
        }
    }
}
