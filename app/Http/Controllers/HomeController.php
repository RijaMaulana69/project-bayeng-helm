<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Helm;
use App\Models\Kategori;
use App\Models\Merk;
use App\Models\Toko;
use App\Models\Warna;

class HomeController extends Controller
{
    public function index()
    {
        $toko = Toko::first();

        $warnaHexMap = Warna::all()
            ->mapWithKeys(fn ($w) => [strtolower(trim($w->nama_warna)) => $w->kode_hex])
            ->all();

        $soldMap = DetailPesanan::query()
            ->selectRaw('id_helm, COALESCE(SUM(qty), 0) as total_terjual')
            ->whereHas('pesanan', fn ($q) => $q->where('status', 'completed'))
            ->groupBy('id_helm')
            ->pluck('total_terjual', 'id_helm')
            ->map(fn ($v) => (int) $v)
            ->all();

        $kategoris = Kategori::withCount(['helms' => fn ($q) => $q->where('stok', '>', 0)])
            ->orderBy('nama_kategori')
            ->get();

        $sampleByKategori = Helm::where('stok', '>', 0)
            ->orderByDesc('id_helm')
            ->get(['id_helm', 'id_kategori', 'gambar'])
            ->unique('id_kategori')
            ->keyBy('id_kategori');

        $kategoris->each(function ($kat) use ($sampleByKategori) {
            $kat->sample_gambar_url = $sampleByKategori->get($kat->id_kategori)?->gambar_url;
        });

        $merks = Merk::withCount(['helms' => fn ($q) => $q->where('stok', '>', 0)])
            ->orderByDesc('helms_count')
            ->orderBy('nama_merk')
            ->get();

        $latestHelms = Helm::with(['merk', 'kategori', 'varians'])
            ->where('stok', '>', 0)
            ->orderByDesc('id_helm')
            ->take(12)
            ->get();

        $bestSellerIds = collect($soldMap)
            ->sortDesc()
            ->keys()
            ->take(12)
            ->values()
            ->all();

        $bestSellerHelms = collect();
        if (! empty($bestSellerIds)) {
            $bestById = Helm::with(['merk', 'kategori', 'varians'])
                ->whereIn('id_helm', $bestSellerIds)
                ->where('stok', '>', 0)
                ->get()
                ->keyBy('id_helm');

            $bestSellerHelms = collect($bestSellerIds)
                ->map(fn ($id) => $bestById->get($id))
                ->filter()
                ->values();
        }

        if ($bestSellerHelms->count() < 6) {
            $excludeIds = $bestSellerHelms->pluck('id_helm')->all();
            $filler = $latestHelms->reject(fn ($h) => in_array($h->id_helm, $excludeIds, true))
                ->take(6 - $bestSellerHelms->count());
            $bestSellerHelms = $bestSellerHelms->concat($filler)->values();
        } else {
            $bestSellerHelms = $bestSellerHelms->take(6);
        }

        $topCategories = $kategoris
            ->filter(fn ($k) => ($k->helms_count ?? 0) > 0)
            ->sortByDesc('helms_count')
            ->take(3)
            ->values();

        $etalaseTabs = [
            [
                'key' => 'terlaris',
                'label' => 'Paling Laris',
                'url' => route('katalog', ['sort' => 'terlaris']),
                'items' => $bestSellerHelms,
                'bestBadge' => true,
            ],
            [
                'key' => 'terbaru',
                'label' => 'Baru Masuk',
                'url' => route('katalog', ['sort' => 'terbaru']),
                'items' => $latestHelms->take(6),
                'bestBadge' => false,
            ],
        ];

        foreach ($topCategories as $cat) {
            $catItems = Helm::with(['merk', 'kategori', 'varians'])
                ->where('id_kategori', $cat->id_kategori)
                ->where('stok', '>', 0)
                ->orderByDesc('id_helm')
                ->take(6)
                ->get();

            if ($catItems->isNotEmpty()) {
                $etalaseTabs[] = [
                    'key' => 'kat-' . $cat->id_kategori,
                    'label' => $cat->nama_kategori,
                    'url' => route('katalog', ['kategori_filter' => $cat->id_kategori]),
                    'items' => $catItems,
                    'bestBadge' => false,
                ];
            }
        }

        return view('home', [
            'toko' => $toko,
            'warnaHexMap' => $warnaHexMap,
            'soldMap' => $soldMap,
            'kategoris' => $kategoris,
            'merks' => $merks,
            'latestHelms' => $latestHelms,
            'bestSellerHelms' => $bestSellerHelms,
            'etalaseTabs' => $etalaseTabs,
        ]);
    }
}
