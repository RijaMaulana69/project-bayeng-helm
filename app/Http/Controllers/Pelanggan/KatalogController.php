<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Helm;
use App\Models\Kategori;
use App\Models\Merk;
use App\Models\Toko;
use App\Models\Warna;

class KatalogController extends Controller
{
    public function index()
    {
        $merks = Merk::orderBy('nama_merk')->get();
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('pelanggan.katalog.index', compact('merks', 'kategoris'));
    }

    public function show(Helm $helm)
    {
        $helm->load(['merk', 'kategori', 'varians']);
        $toko = Toko::first();

        $related = Helm::with(['merk', 'varians'])
            ->where('id_kategori', $helm->id_kategori)
            ->where('id_helm', '!=', $helm->id_helm)
            ->where('stok', '>', 0)
            ->take(6)
            ->get();

        $warnaHexMap = Warna::all()
            ->mapWithKeys(fn ($w) => [strtolower(trim($w->nama_warna)) => $w->kode_hex])
            ->all();

        $soldMap = DetailPesanan::query()
            ->selectRaw('id_helm, COALESCE(SUM(qty), 0) as total_terjual')
            ->whereIn('id_helm', $related->pluck('id_helm'))
            ->whereHas('pesanan', fn ($q) => $q->where('status', 'completed'))
            ->groupBy('id_helm')
            ->pluck('total_terjual', 'id_helm')
            ->map(fn ($v) => (int) $v)
            ->all();

        $soldCount = (int) DetailPesanan::query()
            ->where('id_helm', $helm->id_helm)
            ->whereHas('pesanan', fn ($q) => $q->where('status', 'completed'))
            ->sum('qty');

        return view('pelanggan.katalog.detail', compact('helm', 'related', 'toko', 'warnaHexMap', 'soldMap', 'soldCount'));
    }
}
