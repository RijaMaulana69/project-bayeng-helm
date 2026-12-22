<div class="relative"
     wire:poll.30s
     x-data="{
         open: @js($isOpen),
         openNotif() {
             this.open = true;
             $wire.openDropdown();
         },
         closeNotif() {
             this.open = false;
             $wire.closeDropdown();
         },
         toggleNotif() {
             if (this.open) {
                 this.closeNotif();
             } else {
                 this.openNotif();
             }
         }
     }"
     @click.outside="if (open) closeNotif()"
     @keydown.escape.window="if (open) closeNotif()">

    {{-- Tombol Lonceng --}}
    <button type="button"
            @click="toggleNotif()"
            :class="open ? 'text-slate-900 bg-slate-100' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100'"
            class="relative w-9 h-9 rounded-xl flex items-center justify-center transition-colors cursor-pointer"
            title="Notifikasi"
            aria-label="Notifikasi"
            :aria-expanded="open ? 'true' : 'false'">
        <i class="fa-bell text-base" :class="open ? 'fa-solid' : 'fa-regular'"></i>
        @if($alertCount > 0)
            <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-rose-500 ring-2 ring-white"></span>
        @endif
    </button>

    {{-- Dropdown Panel (Statis Tanpa URL, Selaras dengan Notifikasi Pelanggan) --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute right-0 mt-2 w-72 max-w-[calc(100vw-2rem)] sm:w-80 bg-white rounded-2xl border border-slate-200/90 shadow-xl overflow-hidden z-50">

        {{-- Header --}}
        <div class="px-4 py-3 bg-white border-b border-slate-100 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-sm font-bold text-slate-900">Notifikasi</span>
                @if($alertCount > 0)
                    <span class="px-1.5 py-0.5 rounded-full bg-blue-50 text-blue-600 text-[10px] font-bold tabular-nums leading-none">
                        {{ $alertCount }}
                    </span>
                @endif
            </div>
        </div>

        {{-- Daftar Info Ringkas --}}
        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
            @forelse($items as $item)
                <div class="px-4 py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-xl {{ $item['iconClass'] }} flex items-center justify-center shrink-0 text-xs">
                            <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                        </div>
                        <span class="text-xs font-semibold text-slate-800 truncate">
                            {{ $item['label'] }}
                        </span>
                    </div>

                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[11px] font-bold tabular-nums shrink-0 leading-none">
                        {{ number_format($item['count'], 0, ',', '.') }}
                    </span>
                </div>
            @empty
                <div class="py-10 px-5 text-center space-y-2">
                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-sm">
                        <i class="fa-regular fa-bell"></i>
                    </div>
                    <p class="text-xs font-bold text-slate-900">Tidak ada notifikasi</p>
                    <p class="text-[11px] text-slate-500">Semua aman saat ini.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
