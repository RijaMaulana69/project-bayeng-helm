<div wire:poll.20s
     x-data="{
         lightboxOpen: false,
         copied: false,
         copyTimer: null,
         buktiBroken: false,
         copyCode(text) {
             if (!text) return;
             if (navigator.clipboard && window.isSecureContext) {
                 navigator.clipboard.writeText(text).catch(() => {});
             } else {
                 const el = document.createElement('textarea');
                 el.value = text;
                 el.style.position = 'fixed';
                 el.style.opacity = '0';
                 document.body.appendChild(el);
                 el.select();
                 try { document.execCommand('copy'); } catch (e) {}
                 document.body.removeChild(el);
             }
             this.copied = true;
             clearTimeout(this.copyTimer);
             this.copyTimer = setTimeout(() => { this.copied = false; }, 2200);
         }
     }"
     class="w-full max-w-5xl mx-auto space-y-4 pb-8">

    {{-- Notifikasi Salin Gaya Apple (Frosted Glass Pill, Atas Tengah, Responsif) --}}
    @if($pesanan->kode_pickup)
        <div class="fixed top-3 sm:top-4 inset-x-0 lg:left-64 z-50 flex justify-center px-4 pointer-events-none">
            <div x-show="copied"
                 x-cloak
                 x-transition:enter="transition ease-out duration-250"
                 x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-180"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
                 style="background-color: rgba(255, 255, 255, 0.45); -webkit-backdrop-filter: blur(36px) saturate(200%); backdrop-filter: blur(36px) saturate(200%); box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.85);"
                 class="border border-white/60 rounded-full px-4 py-1.5">
                <span class="text-xs font-semibold tracking-tight text-slate-900">Disalin</span>
            </div>
        </div>
    @endif

    @php
        $customerName  = $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pembeli');
        $customerPhone = $pesanan->pelanggan->telepon ?? ($pesanan->pelanggan->no_hp ?? ($pesanan->telepon ?? null));

        $metodeBayar = match ($pesanan->metode_bayar) {
            'tunai'    => 'Bayar di Toko',
            'transfer' => 'Transfer Bank',
            'qris'     => 'QRIS',
            default    => ucfirst($pesanan->metode_bayar ?? 'Online'),
        };

        $isPickupReady  = in_array($pesanan->status, ['ready', 'unpaid_pickup'], true);
        $isCashOnPickup = ($pesanan->metode_bayar === 'tunai');
        $totalQty       = $pesanan->details->sum(fn ($d) => (int) ($d->qty ?? ($d->jumlah ?? 1)));

        $formatWaktu = function ($dt) {
            if (! $dt) {
                return '-';
            }
            return $dt->isToday()
                ? 'Hari ini, ' . $dt->format('H:i')
                : $dt->translatedFormat('d M, H:i');
        };

        $statusText = match (true) {
            $isPickupReady                    => 'Siap Diambil',
            $pesanan->status === 'pending'    => 'Perlu Verifikasi',
            $pesanan->status === 'paid'       => 'Sudah Dibayar',
            $pesanan->status === 'processing' => 'Disiapkan',
            $pesanan->status === 'completed'  => 'Selesai',
            $pesanan->status === 'cancelled'  => 'Dibatalkan',
            default => ucfirst($pesanan->status),
        };

        // 1. Milestone Strip ala Tokopedia
        $milestones = $isCashOnPickup
            ? [
                ['key' => 'created',    'label' => 'Masuk',       'icon' => 'fa-receipt',  'rank' => 0],
                ['key' => 'processing', 'label' => 'Disiapkan',   'icon' => 'fa-box-open', 'rank' => 1],
                ['key' => 'ready',      'label' => 'Siap Ambil',  'icon' => 'fa-store',    'rank' => 2],
                ['key' => 'completed',  'label' => 'Selesai',     'icon' => 'fa-check',    'rank' => 3],
            ]
            : [
                ['key' => 'created',    'label' => 'Masuk',       'icon' => 'fa-receipt',     'rank' => 0],
                ['key' => 'paid',       'label' => 'Dibayar',     'icon' => 'fa-credit-card', 'rank' => 1],
                ['key' => 'processing', 'label' => 'Disiapkan',   'icon' => 'fa-box-open',    'rank' => 2],
                ['key' => 'ready',      'label' => 'Siap Ambil',  'icon' => 'fa-store',       'rank' => 3],
                ['key' => 'completed',  'label' => 'Selesai',     'icon' => 'fa-check',       'rank' => 4],
            ];

        $statusRank = $isCashOnPickup
            ? ['unpaid_pickup' => 2, 'processing' => 1, 'ready' => 2, 'completed' => 3]
            : ['pending' => 0, 'paid' => 1, 'processing' => 2, 'ready' => 3, 'unpaid_pickup' => 3, 'completed' => 4];

        $currentRank = $statusRank[$pesanan->status] ?? 0;

        // 2. Log Riwayat ala Tokopedia (Terbaru di Paling Atas)
        $extractNote = function ($log) {
            if (! $log || ! $log->catatan) {
                return null;
            }
            if (str_contains($log->catatan, 'Pesanan baru dibuat')
                || str_starts_with($log->catatan, 'Status diubah oleh')
                || str_starts_with($log->catatan, 'Barang diserahkan ke pelanggan')
                || str_starts_with($log->catatan, 'Dibatalkan oleh')
                || str_contains($log->catatan, 'Bukti pembayaran diunggah')) {
                return null;
            }
            return $log->catatan;
        };

        $extractActor = function ($log) use ($actorNames) {
            if (! $log || ! $log->diubah_oleh) {
                return null;
            }
            if (in_array($log->diubah_oleh, ['pelanggan', 'system'], true)) {
                return null;
            }
            return $actorNames[$log->diubah_oleh] ?? $log->diubah_oleh;
        };

        $trackingLogs = collect();
        $hasCreatedLog = false;

        $sortedLogs = ($pesanan->logs ?? collect())
            ->sortByDesc(fn ($l) => [optional($l->created_at)->timestamp ?? 0, (int) ($l->id_log ?? 0)]);

        foreach ($sortedLogs as $log) {
            if ($log->status_dari === '-') {
                $hasCreatedLog = true;
                $trackingLogs->push([
                    'title'     => 'Pesanan dibuat',
                    'desc'      => $isCashOnPickup ? 'Pembayaran tunai di toko' : 'Menunggu verifikasi pembayaran',
                    'time'      => $formatWaktu($log->created_at),
                    'cancelled' => false,
                ]);
                continue;
            }

            $title = match ($log->status_ke) {
                'pending'       => $log->status_dari === 'pending' ? 'Bukti bayar diunggah pembeli' : 'Menunggu pembayaran',
                'unpaid_pickup' => 'Siap diambil di toko',
                'paid'          => 'Pembayaran dikonfirmasi',
                'processing'    => 'Pesanan sedang disiapkan',
                'ready'         => 'Pesanan siap diambil di toko',
                'completed'     => 'Pesanan selesai diserahkan',
                'cancelled'     => 'Pesanan dibatalkan',
                default         => ucfirst($log->status_ke),
            };

            $actor = $extractActor($log);
            $note  = $extractNote($log);
            $descParts = array_filter([
                $actor ? 'Oleh ' . $actor : null,
                $note,
            ]);

            $trackingLogs->push([
                'title'     => $title,
                'desc'      => implode(' · ', $descParts) ?: null,
                'time'      => $formatWaktu($log->created_at),
                'cancelled' => ($log->status_ke === 'cancelled'),
            ]);
        }

        if (! $hasCreatedLog) {
            $trackingLogs->push([
                'title'     => 'Pesanan dibuat',
                'desc'      => $isCashOnPickup ? 'Pembayaran tunai di toko' : 'Pesanan masuk ke sistem',
                'time'      => $formatWaktu($pesanan->created_at),
                'cancelled' => false,
            ]);
        }
    @endphp

    {{-- Header Navigasi & Nomor Order --}}
    <div class="space-y-1 pb-1">
        <a href="{{ route('admin.pesanan.index') }}"
           wire:navigate
           class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Transaksi</span>
        </a>

        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">
            {{ $pesanan->no_pesanan }}
        </h2>
    </div>

    {{-- Feedback Livewire --}}
    @if($feedbackMessage)
        <div class="rounded-xl px-4 py-2.5 text-xs font-medium flex items-center justify-between gap-3 {{ $feedbackType === 'error' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-800' }}">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fa-solid {{ $feedbackType === 'error' ? 'fa-circle-exclamation text-rose-500' : 'fa-circle-check text-emerald-600' }} shrink-0"></i>
                <span>{{ $feedbackMessage }}</span>
            </div>
            <button type="button" wire:click="$set('feedbackMessage', null)" class="opacity-60 hover:opacity-100 cursor-pointer shrink-0">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    {{-- KODE PICKUP MOBILE (Tampil paling atas khusus di HP) --}}
    @if($pesanan->kode_pickup)
        <div class="lg:hidden bg-white rounded-2xl border border-slate-200/80 p-4 flex items-center justify-between gap-3">
            <div>
                <span class="text-[11px] font-medium text-slate-400 block">Kode Pickup</span>
                <span class="font-mono text-2xl font-extrabold text-slate-900 tracking-wider select-all">
                    {{ $pesanan->kode_pickup }}
                </span>
            </div>
            <button type="button"
                    @click="copyCode('{{ $pesanan->kode_pickup }}')"
                    class="h-9 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                <i class="fa-regular fa-copy text-[11px]"></i>
                <span>Salin</span>
            </button>
        </div>
    @endif

    {{-- Grid 2 Kolom Desktop (Kiri: Konten Utama, Kanan: Kode Pickup + Konfirmasi Kasir) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        {{-- KOLOM KIRI: Barang, Pembeli, Bukti Bayar, & Lacak Pesanan --}}
        <div class="lg:col-span-7 space-y-4">

            {{-- Rincian Barang --}}
            <section class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-900">Item Pesanan</h3>
                    <span class="text-xs text-slate-500 tabular-nums">{{ $totalQty }} helm</span>
                </div>

                <div class="divide-y divide-slate-100 px-4 sm:px-5">
                    @foreach ($pesanan->details as $item)
                        @php
                            $helmName     = $item->helm->nama_helm ?? ($item->nama_helm ?? 'Helm');
                            $variantParts = array_filter([$item->warna, $item->ukuran]);
                            $variantText  = implode(', ', $variantParts);
                            $qty          = $item->qty ?? ($item->jumlah ?? 1);
                            $gambarUrl    = $item->helm->gambar_url ?? null;
                        @endphp
                        <div class="py-3.5 flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-100 overflow-hidden shrink-0 flex items-center justify-center">
                                @if($gambarUrl)
                                    <img src="{{ $gambarUrl }}" alt="" class="w-full h-full object-cover">
                                @else
                                    <i class="fa-solid fa-helmet-safety text-slate-300 text-sm"></i>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-900 truncate">{{ $helmName }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $variantText ?: 'Standar' }} &middot; {{ $qty }} &times; {{ format_rupiah($item->harga) }}
                                </p>
                            </div>

                            <span class="text-sm font-bold text-slate-900 shrink-0 tabular-nums">
                                {{ format_rupiah($item->subtotal) }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="px-4 py-3 sm:px-5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">Total Tagihan</span>
                    <span class="text-base font-extrabold text-slate-900 tabular-nums">
                        {{ format_rupiah($pesanan->grand_total) }}
                    </span>
                </div>
            </section>

            {{-- Informasi Pembeli --}}
            <section class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="text-[11px] font-medium text-slate-400 block">Pembeli</span>
                        <p class="text-sm font-bold text-slate-900 mt-0.5">{{ $customerName }}</p>
                        @if($customerPhone)
                            <p class="text-xs text-slate-500 font-mono mt-0.5">{{ $customerPhone }}</p>
                        @endif
                    </div>

                    @if($pesanan->id_pelanggan)
                        <button type="button"
                                wire:click="bukaChatPembeli"
                                wire:loading.attr="disabled"
                                class="h-8 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-60 text-white text-xs font-medium inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                            <i class="fa-regular fa-comment-dots text-xs" wire:loading.remove wire:target="bukaChatPembeli"></i>
                            <i class="fa-solid fa-spinner fa-spin text-xs" wire:loading wire:target="bukaChatPembeli"></i>
                            <span>Chat Pembeli</span>
                        </button>
                    @endif
                </div>

                @if($pesanan->batas_ambil || $pesanan->catatan)
                    <div class="pt-3 border-t border-slate-100 space-y-2 text-xs">
                        @if($pesanan->batas_ambil)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Batas ambil di toko</span>
                                <span class="font-semibold text-slate-800">
                                    {{ \Carbon\Carbon::parse($pesanan->batas_ambil)->translatedFormat('d M Y') }}
                                </span>
                            </div>
                        @endif

                        @if($pesanan->catatan)
                            <div class="rounded-xl bg-slate-50 px-3 py-2 text-slate-600">
                                <span class="text-slate-400 block text-[11px]">Catatan pembeli</span>
                                <p class="text-slate-800 mt-0.5">{{ $pesanan->catatan }}</p>
                            </div>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Bukti Pembayaran (Jika Ada) --}}
            @if ($pesanan->bukti_bayar)
                @php
                    $buktiUrl = $pesanan->bukti_bayar_url ?? asset('storage/' . $pesanan->bukti_bayar);
                @endphp
                <section class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold text-slate-900">Bukti Bayar</h3>
                        <button type="button"
                                x-show="!buktiBroken"
                                @click="lightboxOpen = true"
                                class="text-xs font-semibold text-blue-600 hover:underline cursor-pointer">
                            Lihat penuh
                        </button>
                    </div>

                    <button type="button"
                            x-show="!buktiBroken"
                            @click="lightboxOpen = true"
                            class="w-full rounded-xl overflow-hidden bg-slate-50 p-2 block cursor-zoom-in">
                        <img src="{{ $buktiUrl }}"
                             alt=""
                             x-on:error="buktiBroken = true"
                             class="max-h-52 w-full object-contain mx-auto rounded-lg">
                    </button>

                    <div x-show="buktiBroken" x-cloak class="rounded-xl bg-slate-50 px-3 py-4 text-center text-xs text-slate-400">
                        Gambar bukti bayar tidak tersedia.
                    </div>
                </section>

                <div x-show="lightboxOpen"
                     x-cloak
                     @keydown.escape.window="lightboxOpen = false"
                     class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4"
                     @click.self="lightboxOpen = false">
                    <div class="bg-white rounded-2xl max-w-xl w-full overflow-hidden shadow-2xl">
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-900">Bukti Bayar &middot; {{ $pesanan->no_pesanan }}</span>
                            <div class="flex items-center gap-3">
                                <a href="{{ $buktiUrl }}" target="_blank" class="text-xs font-semibold text-blue-600 hover:underline">
                                    Buka Tab Baru
                                </a>
                                <button type="button" @click="lightboxOpen = false" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-3 bg-slate-50">
                            <img src="{{ $buktiUrl }}" alt="" class="max-h-[75vh] w-full object-contain mx-auto rounded-lg">
                        </div>
                    </div>
                </div>
            @endif

            {{-- Tracking ala Tokopedia (Milestone Strip + Log Waktu Terbalik) --}}
            <section class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-900">Status Pesanan</h3>
                    <span class="text-[11px] font-semibold {{ $pesanan->status === 'cancelled' ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ $statusText }}
                    </span>
                </div>

                {{-- Strip Ikon Tahapan (Non-Cancelled) --}}
                @if($pesanan->status !== 'cancelled')
                    <div class="px-4 py-4 sm:px-5 border-b border-slate-100">
                        <div class="flex items-start">
                            @foreach($milestones as $idx => $ms)
                                @php
                                    $isFirst   = $loop->first;
                                    $isLast    = $loop->last;
                                    $isReached = $currentRank >= $ms['rank'];
                                    $isActive  = $currentRank === $ms['rank'] && $pesanan->status !== 'completed';
                                    $prevDone  = $idx > 0 && $currentRank >= $ms['rank'];
                                    $nextDone  = ! $isLast && $currentRank >= $milestones[$idx + 1]['rank'];
                                @endphp
                                <div class="flex-1 flex flex-col items-center">
                                    <div class="w-full flex items-center">
                                        <div class="flex-1 h-0.5 {{ $isFirst ? 'bg-transparent' : ($prevDone ? 'bg-emerald-500' : 'bg-slate-200') }}"></div>

                                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs shrink-0 transition-colors {{ $isActive ? 'bg-emerald-500 text-white ring-4 ring-emerald-50' : ($isReached ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-slate-50 text-slate-300 border border-slate-200') }}">
                                            <i class="fa-solid {{ $ms['icon'] }}"></i>
                                        </div>

                                        <div class="flex-1 h-0.5 {{ $isLast ? 'bg-transparent' : ($nextDone ? 'bg-emerald-500' : 'bg-slate-200') }}"></div>
                                    </div>

                                    <span class="mt-1.5 text-[11px] text-center leading-tight {{ $isReached ? 'font-semibold text-slate-800' : 'text-slate-400' }}">
                                        {{ $ms['label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Daftar Log Kronologis Terbalik ala Tokopedia --}}
                <div class="p-4 sm:p-5">
                    @foreach($trackingLogs as $idx => $entry)
                        @php
                            $isLatest = ($idx === 0);
                            $isLast   = $loop->last;
                            $dotClass = match (true) {
                                $entry['cancelled'] => 'bg-rose-500 ring-4 ring-rose-50',
                                $isLatest           => 'bg-emerald-500 ring-4 ring-emerald-50',
                                default             => 'bg-slate-300',
                            };
                        @endphp
                        <div class="flex items-stretch gap-3 text-xs">
                            {{-- Kolom Tanggal & Jam (Kiri) --}}
                            <div class="w-24 sm:w-28 shrink-0 text-right pt-0.5 text-[11px] tabular-nums {{ $isLatest ? 'font-semibold text-slate-700' : 'text-slate-400' }}">
                                {{ $entry['time'] }}
                            </div>

                            {{-- Garis & Titik Vertikal --}}
                            <div class="flex flex-col items-center">
                                <div class="w-2.5 h-2.5 rounded-full mt-1 shrink-0 {{ $dotClass }}"></div>
                                @if(! $isLast)
                                    <div class="w-px flex-1 min-h-[24px] bg-slate-200 my-1"></div>
                                @endif
                            </div>

                            {{-- Keterangan Status (Kanan) --}}
                            <div class="flex-1 min-w-0 {{ $isLast ? 'pb-0' : 'pb-4' }}">
                                <p class="leading-snug {{ $entry['cancelled'] ? 'font-semibold text-rose-600' : ($isLatest ? 'font-bold text-emerald-700' : 'font-medium text-slate-700') }}">
                                    {{ $entry['title'] }}
                                </p>
                                @if($entry['desc'])
                                    <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                                        {{ $entry['desc'] }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- KOLOM KANAN: Kode Pickup (Desktop) + Ringkasan & Aksi Kasir --}}
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-20">

            {{-- Kode Pickup Desktop (Tepat di atas panel konfirmasi dengan jarak rapih) --}}
            @if($pesanan->kode_pickup)
                <div class="hidden lg:flex bg-white rounded-2xl border border-slate-200/80 p-4 items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-medium text-slate-400 block">Kode Pickup</span>
                        <span class="font-mono text-2xl font-extrabold text-slate-900 tracking-wider select-all">
                            {{ $pesanan->kode_pickup }}
                        </span>
                    </div>
                    <button type="button"
                            @click="copyCode('{{ $pesanan->kode_pickup }}')"
                            class="h-9 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                        <i class="fa-regular fa-copy text-[11px]"></i>
                        <span>Salin</span>
                    </button>
                </div>
            @endif

            {{-- Ringkasan & Konfirmasi Kasir --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 space-y-4">
                <div class="space-y-2 text-xs pb-3.5 border-b border-slate-100">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Pembayaran</span>
                        <span class="font-semibold text-slate-800">{{ $metodeBayar }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Total</span>
                        <span class="text-sm font-extrabold text-slate-900 tabular-nums">{{ format_rupiah($pesanan->grand_total) }}</span>
                    </div>
                </div>

                @if($pesanan->status === 'completed')
                    <div class="flex items-center gap-2.5 text-emerald-700 text-xs font-semibold">
                        <i class="fa-solid fa-circle-check text-base text-emerald-500"></i>
                        <span>Pesanan Selesai</span>
                    </div>

                @elseif($pesanan->status === 'cancelled')
                    <div class="flex items-center gap-2.5 text-rose-600 text-xs font-semibold">
                        <i class="fa-solid fa-circle-xmark text-base text-rose-400"></i>
                        <span>Pesanan Dibatalkan</span>
                    </div>

                @else
                    @php
                        $cancelMeta = match (true) {
                            $pesanan->status === 'pending' => [
                                'btn'     => 'Tolak / Batalkan Pesanan',
                                'msg'     => 'Pembayaran ditolak atau pesanan dibatalkan. Stok helm otomatis kembali.',
                                'reasons' => ['Bukti bayar tidak valid', 'Nominal tidak sesuai', 'Pembeli minta batal'],
                            ],
                            $pesanan->status === 'unpaid_pickup' => [
                                'btn'     => 'Batalkan Pesanan',
                                'msg'     => 'Pembeli belum bayar. Stok helm akan langsung dikembalikan ke rak.',
                                'reasons' => ['Pembeli tidak datang', 'Pembeli minta batal', 'Salah pilih varian'],
                            ],
                            default => [
                                'btn'     => 'Batalkan Pesanan',
                                'msg'     => 'Pesanan ini sudah dibayar. Pastikan pengembalian dana ke pembeli.',
                                'reasons' => ['Pembeli minta batal', 'Stok habis / rusak', 'Salah pilih varian'],
                            ],
                        };
                    @endphp

                    <div x-data="{ openCancel: false, alasan: '' }" class="space-y-2.5">
                        @if($isPickupReady && $pesanan->batas_ambil && \Carbon\Carbon::parse($pesanan->batas_ambil)->endOfDay()->isPast())
                            <div class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200/70 text-[11px] font-medium text-amber-800 flex items-center gap-2">
                                <i class="fa-regular fa-clock text-amber-600 shrink-0"></i>
                                <span>Melewati batas ambil ({{ \Carbon\Carbon::parse($pesanan->batas_ambil)->translatedFormat('d M Y') }}).</span>
                            </div>
                        @endif

                        @if($isPickupReady)
                            <button type="button"
                                    wire:click="serahkanPesanan"
                                    wire:loading.attr="disabled"
                                    class="w-full h-11 bg-slate-900 hover:bg-slate-800 disabled:opacity-60 text-white font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-pointer flex items-center justify-center gap-2">
                                <i class="fa-solid fa-check text-xs" wire:loading.remove wire:target="serahkanPesanan"></i>
                                <i class="fa-solid fa-spinner fa-spin text-xs" wire:loading wire:target="serahkanPesanan"></i>
                                <span>{{ $isCashOnPickup ? 'Terima Pembayaran & Selesaikan' : 'Selesaikan Pesanan' }}</span>
                            </button>

                            @if($pesanan->status === 'unpaid_pickup')
                                <button type="button"
                                        wire:click="updateStatus('processing')"
                                        wire:loading.attr="disabled"
                                        class="w-full h-9 rounded-xl bg-slate-100 hover:bg-slate-200 disabled:opacity-60 text-slate-700 text-xs font-medium transition-colors cursor-pointer">
                                    Tandai Sedang Disiapkan
                                </button>
                            @endif
                        @elseif($pesanan->status === 'pending')
                            <button type="button"
                                    wire:click="updateStatus('paid')"
                                    wire:loading.attr="disabled"
                                    class="w-full h-11 bg-slate-900 hover:bg-slate-800 disabled:opacity-60 text-white font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-pointer flex items-center justify-center gap-2">
                                <i class="fa-solid fa-check text-xs" wire:loading.remove wire:target="updateStatus"></i>
                                <i class="fa-solid fa-spinner fa-spin text-xs" wire:loading wire:target="updateStatus"></i>
                                <span>Konfirmasi Pembayaran (Sudah Bayar)</span>
                            </button>
                        @elseif($pesanan->status === 'paid')
                            <button type="button"
                                    wire:click="updateStatus('processing')"
                                    wire:loading.attr="disabled"
                                    class="w-full h-11 bg-slate-900 hover:bg-slate-800 disabled:opacity-60 text-white font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-pointer flex items-center justify-center gap-2">
                                <i class="fa-solid fa-box text-xs" wire:loading.remove wire:target="updateStatus"></i>
                                <i class="fa-solid fa-spinner fa-spin text-xs" wire:loading wire:target="updateStatus"></i>
                                <span>Proses Pesanan</span>
                            </button>
                        @elseif($pesanan->status === 'processing')
                            <button type="button"
                                    wire:click="updateStatus('ready')"
                                    wire:loading.attr="disabled"
                                    class="w-full h-11 bg-slate-900 hover:bg-slate-800 disabled:opacity-60 text-white font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-pointer flex items-center justify-center gap-2">
                                <i class="fa-solid fa-bell text-xs" wire:loading.remove wire:target="updateStatus"></i>
                                <i class="fa-solid fa-spinner fa-spin text-xs" wire:loading wire:target="updateStatus"></i>
                                <span>Tandai Siap Diambil</span>
                            </button>
                        @endif

                        {{-- Tombol Batalkan Dinamis --}}
                        <div x-show="!openCancel">
                            <button type="button"
                                    @click="openCancel = true"
                                    class="w-full h-9 rounded-xl border border-rose-200/80 text-rose-600 hover:bg-rose-50 text-xs font-medium transition-colors cursor-pointer">
                                {{ $cancelMeta['btn'] }}
                            </button>
                        </div>

                        <div x-show="openCancel" x-cloak class="p-3 rounded-xl bg-rose-50/70 space-y-2.5">
                            <p class="text-xs font-semibold text-rose-800">
                                {{ $cancelMeta['msg'] }}
                            </p>

                            <div class="flex flex-wrap gap-1.5">
                                @foreach($cancelMeta['reasons'] as $reasonOpt)
                                    <button type="button"
                                            @click="alasan = (alasan === '{{ $reasonOpt }}' ? '' : '{{ $reasonOpt }}')"
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition-colors cursor-pointer"
                                            :class="alasan === '{{ $reasonOpt }}'
                                                ? 'bg-rose-600 text-white border-rose-600'
                                                : 'bg-white text-slate-600 border-rose-200 hover:border-rose-300'">
                                        {{ $reasonOpt }}
                                    </button>
                                @endforeach
                            </div>

                            <input type="text"
                                   x-model="alasan"
                                   placeholder="Alasan lain (opsional)..."
                                   class="w-full h-9 px-3 text-xs bg-white border border-rose-200 rounded-lg focus:outline-none focus:border-rose-400">

                            <div class="flex items-center gap-2">
                                <button type="button"
                                        @click="await $wire.batalkanPesanan(alasan); openCancel = false;"
                                        wire:loading.attr="disabled"
                                        wire:target="batalkanPesanan"
                                        class="flex-1 h-8 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-semibold transition-colors cursor-pointer">
                                    <span wire:loading.remove wire:target="batalkanPesanan">Ya, Batalkan</span>
                                    <span wire:loading wire:target="batalkanPesanan">Membatalkan...</span>
                                </button>
                                <button type="button"
                                        @click="openCancel = false; alasan = ''"
                                        class="h-8 px-3 rounded-lg bg-white text-slate-600 hover:text-slate-900 text-xs font-medium cursor-pointer">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>
