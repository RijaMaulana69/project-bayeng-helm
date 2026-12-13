<div class="divide-y divide-slate-100 text-xs">

    {{-- Kata Kunci (Hanya tampil jika sedang menyaring di dalam panel filter) --}}
    <div class="p-4 space-y-2">
        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kata Kunci</p>
        <div class="relative">
            <input type="text"
                   wire:model.live.debounce.350ms="search"
                   placeholder="Nama, tipe, atau merek..."
                   class="w-full h-9 pl-3 pr-7 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-600 text-xs text-slate-900 placeholder:text-slate-400 outline-none transition-all">
            @if($search)
                <button type="button"
                        wire:click="$set('search', '')"
                        class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer"
                        aria-label="Hapus kata kunci">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            @endif
        </div>
    </div>

    {{-- Kategori --}}
    @if($kategoris->isNotEmpty())
        <div class="p-4 space-y-2.5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori</p>
            <div class="space-y-1">
                @foreach($kategoris as $kat)
                    @php $isKatActive = ((string) $kategori_filter === (string) $kat->id_kategori); @endphp
                    <button type="button"
                            wire:key="{{ $prefix }}-kat-{{ $kat->id_kategori }}"
                            wire:click="toggleKategori({{ $kat->id_kategori }})"
                            class="w-full px-2.5 py-1.5 rounded-lg flex items-center justify-between gap-2 text-left transition-colors cursor-pointer {{ $isKatActive ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <span class="truncate">{{ $kat->nama_kategori }}</span>
                        <span class="text-[10px] tabular-nums shrink-0 {{ $isKatActive ? 'text-blue-600' : 'text-slate-400' }}">
                            {{ (int) $kat->helms_count }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Merek (Multi-Pilih) --}}
    @if($merks->isNotEmpty())
        <div class="p-4 space-y-2.5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Merek</p>
            <div class="space-y-1 max-h-48 overflow-y-auto pr-0.5">
                @foreach($merks as $merk)
                    @php $isMerkActive = in_array((int) $merk->id_merk, $selectedMerkIds, true); @endphp
                    <button type="button"
                            wire:key="{{ $prefix }}-merk-{{ $merk->id_merk }}"
                            wire:click="toggleMerk({{ $merk->id_merk }})"
                            class="w-full px-2 py-1.5 rounded-lg flex items-center justify-between gap-2 text-left transition-colors cursor-pointer {{ $isMerkActive ? 'bg-blue-50/80 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="w-4 h-4 rounded border flex items-center justify-center shrink-0 transition-colors {{ $isMerkActive ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-slate-300' }}">
                                @if($isMerkActive)
                                    <i class="fa-solid fa-check text-[9px]"></i>
                                @endif
                            </span>
                            <span class="truncate">{{ $merk->nama_merk }}</span>
                        </span>
                        <span class="text-[10px] tabular-nums shrink-0 {{ $isMerkActive ? 'text-blue-600' : 'text-slate-400' }}">
                            {{ (int) $merk->helms_count }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Ukuran --}}
    @if(!empty($availableSizes))
        <div class="p-4 space-y-2.5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ukuran</p>
            <div class="flex flex-wrap gap-1.5">
                @foreach($availableSizes as $sz)
                    @php $isSzActive = ($ukuran_filter === $sz); @endphp
                    <button type="button"
                            wire:key="{{ $prefix }}-sz-{{ md5($sz) }}"
                            wire:click="toggleUkuran({{ \Illuminate\Support\Js::from($sz) }})"
                            class="min-w-[2.4rem] h-8 px-2.5 rounded-lg border text-xs font-semibold transition-all cursor-pointer {{ $isSzActive ? 'bg-blue-600 border-blue-600 text-white shadow-2xs' : 'bg-white border-slate-200 text-slate-700 hover:border-blue-400 hover:text-blue-600' }}">
                        {{ $sz }}
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Warna --}}
    @if(!empty($availableColors))
        <div class="p-4 space-y-2.5">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Warna</p>
            <div class="flex flex-wrap gap-1.5">
                @foreach($availableColors as $clr)
                    @php
                        $isClrActive = ($warna_filter === $clr);
                        $hex = $warnaHexMap[strtolower(trim($clr))] ?? null;
                    @endphp
                    <button type="button"
                            wire:key="{{ $prefix }}-clr-{{ md5($clr) }}"
                            wire:click="toggleWarna({{ \Illuminate\Support\Js::from($clr) }})"
                            class="h-7 px-2.5 rounded-full border text-[11px] font-medium inline-flex items-center gap-1.5 transition-all cursor-pointer {{ $isClrActive ? 'bg-blue-50 border-blue-600 text-blue-700 font-semibold' : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300' }}">
                        @if($hex)
                            <span class="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0" style="background-color: {{ $hex }}"></span>
                        @endif
                        <span>{{ $clr }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Rentang Harga --}}
    <div class="p-4 space-y-2.5">
        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Batas Harga</p>
        <div class="grid grid-cols-2 gap-2">
            <input type="number"
                   wire:model.live.debounce.450ms="price_min"
                   placeholder="Min Rp"
                   class="w-full h-8 px-2.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-600 text-xs text-slate-900 placeholder:text-slate-400 outline-none tabular-nums">
            <input type="number"
                   wire:model.live.debounce.450ms="price_max"
                   placeholder="Max Rp"
                   class="w-full h-8 px-2.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-600 text-xs text-slate-900 placeholder:text-slate-400 outline-none tabular-nums">
        </div>
        <div class="flex flex-wrap gap-1.5 pt-0.5">
            <button type="button"
                    wire:click="setPricePreset(null, 300000)"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium border transition-colors cursor-pointer {{ ($price_min === '' && $price_max === '300000') ? 'bg-blue-50 border-blue-500 text-blue-700' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                &lt; 300rb
            </button>
            <button type="button"
                    wire:click="setPricePreset(300000, 600000)"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium border transition-colors cursor-pointer {{ ($price_min === '300000' && $price_max === '600000') ? 'bg-blue-50 border-blue-500 text-blue-700' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                300rb – 600rb
            </button>
            <button type="button"
                    wire:click="setPricePreset(600000, null)"
                    class="px-2.5 py-1 rounded-md text-[11px] font-medium border transition-colors cursor-pointer {{ ($price_min === '600000' && $price_max === '') ? 'bg-blue-50 border-blue-500 text-blue-700' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                &gt; 600rb
            </button>
        </div>
    </div>

    {{-- Stok --}}
    <div class="p-4">
        <label class="flex items-center gap-2.5 cursor-pointer select-none">
            <input type="checkbox"
                   wire:model.live="only_ready"
                   class="w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500 cursor-pointer">
            <span class="text-xs font-medium text-slate-700">Hanya stok tersedia</span>
        </label>
    </div>

</div>
