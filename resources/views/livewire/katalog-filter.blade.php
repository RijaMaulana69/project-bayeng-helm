@php
    $activeKategori = $kategori_filter !== '' ? $kategoris->firstWhere('id_kategori', (int) $kategori_filter) : null;
    $activeMerksList = !empty($selectedMerkIds) ? $merks->whereIn('id_merk', $selectedMerkIds) : collect();

    $activeFilterCount = ($search !== '' ? 1 : 0)
        + ($activeKategori ? 1 : 0)
        + $activeMerksList->count()
        + ($ukuran_filter !== '' ? 1 : 0)
        + ($warna_filter !== '' ? 1 : 0)
        + ($price_min !== '' || $price_max !== '' ? 1 : 0)
        + (! $only_ready ? 1 : 0);

    $sortOptions = [
        'terbaru'  => 'Terbaru',
        'terlaris' => 'Terlaris',
        'termurah' => 'Termurah',
        'termahal' => 'Termahal',
        'nama'     => 'A – Z',
    ];
@endphp

<div x-data="{ filterDrawer: {{ request('filter') === '1' ? 'true' : 'false' }} }"
     @open-katalog-filter.window="filterDrawer = true"
     class="max-w-7xl mx-auto px-2.5 sm:px-6 lg:px-8 py-3 sm:py-6">

    <span class="hidden" wire:key="filter-count-{{ $activeFilterCount }}" x-init="$dispatch('katalog-filter-count', { count: {{ $activeFilterCount }} })"></span>

    <div class="flex flex-col lg:flex-row items-start gap-5">

        {{-- ========================================================= --}}
        {{-- SIDEBAR FILTER KIRI (Desktop >= lg, Gaya Shopee / Tokped) --}}
        {{-- ========================================================= --}}
        <aside class="hidden lg:block lg:w-64 shrink-0 bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden bh-sidebar">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2 text-slate-900">
                    <i class="fa-solid fa-sliders text-xs text-blue-600"></i>
                    <span class="text-xs font-bold uppercase tracking-wider">Filter</span>
                </div>
                @if($activeFilterCount > 0)
                    <button type="button"
                            wire:click="resetFilters"
                            class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 cursor-pointer">
                        Reset ({{ $activeFilterCount }})
                    </button>
                @endif
            </div>

            @include('livewire.partials.katalog-filters-body', ['prefix' => 'desk'])
        </aside>

        {{-- ========================================================= --}}
        {{-- AREA KANAN: SORT BAR + ACTIVE FILTERS + GRID PRODUK       --}}
        {{-- ========================================================= --}}
        <div class="flex-1 min-w-0 w-full space-y-3.5">

            {{-- Sort Bar Ala Shopee Mall + Tombol Filter Mobile --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-2.5 sm:px-4 shadow-2xs flex items-center justify-between gap-2.5">
                <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar flex-1 min-w-0">
                    <span class="hidden sm:inline text-xs font-medium text-slate-400 mr-1 shrink-0">Urutkan:</span>
                    @foreach($sortOptions as $key => $label)
                        <button type="button"
                                wire:click="$set('sort', '{{ $key }}')"
                                class="shrink-0 h-8 px-3 rounded-xl text-xs font-semibold transition-all cursor-pointer {{ $sort === $key ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100/90 hover:bg-slate-200/70 text-slate-700' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-[11px] sm:text-xs text-slate-500 tabular-nums">
                        <strong class="text-slate-900">{{ $helms->total() }}</strong> helm
                    </span>

                    <button type="button"
                            @click="filterDrawer = true"
                            class="hidden md:flex lg:hidden h-8 px-3 rounded-xl border text-xs font-semibold items-center gap-1.5 transition-colors cursor-pointer {{ $activeFilterCount > 0 ? 'bg-blue-50 border-blue-600 text-blue-700' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-sliders text-[11px]"></i>
                        <span>Filter</span>
                        @if($activeFilterCount > 0)
                            <span class="min-w-[16px] h-4 px-1 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center leading-none tabular-nums">
                                {{ $activeFilterCount }}
                            </span>
                        @endif
                    </button>
                </div>
            </div>

            {{-- Active Filter Tags --}}
            @if($activeFilterCount > 0)
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    @if($search !== '')
                        <button type="button"
                                wire:click="$set('search', '')"
                                class="h-7 px-2.5 rounded-full bg-white border border-slate-200 hover:border-blue-400 text-slate-700 inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                            <span>Cari: <strong class="text-slate-900">{{ $search }}</strong></span>
                            <i class="fa-solid fa-xmark text-[10px] text-slate-400"></i>
                        </button>
                    @endif

                    @if($activeKategori)
                        <button type="button"
                                wire:click="$set('kategori_filter', '')"
                                class="h-7 px-2.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium inline-flex items-center gap-1.5 cursor-pointer">
                            <span>{{ $activeKategori->nama_kategori }}</span>
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                        </button>
                    @endif

                    @foreach($activeMerksList as $am)
                        <button type="button"
                                wire:click="toggleMerk({{ $am->id_merk }})"
                                class="h-7 px-2.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium inline-flex items-center gap-1.5 cursor-pointer">
                            <span>{{ $am->nama_merk }}</span>
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                        </button>
                    @endforeach

                    @if($ukuran_filter !== '')
                        <button type="button"
                                wire:click="$set('ukuran_filter', '')"
                                class="h-7 px-2.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium inline-flex items-center gap-1.5 cursor-pointer">
                            <span>Ukuran {{ $ukuran_filter }}</span>
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                        </button>
                    @endif

                    @if($warna_filter !== '')
                        <button type="button"
                                wire:click="$set('warna_filter', '')"
                                class="h-7 px-2.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium inline-flex items-center gap-1.5 cursor-pointer">
                            <span>Warna {{ $warna_filter }}</span>
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                        </button>
                    @endif

                    @if($price_min !== '' || $price_max !== '')
                        <button type="button"
                                wire:click="setPricePreset(null, null)"
                                class="h-7 px-2.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-medium inline-flex items-center gap-1.5 cursor-pointer">
                            <span>
                                Harga {{ $price_min !== '' ? format_rupiah((float) $price_min) : 'Rp 0' }} – {{ $price_max !== '' ? format_rupiah((float) $price_max) : '∞' }}
                            </span>
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                        </button>
                    @endif

                    @if(! $only_ready)
                        <button type="button"
                                wire:click="$set('only_ready', true)"
                                class="h-7 px-2.5 rounded-full bg-white border border-slate-200 text-slate-600 inline-flex items-center gap-1.5 cursor-pointer">
                            <span>Termasuk stok habis</span>
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                        </button>
                    @endif

                    <button type="button"
                            wire:click="resetFilters"
                            class="h-7 px-2 text-[11px] font-semibold text-blue-600 hover:underline cursor-pointer">
                        Hapus semua
                    </button>
                </div>
            @endif

            {{-- Indikator Memuat --}}
            <div wire:loading class="w-full text-center py-16">
                <div class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-white border border-slate-200 shadow-2xs text-xs font-medium text-slate-600">
                    <i class="fa-solid fa-circle-notch fa-spin text-blue-600 text-sm"></i>
                    <span>Memuat helm...</span>
                </div>
            </div>

            {{-- Grid Produk Kompak 5 Kolom Desktop (dengan Sidebar) / 3 Kolom HP --}}
            <div wire:loading.remove>
                @if($helms->count() > 0)
                    <div class="bh-helm-grid">
                        @foreach($helms as $helm)
                            <div wire:key="katalog-helm-{{ $helm->id_helm }}" class="min-w-0 h-full">
                                @include('livewire.partials.helm-card', [
                                    'helm' => $helm,
                                    'warnaHexMap' => $warnaHexMap,
                                    'soldCount' => (int) ($helm->sold_total ?? 0),
                                    'showBestBadge' => $sort === 'terlaris',
                                ])
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6 border-t border-slate-200/80 pt-3">
                        {{ $helms->links('livewire.partials.pagination') }}
                    </div>
                @else
                    <div class="bg-white rounded-2xl p-10 text-center border border-slate-200/90 shadow-2xs max-w-sm mx-auto my-8 space-y-3">
                        <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                            <i class="fa-solid fa-magnifying-glass text-base"></i>
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-sm font-bold text-slate-900">Helm tidak ditemukan</h3>
                            <p class="text-xs text-slate-500">Coba ubah filter atau kata kunci pencarian.</p>
                        </div>
                        <button type="button"
                                wire:click="resetFilters"
                                class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors cursor-pointer">
                            Tampilkan Semua
                        </button>
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- MOBILE FILTER BOTTOM SHEET DRAWER (< lg)                  --}}
    {{-- ========================================================= --}}
    <div x-show="filterDrawer"
         x-cloak
         style="z-index: 70;"
         class="lg:hidden fixed inset-0 flex items-end justify-center"
         role="dialog"
         aria-modal="true"
         aria-label="Filter Katalog"
         @keydown.escape.window="if (filterDrawer) filterDrawer = false">

        <div x-show="filterDrawer"
             x-transition.opacity.duration.150ms
             class="fixed inset-0 bh-backdrop"
             @click="filterDrawer = false"></div>

        <div x-show="filterDrawer"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-6"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-6"
             class="relative w-full bh-sheet-panel bg-white rounded-t-2xl shadow-2xl z-10 flex flex-col overflow-hidden">

            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-sliders text-xs text-blue-600"></i>
                    <span class="text-sm font-bold text-slate-900">Filter Produk</span>
                </div>
                <button type="button"
                        @click="filterDrawer = false"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center cursor-pointer"
                        aria-label="Tutup filter">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="flex-1 bh-min-h-0 overflow-y-auto overscroll-contain">
                @include('livewire.partials.katalog-filters-body', ['prefix' => 'mob'])
            </div>

            <div class="p-3.5 bh-sticky-bottom bg-slate-50 border-t border-slate-200 flex items-center gap-2.5 shrink-0">
                <button type="button"
                        wire:click="resetFilters"
                        class="flex-1 h-10 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 transition-colors cursor-pointer">
                    Reset
                </button>
                <button type="button"
                        @click="filterDrawer = false"
                        style="flex: 2 1 0%;"
                        class="h-10 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-colors cursor-pointer tabular-nums">
                    Tampilkan {{ $helms->total() }} Helm
                </button>
            </div>
        </div>
    </div>

</div>
