@extends('layouts.pelanggan')
@section('title', 'Detail Pesanan ' . $pesanan->no_pesanan)

@section('content')
@php
    $tokoNama = $toko?->nama_toko ?: 'Bayeng Putra Helm';
    $tokoAlamat = trim((string) ($toko?->alamat ?? '')) ?: 'Jl. RE Martadinata No. 49, Kuningan';
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($tokoNama . ', ' . $tokoAlamat);
    $totalQty = (int) $pesanan->details->sum('qty');

    $statusMeta = match($pesanan->status) {
        'ready' => [
            'label'     => 'Siap diambil',
            'dot'       => 'bg-emerald-500',
            'pill'      => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
            'desc'      => $pesanan->metode_bayar === 'tunai'
                ? 'Helm siap di toko. Ambil dan bayar di kasir' . ($pesanan->batas_ambil ? ' sebelum ' . $pesanan->batas_ambil->translatedFormat('d M Y') . '.' : '.')
                : 'Helm sudah siap di toko. Tunjukkan kode pickup ke kasir.',
        ],
        'unpaid_pickup' => [
            'label'     => 'Siap diambil',
            'dot'       => 'bg-blue-600',
            'pill'      => 'bg-blue-50 text-blue-700 border-blue-200/80',
            'desc'      => $pesanan->batas_ambil
                ? 'Ambil dan bayar di kasir sebelum ' . $pesanan->batas_ambil->translatedFormat('d M Y') . ', 21.00 WIB.'
                : 'Pesanan siap di toko. Bayar langsung di kasir saat ambil.',
        ],
        'pending' => [
            'label'     => $pesanan->bukti_bayar ? 'Menunggu konfirmasi' : 'Menunggu pembayaran',
            'dot'       => 'bg-amber-500',
            'pill'      => 'bg-amber-50 text-amber-700 border-amber-200/80',
            'desc'      => $pesanan->bukti_bayar
                ? 'Bukti bayar sudah terkirim dan sedang dicek kasir.'
                : 'Transfer sesuai total tagihan lalu kirim bukti bayar.',
        ],
        'paid' => [
            'label'     => 'Pembayaran diterima',
            'dot'       => 'bg-blue-600',
            'pill'      => 'bg-sky-50 text-sky-700 border-sky-200/80',
            'desc'      => 'Pembayaran sudah dikonfirmasi. Pesanan segera disiapkan.',
        ],
        'processing' => [
            'label'     => 'Sedang disiapkan',
            'dot'       => 'bg-blue-600',
            'pill'      => 'bg-sky-50 text-sky-700 border-sky-200/80',
            'desc'      => 'Helm sedang disiapkan oleh staf toko.',
        ],
        'completed' => [
            'label'     => 'Pesanan selesai',
            'dot'       => 'bg-emerald-500',
            'pill'      => 'bg-slate-100 text-slate-700 border-slate-200',
            'desc'      => 'Helm telah diambil di toko.',
        ],
        'cancelled' => [
            'label'     => 'Dibatalkan',
            'dot'       => 'bg-rose-500',
            'pill'      => 'bg-rose-50 text-rose-700 border-rose-200/80',
            'desc'      => 'Pesanan ini sudah dibatalkan.',
        ],
        default => [
            'label'     => $pesanan->status_label,
            'dot'       => 'bg-slate-400',
            'pill'      => 'bg-slate-50 text-slate-600 border-slate-200',
            'desc'      => 'Status: ' . $pesanan->status_label,
        ],
    };

    $metodeLabel = match(strtolower((string) $pesanan->metode_bayar)) {
        'bayar_di_toko', 'tunai' => 'Bayar di kasir',
        'qris'                   => 'QRIS',
        default                  => 'Transfer Bank BCA',
    };

    $isCashStore = in_array(strtolower((string) $pesanan->metode_bayar), ['bayar_di_toko', 'tunai'], true);
    $timelineSteps = $pesanan->tracking_timeline;

    if ($pesanan->status !== 'cancelled') {
        if ($isCashStore) {
            $progressSteps = [
                ['label' => 'Dibuat', 'icon' => 'fa-receipt'],
                ['label' => 'Siap diambil', 'icon' => 'fa-store'],
                ['label' => 'Selesai', 'icon' => 'fa-check'],
            ];
            $currentIdx = match($pesanan->status) {
                'unpaid_pickup', 'ready', 'processing', 'paid' => 1,
                'completed' => 2,
                default => 0,
            };
        } else {
            $progressSteps = [
                ['label' => 'Dibuat', 'icon' => 'fa-receipt'],
                ['label' => 'Disiapkan', 'icon' => 'fa-box-open'],
                ['label' => 'Siap diambil', 'icon' => 'fa-store'],
                ['label' => 'Selesai', 'icon' => 'fa-check'],
            ];
            $currentIdx = match($pesanan->status) {
                'paid', 'processing' => 1,
                'ready', 'unpaid_pickup' => 2,
                'completed' => 3,
                default => 0,
            };
        }
    } else {
        $progressSteps = [];
        $currentIdx = -1;
    }
@endphp

<div class="bg-[#f6f7f9] min-h-screen py-3 sm:py-6 pb-24 lg:pb-10" x-data="{ buktiZoom: false, cancelModalOpen: false }">
    <div class="max-w-5xl mx-auto px-2.5 sm:px-6 lg:px-8 space-y-4">

        {{-- Alert Flash --}}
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

        {{-- Bar Atas --}}
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('pelanggan.pesanan') }}"
                   class="w-9 h-9 rounded-xl bg-white border border-slate-200/90 text-slate-600 hover:text-slate-900 hover:bg-slate-50 flex items-center justify-center transition-colors shadow-2xs shrink-0"
                   aria-label="Kembali ke daftar pesanan">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </a>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight truncate">Detail Pesanan</h1>
                </div>
            </div>

            <button type="button"
                    @click="$dispatch('open-store-chat')"
                    class="h-9 px-3.5 rounded-xl bg-white border border-slate-200/90 text-slate-700 hover:text-blue-600 hover:border-blue-400 text-xs font-semibold inline-flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer shrink-0">
                <i class="fa-regular fa-comment-dots text-blue-600"></i>
                <span>Chat Toko</span>
            </button>
        </div>

        {{-- Tata Letak 2 Kolom Desktop (.bh-order-grid) --}}
        <div class="bh-order-grid">

            {{-- Kolom Kiri: Status, Produk & Riwayat --}}
            <div class="space-y-4 min-w-0">

                {{-- 1. Kartu Status & Lacak Pesanan Gaya Tokopedia --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-4" x-data="{ showLog: true }">
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1.5 min-w-0">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border {{ $statusMeta['pill'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                <span>{{ $statusMeta['label'] }}</span>
                            </span>
                            <p class="text-xs sm:text-[13px] text-slate-600 leading-relaxed">
                                {{ $statusMeta['desc'] }}
                            </p>
                        </div>

                        @if(count($timelineSteps) > 0)
                            <button type="button"
                                    @click="showLog = !showLog"
                                    class="text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1 shrink-0 cursor-pointer py-1">
                                <span x-text="showLog ? 'Tutup detail' : 'Lihat detail'">Tutup detail</span>
                                <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-150" :class="showLog ? 'rotate-180' : ''"></i>
                            </button>
                        @endif
                    </div>

                    {{-- Progress Stepper Horizontal --}}
                    @if(!empty($progressSteps))
                        <div class="pt-1 pb-0.5">
                            <div class="grid {{ count($progressSteps) === 3 ? 'grid-cols-3' : 'grid-cols-4' }} items-start">
                                @foreach($progressSteps as $idx => $pStep)
                                    @php
                                        $isDone = $pesanan->status === 'completed' || $idx < $currentIdx;
                                        $isActive = ! $isDone && $idx === $currentIdx;
                                        $lineDone = $pesanan->status === 'completed' || $idx < $currentIdx;
                                    @endphp
                                    <div class="relative flex flex-col items-center text-center px-1">
                                        @if(!$loop->last)
                                            <div class="bh-step-line {{ $lineDone ? 'bg-emerald-500' : 'bg-slate-200' }}"></div>
                                        @endif

                                        <div class="bh-step-node {{ $isDone ? 'bh-step-node-done' : ($isActive ? 'bh-step-node-active' : 'bh-step-node-todo') }}">
                                            <i class="fa-solid {{ $isDone ? 'fa-check' : $pStep['icon'] }}"></i>
                                        </div>

                                        <span class="text-[11px] mt-1.5 leading-tight {{ ($isDone || $isActive) ? 'font-bold text-slate-900' : 'font-medium text-slate-400' }}">
                                            {{ $pStep['label'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Kode Pengambilan --}}
                    @if(in_array($pesanan->status, ['ready', 'unpaid_pickup', 'paid', 'processing']) && $pesanan->kode_pickup)
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3" x-data="{ copied: false }">
                            <div class="min-w-0">
                                <span class="text-[11px] font-medium text-slate-500 block">Kode pickup</span>
                                <span class="font-mono text-xl sm:text-2xl font-extrabold text-slate-900 tracking-wide select-all">
                                    {{ $pesanan->kode_pickup }}
                                </span>
                            </div>
                            <button type="button"
                                    @click="try { navigator.clipboard?.writeText('{{ $pesanan->kode_pickup }}'); } catch (e) {} copied = true; setTimeout(() => copied = false, 2000)"
                                    class="h-8 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer shrink-0">
                                <i class="fa-regular" :class="copied ? 'fa-check text-emerald-600' : 'fa-copy text-slate-400'"></i>
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>
                        </div>
                    @endif

                    {{-- Upload Bukti Transfer (Khusus Pending Transfer/QRIS) --}}
                    @if($pesanan->status === 'pending' && in_array($pesanan->metode_bayar, ['transfer', 'qris']))
                        <div id="bayar" style="scroll-margin-top: 5.5rem;" class="pt-3 border-t border-slate-100 space-y-3">
                            @if($pesanan->bukti_bayar)
                                <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-800 text-xs flex items-center gap-2">
                                    <i class="fa-regular fa-clock shrink-0"></i>
                                    <span>Bukti sudah terkirim. Unggah ulang hanya jika ingin mengganti foto.</span>
                                </div>
                            @endif

                            @if($pesanan->metode_bayar === 'qris')
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3 text-xs">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold text-slate-800">Pembayaran via QRIS Toko</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">Minta kode QRIS resmi ke kasir lewat Chat Toko, lalu unggah bukti di bawah ini.</p>
                                    </div>
                                    <button type="button"
                                            @click="$dispatch('open-store-chat')"
                                            class="h-8 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-blue-600 inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                                        <i class="fa-regular fa-comment-dots"></i>
                                        <span>Chat Kasir</span>
                                    </button>
                                </div>
                            @else
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3 text-xs" x-data="{ copiedRek: false }">
                                    <div>
                                        <p class="text-[11px] text-slate-500">Transfer BCA &middot; a.n. Bayeng Putra Helm</p>
                                        <p class="font-mono font-bold text-sm text-slate-900 mt-0.5">123-456-7890</p>
                                    </div>
                                    <button type="button"
                                            @click="try { navigator.clipboard?.writeText('1234567890'); } catch (e) {} copiedRek = true; setTimeout(() => copiedRek = false, 2000)"
                                            class="h-8 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                                        <i class="fa-regular" :class="copiedRek ? 'fa-check text-emerald-600' : 'fa-copy text-slate-400'"></i>
                                        <span x-text="copiedRek ? 'Tersalin' : 'Salin'">Salin</span>
                                    </button>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('pelanggan.pesanan.upload-bukti', $pesanan->id_pesanan) }}" enctype="multipart/form-data" class="space-y-2.5">
                                @csrf
                                <input type="file"
                                       name="bukti_bayar"
                                       required
                                       accept="image/*"
                                       class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-colors border border-slate-200 rounded-xl bg-white p-1">
                                @error('bukti_bayar')
                                    <p class="text-rose-500 text-[11px]">{{ $message }}</p>
                                @enderror

                                <button type="submit"
                                        class="w-full h-10 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-2xs active:scale-[0.99] transition-all cursor-pointer">
                                    {{ $pesanan->bukti_bayar ? 'Perbarui Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- Log Waktu Tracking Gaya Tokopedia --}}
                    @if(count($timelineSteps) > 0)
                        <div x-show="showLog"
                             x-transition.opacity.duration.150ms
                             class="pt-3.5 border-t border-slate-100">
                            @foreach($timelineSteps as $index => $step)
                                @php
                                    $isLatest = ($index === 0);
                                    $dotModifier = $isLatest
                                        ? ($pesanan->status === 'completed' || $pesanan->status === 'ready' ? 'bh-log-dot-done' : 'bh-log-dot-active')
                                        : '';
                                @endphp
                                <div class="bh-log-row">
                                    <div class="bh-log-time tabular-nums">
                                        <span class="block text-[11px] leading-tight {{ $isLatest ? 'font-bold text-slate-800' : 'font-medium text-slate-500' }}">
                                            {{ $step['clock'] ?? $step['time'] }}
                                        </span>
                                        <span class="block text-[10px] text-slate-400 leading-tight mt-0.5">
                                            {{ $step['date'] ?? '' }}
                                        </span>
                                    </div>

                                    <div class="bh-log-rail">
                                        <span class="bh-log-dot {{ $dotModifier }}"></span>
                                    </div>

                                    <div class="bh-log-content">
                                        <p class="text-xs leading-snug {{ $isLatest ? 'font-bold text-slate-900' : 'font-medium text-slate-600' }}">
                                            {{ $step['title'] }}
                                        </p>
                                        @if(!empty($step['desc']))
                                            <p class="text-[11px] text-slate-500 leading-relaxed mt-0.5">
                                                {{ $step['desc'] }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- 2. Daftar Produk --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="px-4 sm:px-5 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
                        <h2 class="text-xs font-bold text-slate-900">Daftar Helm</h2>
                        <span class="text-xs text-slate-400 tabular-nums">{{ $totalQty }} pcs</span>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach($pesanan->details as $item)
                            @php
                                $itemVariants = array_values(array_filter([
                                    ($item->warna && $item->warna !== '-') ? $item->warna : null,
                                    ($item->ukuran && $item->ukuran !== '-') ? $item->ukuran : null,
                                ]));
                            @endphp
                            <div class="p-4 sm:px-5 flex items-center gap-3 text-xs">
                                <a href="{{ route('katalog.detail', $item->id_helm) }}"
                                   class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 flex items-center justify-center">
                                    @if($item->helm && $item->helm->gambar_url)
                                        <img src="{{ $item->helm->gambar_url }}" alt="{{ $item->nama_helm }}" class="w-full h-full object-cover">
                                    @else
                                        <i class="fa-solid fa-helmet-safety text-slate-400 text-sm"></i>
                                    @endif
                                </a>

                                <div class="flex-1 min-w-0 space-y-0.5">
                                    <a href="{{ route('katalog.detail', $item->id_helm) }}"
                                       class="font-bold text-slate-900 hover:text-blue-600 line-clamp-1 transition-colors block">
                                        {{ $item->nama_helm }}
                                    </a>
                                    @if(!empty($itemVariants))
                                        <p class="text-[11px] text-slate-500 truncate">
                                            {{ implode(' · ', $itemVariants) }}
                                        </p>
                                    @endif
                                    <p class="text-[11px] text-slate-400 tabular-nums">
                                        {{ $item->qty }} &times; {{ format_rupiah($item->harga) }}
                                    </p>
                                </div>

                                <div class="text-right shrink-0 space-y-1">
                                    <p class="font-bold text-slate-900 tabular-nums">
                                        {{ format_rupiah($item->subtotal) }}
                                    </p>
                                    <a href="{{ route('katalog.detail', $item->id_helm) }}"
                                       class="inline-block text-[11px] font-semibold text-blue-600 hover:underline">
                                        Lihat
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

            </div>

            {{-- Kolom Kanan (Sticky Desktop): Info Gerai, Ringkasan Bayar & Bukti --}}
            <aside class="bh-pdp-sticky space-y-4">

                {{-- Lokasi Pengambilan --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-store text-sm"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $tokoNama }}</p>
                                <p class="text-[11px] text-slate-500">Buka tiap hari 08.00–21.00 WIB</p>
                            </div>
                        </div>

                        <a href="{{ $mapsUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="h-8 px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-colors">
                            <i class="fa-solid fa-location-dot text-[11px] text-blue-600"></i>
                            <span>Maps</span>
                        </a>
                    </div>

                    <p class="text-[11px] text-slate-500 leading-relaxed">{{ $tokoAlamat }}</p>

                    <div class="pt-3 border-t border-slate-100 space-y-1 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-400">Penerima</span>
                            <span class="font-semibold text-slate-800 text-right">{{ $pesanan->penerima }}</span>
                        </div>
                        @if($pesanan->telepon)
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-400">No. WhatsApp</span>
                                <span class="font-mono text-slate-700 text-right">{{ $pesanan->telepon }}</span>
                            </div>
                        @endif
                        @if($pesanan->catatan)
                            <div class="pt-1 flex items-start justify-between gap-3">
                                <span class="text-slate-400 shrink-0">Catatan</span>
                                <span class="text-slate-700 text-right">{{ $pesanan->catatan }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Rincian Pembayaran --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-3">
                    <h2 class="text-xs font-bold text-slate-900">Rincian Pembayaran</h2>

                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Metode bayar</span>
                            <span class="font-semibold text-slate-800">{{ $metodeLabel }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Subtotal ({{ $totalQty }} helm)</span>
                            <span class="font-medium text-slate-800 tabular-nums">{{ format_rupiah($pesanan->total_belanja) }}</span>
                        </div>

                        @if((float) ($pesanan->biaya_admin ?? 0) > 0)
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">Biaya admin</span>
                                <span class="font-medium text-slate-800 tabular-nums">{{ format_rupiah($pesanan->biaya_admin) }}</span>
                            </div>
                        @endif

                        <div class="pt-3 border-t border-slate-100 flex items-baseline justify-between gap-3">
                            <span class="text-xs font-bold text-slate-900">Total bayar</span>
                            <span class="text-base font-extrabold text-slate-900 tabular-nums">
                                {{ format_rupiah($pesanan->grand_total) }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Bukti Pembayaran (Jika Ada) --}}
                @if($pesanan->bukti_bayar)
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-2.5">
                        <h2 class="text-xs font-bold text-slate-900">Bukti Pembayaran</h2>
                        <button type="button"
                                @click="buktiZoom = true"
                                class="w-32 h-32 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 relative group cursor-pointer block"
                                aria-label="Perbesar bukti pembayaran">
                            <img src="{{ $pesanan->bukti_bayar_url }}" alt="Bukti Pembayaran" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                        </button>
                    </div>
                @endif

                {{-- Batalkan Pesanan (Selama Belum Dibayar / Diserahkan) --}}
                @if(in_array($pesanan->status, ['pending', 'unpaid_pickup'], true))
                    <button type="button"
                            @click="cancelModalOpen = true"
                            class="w-full h-9 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-600 text-xs font-semibold transition-colors cursor-pointer">
                        Batalkan Pesanan
                    </button>
                @endif

            </aside>

        </div>
    </div>

    {{-- Modal Konfirmasi Batalkan Pesanan --}}
    @if(in_array($pesanan->status, ['pending', 'unpaid_pickup'], true))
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
                        Pesanan <span class="font-mono font-semibold text-slate-700">{{ $pesanan->no_pesanan }}</span> akan dibatalkan dan stok helm dikembalikan ke toko.
                    </p>
                </div>
                <form method="POST" action="{{ route('pelanggan.pesanan.cancel', $pesanan->id_pesanan) }}" class="mt-4 flex items-center gap-2.5 justify-end">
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
    @endif

    {{-- Modal Zoom Bukti Pembayaran --}}
    @if($pesanan->bukti_bayar)
        <div x-show="buktiZoom"
             x-transition.opacity.duration.150ms
             x-cloak
             @click="buktiZoom = false"
             @keydown.escape.window="if (buktiZoom) buktiZoom = false"
             style="z-index: 80;"
             class="fixed inset-0 bg-slate-900/90 flex items-center justify-center p-4"
             role="dialog"
             aria-modal="true"
             aria-label="Bukti Pembayaran">
            <button type="button"
                    @click="buktiZoom = false"
                    class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer"
                    aria-label="Tutup foto">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
            <img src="{{ $pesanan->bukti_bayar_url }}"
                 alt="Bukti Pembayaran"
                 @click.stop
                 style="max-height: 85dvh;"
                 class="max-w-full rounded-2xl bg-white object-contain shadow-2xl">
        </div>
    @endif
</div>
@endsection
