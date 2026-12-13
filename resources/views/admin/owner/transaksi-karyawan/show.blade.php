@extends('layouts.admin')

@section('title', 'Detail Transaksi ' . $pesanan->no_pesanan)
@section('page-title', 'Detail Transaksi')

@section('content')
@php
    $staffLog = $pesanan->logs->first(function ($l) {
        return !in_array(strtolower($l->diubah_oleh ?? ''), ['pelanggan', 'system', '']);
    });
    $kasirUser = $staffLog ? ($usersByUsername[$staffLog->diubah_oleh] ?? null) : null;
    $kasirNama = $kasirUser ? ($kasirUser->nama_lengkap ?? $kasirUser->username) : ($staffLog->diubah_oleh ?? 'Belum ditangani');

    $statusLabelMap = [
        'pending'       => 'Belum Bayar',
        'unpaid_pickup' => 'Bayar di Kasir',
        'paid'          => 'Sudah Dibayar',
        'processing'    => 'Disiapkan',
        'ready'         => 'Siap Diambil',
        'completed'     => 'Selesai',
        'cancelled'     => 'Dibatalkan',
    ];

    $statusBadgeClass = match ($pesanan->status) {
        'pending'            => 'bg-amber-50 text-amber-700 border-amber-200/80',
        'unpaid_pickup'      => 'bg-blue-50 text-blue-700 border-blue-200/80',
        'ready'              => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'paid', 'processing' => 'bg-sky-50 text-sky-700 border-sky-200/80',
        'completed'          => 'bg-slate-100 text-slate-700 border-slate-200',
        'cancelled'          => 'bg-rose-50 text-rose-700 border-rose-200/80',
        default              => 'bg-slate-50 text-slate-600 border-slate-200',
    };

    $statusBadgeLabel = $statusLabelMap[$pesanan->status] ?? $pesanan->status_label;
    $isPaid           = in_array($pesanan->status, ['paid', 'processing', 'ready', 'completed'], true);

    $totalModalOrder = 0.0;
    $itemRows = $pesanan->details->map(function ($item) use (&$totalModalOrder) {
        $helm       = $item->helm;
        $hargaAwal  = (float) ($helm->harga_awal ?? 0);
        $hargaJual  = (float) $item->harga;
        $qty        = (int) $item->qty;
        $margin     = ($hargaJual - $hargaAwal) * $qty;
        $totalModalOrder += ($hargaAwal * $qty);

        return [
            'helm'       => $helm,
            'nama'       => $helm->nama_helm ?? ($item->nama_helm ?? 'Helm'),
            'merk'       => $helm->merk->nama_merk ?? null,
            'varian'     => trim(implode(', ', array_filter([$item->warna, $item->ukuran]))),
            'qty'        => $qty,
            'hargaAwal'  => $hargaAwal,
            'hargaJual'  => $hargaJual,
            'subtotal'   => (float) $item->subtotal,
            'marginAbs'  => abs($margin),
            'marginSign' => $margin < 0 ? '-' : ($margin > 0 ? '+' : ''),
            'marginClr'  => $margin < 0 ? 'text-rose-600' : ($margin > 0 ? 'text-emerald-600' : 'text-slate-500'),
        ];
    });
    $estimasiLaba = (float) $pesanan->grand_total - $totalModalOrder;
    $labaPrefix   = $estimasiLaba < 0 ? '-' : ($estimasiLaba > 0 ? '+' : '');
    $labaClass    = $estimasiLaba < 0 ? 'text-rose-600' : ($estimasiLaba > 0 ? 'text-emerald-700' : 'text-slate-700');

    $pelangganNama = $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pelanggan Umum');
    $pelangganTelp = $pesanan->telepon ?? ($pesanan->pelanggan->telepon ?? null);
@endphp

<div class="max-w-5xl mx-auto space-y-4" x-data="{ proofModal: false }">

    {{-- 1. Navigasi Kembali --}}
    <div>
        <a href="{{ route('admin.owner.transaksi-karyawan.index') }}"
           class="inline-flex items-center gap-1.5 text-xs text-slate-500 hover:text-slate-900 font-medium transition-colors">
            <i class="fa-solid fa-arrow-left text-[10px]"></i>
            <span>Kembali ke Transaksi</span>
        </a>
    </div>

    {{-- 2. Header Pesanan --}}
    <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200/90 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-base sm:text-lg font-bold font-mono text-slate-900 tracking-tight">
                    {{ $pesanan->no_pesanan }}
                </h1>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $statusBadgeClass }}">
                    {{ $statusBadgeLabel }}
                </span>
            </div>
            <p class="text-xs text-slate-500 tabular-nums">
                {{ $pesanan->created_at ? $pesanan->created_at->translatedFormat('d M Y, H:i') : '-' }} WIB
                @if ($pesanan->kode_pickup)
                    <span class="text-slate-300 mx-1">&middot;</span>
                    <span>Kode Ambil <span class="font-mono font-semibold text-slate-700">{{ $pesanan->kode_pickup }}</span></span>
                @endif
            </p>
        </div>

        <div class="flex items-center justify-between sm:block sm:text-right shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
            <span class="text-xs text-slate-500 block">Total</span>
            <span class="text-lg sm:text-xl font-bold text-slate-900 tabular-nums">
                {{ format_rupiah($pesanan->grand_total) }}
            </span>
        </div>
    </div>

    {{-- 3. Konten Utama: 2 Kolom Desktop, 1 Kolom Mobile --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        {{-- Kolom Kiri: Produk & Riwayat Status --}}
        <div class="lg:col-span-8 space-y-4">

            {{-- Rincian Produk --}}
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between text-xs bg-slate-50/50">
                    <h2 class="font-semibold text-slate-800">Rincian Produk</h2>
                    <span class="text-slate-400 text-[11px] tabular-nums">{{ $pesanan->details->count() }} item</span>
                </div>

                {{-- Tampilan Mobile --}}
                <div class="sm:hidden divide-y divide-slate-100">
                    @foreach ($itemRows as $row)
                        @php
                            $helm = $row['helm'];
                        @endphp
                        <div class="p-3.5 space-y-2">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0">
                                    @if ($helm && $helm->gambar_url)
                                        <img src="{{ $helm->gambar_url }}" alt="{{ $row['nama'] }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-slate-400">
                                            <i class="fa-solid fa-helmet-safety text-xs"></i>
                                        </div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    @if ($helm)
                                        <a href="{{ route('admin.produk.edit', $helm->id_helm) }}"
                                           class="text-xs font-semibold text-slate-900 hover:text-blue-600 transition-colors block truncate">
                                            {{ $row['nama'] }}
                                        </a>
                                    @else
                                        <p class="text-xs font-semibold text-slate-900 truncate">{{ $row['nama'] }}</p>
                                    @endif
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $row['varian'] ?: '-' }}
                                    </p>
                                </div>

                                <div class="text-right shrink-0">
                                    <span class="text-xs font-bold text-slate-900 tabular-nums">
                                        {{ format_rupiah($row['subtotal']) }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 tabular-nums">
                                <span>
                                    {{ $row['qty'] }} x {{ format_rupiah($row['hargaJual']) }} &middot; Modal {{ format_rupiah($row['hargaAwal']) }}
                                </span>
                                <span class="font-semibold {{ $row['marginClr'] }}">
                                    Laba {{ $row['marginSign'] }}{{ format_rupiah($row['marginAbs']) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tampilan Desktop --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700">
                        <thead>
                            <tr class="border-b border-slate-100 text-slate-400 text-[11px] font-medium bg-slate-50/50">
                                <th class="py-2.5 px-4 font-medium">Produk</th>
                                <th class="py-2.5 px-4 font-medium text-center">Qty</th>
                                <th class="py-2.5 px-4 font-medium text-right">Modal</th>
                                <th class="py-2.5 px-4 font-medium text-right">Harga</th>
                                <th class="py-2.5 px-4 font-medium text-right">Laba</th>
                                <th class="py-2.5 px-4 font-medium text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($itemRows as $row)
                                @php
                                    $helm = $row['helm'];
                                @endphp
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-9 h-9 rounded-lg bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0">
                                                @if ($helm && $helm->gambar_url)
                                                    <img src="{{ $helm->gambar_url }}" alt="{{ $row['nama'] }}" class="w-full h-full object-cover">
                                                @else
                                                    <div class="w-full h-full flex items-center justify-center text-slate-400">
                                                        <i class="fa-solid fa-helmet-safety text-xs"></i>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                @if ($helm)
                                                    <a href="{{ route('admin.produk.edit', $helm->id_helm) }}"
                                                       class="font-semibold text-slate-900 hover:text-blue-600 transition-colors block truncate">
                                                        {{ $row['nama'] }}
                                                    </a>
                                                @else
                                                    <span class="font-semibold text-slate-900 block truncate">{{ $row['nama'] }}</span>
                                                @endif
                                                <span class="text-[11px] text-slate-500 block">
                                                    {{ $row['varian'] ?: '-' }}
                                                    @if ($row['merk'])
                                                        &middot; {{ $row['merk'] }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center font-semibold tabular-nums whitespace-nowrap">
                                        {{ $row['qty'] }}
                                    </td>
                                    <td class="py-3 px-4 text-right tabular-nums text-slate-500 whitespace-nowrap">
                                        {{ format_rupiah($row['hargaAwal']) }}
                                    </td>
                                    <td class="py-3 px-4 text-right tabular-nums text-slate-800 whitespace-nowrap">
                                        {{ format_rupiah($row['hargaJual']) }}
                                    </td>
                                    <td class="py-3 px-4 text-right tabular-nums font-semibold {{ $row['marginClr'] }} whitespace-nowrap">
                                        {{ $row['marginSign'] }}{{ format_rupiah($row['marginAbs']) }}
                                    </td>
                                    <td class="py-3 px-4 text-right tabular-nums font-bold text-slate-900 whitespace-nowrap">
                                        {{ format_rupiah($row['subtotal']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Ringkasan Hitungan --}}
                <div class="bg-slate-50/70 px-4 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums">
                    <div class="flex flex-wrap items-center gap-3 text-slate-500">
                        <span>Modal: <strong class="text-slate-700 font-semibold">{{ format_rupiah($totalModalOrder) }}</strong></span>
                        <span class="text-slate-300">&middot;</span>
                        <span>Laba Kotor: <strong class="{{ $labaClass }} font-bold">{{ $labaPrefix }}{{ format_rupiah(abs($estimasiLaba)) }}</strong></span>
                    </div>
                    <div>
                        <span class="text-slate-500 mr-1.5">Total:</span>
                        <strong class="text-sm font-bold text-slate-900">{{ format_rupiah($pesanan->grand_total) }}</strong>
                    </div>
                </div>
            </div>

            {{-- Riwayat Status --}}
            @php
                if ($pesanan->logs->isNotEmpty()) {
                    $statusHistory = $pesanan->logs->values()->map(function ($log) use ($usersByUsername, $statusLabelMap) {
                        $rawOleh = $log->diubah_oleh ?? '';
                        $logUser = $usersByUsername[$rawOleh] ?? null;
                        if (strtolower($rawOleh) === 'pelanggan') {
                            $logNama = 'Pelanggan';
                        } elseif (strtolower($rawOleh) === 'system' || $rawOleh === '') {
                            $logNama = 'Sistem';
                        } else {
                            $logNama = $logUser ? ($logUser->nama_lengkap ?? $logUser->username) : $rawOleh;
                        }
                        $wib = $log->created_at ? $log->created_at->copy()->timezone('Asia/Jakarta') : null;

                        return [
                            'status' => $log->status_ke,
                            'title'  => $statusLabelMap[$log->status_ke] ?? ucfirst(str_replace('_', ' ', $log->status_ke)),
                            'desc'   => $log->catatan,
                            'actor'  => 'Oleh ' . $logNama,
                            'clock'  => $wib ? $wib->format('H:i') : '-',
                            'date'   => $wib ? $wib->translatedFormat('d M Y') : '-',
                        ];
                    });
                } else {
                    $statusHistory = collect($pesanan->tracking_timeline)->map(function ($step) {
                        return [
                            'status' => $step['status'] ?? '',
                            'title'  => $step['title'] ?? '-',
                            'desc'   => $step['desc'] ?? null,
                            'actor'  => null,
                            'clock'  => $step['clock'] ?? ($step['time'] ?? '-'),
                            'date'   => $step['date'] ?? '',
                        ];
                    });
                }
            @endphp
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between text-xs bg-slate-50/50">
                    <h2 class="font-semibold text-slate-800">Riwayat Status</h2>
                    <span class="text-slate-400 text-[11px] tabular-nums">{{ $statusHistory->count() }} catatan</span>
                </div>

                <div class="p-4 sm:px-5">
                    @forelse ($statusHistory as $index => $entry)
                        @php
                            $isLatest    = ($index === 0);
                            $isCancelled = ($entry['status'] === 'cancelled');
                            $dotModifier = '';
                            if ($isCancelled) {
                                $dotModifier = 'bh-log-dot-cancel';
                            } elseif ($isLatest) {
                                $dotModifier = in_array($entry['status'], ['completed', 'ready'], true) ? 'bh-log-dot-done' : 'bh-log-dot-active';
                            }

                            $titleClass = match (true) {
                                $isCancelled => 'font-semibold text-rose-600',
                                $isLatest && in_array($entry['status'], ['completed', 'ready'], true) => 'font-bold text-emerald-700',
                                $isLatest => 'font-bold text-slate-900',
                                default => 'font-medium text-slate-700',
                            };
                        @endphp
                        <div class="bh-log-row">
                            <div class="bh-log-time tabular-nums">
                                <span class="block text-[11px] leading-tight {{ $isLatest ? 'font-bold text-slate-800' : 'font-medium text-slate-500' }}">
                                    {{ $entry['clock'] }}
                                </span>
                                @if (!empty($entry['date']))
                                    <span class="block text-[10px] text-slate-400 leading-tight mt-0.5">
                                        {{ $entry['date'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="bh-log-rail">
                                <span class="bh-log-dot {{ $dotModifier }}"></span>
                            </div>

                            <div class="bh-log-content">
                                <p class="text-xs leading-snug {{ $titleClass }}">
                                    {{ $entry['title'] }}
                                </p>
                                @if (!empty($entry['desc']))
                                    <p class="text-[11px] text-slate-500 leading-relaxed mt-0.5">
                                        {{ $entry['desc'] }}
                                    </p>
                                @endif
                                @if (!empty($entry['actor']))
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        {{ $entry['actor'] }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-3 text-center text-xs text-slate-400">
                            Belum ada catatan riwayat status.
                        </p>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- Kolom Kanan: Pelanggan & Pembayaran --}}
        <div class="lg:col-span-4 space-y-4">

            {{-- Data Pelanggan --}}
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/50">
                    <h2 class="text-xs font-semibold text-slate-800">Pelanggan</h2>
                </div>
                <div class="p-4 space-y-1.5 text-xs">
                    <p class="text-sm font-semibold text-slate-900">{{ $pelangganNama }}</p>
                    <p class="text-slate-500 tabular-nums">{{ $pelangganTelp ?: '-' }}</p>
                    @if ($pesanan->catatan)
                        <div class="pt-2 mt-2 border-t border-slate-100 space-y-0.5">
                            <span class="text-[11px] text-slate-400 block">Catatan pembeli</span>
                            <p class="text-slate-700">{{ $pesanan->catatan }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Pembayaran & Kasir --}}
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/50">
                    <h2 class="text-xs font-semibold text-slate-800">Pembayaran &amp; Kasir</h2>
                </div>
                <div class="p-4 text-xs space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Kasir</span>
                        <span class="font-semibold {{ $kasirNama === 'Belum ditangani' ? 'text-slate-400' : 'text-slate-900' }}">
                            {{ $kasirNama }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Metode</span>
                        <span class="font-semibold text-slate-900">{{ $pesanan->metode_bayar_label }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Status bayar</span>
                        <span class="font-semibold {{ $isPaid ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $isPaid ? 'Lunas' : 'Belum lunas' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Batas ambil</span>
                        <span class="text-slate-700 tabular-nums">
                            {{ $pesanan->batas_ambil ? $pesanan->batas_ambil->translatedFormat('d M Y') : '-' }}
                        </span>
                    </div>

                    @if ($pesanan->bukti_bayar && $pesanan->bukti_bayar_url)
                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                            <span class="text-slate-500">Bukti bayar</span>
                            <button type="button"
                                    @click="proofModal = true"
                                    class="inline-flex items-center gap-1.5 font-semibold text-blue-600 hover:text-blue-700 cursor-pointer">
                                <i class="fa-regular fa-image text-[11px]"></i>
                                <span>Lihat foto</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

        </div>

    </div>

    {{-- Modal Bukti Pembayaran --}}
    @if ($pesanan->bukti_bayar && $pesanan->bukti_bayar_url)
        <div x-show="proofModal"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
             role="dialog"
             aria-modal="true"
             @keydown.escape.window="proofModal = false">
            <div class="bg-white w-full max-w-sm rounded-2xl border border-slate-200 shadow-xl p-4 space-y-3"
                 @click.outside="proofModal = false">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-900">Bukti Pembayaran</h3>
                    <button type="button"
                            @click="proofModal = false"
                            class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer transition-colors">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden flex items-center justify-center p-2">
                    <img src="{{ $pesanan->bukti_bayar_url }}"
                         alt="Bukti pembayaran {{ $pesanan->no_pesanan }}"
                         class="w-full rounded-lg"
                         style="max-height: 70vh; object-fit: contain;">
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                    <a href="{{ $pesanan->bukti_bayar_url }}"
                       target="_blank"
                       class="text-xs font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-up-right-from-square text-[10px]"></i>
                        <span>Buka ukuran penuh</span>
                    </a>
                    <button type="button"
                            @click="proofModal = false"
                            class="h-8.5 px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
