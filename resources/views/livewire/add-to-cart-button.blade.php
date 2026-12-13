@php
    $canPurchase = $selectedVarian && ($selectedVariantObj['stok'] ?? 0) > 0;
    $isOutOfStock = (int) $helm->stok <= 0 || count($availableVariants) === 0;
    $activeStock = (int) ($selectedVariantObj['stok'] ?? 0);
    $subtotal = (float) ($helm->harga_jual ?? 0) * max(1, $qty);
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($tokoNama . ', ' . ($tokoAlamat ?: 'Kuningan'));

    $variantSummaryParts = array_values(array_filter([
        $selectedWarna ?: null,
        $selectedUkuran ?: null,
    ]));
    $variantSummary = !empty($variantSummaryParts) ? implode(' · ', $variantSummaryParts) : 'Belum dipilih';

    $allColorsText = !empty($availableColors) ? implode(', ', $availableColors) : '-';
    $allSizesText = !empty($availableSizes) ? implode(', ', $availableSizes) : '-';
@endphp

<div x-data="{
         variantSheetOpen: false,
         sheetAction: 'cart',
         infoTab: 'detail',
         toastOpen: {{ session()->has('cart-success') || session()->has('cart-error') ? 'true' : 'false' }},
         toastMessage: @js(session('cart-success') ?? session('cart-error') ?? ''),
         toastType: '{{ session()->has('cart-error') ? 'error' : 'success' }}',
         toastTimeout: null,
         openSheet(action = 'cart') {
             this.sheetAction = action;
             this.variantSheetOpen = true;
         },
         showToast(msg, type = 'success') {
             this.toastMessage = msg;
             this.toastType = type;
             this.toastOpen = true;
             clearTimeout(this.toastTimeout);
             this.toastTimeout = setTimeout(() => { this.toastOpen = false; }, 2400);
         },
         init() {
             if (this.toastOpen) {
                 this.toastTimeout = setTimeout(() => { this.toastOpen = false; }, 2400);
             }
         }
     }"
     @open-variant-sheet.window="openSheet($event.detail?.action || 'cart')"
     @cart-added-success.window="variantSheetOpen = false; showToast($event.detail?.message || $event.detail?.[0]?.message || 'Ditambahkan ke keranjang', 'success')"
     @cart-error.window="showToast($event.detail?.message || $event.detail?.[0]?.message || 'Terjadi kesalahan', 'error')">

    {{-- Floating Toast Notification --}}
    <div x-show="toastOpen"
         x-transition:enter="transition ease-out duration-200 transform"
         x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
         x-cloak
         style="z-index: 90;"
         class="fixed top-20 sm:top-24 left-1/2 -translate-x-1/2 pointer-events-none">
        <div class="px-4 py-2 rounded-full bg-slate-900/95 text-white shadow-lg backdrop-blur-sm flex items-center gap-2 border border-slate-700/50">
            <template x-if="toastType === 'success'">
                <i class="fa-solid fa-check text-emerald-400 text-xs shrink-0"></i>
            </template>
            <template x-if="toastType === 'error'">
                <i class="fa-solid fa-circle-exclamation text-rose-400 text-xs shrink-0"></i>
            </template>
            <span class="text-xs font-medium whitespace-nowrap" x-text="toastMessage"></span>
        </div>
    </div>

    @if($inModal)
        {{-- Mode Ringkas untuk Modal Quick View --}}
        <div class="space-y-4">
            @include('livewire.partials.helm-variant-picker', ['pickerPrefix' => 'modal'])

            <div class="flex items-center gap-2 pt-1">
                <button type="button"
                        @click="$dispatch('open-store-chat', { helm_id: {{ $helm->id_helm }} })"
                        title="Tanya kasir soal helm ini"
                        class="h-11 px-3.5 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-all cursor-pointer shrink-0">
                    <i class="fa-regular fa-comment-dots text-blue-600 text-sm"></i>
                    <span class="hidden sm:inline">Chat</span>
                </button>

                <button type="button"
                        wire:click="buyNow"
                        wire:loading.attr="disabled"
                        wire:target="addToCart,buyNow"
                        @if($isOutOfStock) disabled @endif
                        class="h-11 px-4 inline-flex items-center justify-center rounded-xl border border-blue-600 bg-white hover:bg-blue-50 text-blue-600 text-xs font-bold transition-all disabled:border-slate-200 disabled:text-slate-400 disabled:bg-slate-50 disabled:cursor-not-allowed cursor-pointer shrink-0">
                    <span>Beli</span>
                </button>

                <button type="button"
                        wire:click="addToCart"
                        wire:loading.attr="disabled"
                        wire:target="addToCart,buyNow"
                        @if($isOutOfStock) disabled @endif
                        class="flex-1 h-11 inline-flex items-center justify-center gap-2 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none disabled:cursor-not-allowed active:scale-[0.99] transition-all cursor-pointer">
                    <span wire:loading.remove wire:target="addToCart" class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-cart-plus text-sm"></i>
                        <span>{{ $isOutOfStock ? 'Stok Habis' : 'Keranjang' }}</span>
                    </span>
                    <span wire:loading wire:target="addToCart" class="inline-flex items-center gap-2">
                        <i class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                        <span>Menambahkan...</span>
                    </span>
                </button>
            </div>
        </div>
    @else
        {{-- Mode Halaman Detail Produk (Gaya Tokopedia: Info Tengah + Kartu Beli Kanan) --}}
        <div class="bh-pdp-inner">

            {{-- KOLOM TENGAH: INFO UTAMA, VARIAN, TOKO, SPESIFIKASI --}}
            <div class="space-y-4 min-w-0">

                {{-- Blok Harga & Judul --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-3.5">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <div class="flex items-center gap-1.5 min-w-0">
                                @if($helm->merk)
                                    <a href="{{ route('katalog', ['merk_filter' => $helm->id_merk]) }}"
                                       class="font-bold text-blue-600 hover:underline truncate">
                                        {{ $helm->merk->nama_merk }}
                                    </a>
                                @endif
                                @if($helm->merk && $helm->kategori)
                                    <span class="text-slate-300">&middot;</span>
                                @endif
                                @if($helm->kategori)
                                    <a href="{{ route('katalog', ['kategori_filter' => $helm->id_kategori]) }}"
                                       class="text-slate-500 hover:text-slate-800 truncate transition-colors">
                                        {{ $helm->kategori->nama_kategori }}
                                    </a>
                                @endif
                            </div>

                            @if($soldCount > 0)
                                <span class="text-[11px] text-slate-500 shrink-0 tabular-nums">
                                    Terjual <strong class="text-slate-800">{{ $soldCount }}</strong>
                                </span>
                            @endif
                        </div>

                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight leading-snug">
                            {{ $helm->nama_helm }}
                        </h1>
                    </div>

                    <div class="flex items-baseline justify-between gap-3 pt-1 pb-3 border-b border-slate-100">
                        <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight tabular-nums">
                            {{ format_rupiah($helm->harga_jual) }}
                        </p>

                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold shrink-0 {{ (int) $helm->stok > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ (int) $helm->stok > 0 ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            <span>{{ (int) $helm->stok > 0 ? 'Stok ' . (int) $helm->stok : 'Stok habis' }}</span>
                        </span>
                    </div>

                    {{-- Pemilih Warna & Ukuran --}}
                    @include('livewire.partials.helm-variant-picker', [
                        'pickerPrefix' => 'inline',
                        'hideQtyOnDesktop' => true,
                    ])
                </div>

                {{-- Blok Pengambilan di Gerai (Ringkas Gaya Kartu Toko Marketplace) --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-store text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ $tokoNama }}</p>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5">
                                Ambil di toko{{ $tokoAlamat !== '' ? ' · ' . $tokoAlamat : '' }}
                            </p>
                        </div>
                    </div>

                    <a href="{{ $mapsUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="h-8 px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-colors">
                        <i class="fa-solid fa-location-dot text-[11px] text-blue-600"></i>
                        <span>Maps</span>
                    </a>
                </div>

                {{-- Tab Detail Produk & Panduan Ukuran --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="px-4 sm:px-5 border-b border-slate-100 flex items-center gap-6 text-xs font-bold">
                        <button type="button"
                                @click="infoTab = 'detail'"
                                :class="infoTab === 'detail' ? 'text-blue-600 border-blue-600' : 'text-slate-500 border-transparent hover:text-slate-800'"
                                class="py-3 border-b-2 transition-colors cursor-pointer">
                            Detail Produk
                        </button>
                        <button type="button"
                                @click="infoTab = 'size'"
                                :class="infoTab === 'size' ? 'text-blue-600 border-blue-600' : 'text-slate-500 border-transparent hover:text-slate-800'"
                                class="py-3 border-b-2 transition-colors cursor-pointer">
                            Panduan Ukuran
                        </button>
                    </div>

                    <div class="p-4 sm:p-5">
                        {{-- Tab Detail & Spesifikasi --}}
                        <div x-show="infoTab === 'detail'" class="space-y-4">
                            <div class="divide-y divide-slate-100 text-xs">
                                <div class="py-2 flex items-center justify-between gap-4">
                                    <span class="text-slate-400">Merek</span>
                                    <span class="font-semibold text-slate-800 text-right">{{ $helm->merk->nama_merk ?? '-' }}</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-4">
                                    <span class="text-slate-400">Kategori</span>
                                    <span class="font-semibold text-slate-800 text-right">{{ $helm->kategori->nama_kategori ?? 'Helm' }}</span>
                                </div>
                                @if(!empty($availableColors))
                                    <div class="py-2 flex items-center justify-between gap-4">
                                        <span class="text-slate-400 shrink-0">Warna</span>
                                        <span class="font-medium text-slate-700 text-right">{{ $allColorsText }}</span>
                                    </div>
                                @endif
                                @if(!empty($availableSizes))
                                    <div class="py-2 flex items-center justify-between gap-4">
                                        <span class="text-slate-400 shrink-0">Ukuran</span>
                                        <span class="font-medium text-slate-700 text-right">{{ $allSizesText }}</span>
                                    </div>
                                @endif
                            </div>

                            @if(trim((string) $helm->deskripsi) !== '')
                                <div class="pt-3 border-t border-slate-100 space-y-1.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Keterangan</p>
                                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $helm->deskripsi }}</p>
                                </div>
                            @endif
                        </div>

                        {{-- Tab Panduan Ukuran --}}
                        <div x-show="infoTab === 'size'" x-cloak class="space-y-2.5">
                            <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-50 border-b border-slate-200/80 text-slate-500">
                                        <tr>
                                            <th class="px-3.5 py-2 font-semibold">Ukuran</th>
                                            <th class="px-3.5 py-2 font-semibold text-right">Lingkar Kepala</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-slate-700 tabular-nums">
                                        <tr>
                                            <td class="px-3.5 py-2 font-bold text-slate-900">M</td>
                                            <td class="px-3.5 py-2 text-right">57 – 58 cm</td>
                                        </tr>
                                        <tr>
                                            <td class="px-3.5 py-2 font-bold text-slate-900">L</td>
                                            <td class="px-3.5 py-2 text-right">59 – 60 cm</td>
                                        </tr>
                                        <tr>
                                            <td class="px-3.5 py-2 font-bold text-slate-900">XL</td>
                                            <td class="px-3.5 py-2 text-right">61 – 62 cm</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p class="text-[11px] text-slate-500">Ukur lingkar kepala 1 cm di atas alis, atau coba langsung di gerai saat pengambilan.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN (DESKTOP >= lg): KARTU ATUR JUMLAH & BELI ALA TOKOPEDIA --}}
            <aside class="hidden lg:block bh-pdp-sticky">
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">Atur Jumlah</h2>
                        <span class="text-[11px] font-medium text-slate-500 truncate">{{ $variantSummary }}</span>
                    </div>

                    {{-- Stepper Jumlah & Sisa Stok --}}
                    <div class="flex items-center justify-between gap-3">
                        <div class="inline-flex items-center border border-slate-200 rounded-xl bg-slate-50 p-0.5">
                            <button type="button"
                                    wire:click="decrementQty"
                                    {{ $qty <= 1 ? 'disabled' : '' }}
                                    class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-600 hover:bg-white disabled:opacity-30 disabled:cursor-not-allowed transition-colors cursor-pointer"
                                    aria-label="Kurangi jumlah">
                                <i class="fa-solid fa-minus text-[10px]"></i>
                            </button>
                            <span class="w-10 text-center text-xs font-bold text-slate-900 tabular-nums">{{ $qty }}</span>
                            <button type="button"
                                    wire:click="incrementQty"
                                    {{ !$selectedVarian || $qty >= $activeStock ? 'disabled' : '' }}
                                    class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-600 hover:bg-white disabled:opacity-30 disabled:cursor-not-allowed transition-colors cursor-pointer"
                                    aria-label="Tambah jumlah">
                                <i class="fa-solid fa-plus text-[10px]"></i>
                            </button>
                        </div>

                        <div class="text-right text-xs tabular-nums">
                            @if($selectedVariantObj)
                                <span class="{{ $activeStock <= 0 ? 'font-semibold text-rose-600' : ($activeStock <= 3 ? 'font-semibold text-amber-600' : 'text-slate-600') }}">
                                    {{ $activeStock <= 0 ? 'Stok habis' : 'Stok ' . $activeStock }}
                                </span>
                            @elseif($isOutOfStock)
                                <span class="font-semibold text-rose-600">Stok habis</span>
                            @else
                                <span class="text-slate-400">Pilih varian</span>
                            @endif
                        </div>
                    </div>

                    {{-- Subtotal Live --}}
                    <div class="pt-3 border-t border-slate-100 flex items-baseline justify-between gap-2">
                        <span class="text-xs text-slate-500">Subtotal</span>
                        <span class="text-lg font-extrabold text-slate-900 tabular-nums">
                            {{ format_rupiah($subtotal) }}
                        </span>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="space-y-2">
                        <button type="button"
                                wire:click="addToCart"
                                wire:loading.attr="disabled"
                                wire:target="addToCart,buyNow"
                                @if($isOutOfStock) disabled @endif
                                class="w-full h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none disabled:cursor-not-allowed active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer">
                            <span wire:loading.remove wire:target="addToCart" class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-cart-plus text-sm"></i>
                                <span>{{ $isOutOfStock ? 'Stok Habis' : 'Keranjang' }}</span>
                            </span>
                            <span wire:loading wire:target="addToCart" class="inline-flex items-center gap-2">
                                <i class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                                <span>Menambahkan...</span>
                            </span>
                        </button>

                        <button type="button"
                                wire:click="buyNow"
                                wire:loading.attr="disabled"
                                wire:target="addToCart,buyNow"
                                @if($isOutOfStock) disabled @endif
                                class="w-full h-10 rounded-xl border border-blue-600 bg-white hover:bg-blue-50 text-blue-600 text-xs font-bold transition-all disabled:border-slate-200 disabled:text-slate-400 disabled:bg-slate-50 disabled:cursor-not-allowed cursor-pointer">
                            Beli Sekarang
                        </button>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-center">
                        <button type="button"
                                @click="$dispatch('open-store-chat', { helm_id: {{ $helm->id_helm }} })"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-blue-600 transition-colors cursor-pointer py-1">
                            <i class="fa-regular fa-comment-dots text-blue-600"></i>
                            <span>Chat Penjual</span>
                        </button>
                    </div>
                </div>
            </aside>
        </div>

        {{-- Sticky Action Bar Bawah Khusus Mobile & Tablet (< lg) --}}
        <div class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 px-3.5 py-2.5 bh-sticky-bottom flex items-center gap-2 shadow-lg">
            <button type="button"
                    @click="$dispatch('open-store-chat', { helm_id: {{ $helm->id_helm }} })"
                    class="w-12 h-11 flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 active:scale-95 transition-all cursor-pointer shrink-0">
                <i class="fa-regular fa-comment-dots text-blue-600 text-sm leading-none"></i>
                <span class="text-[10px] font-semibold mt-1 leading-none">Chat</span>
            </button>

            @if($isOutOfStock)
                <button type="button"
                        disabled
                        class="flex-1 h-11 rounded-xl bg-slate-200 text-slate-400 text-xs font-bold flex items-center justify-center cursor-not-allowed">
                    Stok Habis
                </button>
            @else
                @if($canPurchase)
                    <button type="button"
                            wire:key="mob-buy-ready"
                            wire:click="buyNow"
                            wire:loading.attr="disabled"
                            wire:target="addToCart,buyNow"
                            class="h-11 px-4 rounded-xl border border-blue-600 bg-white text-blue-600 text-xs font-bold flex items-center justify-center active:scale-95 transition-all cursor-pointer shrink-0">
                        Beli
                    </button>

                    <button type="button"
                            wire:key="mob-cart-ready"
                            wire:click="addToCart"
                            wire:loading.attr="disabled"
                            wire:target="addToCart,buyNow"
                            class="flex-1 h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm active:scale-[0.99] transition-all cursor-pointer">
                        <i class="fa-solid fa-cart-plus text-xs"></i>
                        <span>Keranjang</span>
                    </button>
                @else
                    <button type="button"
                            wire:key="mob-buy-pick"
                            @click="openSheet('buy')"
                            class="h-11 px-4 rounded-xl border border-blue-600 bg-white text-blue-600 text-xs font-bold flex items-center justify-center active:scale-95 transition-all cursor-pointer shrink-0">
                        Beli
                    </button>

                    <button type="button"
                            wire:key="mob-cart-pick"
                            @click="openSheet('cart')"
                            class="flex-1 h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm active:scale-[0.99] transition-all cursor-pointer">
                        <i class="fa-solid fa-cart-plus text-xs"></i>
                        <span>Keranjang</span>
                    </button>
                @endif
            @endif
        </div>

        {{-- Mobile Bottom Sheet Pemilih Varian (Jika Belum Pilih Varian di Atas) --}}
        <div x-show="variantSheetOpen"
             x-cloak
             style="z-index: 70;"
             class="fixed inset-0 flex items-end sm:items-center justify-center"
             role="dialog"
             aria-modal="true"
             @keydown.escape.window="if (variantSheetOpen) variantSheetOpen = false">

            <div x-show="variantSheetOpen"
                 x-transition.opacity.duration.150ms
                 class="fixed inset-0 bh-backdrop"
                 @click="variantSheetOpen = false"></div>

            <div x-show="variantSheetOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-6 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-6 sm:scale-95"
                 class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl z-10 shadow-2xl overflow-hidden flex flex-col bh-sheet-panel">

                <div class="p-4 border-b border-slate-100 flex items-start gap-3 bg-white relative">
                    <div class="w-16 h-16 rounded-xl border border-slate-200 overflow-hidden bg-slate-50 shrink-0">
                        <img src="{{ $helm->gambar_url }}" alt="{{ $helm->nama_helm }}" class="w-full h-full object-cover">
                    </div>
                    <div class="flex-1 min-w-0 pr-8">
                        <p class="text-base font-extrabold text-slate-900 tabular-nums leading-tight">
                            {{ format_rupiah($helm->harga_jual) }}
                        </p>
                        <p class="text-xs text-slate-600 font-medium truncate mt-1">{{ $helm->nama_helm }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            @if($selectedVariantObj)
                                Stok {{ (int) $selectedVariantObj['stok'] }}
                            @else
                                Pilih warna &amp; ukuran
                            @endif
                        </p>
                    </div>
                    <button type="button"
                            @click="variantSheetOpen = false"
                            class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 transition-colors cursor-pointer shrink-0"
                            aria-label="Tutup pilihan varian">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                <div class="p-4 overflow-y-auto flex-1">
                    @include('livewire.partials.helm-variant-picker', [
                        'pickerPrefix' => 'sheet',
                        'hideQtyOnDesktop' => false,
                    ])
                </div>

                <div class="p-4 bh-sticky-bottom bg-slate-50 border-t border-slate-200">
                    <button type="button"
                            x-show="sheetAction === 'buy'"
                            wire:click="buyNow"
                            wire:loading.attr="disabled"
                            wire:target="buyNow"
                            {{ !$canPurchase ? 'disabled' : '' }}
                            class="w-full h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none disabled:cursor-not-allowed transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <span>{{ ($selectedVariantObj && $selectedVariantObj['stok'] <= 0) ? 'Stok Habis' : 'Lanjut Checkout' }}</span>
                    </button>

                    <button type="button"
                            x-show="sheetAction !== 'buy'"
                            wire:click="addToCart"
                            wire:loading.attr="disabled"
                            wire:target="addToCart"
                            {{ !$canPurchase ? 'disabled' : '' }}
                            class="w-full h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none disabled:cursor-not-allowed transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <span wire:loading.remove wire:target="addToCart" class="inline-flex items-center gap-2">
                            <i class="fa-solid fa-cart-plus text-sm"></i>
                            <span>{{ ($selectedVariantObj && $selectedVariantObj['stok'] <= 0) ? 'Stok Habis' : 'Keranjang' }}</span>
                        </span>
                        <span wire:loading wire:target="addToCart" class="inline-flex items-center gap-2">
                            <i class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                            <span>Memproses...</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
