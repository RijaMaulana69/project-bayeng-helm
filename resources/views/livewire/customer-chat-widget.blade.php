@php
    $activeRoute = $routeName !== '' ? $routeName : (string) optional(request()->route())->getName();
    $isAdminRoute = str_starts_with($activeRoute, 'admin.') || request()->routeIs('admin.*');
@endphp

<div @unless($isAdminRoute) wire:poll.{{ $isOpen ? '4s' : '15s' }} @endunless
     x-data="{
         open: @js($isOpen),
         closeTimer: null,
         isSending: false,
         draftText: @js($chatInput),
         openWidget(helmId = null) {
             clearTimeout(this.closeTimer);
             this.open = true;
             $wire.openChat(helmId).then(() => {
                 this.scrollToBottom();
             });
         },
         handleExternalOpen(detail) {
             let helmId = null;
             if (typeof detail === 'number') {
                 helmId = detail;
             } else if (Array.isArray(detail) && detail[0]?.helm_id) {
                 helmId = Number(detail[0].helm_id);
             } else if (detail && typeof detail === 'object' && detail.helm_id) {
                 helmId = Number(detail.helm_id);
             }
             this.openWidget(Number.isFinite(helmId) && helmId > 0 ? helmId : null);
         },
         closeWidget() {
             clearTimeout(this.closeTimer);
             this.open = false;
             this.closeTimer = setTimeout(() => {
                 if (!this.open) {
                     $wire.closeChat();
                 }
             }, 220);
         },
         submitMessage() {
             if (this.isSending || this.draftText.trim() === '') return;
             this.isSending = true;
             $wire.sendMessage().finally(() => {
                 this.isSending = false;
             });
         },
         resizeInput(el) {
             if (!el) return;
             el.style.height = 'auto';
             el.style.height = Math.min(el.scrollHeight, 96) + 'px';
         },
         applyDraft(text) {
             this.draftText = text;
             $wire.chatInput = text;
             this.$nextTick(() => {
                 const el = this.$refs.chatTextarea;
                 if (el) {
                     el.value = text;
                     el.dispatchEvent(new Event('input', { bubbles: true }));
                     this.resizeInput(el);
                     el.focus();
                     el.setSelectionRange(el.value.length, el.value.length);
                 }
             });
         },
         handleSent() {
             this.draftText = '';
             this.isSending = false;
             this.$nextTick(() => {
                 const el = this.$refs.chatTextarea;
                 if (el) {
                     el.value = '';
                     el.style.height = 'auto';
                 }
                 this.scrollToBottom();
             });
         },
         scrollToBottom() {
             this.$nextTick(() => {
                 const box = document.getElementById('customer-chat-scroll');
                 if (box) box.scrollTop = box.scrollHeight;
             });
         }
     }"
     @open-store-chat.window="handleExternalOpen($event.detail)"
     @close-store-chat.window="closeWidget()"
     @keydown.escape.window="if (open) closeWidget()"
     @customer-chat-sent.window="handleSent()"
     @chat-scrolled-to-bottom.window="scrollToBottom()">

    @unless($isAdminRoute)
        @php
            $onProductDetail = in_array($activeRoute, ['katalog.detail', 'pelanggan.katalog.detail'], true);
            $showFloatingLauncher = in_array($activeRoute, [
                'home',
                'katalog',
                'pelanggan.katalog',
                'katalog.detail',
                'pelanggan.katalog.detail',
                'pelanggan.pesanan',
            ], true);

            $namaToko = $toko?->nama_toko ?: 'Bayeng Putra Helm';
            $alamatToko = trim((string) ($toko?->alamat ?? ''));
            $jamWib = (int) now('Asia/Jakarta')->format('G');
            $sedangBuka = $jamWib >= 8 && $jamWib < 21;
        @endphp

        {{-- Launcher Pojok Kanan Bawah (Hanya di Beranda, Katalog, Pesanan Saya & Desktop Detail Produk) --}}
        @if($showFloatingLauncher)
            <div x-show="!open"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-90 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-90 translate-y-2"
                 class="fixed bh-chat-launcher-dock right-3.5 sm:right-6 z-40 {{ $onProductDetail ? 'bh-launcher-desktop-only' : '' }}">
                <button type="button"
                        @click="openWidget()"
                        class="bh-chat-launcher-btn relative flex items-center gap-2.5 bg-white hover:bg-slate-50 text-slate-900 border border-slate-200/90 shadow-lg active:scale-95 transition-all cursor-pointer"
                        aria-label="Buka Chat Toko">
                    <span class="relative w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                        <span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white {{ $sedangBuka ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                    </span>

                    <span class="hidden sm:block text-left leading-tight pr-0.5">
                        <span class="block text-xs font-bold text-slate-900">Chat Toko</span>
                        <span class="block text-[10px] font-medium {{ $sedangBuka ? 'text-emerald-700' : 'text-slate-400' }}">
                            {{ $sedangBuka ? 'Online' : 'Offline' }}
                        </span>
                    </span>

                    @if($unreadCount > 0)
                        <span class="bh-chat-badge min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center leading-none tabular-nums">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </button>
            </div>
        @endif

        {{-- Jendela Chat Baru (Bottom Sheet Halus di HP, Kartu Elegan di Desktop) --}}
        <div x-show="open"
             x-cloak
             class="bh-chat-overlay"
             role="dialog"
             aria-modal="true"
             aria-label="Chat dengan {{ $namaToko }}">

            {{-- Backdrop Mobile --}}
            <div x-show="open"
                 x-transition.opacity.duration.150ms
                 @click="closeWidget()"
                 class="sm:hidden fixed inset-0 bh-backdrop"></div>

            <div x-show="open"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-6 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-6 sm:scale-95"
                 class="bh-chat-window bg-white flex flex-col overflow-hidden z-10">

                {{-- Drag Handle Mobile --}}
                <div class="sm:hidden pt-2 pb-1 flex justify-center bg-slate-900 shrink-0">
                    <span class="w-9 h-1 rounded-full bg-white/20"></span>
                </div>

                {{-- Header Dark Store Crisp --}}
                <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="relative shrink-0">
                            <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center">
                                <i class="fa-solid fa-helmet-safety text-xs"></i>
                            </div>
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full ring-2 ring-slate-900 {{ $sedangBuka ? 'bg-emerald-400' : 'bg-slate-400' }}"></span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-bold text-white truncate leading-tight">{{ $namaToko }}</p>
                            <p class="text-[11px] text-slate-300 truncate mt-0.5">
                                {{ $sedangBuka ? 'Online · 08.00–21.00 WIB' : 'Tutup · Buka 08.00 WIB' }}
                            </p>
                        </div>
                    </div>

                    <button type="button"
                            @click="closeWidget()"
                            class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors active:scale-90 cursor-pointer shrink-0"
                            aria-label="Tutup chat">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                {{-- Sticky Konteks Produk / Pesanan Aktif di Bawah Header --}}
                @if($helmContext)
                    @php
                        $stokTersedia = (int) $helmContext->stok > 0;
                        $tanyaProdukJs = \Illuminate\Support\Js::from("Apakah {$helmContext->nama_helm} masih tersedia?");
                    @endphp
                    <div class="px-3.5 py-2.5 bg-white border-b border-slate-200/80 flex items-center gap-2.5 shrink-0">
                        <img src="{{ $helmContext->gambar_url }}"
                             alt="{{ $helmContext->nama_helm }}"
                             class="w-10 h-10 object-cover rounded-lg bg-slate-50 border border-slate-200/70 shrink-0">

                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $helmContext->nama_helm }}</p>
                            <p class="text-[11px] text-slate-500 tabular-nums truncate">
                                <span class="font-bold text-blue-600">{{ format_rupiah($helmContext->harga_jual) }}</span>
                                <span class="mx-1">&middot;</span>
                                <span class="{{ $stokTersedia ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ $stokTersedia ? 'Stok ' . (int) $helmContext->stok : 'Habis' }}
                                </span>
                            </p>
                        </div>

                        <button type="button"
                                x-on:click="applyDraft({{ $tanyaProdukJs }})"
                                class="h-7 px-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[11px] font-semibold transition-colors cursor-pointer shrink-0">
                            Tanya
                        </button>

                        <button type="button"
                                wire:click="clearHelmContext"
                                class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center cursor-pointer shrink-0"
                                title="Lepas produk"
                                aria-label="Lepas produk">
                            <i class="fa-solid fa-xmark text-[11px]"></i>
                        </button>
                    </div>
                @elseif($activeOrder && $messages->isNotEmpty())
                    @php
                        $tanyaOrderMsg = "Halo, mau tanya status pesanan {$activeOrder->no_pesanan}.";
                    @endphp
                    <div class="px-3.5 py-2 bg-blue-50/80 border-b border-blue-200/70 flex items-center justify-between gap-2 shrink-0">
                        <span class="text-[11px] font-medium text-slate-700 truncate tabular-nums">
                            Pesanan aktif: <strong class="text-slate-900">{{ $activeOrder->no_pesanan }}</strong>
                        </span>
                        <button type="button"
                                x-on:click="applyDraft({{ \Illuminate\Support\Js::from($tanyaOrderMsg) }})"
                                class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 shrink-0 cursor-pointer">
                            Tanyakan &rarr;
                        </button>
                    </div>
                @endif

                {{-- Area Percakapan --}}
                <div id="customer-chat-scroll" class="flex-1 bh-min-h-0 px-3.5 py-4 overflow-y-auto overscroll-contain bg-[#f6f7f9] flex flex-col">
                    @if($messages->isEmpty())
                        <div class="mt-auto space-y-3">
                            <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-2xs space-y-1 max-w-[90%]">
                                <p class="text-[11px] font-bold text-blue-600">{{ $namaToko }}</p>
                                <p class="text-xs text-slate-700 leading-relaxed">
                                    Silakan tanyakan stok warna, ukuran, atau jadwal pengambilan helm di gerai.
                                </p>
                            </div>

                            @php
                                $alamatDraft = $alamatToko !== ''
                                    ? "Toko di {$alamatToko} hari ini buka sampai jam berapa?"
                                    : 'Lokasi toko dan jam bukanya hari ini sampai jam berapa?';

                                $quickTopics = $helmContext
                                    ? [
                                        [
                                            'label' => 'Stok warna & ukuran helm ini',
                                            'msg'   => "Apakah {$helmContext->nama_helm} masih tersedia dan ada ukuran apa saja?",
                                        ],
                                        [
                                            'label' => 'Coba ukuran langsung di toko',
                                            'msg'   => "Apakah {$helmContext->nama_helm} bisa dicoba langsung di toko?",
                                        ],
                                        [
                                            'label' => 'Lokasi & jam buka',
                                            'msg'   => $alamatDraft,
                                        ],
                                    ]
                                    : array_values(array_filter([
                                        [
                                            'label' => 'Tanya stok helm',
                                            'msg'   => 'Halo, mau tanya stok helm yang tersedia di toko.',
                                        ],
                                        $activeOrder ? [
                                            'label' => "Status pesanan {$activeOrder->no_pesanan}",
                                            'msg'   => "Halo, mau tanya status pesanan {$activeOrder->no_pesanan}.",
                                        ] : null,
                                        [
                                            'label' => 'Lokasi & jam buka',
                                            'msg'   => $alamatDraft,
                                        ],
                                    ]));
                            @endphp

                            <div class="flex flex-wrap gap-1.5">
                                @foreach($quickTopics as $topic)
                                    <button type="button"
                                            x-on:click="applyDraft({{ \Illuminate\Support\Js::from($topic['msg']) }})"
                                            class="px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-blue-400 hover:bg-blue-50 text-xs font-medium text-slate-700 hover:text-blue-600 shadow-2xs transition-colors cursor-pointer">
                                        {{ $topic['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="space-y-3">
                            @php
                                $lastDate = null;
                                $lastHelmId = null;
                            @endphp
                            @foreach($messages as $msg)
                                @php
                                    $msgDate = $msg->created_at->toDateString();
                                    $dateLabel = $msg->created_at->isToday()
                                        ? 'Hari ini'
                                        : ($msg->created_at->isYesterday() ? 'Kemarin' : $msg->created_at->translatedFormat('d M Y'));
                                @endphp

                                @if($msgDate !== $lastDate)
                                    @php $lastDate = $msgDate; @endphp
                                    <div class="flex justify-center py-1">
                                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200/80 text-[10px] font-medium text-slate-500">
                                            {{ $dateLabel }}
                                        </span>
                                    </div>
                                @endif

                                @if($msg->pengirim_tipe === 'pelanggan')
                                    <div class="flex flex-col items-end max-w-[85%] ml-auto" style="max-width: 85%;">
                                        @if($msg->helm && $msg->id_helm !== $lastHelmId)
                                            @php $lastHelmId = $msg->id_helm; @endphp
                                            <a href="{{ route('katalog.detail', $msg->helm->id_helm) }}"
                                               class="mb-1.5 p-2 rounded-xl bg-white border border-slate-200/90 hover:border-blue-400 shadow-2xs flex items-center gap-2 max-w-full transition-colors">
                                                <img src="{{ $msg->helm->gambar_url }}"
                                                     alt="{{ $msg->helm->nama_helm }}"
                                                     class="w-8 h-8 rounded-lg object-cover bg-slate-50 shrink-0">
                                                <div class="min-w-0">
                                                    <p class="text-[11px] font-semibold text-slate-900 truncate">{{ $msg->helm->nama_helm }}</p>
                                                    <p class="text-[10px] text-blue-600 font-semibold tabular-nums">{{ format_rupiah($msg->helm->harga_jual) }}</p>
                                                </div>
                                            </a>
                                        @endif
                                        <div class="rounded-2xl px-3.5 py-2 text-xs sm:text-[13px] leading-relaxed bg-blue-600 text-white shadow-2xs"
                                             style="border-bottom-right-radius: 0.25rem;">
                                            <p class="whitespace-pre-line">{{ $msg->pesan }}</p>
                                        </div>
                                        <div class="flex items-center gap-1 text-[10px] text-slate-400 mt-1 px-1 tabular-nums">
                                            <span>{{ $msg->created_at->format('H:i') }}</span>
                                            @if($msg->dibaca)
                                                <i class="fa-solid fa-check-double text-blue-600 text-[9px]" title="Dibaca"></i>
                                            @else
                                                <i class="fa-solid fa-check text-slate-400 text-[9px]" title="Terkirim"></i>
                                            @endif
                                        </div>
                                    </div>
                                @elseif($msg->pengirim_tipe === 'karyawan')
                                    <div class="flex items-end gap-2 max-w-[88%]" style="max-width: 88%;">
                                        <div class="w-6 h-6 rounded-full bg-slate-900 text-white text-[9px] font-bold flex items-center justify-center shrink-0 mb-4">
                                            BP
                                        </div>
                                        <div class="flex flex-col items-start min-w-0">
                                            <div class="rounded-2xl px-3.5 py-2 text-xs sm:text-[13px] leading-relaxed bg-white border border-slate-200/90 text-slate-800 shadow-2xs"
                                                 style="border-bottom-left-radius: 0.25rem;">
                                                <p class="whitespace-pre-line">{{ $msg->pesan }}</p>
                                            </div>
                                            <span class="text-[10px] text-slate-400 mt-1 px-1 tabular-nums">
                                                Kasir &middot; {{ $msg->created_at->format('H:i') }}
                                            </span>
                                        </div>
                                    </div>
                                @else
                                    <div class="py-1 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200/80 text-[11px] text-slate-500">
                                            {{ $msg->pesan }}
                                        </span>
                                    </div>
                                @endif
                            @endforeach

                            @if($isClosed)
                                <div class="pt-2 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200/80 text-[11px] text-slate-500">
                                        Percakapan selesai · Balas untuk membuka lagi
                                    </span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Kolom Ketik Bawah --}}
                <div class="bg-white border-t border-slate-200/80 px-3 pt-2.5 bh-sticky-bottom shrink-0">
                    @if($rateLimitError)
                        <div class="mb-2 px-3 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-[11px] font-medium text-rose-700">
                            {{ $rateLimitError }}
                        </div>
                    @endif
                    <form @submit.prevent="submitMessage()" class="bh-chat-input-wrap">
                        <textarea x-ref="chatTextarea"
                                  wire:model="chatInput"
                                  rows="1"
                                  maxlength="1000"
                                  placeholder="Tulis pesan..."
                                  style="resize: none; max-height: 96px;"
                                  @input="draftText = $event.target.value; resizeInput($event.target)"
                                  @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); submitMessage(); }"
                                  class="flex-1 bg-transparent px-2 py-1.5 text-sm sm:text-xs text-slate-900 outline-none placeholder:text-slate-400 leading-snug"></textarea>

                        <button type="submit"
                                :disabled="isSending || draftText.trim() === ''"
                                class="w-8 h-8 rounded-full bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 text-white flex items-center justify-center shrink-0 transition-colors cursor-pointer disabled:cursor-not-allowed"
                                aria-label="Kirim pesan">
                            <i class="fa-solid text-[11px]" :class="isSending ? 'fa-circle-notch fa-spin' : 'fa-paper-plane'"></i>
                        </button>
                    </form>
                </div>

            </div>
        </div>
    @endunless
</div>
