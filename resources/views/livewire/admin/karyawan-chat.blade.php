<div wire:poll.4s
     x-data="{
         isMobile: window.innerWidth < 768,
         mobileView: '{{ $selectedPercakapanId ? 'chat' : 'list' }}',
         contextOpen: false,
         templateOpen: false,
         draftText: @js($replyMessage),
         init() {
             this.isMobile = window.innerWidth < 768;
             const urlParams = new URLSearchParams(window.location.search);
             if (urlParams.has('id')) {
                 this.mobileView = 'chat';
             }
             window.addEventListener('resize', () => {
                 this.isMobile = window.innerWidth < 768;
                 if (window.innerWidth >= 1280) {
                     this.contextOpen = false;
                 }
             });
             this.scrollToBottom();
         },
         openChat(id) {
             $wire.selectPercakapan(id);
             this.mobileView = 'chat';
             this.templateOpen = false;
             this.contextOpen = false;
             this.draftText = '';
             $wire.replyMessage = '';
             this.$nextTick(() => {
                 if (this.$refs.replyInput) {
                     this.$refs.replyInput.value = '';
                     this.$refs.replyInput.style.height = 'auto';
                 }
             });
             this.scrollToBottom();
         },
         goBack() {
             this.mobileView = 'list';
             this.templateOpen = false;
             this.contextOpen = false;
             this.draftText = '';
             $wire.backToList();
         },
         resizeInput(el) {
             if (!el) return;
             el.style.height = 'auto';
             el.style.height = Math.min(el.scrollHeight, 108) + 'px';
         },
         applyDraft(text) {
             this.draftText = text;
             $wire.replyMessage = text;
             this.templateOpen = false;
             this.contextOpen = false;
             this.$nextTick(() => {
                 const el = this.$refs.replyInput;
                 if (el) {
                     el.value = text;
                     el.dispatchEvent(new Event('input', { bubbles: true }));
                     this.resizeInput(el);
                     el.focus();
                     el.setSelectionRange(el.value.length, el.value.length);
                 }
             });
         },
         handleReplySent() {
             this.draftText = '';
             this.$nextTick(() => {
                 const el = this.$refs.replyInput;
                 if (el) {
                     el.value = '';
                     el.style.height = 'auto';
                 }
             });
         },
         scrollToBottom() {
             this.$nextTick(() => {
                 const el = document.getElementById('admin-chat-scroll');
                 if (el) el.scrollTop = el.scrollHeight;
             });
         }
     }"
     @chat-scrolled-to-bottom.window="scrollToBottom()"
     @chat-reply-sent.window="handleReplySent()"
     @chat-deleted.window="mobileView = 'list'; templateOpen = false; contextOpen = false; draftText = ''">

    {{-- Workspace 3 Kolom Gaya Marketplace Seller (Inbox | Ruang Chat | Konteks Pembeli & Order) --}}
    <div style="min-height: 340px;" class="relative flex gap-3 h-[calc(100dvh-9.5rem)] md:h-[calc(100vh-6.5rem)]">

        {{-- ========================================================= --}}
        {{-- KOLOM 1 (KIRI): KOTAK MASUK PEMBELI                       --}}
        {{-- ========================================================= --}}
        <aside class="w-full md:w-72 xl:w-80 bg-white rounded-2xl border border-slate-200/90 shadow-2xs flex flex-col shrink-0 overflow-hidden"
               x-show="!isMobile || mobileView === 'list'"
               x-cloak>

            {{-- Header & Pencarian --}}
            <div class="p-3.5 border-b border-slate-100 space-y-2.5 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">Chat Masuk</h2>
                    @if($needReplyCount > 0)
                        <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 text-[11px] font-semibold tabular-nums">
                            {{ $needReplyCount }} belum dibalas
                        </span>
                    @endif
                </div>

                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari nama atau pesan..."
                           class="w-full h-9 pl-9 pr-8 bg-slate-50 border border-slate-200/90 rounded-xl text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 outline-none transition-all">
                    @if($search)
                        <button type="button"
                                wire:click="$set('search', '')"
                                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 text-xs cursor-pointer"
                                title="Hapus pencarian">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    @endif
                </div>

                {{-- Filter Status --}}
                @php
                    $chatTabs = [
                        ['key' => 'all',        'label' => 'Semua',         'count' => $allCount,       'active' => $filterStatus === 'all'],
                        ['key' => 'need_reply', 'label' => 'Belum Dibalas', 'count' => $needReplyCount, 'active' => in_array($filterStatus, ['need_reply', 'unread', 'active'], true)],
                        ['key' => 'closed',     'label' => 'Selesai',       'count' => $closedCount,    'active' => $filterStatus === 'closed'],
                    ];
                @endphp
                <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl text-[11px]">
                    @foreach($chatTabs as $tab)
                        <button type="button"
                                wire:click="$set('filterStatus', '{{ $tab['key'] }}')"
                                class="flex-1 py-1.5 px-2 rounded-lg transition-all cursor-pointer whitespace-nowrap text-center tabular-nums {{ $tab['active'] ? 'bg-white text-slate-900 font-semibold shadow-2xs' : 'text-slate-500 hover:text-slate-800 font-medium' }}">
                            {{ $tab['label'] }}
                            <span class="text-[10px] {{ $tab['active'] ? 'text-blue-600' : 'text-slate-400' }}">({{ $tab['count'] }})</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Daftar Percakapan --}}
            <div class="flex-1 overflow-y-auto divide-y divide-slate-100/80">
                @forelse($conversations as $conv)
                    @php
                        $isSelected = $selectedPercakapanId === $conv->id_percakapan;
                        $hasUnread = $conv->unread_karyawan > 0;
                        $lastFromKasir = $conv->latestPesan && $conv->latestPesan->pengirim_tipe === 'karyawan';
                        $needsReply = $conv->status === 'aktif' && ($hasUnread || ($conv->latestPesan && $conv->latestPesan->pengirim_tipe === 'pelanggan'));
                        $hasActiveOrder = $conv->id_pelanggan && in_array($conv->id_pelanggan, $activeOrderPelangganIds, true);
                    @endphp
                    <div wire:key="conv-item-{{ $conv->id_percakapan }}"
                         data-conv-id="{{ $conv->id_percakapan }}"
                         @click="openChat({{ $conv->id_percakapan }})"
                         class="relative px-3.5 py-3 flex items-start gap-3 cursor-pointer transition-colors {{ $isSelected ? 'bg-blue-50/70' : 'hover:bg-slate-50/90' }}">

                        @if($isSelected)
                            <span aria-hidden="true" class="absolute inset-y-2 left-0 w-1 rounded-r-full bg-blue-600"></span>
                        @endif

                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-xs shrink-0 {{ $isSelected ? 'bg-blue-600 text-white' : ($hasUnread ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700') }}">
                            {{ strtoupper(substr($conv->nama_pengirim, 0, 1)) }}
                        </div>

                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs truncate {{ $hasUnread ? 'font-bold text-slate-900' : 'font-semibold text-slate-800' }}">
                                    {{ $conv->nama_pengirim }}
                                </p>
                                <span class="text-[10px] text-slate-400 shrink-0 tabular-nums">
                                    @if($conv->pesan_terakhir_at)
                                        {{ $conv->pesan_terakhir_at->isToday() ? $conv->pesan_terakhir_at->format('H:i') : $conv->pesan_terakhir_at->format('d/m') }}
                                    @endif
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs truncate leading-snug {{ $hasUnread ? 'font-medium text-slate-800' : 'text-slate-500' }}">
                                    @if($lastFromKasir && $conv->pesan_terakhir)
                                        <span class="text-slate-400">Anda:</span>
                                    @endif
                                    {{ $conv->pesan_terakhir ?: 'Belum ada pesan' }}
                                </p>

                                @if($hasUnread)
                                    <span class="min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center shrink-0 tabular-nums">
                                        {{ $conv->unread_karyawan }}
                                    </span>
                                @elseif($needsReply)
                                    <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0" title="Menunggu balasan"></span>
                                @endif
                            </div>

                            {{-- Penanda Konteks Singkat (Order Aktif / Produk / Tamu) --}}
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if($hasActiveOrder)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-medium leading-none">
                                        Order aktif
                                    </span>
                                @elseif($conv->helmTerkait)
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium leading-none truncate max-w-[150px]">
                                        {{ $conv->helmTerkait->nama_helm }}
                                    </span>
                                @elseif(!$conv->id_pelanggan)
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-medium leading-none">
                                        Tamu
                                    </span>
                                @endif

                                @if($conv->status === 'selesai')
                                    <span class="text-[10px] text-slate-400 leading-none">Selesai</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-14 px-4 text-center space-y-1">
                        <i class="fa-regular fa-comment-dots text-2xl text-slate-300 block"></i>
                        <p class="text-xs font-semibold text-slate-700">
                            @if($search)
                                Tidak ditemukan
                            @elseif(in_array($filterStatus, ['need_reply', 'unread', 'active'], true))
                                Semua chat sudah dibalas
                            @elseif($filterStatus === 'closed')
                                Belum ada chat selesai
                            @else
                                Belum ada chat masuk
                            @endif
                        </p>
                        @if($search)
                            <p class="text-[11px] text-slate-400">Tidak ada hasil untuk "{{ $search }}".</p>
                        @endif
                    </div>
                @endforelse
            </div>
        </aside>

        {{-- ========================================================= --}}
        {{-- KOLOM 2 (TENGAH): RUANG PERCAKAPAN                        --}}
        {{-- ========================================================= --}}
        <section class="flex-1 min-w-0 bg-white rounded-2xl border border-slate-200/90 shadow-2xs flex flex-col overflow-hidden"
                 x-show="!isMobile || mobileView === 'chat'"
                 x-cloak>

            @if($selectedPercakapan)
                @php
                    $rawPhone = $selectedPercakapan->telepon_pengirim ?: ($selectedPercakapan->pelanggan?->telepon ?? '');
                    $phoneDigits = preg_replace('/[^0-9]/', '', $rawPhone);
                    $waNumber = str_starts_with($phoneDigits, '0') ? '62' . substr($phoneDigits, 1) : $phoneDigits;

                    $emailPembeli = $selectedPercakapan->email_pengirim ?: ($selectedPercakapan->pelanggan?->email ?? null);

                    $orderBadgeInfo = null;
                    $orderDraftAction = null;
                    if ($relatedPesanan) {
                        $orderBadgeInfo = match (true) {
                            in_array($relatedPesanan->status, ['ready', 'unpaid_pickup'], true) => ['label' => 'Siap Diambil', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80'],
                            $relatedPesanan->status === 'pending'                               => ['label' => 'Cek Bayar',    'class' => 'bg-amber-50 text-amber-700 border-amber-200/80'],
                            in_array($relatedPesanan->status, ['paid', 'processing'], true)     => ['label' => 'Disiapkan',    'class' => 'bg-sky-50 text-sky-700 border-sky-200/80'],
                            $relatedPesanan->status === 'completed'                             => ['label' => 'Selesai',      'class' => 'bg-slate-100 text-slate-600 border-slate-200/80'],
                            $relatedPesanan->status === 'cancelled'                             => ['label' => 'Dibatalkan',   'class' => 'bg-rose-50 text-rose-600 border-rose-200/80'],
                            default                                                             => ['label' => ucfirst($relatedPesanan->status), 'class' => 'bg-slate-100 text-slate-600 border-slate-200/80'],
                        };

                        $kodeNilai = $relatedPesanan->kode_pickup ?: $relatedPesanan->no_pesanan;

                        $orderDraftAction = match (true) {
                            in_array($relatedPesanan->status, ['ready', 'unpaid_pickup'], true) => [
                                'label' => 'Isi Pesan Pickup',
                                'short' => 'Pesanan Siap Diambil',
                                'msg'   => $relatedPesanan->metode_bayar === 'tunai'
                                    ? "Pesanan {$relatedPesanan->no_pesanan} siap diambil. Tunjukkan kode {$kodeNilai} dan bayar " . format_rupiah($relatedPesanan->grand_total) . ' di kasir.'
                                    : "Pesanan {$relatedPesanan->no_pesanan} siap diambil. Tunjukkan kode {$kodeNilai} ke kasir ya kak.",
                            ],
                            $relatedPesanan->status === 'pending' => [
                                'label' => 'Isi Pengingat Bayar',
                                'short' => 'Ingatkan Pembayaran',
                                'msg'   => "Pesanan {$relatedPesanan->no_pesanan} menunggu pembayaran " . format_rupiah($relatedPesanan->grand_total) . '. Silakan upload bukti transfer di menu Pesanan Saya.',
                            ],
                            in_array($relatedPesanan->status, ['paid', 'processing'], true) => [
                                'label' => 'Isi Info Disiapkan',
                                'short' => 'Pesanan Disiapkan',
                                'msg'   => "Pesanan {$relatedPesanan->no_pesanan} sedang disiapkan, nanti dikabari jika sudah siap diambil.",
                            ],
                            default => null,
                        };
                    }

                    $helmContext = $selectedPercakapan->helmTerkait;
                    $helmSummaryDraft = null;
                    if ($helmContext) {
                        $stokTotalHelm = (int) $helmContext->stok;
                        $readyVariansText = $helmContext->varians
                            ->filter(fn ($v) => (int) $v->stok > 0)
                            ->map(fn ($v) => trim(($v->warna && $v->warna !== '-' ? $v->warna . ' ' : '') . ($v->ukuran ?: 'Standar')) . ' (' . (int) $v->stok . ' pcs)')
                            ->values()
                            ->implode(', ');

                        $helmSummaryDraft = $stokTotalHelm > 0
                            ? "{$helmContext->nama_helm} ready" . ($readyVariansText ? ": {$readyVariansText}" : " ({$stokTotalHelm} pcs)") . '. Mau yang mana kak?'
                            : "Stok {$helmContext->nama_helm} sedang kosong saat ini.";
                    }
                @endphp

                {{-- Header Ruang Chat --}}
                <div class="h-14 px-3.5 sm:px-4 bg-white border-b border-slate-100 flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <button type="button"
                                @click="goBack()"
                                class="md:hidden w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-700 cursor-pointer shrink-0"
                                aria-label="Kembali ke daftar chat">
                            <i class="fa-solid fa-arrow-left text-xs"></i>
                        </button>

                        <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($selectedPercakapan->nama_pengirim, 0, 1)) }}
                        </div>

                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate leading-tight">
                                    {{ $selectedPercakapan->nama_pengirim }}
                                </h3>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium shrink-0 hidden sm:inline">
                                    {{ $selectedPercakapan->id_pelanggan ? 'Member' : 'Tamu' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 mt-0.5 truncate">
                                <span class="{{ $selectedPercakapan->status === 'aktif' ? 'text-emerald-700 font-medium' : 'text-slate-400' }}">
                                    {{ $selectedPercakapan->status === 'aktif' ? 'Aktif' : 'Selesai' }}
                                </span>
                                @if($rawPhone)
                                    <span class="text-slate-300">&middot;</span>
                                    <a href="https://wa.me/{{ $waNumber }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="text-emerald-700 hover:underline inline-flex items-center gap-1 font-medium truncate">
                                        <i class="fa-brands fa-whatsapp text-[11px]"></i>
                                        <span>{{ $rawPhone }}</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        {{-- Toggle Panel Konteks di Layar < xl (Tablet, Laptop Kecil, HP) --}}
                        <button type="button"
                                @click="contextOpen = !contextOpen"
                                class="xl:hidden relative h-8 px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors"
                                title="Lihat Info Pembeli, Pesanan &amp; Stok">
                            <i class="fa-regular fa-address-card text-blue-600 text-xs"></i>
                            <span>Info</span>
                            @if($relatedPesanan || $helmContext)
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                            @endif
                        </button>

                        <button type="button"
                                wire:click="toggleStatus({{ $selectedPercakapan->id_percakapan }})"
                                class="h-8 px-2.5 sm:px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap">
                            {{ $selectedPercakapan->status === 'aktif' ? 'Tandai Selesai' : 'Buka Lagi' }}
                        </button>

                        <button type="button"
                                wire:click="deletePercakapan({{ $selectedPercakapan->id_percakapan }})"
                                wire:confirm="Hapus chat ini?"
                                class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors cursor-pointer"
                                title="Hapus chat">
                            <i class="fa-regular fa-trash-can text-xs"></i>
                        </button>
                    </div>
                </div>

                {{-- Strip Ringkasan Sticky di Bawah Header (Khusus Layar < xl agar Info Tetap Terbaca Saat Scroll) --}}
                @if($relatedPesanan || $helmContext)
                    <div class="xl:hidden px-3.5 py-2 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between gap-2 shrink-0">
                        <button type="button"
                                @click="contextOpen = true"
                                class="min-w-0 flex-1 flex items-center gap-2 text-left cursor-pointer">
                            @if($relatedPesanan)
                                <span class="font-mono font-bold text-[11px] text-slate-900 shrink-0">
                                    {{ $relatedPesanan->kode_pickup ?: $relatedPesanan->no_pesanan }}
                                </span>
                                <span class="text-slate-300 text-xs">&middot;</span>
                                <span class="text-[11px] font-semibold {{ in_array($relatedPesanan->status, ['ready', 'unpaid_pickup'], true) ? 'text-emerald-700' : 'text-slate-600' }} shrink-0">
                                    {{ $orderBadgeInfo['label'] }}
                                </span>
                                <span class="text-[11px] text-slate-500 truncate tabular-nums">
                                    {{ format_rupiah($relatedPesanan->grand_total) }}
                                </span>
                            @elseif($helmContext)
                                <span class="text-xs font-semibold text-slate-800 truncate">
                                    {{ $helmContext->nama_helm }}
                                </span>
                                <span class="text-[11px] font-medium shrink-0 tabular-nums {{ (int) $helmContext->stok > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    Stok {{ (int) $helmContext->stok }} pcs
                                </span>
                            @endif
                        </button>

                        <button type="button"
                                @click="contextOpen = true"
                                class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 shrink-0 cursor-pointer">
                            Lihat Info
                        </button>
                    </div>
                @endif

                {{-- Area Pesan --}}
                <div id="admin-chat-scroll" style="min-height: 0;" class="flex-1 p-4 overflow-y-auto overscroll-contain space-y-3 bg-slate-50/70">
                    @php
                        $lastDate = null;
                        $lastHelmId = null;
                    @endphp
                    @forelse($selectedPercakapan->pesans as $msg)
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
                            <div class="flex flex-col items-start max-w-[85%] sm:max-w-[75%]">
                                @if($msg->helm && $msg->id_helm !== $lastHelmId)
                                    @php $lastHelmId = $msg->id_helm; @endphp
                                    <a href="{{ route('admin.stok.index', ['search' => $msg->helm->nama_helm]) }}"
                                       class="mb-1.5 p-2 rounded-xl bg-white border border-slate-200/90 hover:border-slate-300 shadow-2xs flex items-center gap-2.5 max-w-full transition-colors">
                                        <img src="{{ $msg->helm->gambar_url }}"
                                             alt="{{ $msg->helm->nama_helm }}"
                                             class="w-8 h-8 rounded-lg object-cover bg-slate-50 shrink-0">
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-semibold text-slate-900 truncate">{{ $msg->helm->nama_helm }}</p>
                                            <p class="text-[10px] text-slate-500 tabular-nums">{{ format_rupiah($msg->helm->harga_jual) }}</p>
                                        </div>
                                    </a>
                                @endif

                                <div class="rounded-2xl rounded-bl-sm px-3.5 py-2 text-[13px] leading-relaxed bg-white border border-slate-200/80 text-slate-800 shadow-2xs">
                                    <p class="whitespace-pre-line">{{ $msg->pesan }}</p>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1 px-1 tabular-nums">
                                    {{ $msg->created_at->format('H:i') }}
                                </span>
                            </div>
                        @elseif($msg->pengirim_tipe === 'karyawan')
                            <div class="flex flex-col items-end max-w-[85%] sm:max-w-[75%] ml-auto">
                                <div class="rounded-2xl rounded-br-sm px-3.5 py-2 text-[13px] leading-relaxed bg-blue-600 text-white shadow-2xs">
                                    <p class="whitespace-pre-line">{{ $msg->pesan }}</p>
                                </div>
                                <div class="flex items-center gap-1.5 text-[10px] text-slate-400 mt-1 px-1 tabular-nums">
                                    <span>{{ $msg->user?->nama_lengkap ? $msg->user->nama_lengkap . ' · ' : '' }}{{ $msg->created_at->format('H:i') }}</span>
                                    @if($msg->dibaca)
                                        <i class="fa-solid fa-check-double text-blue-600 text-[9px]" title="Dibaca pembeli"></i>
                                    @else
                                        <i class="fa-solid fa-check text-slate-400 text-[9px]" title="Terkirim"></i>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="py-1 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200/80 text-[11px] text-slate-500">
                                    {{ $msg->pesan }}
                                </span>
                            </div>
                        @endif
                    @empty
                        <div class="py-14 text-center text-xs text-slate-400">
                            Belum ada pesan.
                        </div>
                    @endforelse
                </div>

                {{-- Kolom Ketik + Popover Balasan Cepat --}}
                <div class="relative px-3.5 py-2.5 bg-white border-t border-slate-100 shrink-0" @click.outside="templateOpen = false">
                    <div x-show="templateOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         x-cloak
                         class="absolute bottom-full left-3.5 right-3.5 sm:right-auto sm:w-80 mb-2 bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden z-20">
                        <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                            <span class="text-[11px] font-semibold text-slate-700">Balasan Cepat</span>
                            <button type="button" @click="templateOpen = false" class="text-slate-400 hover:text-slate-600 text-xs cursor-pointer">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <div class="p-1.5 space-y-0.5 max-h-64 overflow-y-auto text-left">
                            @if($orderDraftAction)
                                <button type="button"
                                        x-on:click="applyDraft({{ \Illuminate\Support\Js::from($orderDraftAction['msg']) }})"
                                        class="w-full px-3 py-2 rounded-lg hover:bg-blue-50/70 text-left transition-colors cursor-pointer">
                                    <p class="text-xs font-semibold text-blue-700">{{ $orderDraftAction['short'] }}</p>
                                    <p class="text-[11px] text-slate-500 leading-snug mt-0.5">{{ $orderDraftAction['msg'] }}</p>
                                </button>
                            @endif

                            @if($helmSummaryDraft)
                                <button type="button"
                                        x-on:click="applyDraft({{ \Illuminate\Support\Js::from($helmSummaryDraft) }})"
                                        class="w-full px-3 py-2 rounded-lg hover:bg-blue-50/70 text-left transition-colors cursor-pointer">
                                    <p class="text-xs font-semibold text-slate-800">Info Stok Produk</p>
                                    <p class="text-[11px] text-slate-500 leading-snug mt-0.5">{{ $helmSummaryDraft }}</p>
                                </button>
                            @endif

                            @php
                                $alamatToko = trim((string) ($toko?->alamat ?? ''));
                                $alamatMsg = $alamatToko !== ''
                                    ? "Toko buka tiap hari jam 08.00–21.00 WIB. Alamat: {$alamatToko}."
                                    : 'Toko buka tiap hari jam 08.00–21.00 WIB ya kak.';

                                $standardTemplates = [
                                    [
                                        'title' => 'Tanya Ukuran',
                                        'msg'   => 'Mau ukuran apa kak? Saya cekkan dulu stoknya.',
                                    ],
                                    [
                                        'title' => 'Coba di Toko',
                                        'msg'   => 'Bisa langsung datang ke toko untuk coba ukurannya ya.',
                                    ],
                                    [
                                        'title' => 'Alamat & Jam Buka',
                                        'msg'   => $alamatMsg,
                                    ],
                                ];
                            @endphp

                            @foreach($standardTemplates as $tpl)
                                <button type="button"
                                        x-on:click="applyDraft({{ \Illuminate\Support\Js::from($tpl['msg']) }})"
                                        class="w-full px-3 py-2 rounded-lg hover:bg-slate-100 text-left transition-colors cursor-pointer">
                                    <p class="text-xs font-semibold text-slate-800">{{ $tpl['title'] }}</p>
                                    <p class="text-[11px] text-slate-500 leading-snug mt-0.5">{{ $tpl['msg'] }}</p>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <form wire:submit.prevent="sendReply"
                          class="flex items-end gap-2 bg-slate-50 border border-slate-200 focus-within:bg-white focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/15 rounded-xl p-1.5 transition-all">
                        <button type="button"
                                @click="templateOpen = !templateOpen"
                                class="h-8 px-2.5 rounded-lg flex items-center gap-1.5 shrink-0 text-[11px] font-semibold transition-colors cursor-pointer"
                                :class="templateOpen ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200/80 text-slate-600 hover:text-slate-900'"
                                title="Balasan Cepat">
                            <i class="fa-solid fa-bolt text-[11px] text-amber-500" :class="templateOpen ? '!text-amber-300' : ''"></i>
                            <span class="hidden sm:inline">Balas Cepat</span>
                        </button>

                        <textarea x-ref="replyInput"
                                  wire:model="replyMessage"
                                  rows="1"
                                  maxlength="1000"
                                  placeholder="Tulis balasan..."
                                  style="resize: none; max-height: 108px;"
                                  @input="draftText = $event.target.value; resizeInput($event.target)"
                                  @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); if (draftText.trim() !== '') $wire.sendReply(); }"
                                  class="flex-1 bg-transparent px-1.5 py-1.5 text-sm sm:text-xs text-slate-900 outline-none placeholder:text-slate-400 leading-snug"></textarea>

                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="sendReply"
                                :disabled="draftText.trim() === ''"
                                class="h-8 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 text-white text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-colors cursor-pointer disabled:cursor-not-allowed"
                                aria-label="Kirim balasan">
                            <i class="fa-solid fa-paper-plane text-[11px]"></i>
                            <span class="hidden sm:inline">Kirim</span>
                        </button>
                    </form>
                </div>

            @else
                {{-- Empty State Tengah --}}
                <div class="flex-1 flex flex-col items-center justify-center p-8 text-center">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
                        <i class="fa-regular fa-comments text-xl"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Belum ada chat dipilih</h3>
                    <p class="text-xs text-slate-500 max-w-xs mt-1">
                        Pilih chat di kiri untuk mulai membalas.
                    </p>
                </div>
            @endif
        </section>

        {{-- ========================================================= --}}
        {{-- KOLOM 3 (KANAN): PANEL KONTEKS PEMBELI, ORDER & PRODUK    --}}
        {{-- Selalu tampil di xl: (>=1280px), drawer geser di < xl      --}}
        {{-- ========================================================= --}}
        @if($selectedPercakapan)
            {{-- Backdrop Overlay untuk Layar < xl --}}
            <div x-show="contextOpen"
                 x-transition.opacity
                 x-cloak
                 @click="contextOpen = false"
                 class="xl:hidden fixed inset-0 z-[65] bg-slate-900/35 backdrop-blur-[1px]"></div>

            <aside class="fixed inset-y-0 right-0 z-[70] w-80 max-w-[90vw] bg-white border-l border-slate-200 shadow-2xl xl:static xl:z-auto xl:w-80 xl:max-w-none xl:rounded-2xl xl:border xl:border-slate-200/90 xl:shadow-2xs flex flex-col shrink-0 overflow-hidden transition-transform duration-200"
                   :class="contextOpen ? 'translate-x-0 pointer-events-auto' : 'translate-x-full pointer-events-none xl:translate-x-0 xl:pointer-events-auto'"
                   x-show="!isMobile || mobileView === 'chat' || contextOpen"
                   x-cloak>

                {{-- Header Panel Konteks --}}
                <div class="h-14 px-4 border-b border-slate-100 flex items-center justify-between gap-2 shrink-0">
                    <h3 class="text-xs font-bold text-slate-900">Detail Pembeli</h3>
                    <button type="button"
                            @click="contextOpen = false"
                            class="xl:hidden w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center cursor-pointer"
                            aria-label="Tutup panel info">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto divide-y divide-slate-100">

                    {{-- 1. Profil Pembeli --}}
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $selectedPercakapan->nama_pengirim }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $selectedPercakapan->id_pelanggan ? 'Member' : 'Tamu' }}
                                </p>
                            </div>
                            @if($selectedPercakapan->id_pelanggan)
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[10px] font-semibold shrink-0 tabular-nums">
                                    {{ $customerOrdersCount }} pesanan
                                </span>
                            @endif
                        </div>

                        @if($rawPhone || $emailPembeli || $selectedPercakapan->id_pelanggan)
                            <div class="space-y-1.5 text-[11px] text-slate-600 pt-0.5">
                                @if($rawPhone)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400">WhatsApp</span>
                                        <a href="https://wa.me/{{ $waNumber }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="font-medium text-emerald-700 hover:underline inline-flex items-center gap-1 tabular-nums">
                                            <i class="fa-brands fa-whatsapp"></i>
                                            <span>{{ $rawPhone }}</span>
                                        </a>
                                    </div>
                                @endif

                                @if($emailPembeli)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400">Email</span>
                                        <span class="text-slate-700 truncate max-w-[180px]">{{ $emailPembeli }}</span>
                                    </div>
                                @endif

                                @if($selectedPercakapan->id_pelanggan)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400">Selesai</span>
                                        <span class="font-medium text-slate-700 tabular-nums">{{ $customerCompletedCount }} pesanan</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- 2. Pesanan Terkait & Riwayat Singkat --}}
                    <div class="p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pesanan</p>
                            @if($relatedPesanan)
                                <span class="px-2 py-0.5 rounded-md border text-[10px] font-semibold {{ $orderBadgeInfo['class'] }}">
                                    {{ $orderBadgeInfo['label'] }}
                                </span>
                            @endif
                        </div>

                        @if($relatedPesanan)
                            <div class="rounded-xl border border-slate-200/90 bg-slate-50/70 p-3 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 truncate tabular-nums">{{ $relatedPesanan->no_pesanan }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            {{ $relatedPesanan->created_at?->translatedFormat('d M Y, H:i') }}
                                        </p>
                                    </div>
                                    <a href="{{ route('admin.pesanan.show', $relatedPesanan->id_pesanan) }}"
                                       class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 shrink-0">
                                        Detail &rarr;
                                    </a>
                                </div>

                                <div class="grid grid-cols-2 gap-2 pt-1.5 border-t border-slate-200/70 text-[11px]">
                                    <div>
                                        <span class="text-slate-400 block">Kode Pickup</span>
                                        <span class="font-mono font-bold text-slate-900">{{ $relatedPesanan->kode_pickup ?: '-' }}</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-slate-400 block">{{ $relatedPesanan->metode_bayar === 'tunai' ? 'Bayar di Kasir' : $relatedPesanan->metode_bayar_label }}</span>
                                        <span class="font-bold text-slate-900 tabular-nums">{{ format_rupiah($relatedPesanan->grand_total) }}</span>
                                    </div>
                                </div>

                                @if($relatedPesanan->details->isNotEmpty())
                                    <div class="pt-1.5 border-t border-slate-200/70 space-y-1.5">
                                        @foreach($relatedPesanan->details->take(3) as $detail)
                                            @php
                                                $variantParts = array_values(array_filter([
                                                    ($detail->warna && $detail->warna !== '-') ? $detail->warna : null,
                                                    ($detail->ukuran && $detail->ukuran !== '-') ? $detail->ukuran : null,
                                                ]));
                                            @endphp
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <div class="min-w-0">
                                                    <p class="font-medium text-slate-800 truncate">{{ $detail->nama_helm ?? $detail->helm?->nama_helm ?? 'Helm' }}</p>
                                                    @if(count($variantParts) > 0)
                                                        <p class="text-[10px] text-slate-500 truncate">{{ implode(' · ', $variantParts) }}</p>
                                                    @endif
                                                </div>
                                                <span class="font-semibold text-slate-700 shrink-0 tabular-nums">{{ (int) $detail->qty }}x</span>
                                            </div>
                                        @endforeach
                                        @if($relatedPesanan->details->count() > 3)
                                            <p class="text-[10px] text-slate-400">+{{ $relatedPesanan->details->count() - 3 }} item lainnya</p>
                                        @endif
                                    </div>
                                @endif

                                @if($orderDraftAction)
                                    <button type="button"
                                            x-on:click="applyDraft({{ \Illuminate\Support\Js::from($orderDraftAction['msg']) }})"
                                            class="w-full h-8 px-3 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200/80 text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                        <i class="fa-regular fa-pen-to-square text-[10px]"></i>
                                        <span>{{ $orderDraftAction['label'] }}</span>
                                    </button>
                                @endif
                            </div>

                            @if($customerOrders->count() > 1)
                                <div class="space-y-1.5 pt-1">
                                    <p class="text-[10px] font-semibold text-slate-400">Pesanan Lainnya</p>
                                    <div class="space-y-1">
                                        @foreach($customerOrders as $ord)
                                            @php
                                                $isCurrentOrd = $relatedPesanan && $ord->id_pesanan === $relatedPesanan->id_pesanan;
                                            @endphp
                                            <button type="button"
                                                    wire:click="selectPesanan({{ $ord->id_pesanan }})"
                                                    class="w-full px-2.5 py-1.5 rounded-lg border text-left flex items-center justify-between gap-2 text-[11px] transition-colors cursor-pointer {{ $isCurrentOrd ? 'bg-blue-50/70 border-blue-200 text-blue-800 font-semibold' : 'bg-white border-slate-200/80 hover:bg-slate-50 text-slate-700' }}">
                                                <span class="truncate tabular-nums">{{ $ord->no_pesanan }}</span>
                                                <span class="text-[10px] shrink-0 {{ $isCurrentOrd ? 'text-blue-600' : 'text-slate-400' }}">
                                                    {{ $ord->status_label }}
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @else
                            <p class="text-xs text-slate-500">
                                {{ $selectedPercakapan->id_pelanggan ? 'Belum ada pesanan.' : 'Akun tamu, belum ada pesanan.' }}
                            </p>
                        @endif
                    </div>

                    {{-- 3. Produk & Stok Varian --}}
                    <div class="p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Produk</p>
                            @if($helmContext)
                                <a href="{{ route('admin.stok.index', ['search' => $helmContext->nama_helm]) }}"
                                   class="text-[11px] font-semibold text-blue-600 hover:text-blue-700">
                                    Lihat Stok &rarr;
                                </a>
                            @endif
                        </div>

                        @if($helmContext)
                            <div class="rounded-xl border border-slate-200/90 p-3 space-y-3">
                                <div class="flex items-center gap-2.5">
                                    <img src="{{ $helmContext->gambar_url }}"
                                         alt="{{ $helmContext->nama_helm }}"
                                         class="w-11 h-11 rounded-lg object-cover bg-slate-50 border border-slate-200/70 shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-bold text-slate-900 truncate">{{ $helmContext->nama_helm }}</p>
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5">
                                            {{ $helmContext->merk?->nama_merk ?? '-' }}{{ $helmContext->kategori ? ' · ' . $helmContext->kategori->nama_kategori : '' }}
                                        </p>
                                        <p class="text-[11px] font-semibold text-slate-900 tabular-nums mt-0.5">
                                            {{ format_rupiah($helmContext->harga_jual) }}
                                            <span class="mx-1 text-slate-300">&middot;</span>
                                            <span class="{{ (int) $helmContext->stok > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                                Total {{ (int) $helmContext->stok }} pcs
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                @if($helmContext->varians->isNotEmpty())
                                    <div class="space-y-1.5 pt-2 border-t border-slate-100">
                                        <p class="text-[10px] font-semibold text-slate-400">Stok Varian</p>
                                        <div class="space-y-1 max-h-40 overflow-y-auto pr-0.5">
                                            @foreach($helmContext->varians as $v)
                                                @php
                                                    $vStok = max(0, (int) $v->stok);
                                                    $vLabel = trim(($v->warna && $v->warna !== '-' ? $v->warna . ' · ' : '') . ($v->ukuran ?: 'Standar'));
                                                    $vMsg = $vStok > 0
                                                        ? "{$helmContext->nama_helm} ({$vLabel}) tersedia {$vStok} pcs."
                                                        : "{$helmContext->nama_helm} ({$vLabel}) stoknya sedang kosong.";
                                                @endphp
                                                <button type="button"
                                                        x-on:click="applyDraft({{ \Illuminate\Support\Js::from($vMsg) }})"
                                                        class="w-full px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-blue-50/70 border border-slate-200/70 hover:border-blue-200 flex items-center justify-between gap-2 text-[11px] transition-colors cursor-pointer text-left">
                                                    <span class="font-medium text-slate-700 truncate">{{ $vLabel }}</span>
                                                    <span class="font-semibold shrink-0 tabular-nums {{ $vStok > 3 ? 'text-emerald-700' : ($vStok > 0 ? 'text-amber-600' : 'text-rose-600') }}">
                                                        {{ $vStok > 0 ? $vStok . ' pcs' : 'Habis' }}
                                                    </span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if($helmSummaryDraft)
                                    <button type="button"
                                            x-on:click="applyDraft({{ \Illuminate\Support\Js::from($helmSummaryDraft) }})"
                                            class="w-full h-8 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                        <i class="fa-regular fa-pen-to-square text-[10px]"></i>
                                        <span>Isi Info Stok</span>
                                    </button>
                                @endif
                            </div>
                        @else
                            <p class="text-xs text-slate-500">
                                Tidak ada produk tertaut.
                            </p>
                        @endif
                    </div>

                </div>
            </aside>
        @endif

    </div>

</div>