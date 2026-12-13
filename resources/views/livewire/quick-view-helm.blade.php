<div x-data="{
         open: @js($isOpen),
         closeTimer: null,
         toastOpen: false,
         toastMessage: '',
         toastType: 'success',
         toastTimer: null,
         handleOpen(detail) {
             let helmId = null;
             if (typeof detail === 'number') {
                 helmId = detail;
             } else if (Array.isArray(detail) && detail[0]?.helm_id) {
                 helmId = Number(detail[0].helm_id);
             } else if (detail && typeof detail === 'object' && detail.helm_id) {
                 helmId = Number(detail.helm_id);
             }
             if (!Number.isFinite(helmId) || helmId <= 0) return;

             clearTimeout(this.closeTimer);
             this.open = true;
             $wire.openHelm(helmId);
         },
         closeModal() {
             clearTimeout(this.closeTimer);
             this.open = false;
             this.closeTimer = setTimeout(() => {
                 if (!this.open) {
                     $wire.closeHelm();
                 }
             }, 200);
         },
         showToast(msg, type = 'success') {
             if (!msg) return;
             this.toastMessage = msg;
             this.toastType = type;
             this.toastOpen = true;
             clearTimeout(this.toastTimer);
             this.toastTimer = setTimeout(() => { this.toastOpen = false; }, 2400);
         }
     }"
     @open-quick-view.window="handleOpen($event.detail)"
     @keydown.escape.window="if (open) closeModal()"
     @cart-added-success.window="if (open) { closeModal(); showToast($event.detail?.message || $event.detail?.[0]?.message || 'Ditambahkan ke keranjang', 'success'); }"
     @open-store-chat.window="if (open) closeModal()">

    {{-- Toast Global Setelah Modal Quick View Menutup --}}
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
            <i class="fa-solid fa-check text-emerald-400 text-xs shrink-0"></i>
            <span class="text-xs font-medium whitespace-nowrap" x-text="toastMessage"></span>
        </div>
    </div>

    {{-- Modal / Bottom Sheet Quick View --}}
    <div x-show="open"
         x-cloak
         style="z-index: 70;"
         class="fixed inset-0 flex items-end sm:items-center justify-center p-0 sm:p-4"
         role="dialog"
         aria-modal="true"
         aria-label="Pilih Varian Helm">

        {{-- Backdrop --}}
        <div x-show="open"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="closeModal()"
             class="fixed inset-0 bh-backdrop"></div>

        {{-- Panel --}}
        <div x-show="open"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-6 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-6 sm:scale-95"
             class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl z-10 overflow-hidden flex flex-col bh-sheet-panel">

            @if($helm)
                {{-- Header Produk --}}
                <div class="p-4 border-b border-slate-100 flex items-start gap-3.5 bg-white shrink-0">
                    <a href="{{ route('katalog.detail', $helm->id_helm) }}"
                       class="w-20 h-20 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 block">
                        <img src="{{ $helm->gambar_url }}" alt="{{ $helm->nama_helm }}" class="w-full h-full object-cover">
                    </a>

                    <div class="flex-1 min-w-0 pr-2 space-y-1">
                        <div class="flex items-center gap-1.5 text-[11px] text-slate-400">
                            @if($helm->merk)
                                <span class="font-semibold text-blue-600">{{ $helm->merk->nama_merk }}</span>
                            @endif
                            @if($helm->merk && $helm->kategori)
                                <span>&middot;</span>
                            @endif
                            @if($helm->kategori)
                                <span class="truncate">{{ $helm->kategori->nama_kategori }}</span>
                            @endif
                        </div>

                        <h3 class="text-sm font-bold text-slate-900 line-clamp-2 leading-snug">
                            {{ $helm->nama_helm }}
                        </h3>

                        <div class="flex items-center justify-between gap-2 pt-0.5">
                            <p class="text-base font-extrabold text-slate-900 tabular-nums">
                                {{ format_rupiah($helm->harga_jual) }}
                            </p>
                            <a href="{{ route('katalog.detail', $helm->id_helm) }}"
                               class="text-[11px] font-semibold text-blue-600 hover:underline shrink-0">
                                Detail &rarr;
                            </a>
                        </div>
                    </div>

                    <button type="button"
                            @click="closeModal()"
                            class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                            aria-label="Tutup">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                {{-- Body Varian + Tombol Beli/Keranjang --}}
                <div class="p-4 bh-sticky-bottom overflow-y-auto overscroll-contain">
                    <livewire:add-to-cart-button :helm="$helm" :in-modal="true" :key="'qv-cart-'.$helm->id_helm.'-'.$openVersion" />
                </div>
            @else
                <div class="p-10 text-center space-y-2.5">
                    <i class="fa-solid fa-circle-notch fa-spin text-blue-600 text-lg"></i>
                    <p class="text-xs font-medium text-slate-500">Memuat pilihan helm...</p>
                </div>
            @endif

        </div>
    </div>
</div>
