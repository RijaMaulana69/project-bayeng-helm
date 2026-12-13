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
            :class="open ? 'text-blue-600 bg-blue-50' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80'"
            class="relative inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 rounded-xl transition-all cursor-pointer"
            title="Notifikasi"
            aria-label="Notifikasi"
            :aria-expanded="open ? 'true' : 'false'">
        <i class="fa-bell text-base sm:text-lg" :class="open ? 'fa-solid' : 'fa-regular'"></i>
        @if($activeCount > 0)
            <span class="absolute -top-1 -right-1 flex h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white shadow-2xs ring-2 ring-white leading-none tabular-nums">
                {{ $activeCount > 9 ? '9+' : $activeCount }}
            </span>
        @endif
    </button>

    {{-- Popover Menempel Ikon Lonceng + Panah Atas (Tanpa Backdrop Gelap/Blur) --}}
    <div x-show="open"
         x-cloak
         class="bh-notif-panel">
        <span class="bh-notif-arrow" aria-hidden="true"></span>

        <div class="bh-notif-inner">
            {{-- Header --}}
            <div class="px-4 py-3 bg-white border-b border-slate-100 flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="text-sm font-bold text-slate-900">Notifikasi</span>
                    @if($activeCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-blue-50 text-blue-600 text-[10px] font-bold tabular-nums leading-none">
                            {{ $activeCount }}
                        </span>
                    @endif
                </div>

                <a href="{{ route('pelanggan.pesanan') }}"
                   class="text-xs font-semibold text-blue-600 hover:text-blue-700 transition-colors shrink-0">
                    Lihat semua
                </a>
            </div>

            {{-- Loading Indikator Saat Pertama Kali Dibuka --}}
            <div wire:loading wire:target="openDropdown" class="py-8 px-4 text-center">
                <div class="inline-flex items-center gap-2 text-xs text-slate-500">
                    <i class="fa-solid fa-circle-notch fa-spin text-blue-600"></i>
                    <span>Memuat notifikasi...</span>
                </div>
            </div>

            {{-- Daftar Notifikasi --}}
            <div wire:loading.remove wire:target="openDropdown" class="bh-notif-scroll divide-y divide-slate-100">
            @forelse($recentOrders as $order)
                @php
                    $firstItem = $order->details->first();
                    $otherCount = max(0, $order->details->count() - 1);

                    $variantParts = array_values(array_filter([
                        ($firstItem && $firstItem->warna && $firstItem->warna !== '-') ? $firstItem->warna : null,
                        ($firstItem && $firstItem->ukuran && $firstItem->ukuran !== '-') ? $firstItem->ukuran : null,
                    ]));
                    $variantText = implode(', ', $variantParts);

                    $productText = $firstItem ? $firstItem->nama_helm : 'Pesanan Helm';
                    if ($otherCount > 0) {
                        $productSummary = $productText . ' (+' . $otherCount . ' lainnya)';
                    } elseif ($variantText !== '') {
                        $productSummary = $productText . ' · ' . $variantText;
                    } else {
                        $productSummary = $productText;
                    }

                    $timeRef = ($order->updated_at ?? $order->created_at)
                        ->copy()
                        ->timezone('Asia/Jakarta');

                    if ($timeRef->isToday()) {
                        $timeString = $timeRef->format('H:i');
                    } elseif ($timeRef->isYesterday()) {
                        $timeString = 'Kemarin';
                    } else {
                        $timeString = $timeRef->translatedFormat('d M');
                    }

                    $hasBukti = ! empty($order->bukti_bayar);

                    $notifMeta = match($order->status) {
                        'ready' => [
                            'title'      => 'Siap diambil',
                            'titleClass' => 'text-emerald-700',
                            'dotClass'   => 'bg-emerald-500',
                            'note'       => 'Ambil di toko',
                            'code'       => $order->kode_pickup,
                            'rowBg'      => 'bg-blue-50/20',
                        ],
                        'unpaid_pickup' => [
                            'title'      => 'Siap diambil',
                            'titleClass' => 'text-blue-700',
                            'dotClass'   => 'bg-blue-600',
                            'note'       => 'Bayar di kasir',
                            'code'       => $order->kode_pickup,
                            'rowBg'      => 'bg-blue-50/20',
                        ],
                        'pending' => $hasBukti
                            ? [
                                'title'      => 'Menunggu konfirmasi',
                                'titleClass' => 'text-amber-700',
                                'dotClass'   => 'bg-amber-500',
                                'note'       => 'Bukti bayar sedang dicek kasir',
                                'code'       => null,
                                'rowBg'      => '',
                            ]
                            : [
                                'title'      => 'Menunggu pembayaran',
                                'titleClass' => 'text-amber-700',
                                'dotClass'   => 'bg-amber-500',
                                'note'       => 'Total ' . format_rupiah($order->grand_total),
                                'code'       => null,
                                'rowBg'      => 'bg-blue-50/20',
                            ],
                        'paid' => [
                            'title'      => 'Pembayaran diterima',
                            'titleClass' => 'text-sky-700',
                            'dotClass'   => null,
                            'note'       => 'Pesanan segera disiapkan',
                            'code'       => null,
                            'rowBg'      => '',
                        ],
                        'processing' => [
                            'title'      => 'Sedang disiapkan',
                            'titleClass' => 'text-sky-700',
                            'dotClass'   => null,
                            'note'       => 'Disiapkan di toko',
                            'code'       => null,
                            'rowBg'      => '',
                        ],
                        'completed' => [
                            'title'      => 'Pesanan selesai',
                            'titleClass' => 'text-slate-800',
                            'dotClass'   => null,
                            'note'       => null,
                            'code'       => null,
                            'rowBg'      => '',
                        ],
                        'cancelled' => [
                            'title'      => 'Dibatalkan',
                            'titleClass' => 'text-rose-700',
                            'dotClass'   => null,
                            'note'       => $order->no_pesanan,
                            'code'       => null,
                            'rowBg'      => '',
                        ],
                        default => [
                            'title'      => $order->status_label,
                            'titleClass' => 'text-slate-800',
                            'dotClass'   => null,
                            'note'       => $order->no_pesanan,
                            'code'       => null,
                            'rowBg'      => '',
                        ],
                    };
                @endphp

                <a href="{{ route('pelanggan.pesanan.detail', $order->id_pesanan) }}"
                   class="px-4 py-3 flex items-start gap-3 hover:bg-slate-50 active:bg-slate-100 transition-colors {{ $notifMeta['rowBg'] }}">

                    <div class="w-11 h-11 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 flex items-center justify-center">
                        @if($firstItem && $firstItem->helm && $firstItem->helm->gambar_url)
                            <img src="{{ $firstItem->helm->gambar_url }}" alt="{{ $firstItem->nama_helm }}" class="w-full h-full object-cover">
                        @else
                            <i class="fa-solid fa-helmet-safety text-slate-400 text-sm"></i>
                        @endif
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                @if($notifMeta['dotClass'])
                                    <span class="w-1.5 h-1.5 rounded-full {{ $notifMeta['dotClass'] }} shrink-0"></span>
                                @endif
                                <span class="text-xs font-bold {{ $notifMeta['titleClass'] }} truncate">
                                    {{ $notifMeta['title'] }}
                                </span>
                            </div>
                            <span class="text-[11px] text-slate-400 shrink-0 tabular-nums">
                                {{ $timeString }}
                            </span>
                        </div>

                        <p class="text-xs text-slate-700 font-medium truncate mt-0.5">
                            {{ $productSummary }}
                        </p>

                        @if($notifMeta['code'] || $notifMeta['note'])
                            <div class="mt-1 flex items-center gap-1.5 flex-wrap text-[11px] text-slate-500">
                                @if($notifMeta['code'])
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-mono font-bold text-[10px] tracking-wide">
                                        {{ $notifMeta['code'] }}
                                    </span>
                                @endif
                                @if($notifMeta['note'])
                                    <span>{{ $notifMeta['note'] }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </a>
            @empty
                <div class="py-10 px-5 text-center space-y-2">
                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-sm">
                        <i class="fa-regular fa-bell"></i>
                    </div>
                    <p class="text-xs font-bold text-slate-900">Belum ada notifikasi</p>
                    <p class="text-[11px] text-slate-500">
                        Info status pesanan muncul di sini.
                    </p>
                </div>
            @endforelse
            </div>
        </div>

    </div>
</div>
