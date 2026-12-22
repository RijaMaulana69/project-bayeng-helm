@php
    $readyVarians = $helm->relationLoaded('varians')
        ? $helm->varians->filter(fn ($v) => (int) $v->stok > 0)
        : collect();

    $readyColors = $readyVarians->pluck('warna')
        ->filter(fn ($w) => $w && $w !== '-')
        ->unique()
        ->values();

    $readySizes = $readyVarians->pluck('ukuran')
        ->filter(fn ($u) => $u && $u !== '-')
        ->unique()
        ->values();

    $soldQty = (int) ($soldCount ?? 0);
    $stokTotal = (int) $helm->stok;
@endphp

<div class="bh-card group bg-white border border-slate-200/90 hover:border-blue-400 rounded-xl overflow-hidden flex flex-col h-full">
    {{-- Foto Produk + Badge + Tombol Quick View --}}
    <div class="bh-card-media bg-slate-50 relative overflow-hidden">
        <a href="{{ route('katalog.detail', $helm->id_helm) }}" wire:navigate class="block w-full h-full">
            <img src="{{ $helm->gambar_url }}"
                 alt="{{ $helm->nama_helm }}"
                 loading="lazy"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        </a>

        @if($stokTotal <= 0)
            <span class="bh-card-badge absolute rounded-md bg-slate-900/90 text-white font-semibold pointer-events-none">
                Habis
            </span>
        @elseif(!empty($showBestBadge) && $soldQty > 0)
            <span class="bh-card-badge absolute rounded-md bg-blue-600 text-white font-semibold shadow-2xs pointer-events-none">
                Terlaris
            </span>
        @endif

        @if($stokTotal > 0)
            <button type="button"
                    @click.prevent.stop="$dispatch('open-quick-view', { helm_id: {{ $helm->id_helm }} })"
                    title="Pilih varian &amp; tambah ke keranjang"
                    aria-label="Tambah {{ $helm->nama_helm }} ke keranjang"
                    style="bottom: 0.375rem; right: 0.375rem;"
                    class="bh-quick-cart-btn absolute rounded-full bg-white/95 hover:bg-blue-600 text-slate-700 hover:text-white border border-slate-200/90 hover:border-blue-600 shadow-sm flex items-center justify-center active:scale-95 cursor-pointer">
                <i class="fa-solid fa-cart-plus"></i>
            </button>
        @endif
    </div>

    {{-- Detail Singkat --}}
    <a href="{{ route('katalog.detail', $helm->id_helm) }}" wire:navigate class="bh-card-body flex flex-col flex-1 justify-between">
        <div class="bh-card-stack">
            <div class="flex items-center justify-between gap-1">
                @if($helm->merk)
                    <span class="bh-card-meta font-semibold text-blue-600 truncate">{{ $helm->merk->nama_merk }}</span>
                @elseif($helm->kategori)
                    <span class="bh-card-meta font-medium text-slate-400 truncate">{{ $helm->kategori->nama_kategori }}</span>
                @else
                    <span></span>
                @endif

                @if($readySizes->isNotEmpty())
                    <span class="hidden sm:inline bh-card-meta text-slate-400 truncate shrink-0">
                        {{ $readySizes->take(3)->implode('·') }}{{ $readySizes->count() > 3 ? '+' : '' }}
                    </span>
                @endif
            </div>

            <h3 class="bh-card-title font-semibold text-slate-800 group-hover:text-blue-600 line-clamp-2 transition-colors">
                {{ $helm->nama_helm }}
            </h3>

            @if($readyColors->isNotEmpty())
                <div class="flex items-center gap-1 pt-0.5">
                    @foreach($readyColors->take(4) as $clr)
                        @php
                            $hex = ($warnaHexMap ?? [])[strtolower(trim($clr))] ?? null;
                        @endphp
                        @if($hex)
                            <span class="bh-card-dot rounded-full border border-slate-300/90 shrink-0"
                                  style="background-color: {{ $hex }}"
                                  title="{{ $clr }}"></span>
                        @endif
                    @endforeach
                    <span class="hidden sm:inline bh-card-meta text-slate-400 truncate">
                        {{ $readyColors->count() }} warna
                    </span>
                    @if($readyColors->count() > 4)
                        <span class="sm:hidden bh-card-meta text-slate-400">
                            +{{ $readyColors->count() - 4 }}
                        </span>
                    @endif
                </div>
            @endif
        </div>

        <div class="bh-card-foot">
            <p class="bh-card-price font-extrabold text-slate-900 tabular-nums truncate">
                {{ format_rupiah($helm->harga_jual) }}
            </p>
            <span class="bh-card-meta text-slate-400 tabular-nums shrink-0">
                @if($soldQty > 0)
                    {{ $soldQty }} terjual
                @else
                    Stok {{ $stokTotal }}
                @endif
            </span>
        </div>
    </a>
</div>
