<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Helm;
use App\Models\Cart;
use App\Models\VarianHelm;
use App\Models\Warna;
use Illuminate\Support\Facades\Auth;

class AddToCartButton extends Component
{
    public Helm $helm;
    public bool $inModal = false;
    public int $soldCount = 0;
    public string $tokoNama = 'Bayeng Putra Helm';
    public string $tokoAlamat = '';
    public array $warnaHexMap = [];
    public $selectedWarna = null;
    public $selectedUkuran = null;
    public $selectedVarian = null;
    public int $qty = 1;
    public $availableVariants = [];
    public $availableColors = [];
    public $availableSizes = [];

    public function mount(
        Helm $helm,
        bool $inModal = false,
        int $soldCount = 0,
        string $tokoNama = 'Bayeng Putra Helm',
        string $tokoAlamat = ''
    ) {
        $this->inModal = $inModal;
        $this->soldCount = $soldCount;
        $this->tokoNama = $tokoNama ?: 'Bayeng Putra Helm';
        $this->tokoAlamat = $tokoAlamat;
        $this->helm = $helm->load(['varians', 'merk', 'kategori']);
        $this->availableVariants = $this->helm->varians->toArray();
        $this->warnaHexMap = Warna::all()
            ->mapWithKeys(fn ($w) => [strtolower(trim($w->nama_warna)) => $w->kode_hex])
            ->all();

        // Unique colors
        $this->availableColors = collect($this->availableVariants)
            ->pluck('warna')
            ->unique()
            ->filter()
            ->values()
            ->all();

        // Unique sizes with standard order (XS, S, M, L, XL, XXL, All Size)
        $standardSizeOrder = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'All Size'];
        $sizes = collect($this->availableVariants)
            ->pluck('ukuran')
            ->unique()
            ->filter()
            ->values()
            ->all();

        usort($sizes, function ($a, $b) use ($standardSizeOrder) {
            $posA = array_search($a, $standardSizeOrder);
            $posB = array_search($b, $standardSizeOrder);
            if ($posA !== false && $posB !== false) {
                return $posA <=> $posB;
            }
            if ($posA !== false) return -1;
            if ($posB !== false) return 1;
            return strcmp($a, $b);
        });
        $this->availableSizes = $sizes;

        if (count($this->availableColors) === 1) {
            $this->selectedWarna = $this->availableColors[0];
        }
        if (count($this->availableSizes) === 1) {
            $this->selectedUkuran = $this->availableSizes[0];
        }
        $this->resolveSelectedVarian();
    }

    public function selectWarna($warna)
    {
        $this->selectedWarna = ($this->selectedWarna === $warna) ? null : $warna;
        $this->resolveSelectedVarian();
    }

    public function selectUkuran($ukuran)
    {
        $this->selectedUkuran = ($this->selectedUkuran === $ukuran) ? null : $ukuran;
        $this->resolveSelectedVarian();
    }

    public function resolveSelectedVarian()
    {
        $needsColor = count($this->availableColors) > 0;
        $needsSize = count($this->availableSizes) > 0;

        if ((! $needsColor || $this->selectedWarna) && (! $needsSize || $this->selectedUkuran)) {
            $match = collect($this->availableVariants)->first(function ($v) use ($needsColor, $needsSize) {
                $colorMatches = ! $needsColor || ($v['warna'] ?? null) === $this->selectedWarna;
                $sizeMatches = ! $needsSize || ($v['ukuran'] ?? null) === $this->selectedUkuran;
                return $colorMatches && $sizeMatches;
            });

            if ($match) {
                $this->selectedVarian = $match['id_varian'];
                $this->qty = 1;
                return;
            }
        }

        $this->selectedVarian = null;
        $this->qty = 1;
    }

    public function isColorOutOfStock($color): bool
    {
        if ($this->selectedUkuran) {
            $match = collect($this->availableVariants)->first(function ($v) use ($color) {
                return $v['warna'] === $color && $v['ukuran'] === $this->selectedUkuran;
            });
            return ! $match || $match['stok'] <= 0;
        }

        $totalStock = collect($this->availableVariants)->where('warna', $color)->sum('stok');
        return $totalStock <= 0;
    }

    public function isSizeOutOfStock($size): bool
    {
        if ($this->selectedWarna) {
            $match = collect($this->availableVariants)->first(function ($v) use ($size) {
                return $v['warna'] === $this->selectedWarna && $v['ukuran'] === $size;
            });
            return ! $match || $match['stok'] <= 0;
        }

        $totalStock = collect($this->availableVariants)->where('ukuran', $size)->sum('stok');
        return $totalStock <= 0;
    }

    public function incrementQty()
    {
        $maxStock = $this->getSelectedVariantStock();
        if ($this->qty < $maxStock) {
            $this->qty++;
        }
    }

    public function decrementQty()
    {
        if ($this->qty > 1) {
            $this->qty--;
        }
    }

    public function getSelectedVariantStock(): int
    {
        if (! $this->selectedVarian) {
            return 0;
        }

        $varian = VarianHelm::find($this->selectedVarian);
        return $varian ? $varian->stok : 0;
    }

    protected function upsertSelectedCartItem(bool $exclusiveForCheckout = false): ?Cart
    {
        if (! $this->selectedVarian) {
            if (! $this->selectedWarna && count($this->availableColors) > 0 && ! $this->selectedUkuran && count($this->availableSizes) > 0) {
                $this->dispatch('cart-error', message: 'Pilih warna dan ukuran terlebih dahulu.');
                return null;
            }
            if (! $this->selectedWarna && count($this->availableColors) > 0) {
                $this->dispatch('cart-error', message: 'Pilih warna terlebih dahulu.');
                return null;
            }
            if (! $this->selectedUkuran && count($this->availableSizes) > 0) {
                $this->dispatch('cart-error', message: 'Pilih ukuran terlebih dahulu.');
                return null;
            }
            $this->dispatch('cart-error', message: 'Varian yang dipilih tidak tersedia.');
            return null;
        }

        $varian = VarianHelm::find($this->selectedVarian);
        if (! $varian || (int) $varian->stok <= 0) {
            $this->dispatch('cart-error', message: 'Stok varian ini sedang habis.');
            return null;
        }

        if ($this->qty < 1 || $this->qty > $varian->stok) {
            $this->dispatch('cart-error', message: "Stok hanya tersisa {$varian->stok} unit.");
            return null;
        }

        $pelangganId = Auth::guard('pelanggan')->id();

        $cart = Cart::where('id_pelanggan', $pelangganId)
            ->where('id_helm', $this->helm->id_helm)
            ->where('id_varian', $this->selectedVarian)
            ->first();

        if ($cart) {
            $newQty = $exclusiveForCheckout ? max($this->qty, 1) : ($cart->qty + $this->qty);
            if ($newQty > $varian->stok) {
                $this->dispatch('cart-error', message: "Stok tersisa {$varian->stok} unit (sudah ada {$cart->qty} di keranjang)");
                return null;
            }
            $cart->update(['qty' => $newQty, 'selected' => 1]);
        } else {
            $cart = Cart::create([
                'id_pelanggan' => $pelangganId,
                'id_helm'      => $this->helm->id_helm,
                'id_varian'    => $this->selectedVarian,
                'qty'          => $this->qty,
                'selected'     => 1,
            ]);
        }

        if ($exclusiveForCheckout) {
            Cart::where('id_pelanggan', $pelangganId)
                ->where('id_cart', '!=', $cart->id_cart)
                ->update(['selected' => 0]);
        }

        $this->dispatch('cart-updated');

        return $cart;
    }

    public function addToCart()
    {
        if (! Auth::guard('pelanggan')->check()) {
            return redirect()->route('pelanggan.login');
        }

        $cart = $this->upsertSelectedCartItem(false);
        if (! $cart) {
            return;
        }

        $this->dispatch('cart-added-success', message: 'Produk ditambahkan ke keranjang.');
    }

    public function buyNow()
    {
        if (! Auth::guard('pelanggan')->check()) {
            return redirect()->route('pelanggan.login');
        }

        $cart = $this->upsertSelectedCartItem(true);
        if (! $cart) {
            return;
        }

        return redirect()->route('pelanggan.checkout');
    }

    public function getSelectedVariantProperty()
    {
        if (! $this->selectedVarian) {
            return null;
        }
        return collect($this->availableVariants)->firstWhere('id_varian', $this->selectedVarian);
    }

    public function render()
    {
        return view('livewire.add-to-cart-button', [
            'selectedVariantObj' => $this->selectedVariant,
        ]);
    }
}
