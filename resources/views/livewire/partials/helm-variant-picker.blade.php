@php
    $needsColor = count($availableColors) > 0;
    $needsSize = count($availableSizes) > 0;
    $activeStock = (int) ($selectedVariantObj['stok'] ?? 0);
    $hideInlineQty = !empty($hideQtyOnDesktop);
@endphp

<div class="space-y-4">
    {{-- Pilihan Warna (Dengan Dot Warna Asli) --}}
    @if($needsColor)
        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2 text-xs">
                <p class="font-semibold text-slate-700">
                    Warna
                    @if($selectedWarna)
                        <span class="font-normal text-slate-400 mx-1">&middot;</span>
                        <span class="font-bold text-slate-900">{{ $selectedWarna }}</span>
                    @endif
                </p>
                @if(! $selectedWarna)
                    <span class="text-[11px] text-slate-400">Pilih warna</span>
                @endif
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach($availableColors as $color)
                    @php
                        $isSelected = ($selectedWarna === $color);
                        $isOut = $this->isColorOutOfStock($color);
                        $hex = ($warnaHexMap ?? [])[strtolower(trim($color))] ?? null;
                    @endphp
                    <button type="button"
                            wire:key="{{ $pickerPrefix }}-color-{{ md5($color) }}"
                            wire:click="selectWarna({{ \Illuminate\Support\Js::from($color) }})"
                            @if($isOut) disabled @endif
                            class="h-9 px-3 rounded-xl text-xs font-medium border transition-all inline-flex items-center gap-2 cursor-pointer
                            {{ $isSelected
                                ? 'bg-blue-50 text-blue-700 border-blue-600 font-semibold shadow-2xs'
                                : ($isOut
                                    ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed line-through opacity-60'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-blue-500 hover:text-blue-600') }}">
                        @if($hex)
                            <span class="w-3 h-3 rounded-full border border-slate-300 shrink-0" style="background-color: {{ $hex }}"></span>
                        @endif
                        <span>{{ $color }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Pilihan Ukuran --}}
    @if($needsSize)
        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2 text-xs">
                <p class="font-semibold text-slate-700">
                    Ukuran
                    @if($selectedUkuran)
                        <span class="font-normal text-slate-400 mx-1">&middot;</span>
                        <span class="font-bold text-slate-900">{{ $selectedUkuran }}</span>
                    @endif
                </p>
                @if(! $selectedUkuran)
                    <span class="text-[11px] text-slate-400">Pilih ukuran</span>
                @endif
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach($availableSizes as $size)
                    @php
                        $isSelected = ($selectedUkuran === $size);
                        $isOut = $this->isSizeOutOfStock($size);
                    @endphp
                    <button type="button"
                            wire:key="{{ $pickerPrefix }}-size-{{ md5($size) }}"
                            wire:click="selectUkuran({{ \Illuminate\Support\Js::from($size) }})"
                            @if($isOut) disabled @endif
                            style="min-width: 2.75rem;"
                            class="h-9 px-3 rounded-xl text-xs font-medium border transition-all inline-flex items-center justify-center cursor-pointer
                            {{ $isSelected
                                ? 'bg-blue-50 text-blue-700 border-blue-600 font-semibold shadow-2xs'
                                : ($isOut
                                    ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed line-through opacity-60'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-blue-500 hover:text-blue-600') }}">
                        <span>{{ $size }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Jumlah (Sembunyikan di desktop jika ada Buy Box terpisah agar tidak duplikat) --}}
    <div class="{{ $hideInlineQty ? 'lg:hidden' : '' }} pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="text-xs font-semibold text-slate-700">Jumlah</span>

            <div class="inline-flex items-center border border-slate-200 rounded-xl bg-slate-50 p-0.5">
                <button type="button"
                        wire:click="decrementQty"
                        {{ $qty <= 1 ? 'disabled' : '' }}
                        class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-600 hover:bg-white disabled:opacity-30 disabled:cursor-not-allowed transition-colors cursor-pointer"
                        aria-label="Kurangi jumlah">
                    <i class="fa-solid fa-minus text-[10px]"></i>
                </button>
                <span class="w-9 text-center text-xs font-bold text-slate-900 tabular-nums">{{ $qty }}</span>
                <button type="button"
                        wire:click="incrementQty"
                        {{ !$selectedVarian || $qty >= $activeStock ? 'disabled' : '' }}
                        class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-600 hover:bg-white disabled:opacity-30 disabled:cursor-not-allowed transition-colors cursor-pointer"
                        aria-label="Tambah jumlah">
                    <i class="fa-solid fa-plus text-[10px]"></i>
                </button>
            </div>
        </div>

        @if($selectedVariantObj)
            <span class="text-xs tabular-nums {{ $activeStock <= 0 ? 'font-semibold text-rose-600' : ($activeStock <= 3 ? 'font-semibold text-amber-600' : 'text-slate-500') }}">
                {{ $activeStock <= 0 ? 'Stok habis' : 'Stok ' . $activeStock }}
            </span>
        @elseif((int) $helm->stok <= 0 || count($availableVariants) === 0)
            <span class="text-xs font-semibold text-rose-600">Stok habis</span>
        @endif
    </div>
</div>
