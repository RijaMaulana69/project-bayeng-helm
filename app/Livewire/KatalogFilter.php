<?php

namespace App\Livewire;

use App\Models\DetailPesanan;
use App\Models\Helm;
use App\Models\Kategori;
use App\Models\Merk;
use App\Models\VarianHelm;
use App\Models\Warna;
use Livewire\Component;
use Livewire\WithPagination;

class KatalogFilter extends Component
{
    use WithPagination;

    public $search = '';
    public $merk_filter = '';
    public $kategori_filter = '';
    public $ukuran_filter = '';
    public $warna_filter = '';
    public $sort = 'terbaru';
    public $price_min = '';
    public $price_max = '';
    public bool $only_ready = true;

    protected $queryString = [
        'search' => ['except' => ''],
        'merk_filter' => ['except' => ''],
        'kategori_filter' => ['except' => ''],
        'ukuran_filter' => ['except' => ''],
        'warna_filter' => ['except' => ''],
        'sort' => ['except' => 'terbaru'],
        'price_min' => ['except' => ''],
        'price_max' => ['except' => ''],
        'only_ready' => ['except' => true],
    ];

    public function mount()
    {
        $this->search = (string) request('search', $this->search);
        $this->merk_filter = (string) request('merk_filter', $this->merk_filter);
        $this->kategori_filter = (string) request('kategori_filter', $this->kategori_filter);
        $this->ukuran_filter = (string) request('ukuran_filter', $this->ukuran_filter);
        $this->warna_filter = (string) request('warna_filter', $this->warna_filter);
        $this->sort = (string) request('sort', $this->sort);
        $this->price_min = (string) request('price_min', $this->price_min);
        $this->price_max = (string) request('price_max', $this->price_max);
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingMerkFilter()
    {
        $this->resetPage();
    }

    public function updatingKategoriFilter()
    {
        $this->resetPage();
    }

    public function updatingUkuranFilter()
    {
        $this->resetPage();
    }

    public function updatingWarnaFilter()
    {
        $this->resetPage();
    }

    public function updatingSort()
    {
        $this->resetPage();
    }

    public function updatingPriceMin()
    {
        $this->resetPage();
    }

    public function updatingPriceMax()
    {
        $this->resetPage();
    }

    public function updatingOnlyReady()
    {
        $this->resetPage();
    }

    public function getSelectedMerkIds(): array
    {
        return collect(explode(',', (string) $this->merk_filter))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();
    }

    public function toggleKategori(int $id): void
    {
        $this->kategori_filter = ((string) $this->kategori_filter === (string) $id) ? '' : (string) $id;
        $this->resetPage();
    }

    public function toggleMerk(int $id): void
    {
        $ids = $this->getSelectedMerkIds();
        if (in_array($id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$id]));
        } else {
            $ids[] = $id;
        }
        $this->merk_filter = implode(',', $ids);
        $this->resetPage();
    }

    public function toggleUkuran(string $ukuran): void
    {
        $this->ukuran_filter = ($this->ukuran_filter === $ukuran) ? '' : $ukuran;
        $this->resetPage();
    }

    public function toggleWarna(string $warna): void
    {
        $this->warna_filter = ($this->warna_filter === $warna) ? '' : $warna;
        $this->resetPage();
    }

    public function setPricePreset(?int $min, ?int $max): void
    {
        $this->price_min = $min !== null ? (string) $min : '';
        $this->price_max = $max !== null ? (string) $max : '';
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset([
            'search',
            'merk_filter',
            'kategori_filter',
            'ukuran_filter',
            'warna_filter',
            'sort',
            'price_min',
            'price_max',
        ]);
        $this->only_ready = true;
        $this->resetPage();
    }

    public function render()
    {
        $soldSubquery = DetailPesanan::query()
            ->selectRaw('COALESCE(SUM(detail_pesanan.qty), 0)')
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
            ->whereColumn('detail_pesanan.id_helm', 'helm.id_helm')
            ->where('pesanan.status', 'completed');

        $query = Helm::query()
            ->select('helm.*')
            ->selectSub($soldSubquery, 'sold_total')
            ->with(['merk', 'kategori', 'varians']);

        if ($this->only_ready) {
            $query->where('stok', '>', 0);
        }

        if (trim((string) $this->search) !== '') {
            $search = trim((string) $this->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama_helm', 'like', "%{$search}%")
                  ->orWhereHas('merk', fn ($qm) => $qm->where('nama_merk', 'like', "%{$search}%"))
                  ->orWhereHas('kategori', fn ($qk) => $qk->where('nama_kategori', 'like', "%{$search}%"));
            });
        }

        $selectedMerkIds = $this->getSelectedMerkIds();
        if (! empty($selectedMerkIds)) {
            $query->whereIn('id_merk', $selectedMerkIds);
        }

        if ($this->kategori_filter !== '') {
            $query->where('id_kategori', $this->kategori_filter);
        }

        if ($this->ukuran_filter !== '') {
            $ukuran = $this->ukuran_filter;
            $query->whereHas('varians', fn ($qv) => $qv->where('ukuran', $ukuran)->where('stok', '>', 0));
        }

        if ($this->warna_filter !== '') {
            $warna = $this->warna_filter;
            $query->whereHas('varians', fn ($qv) => $qv->where('warna', $warna)->where('stok', '>', 0));
        }

        if ($this->price_min !== '' && is_numeric($this->price_min)) {
            $query->where('harga_jual', '>=', (float) $this->price_min);
        }

        if ($this->price_max !== '' && is_numeric($this->price_max)) {
            $query->where('harga_jual', '<=', (float) $this->price_max);
        }

        match ($this->sort) {
            'terlaris' => $query->orderByDesc('sold_total')->orderByDesc('id_helm'),
            'termurah' => $query->orderBy('harga_jual', 'asc'),
            'termahal' => $query->orderBy('harga_jual', 'desc'),
            'nama' => $query->orderBy('nama_helm', 'asc'),
            default => $query->orderByDesc('id_helm'),
        };

        $kategoris = Kategori::withCount(['helms' => fn ($q) => $q->where('stok', '>', 0)])
            ->orderBy('nama_kategori')
            ->get();

        $merks = Merk::withCount(['helms' => fn ($q) => $q->where('stok', '>', 0)])
            ->orderBy('nama_merk')
            ->get();

        $standardSizeOrder = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'All Size'];
        $availableSizes = VarianHelm::where('stok', '>', 0)
            ->whereNotNull('ukuran')
            ->where('ukuran', '!=', '')
            ->where('ukuran', '!=', '-')
            ->distinct()
            ->pluck('ukuran')
            ->all();

        usort($availableSizes, function ($a, $b) use ($standardSizeOrder) {
            $posA = array_search($a, $standardSizeOrder, true);
            $posB = array_search($b, $standardSizeOrder, true);
            if ($posA !== false && $posB !== false) {
                return $posA <=> $posB;
            }
            if ($posA !== false) {
                return -1;
            }
            if ($posB !== false) {
                return 1;
            }
            return strcmp($a, $b);
        });

        $availableColors = VarianHelm::where('stok', '>', 0)
            ->whereNotNull('warna')
            ->where('warna', '!=', '')
            ->where('warna', '!=', '-')
            ->distinct()
            ->orderBy('warna')
            ->pluck('warna')
            ->all();

        $warnaHexMap = Warna::all()
            ->mapWithKeys(fn ($w) => [strtolower(trim($w->nama_warna)) => $w->kode_hex])
            ->all();

        return view('livewire.katalog-filter', [
            'helms' => $query->paginate(20),
            'merks' => $merks,
            'kategoris' => $kategoris,
            'availableSizes' => $availableSizes,
            'availableColors' => $availableColors,
            'warnaHexMap' => $warnaHexMap,
            'selectedMerkIds' => $selectedMerkIds,
        ]);
    }
}
