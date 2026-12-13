@extends('layouts.pelanggan')
@section('title', 'Pesanan Saya - Bayeng Putra Helm')

@section('content')
<div class="bg-[#f6f7f9] min-h-screen py-3 sm:py-6 pb-24 lg:pb-10"
     x-data="{ cancelModalOpen: false, cancelAction: '', cancelOrderNo: '' }">
    <div class="max-w-3xl mx-auto px-2.5 sm:px-4 space-y-3.5">

        {{-- Flash Alerts --}}
        @if(session('success'))
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2 shadow-2xs">
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center gap-2 shadow-2xs">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-sm shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Header --}}
        <div class="flex items-center justify-between gap-2">
            <h1 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">Pesanan Saya</h1>
            @if(($counts['semua'] ?? 0) > 0)
                <span class="text-xs text-slate-400 tabular-nums">{{ $counts['semua'] }} pesanan</span>
            @endif
        </div>

        {{-- Tab Filter Status --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 hide-scrollbar text-xs">
            @php
                $tabs = [
                    'semua'          => ['label' => 'Semua', 'count' => $counts['semua'] ?? 0],
                    'menunggu_bayar' => ['label' => 'Menunggu Bayar', 'count' => $counts['menunggu_bayar'] ?? 0],
                    'diproses'       => ['label' => 'Diproses', 'count' => $counts['diproses'] ?? 0],
                    'siap_diambil'   => ['label' => 'Siap Diambil', 'count' => $counts['siap_diambil'] ?? 0],
                    'selesai'        => ['label' => 'Selesai', 'count' => $counts['selesai'] ?? 0],
                    'dibatalkan'     => ['label' => 'Dibatalkan', 'count' => $counts['dibatalkan'] ?? 0],
                ];
            @endphp

            @foreach($tabs as $key => $tab)
                @php $isActive = ($activeTab === $key); @endphp
                <a href="{{ route('pelanggan.pesanan', $key === 'semua' ? [] : ['status' => $key]) }}"
                   class="h-8 px-3 rounded-xl whitespace-nowrap transition-colors inline-flex items-center gap-1.5 shrink-0 {{ $isActive ? 'bg-blue-600 text-white font-semibold shadow-2xs' : 'bg-white text-slate-600 border border-slate-200/90 hover:bg-slate-50 font-medium' }}">
                    <span>{{ $tab['label'] }}</span>
                    @if($tab['count'] > 0 && $key !== 'semua')
                        <span class="min-w-[16px] h-4 px-1 rounded-full text-[10px] font-bold flex items-center justify-center leading-none tabular-nums {{ $isActive ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700' }}">
                            {{ $tab['count'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Daftar Pesanan --}}
        @forelse($pesanans as $pesanan)
            @php
                $firstItem = $pesanan->details->first();
                $otherCount = max(0, $pesanan->details->count() - 1);
                $variantParts = array_values(array_filter([
                    ($firstItem && $firstItem->warna && $firstItem->warna !== '-') ? $firstItem->warna : null,
                    ($firstItem && $firstItem->ukuran && $firstItem->ukuran !== '-') ? $firstItem->ukuran : null,
                ]));
                $hasBukti = ! empty($pesanan->bukti_bayar);
                $createdWib = $pesanan->created_at?->copy()->timezone('Asia/Jakarta');

                if ($pesanan->status === 'pending') {
                    $statusText = $hasBukti ? 'Menunggu konfirmasi' : 'Belum bayar';
                    $badgeClass = $hasBukti
                        ? 'bg-sky-50 text-sky-700 border-sky-200/80'
                        : 'bg-amber-50 text-amber-700 border-amber-200/80';
                } elseif ($pesanan->status === 'unpaid_pickup') {
                    $statusText = 'Siap diambil · Bayar di kasir';
                    $badgeClass = 'bg-blue-50 text-blue-700 border-blue-200/80';
                } else {
                    $statusText = match($pesanan->status) {
                        'paid'       => 'Pembayaran diterima',
                        'processing' => 'Sedang disiapkan',
                        'ready'      => 'Siap diambil',
                        'completed'  => 'Selesai',
                        'cancelled'  => 'Dibatalkan',
                        default      => $pesanan->status_label,
                    };
                    $badgeClass = match($pesanan->status) {
                        'paid', 'processing' => 'bg-sky-50 text-sky-700 border-sky-200/80',
                        'ready'              => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                        'completed'          => 'bg-slate-100 text-slate-700 border-slate-200',
                        'cancelled'          => 'bg-rose-50 text-rose-700 border-rose-200/80',
                        default              => 'bg-slate-50 text-slate-600 border-slate-200',
                    };
                }

                $canCancel = in_array($pesanan->status, ['pending', 'unpaid_pickup'], true);
                $needsPayment = $pesanan->status === 'pending' && ! $hasBukti && in_array($pesanan->metode_bayar, ['transfer', 'qris']);
            @endphp

            <div class="bg-white rounded-2xl border border-slate-200/90 divide-y divide-slate-100 shadow-2xs overflow-hidden">

                {{-- Header Kartu --}}
                <div class="px-3.5 sm:px-4 py-2.5 flex items-center justify-between gap-2 text-xs bg-slate-50/50">
                    <div class="flex items-center gap-1.5 text-slate-500 text-[11px] min-w-0 truncate">
                        <span>{{ $createdWib ? $createdWib->translatedFormat('d M Y') : '-' }}</span>
                        <span>&middot;</span>
                        <span class="font-mono text-slate-700 truncate">{{ $pesanan->no_pesanan }}</span>
                    </div>

                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border shrink-0 {{ $badgeClass }}">
                        {{ $statusText }}
                    </span>
                </div>

                {{-- Ringkasan Produk --}}
                <a href="{{ route('pelanggan.pesanan.detail', $pesanan->id_pesanan) }}"
                   class="p-3.5 sm:p-4 block hover:bg-slate-50/50 transition-colors">
                    @if($firstItem)
                        <div class="flex items-start gap-3">
                            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 flex items-center justify-center">
                                @if($firstItem->helm && $firstItem->helm->gambar_url)
                                    <img src="{{ $firstItem->helm->gambar_url }}" alt="{{ $firstItem->nama_helm }}" class="w-full h-full object-cover">
                                @else
                                    <i class="fa-solid fa-helmet-safety text-slate-400"></i>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h2 class="text-xs sm:text-sm font-bold text-slate-900 truncate">
                                            {{ $firstItem->nama_helm }}
                                        </h2>
                                        @if(!empty($variantParts))
                                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                                {{ implode(' · ', $variantParts) }}
                                            </p>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0 tabular-nums">
                                        <span class="text-[11px] text-slate-400 block leading-tight">&times;{{ $firstItem->qty }}</span>
                                        <span class="text-xs font-semibold text-slate-700 leading-tight">{{ format_rupiah($firstItem->harga) }}</span>
                                    </div>
                                </div>
                                @if($otherCount > 0)
                                    <p class="text-[11px] text-slate-400 mt-2 pt-1.5 border-t border-slate-100">
                                        +{{ $otherCount }} produk lainnya
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endif
                </a>

                {{-- Footer Kartu: Info Utama & Aksi --}}
                <div class="px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between gap-2.5 bg-white">
                    <div class="text-[11px] text-slate-500 min-w-0">
                        @if(in_array($pesanan->status, ['ready', 'unpaid_pickup', 'paid', 'processing']) && $pesanan->kode_pickup)
                            <span>Kode: <span class="font-mono font-bold text-slate-900">{{ $pesanan->kode_pickup }}</span></span>
                        @elseif($pesanan->status === 'pending')
                            @if($hasBukti)
                                <span class="text-sky-700 font-medium">Bukti bayar sedang dicek kasir</span>
                            @else
                                <span>{{ $pesanan->metode_bayar === 'qris' ? 'QRIS' : 'Transfer BCA' }} &middot; Unggah bukti bayar</span>
                            @endif
                        @else
                            <span class="tabular-nums">{{ $createdWib ? $createdWib->format('H:i') . ' WIB' : '-' }}</span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 ml-auto shrink-0">
                        <div class="text-right mr-1">
                            <span class="text-[10px] text-slate-400 block leading-tight">Total</span>
                            <span class="text-xs sm:text-sm font-extrabold text-slate-900 leading-tight tabular-nums">
                                {{ format_rupiah($pesanan->grand_total) }}
                            </span>
                        </div>

                        @if($canCancel)
                            <button type="button"
                                    @click="cancelAction = '{{ route('pelanggan.pesanan.cancel', $pesanan->id_pesanan) }}'; cancelOrderNo = '{{ $pesanan->no_pesanan }}'; cancelModalOpen = true"
                                    class="h-8 px-2.5 rounded-xl border border-slate-200 hover:bg-rose-50 text-slate-600 hover:text-rose-600 text-xs font-medium transition-colors cursor-pointer">
                                Batal
                            </button>
                        @endif

                        @if($needsPayment)
                            <a href="{{ route('pelanggan.pesanan.detail', $pesanan->id_pesanan) }}#bayar"
                               class="h-8 px-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs inline-flex items-center justify-center shadow-2xs transition-colors">
                                Bayar
                            </a>
                        @else
                            <a href="{{ route('pelanggan.pesanan.detail', $pesanan->id_pesanan) }}"
                               class="h-8 px-3.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs inline-flex items-center justify-center transition-colors shadow-2xs">
                                Detail
                            </a>
                        @endif
                    </div>
                </div>

            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 sm:p-12 text-center border border-slate-200/90 shadow-2xs max-w-sm mx-auto my-6 space-y-3">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-lg">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div class="space-y-1">
                    <h2 class="text-sm font-bold text-slate-900">
                        {{ $activeTab === 'semua' ? 'Belum ada pesanan' : 'Tidak ada pesanan di status ini' }}
                    </h2>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        {{ $activeTab === 'menunggu_bayar' ? 'Semua tagihan pembayaran sudah selesai atau dibatalkan.' : 'Pesanan yang Anda buat akan muncul di sini.' }}
                    </p>
                </div>
                <div class="pt-1">
                    <a href="{{ route('katalog') }}"
                       class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-2xs transition-colors">
                        <span>Lihat Katalog</span>
                    </a>
                </div>
            </div>
        @endforelse

        {{-- Pagination --}}
        @if($pesanans->hasPages())
            <div class="pt-2">
                {{ $pesanans->links() }}
            </div>
        @endif

    </div>

    {{-- Modal Konfirmasi Batalkan Pesanan --}}
    <div x-show="cancelModalOpen"
         x-cloak
         style="z-index: 80;"
         class="fixed inset-0 flex items-end sm:items-center justify-center p-0 sm:p-4"
         role="dialog"
         aria-modal="true"
         aria-label="Konfirmasi pembatalan pesanan"
         @keydown.escape.window="if (cancelModalOpen) cancelModalOpen = false">

        <div x-show="cancelModalOpen"
             x-transition.opacity.duration.150ms
             class="fixed inset-0 bh-backdrop"
             @click="cancelModalOpen = false"></div>

        <div x-show="cancelModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-6 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-6 sm:scale-95"
             class="relative w-full sm:max-w-sm bg-white rounded-t-2xl sm:rounded-2xl p-5 shadow-2xl border border-slate-100 z-10 bh-sticky-bottom">
            <div class="space-y-2 text-center sm:text-left">
                <h3 class="text-sm font-bold text-slate-900">Batalkan pesanan ini?</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Pesanan <span class="font-mono font-semibold text-slate-700" x-text="cancelOrderNo"></span> akan dibatalkan dan stok helm dikembalikan ke toko.
                </p>
            </div>

            <form :action="cancelAction" method="POST" class="mt-4 flex items-center gap-2.5 justify-end">
                @csrf
                <button type="button"
                        @click="cancelModalOpen = false"
                        class="flex-1 sm:flex-none h-9 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                    Kembali
                </button>
                <button type="submit"
                        class="flex-1 sm:flex-none h-9 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
                    Ya, Batalkan
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
