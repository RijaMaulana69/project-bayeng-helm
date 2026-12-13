@extends('layouts.pelanggan')
@section('title', 'Pesanan Dibuat - ' . $pesanan->no_pesanan)

@section('content')
@php
    $isPendingPay = $pesanan->status === 'pending';
    $tokoNama = ($toko ?? null)?->nama_toko ?: 'Bayeng Putra Helm';
    $tokoAlamat = trim((string) (($toko ?? null)?->alamat ?? '')) ?: 'Jl. RE Martadinata No. 49, Kuningan';
@endphp

<div class="bg-[#f6f7f9] min-h-screen py-5 sm:py-8 pb-24 lg:pb-10">
    <div class="max-w-lg mx-auto px-3 sm:px-4 space-y-4">

        {{-- Heading --}}
        <div class="text-center space-y-1.5">
            <div class="w-12 h-12 rounded-full flex items-center justify-center mx-auto text-xl {{ $isPendingPay ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600' }}">
                <i class="fa-solid {{ $isPendingPay ? 'fa-wallet' : 'fa-circle-check' }}"></i>
            </div>
            <h1 class="text-base sm:text-lg font-extrabold text-slate-900 pt-1">
                {{ $isPendingPay ? 'Menunggu Pembayaran' : 'Pesanan Berhasil Dibuat' }}
            </h1>
            <p class="text-xs text-slate-500 font-mono">{{ $pesanan->no_pesanan }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 divide-y divide-slate-100 shadow-2xs overflow-hidden">

            {{-- 1. Blok Utama: Transfer/QRIS vs Bayar di Toko --}}
            @if($isPendingPay)
                <div class="p-4 sm:p-5 space-y-3 text-center">
                    <span class="text-xs font-medium text-slate-500 block">Total tagihan</span>
                    <p class="font-mono text-2xl sm:text-3xl font-extrabold text-slate-900 tabular-nums">
                        {{ format_rupiah($pesanan->grand_total) }}
                    </p>

                    @if($pesanan->metode_bayar === 'qris')
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3 text-left text-xs">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold text-slate-800">Pembayaran via QRIS Toko</p>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                                    Minta kode QRIS resmi ke kasir lewat Chat Toko, lalu unggah bukti bayar di halaman detail pesanan.
                                </p>
                            </div>
                            <button type="button"
                                    @click="$dispatch('open-store-chat')"
                                    class="h-8 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-blue-600 inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                                <i class="fa-regular fa-comment-dots"></i>
                                <span>Chat Kasir</span>
                            </button>
                        </div>
                    @else
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3 text-left text-xs" x-data="{ copiedRek: false }">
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

                        <p class="text-[11px] text-slate-500">
                            Lakukan pembayaran lalu unggah bukti bayar di halaman detail pesanan.
                        </p>
                    @endif
                </div>
            @else
                <div class="p-4 sm:p-5 text-center space-y-2" x-data="{ copied: false }">
                    <span class="text-xs font-medium text-slate-500 block">Kode pickup</span>
                    <div class="flex items-center justify-center gap-2">
                        <span class="font-mono text-2xl sm:text-3xl font-extrabold text-blue-600 tracking-wider">
                            {{ $pesanan->kode_pickup }}
                        </span>
                        <button type="button"
                                @click="try { navigator.clipboard?.writeText('{{ $pesanan->kode_pickup }}'); } catch (e) {} copied = true; setTimeout(() => copied = false, 2000)"
                                class="h-8 px-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[11px] font-semibold text-slate-700 transition-colors cursor-pointer inline-flex items-center gap-1">
                            <i class="fa-regular" :class="copied ? 'fa-check text-emerald-600' : 'fa-copy text-slate-400'"></i>
                            <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-500">Tunjukkan kode ini ke kasir dan bayar saat mengambil helm.</p>
                </div>
            @endif

            {{-- 2. Rincian Pesanan --}}
            <div class="p-4 space-y-2.5 text-xs">
                <span class="text-xs font-bold text-slate-900 block">Rincian Pesanan</span>

                <div class="grid grid-cols-2 gap-3 pt-0.5">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Penerima</span>
                        <span class="font-semibold text-slate-900">{{ $pesanan->penerima }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Metode pembayaran</span>
                        <span class="font-semibold text-slate-900">
                            @if(in_array($pesanan->metode_bayar, ['bayar_di_toko', 'tunai']))
                                Bayar di Toko
                            @elseif($pesanan->metode_bayar === 'qris')
                                QRIS
                            @else
                                Transfer BCA
                            @endif
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Batas pengambilan</span>
                        <span class="font-semibold text-slate-900">
                            {{ $pesanan->batas_ambil ? $pesanan->batas_ambil->translatedFormat('d M Y') : '3 hari ke depan' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Total tagihan</span>
                        <span class="font-extrabold text-slate-900 tabular-nums">
                            {{ format_rupiah($pesanan->grand_total) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- 3. Helm yang Dipesan --}}
            <div>
                <div class="px-4 py-2.5 bg-slate-50/50 border-b border-slate-100">
                    <span class="text-xs font-bold text-slate-900">Daftar Helm ({{ $pesanan->details->sum('qty') }})</span>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($pesanan->details as $detail)
                        @php
                            $detailVars = array_values(array_filter([
                                ($detail->warna && $detail->warna !== '-') ? $detail->warna : null,
                                ($detail->ukuran && $detail->ukuran !== '-') ? $detail->ukuran : null,
                            ]));
                        @endphp
                        <div class="p-3.5 sm:px-4 flex items-center gap-3 text-xs">
                            @if($detail->helm && $detail->helm->gambar_url)
                                <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0">
                                    <img src="{{ $detail->helm->gambar_url }}" alt="{{ $detail->nama_helm }}" class="w-full h-full object-cover">
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-slate-900 truncate">{{ $detail->nama_helm }}</p>
                                @if(!empty($detailVars))
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        {{ implode(' · ', $detailVars) }}
                                    </p>
                                @endif
                                <p class="text-[11px] text-slate-500 tabular-nums">
                                    {{ $detail->qty }} &times; {{ format_rupiah($detail->harga) }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-bold text-slate-900 text-xs tabular-nums">
                                    {{ format_rupiah($detail->subtotal) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 4. Lokasi Pengambilan --}}
            <div class="p-4 space-y-0.5 text-xs">
                <span class="text-xs font-bold text-slate-900 block mb-1">Lokasi Pengambilan</span>
                <p class="font-semibold text-slate-800">{{ $tokoNama }}</p>
                <p class="text-[11px] text-slate-500">{{ $tokoAlamat }} &middot; Buka 08.00–21.00 WIB</p>
            </div>

        </div>

        {{-- Action Buttons --}}
        <div class="space-y-2 pt-1">
            @if($isPendingPay)
                <a href="{{ route('pelanggan.pesanan.detail', $pesanan->id_pesanan) }}#bayar"
                   class="w-full h-10 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center">
                    Upload Bukti Pembayaran
                </a>
            @else
                <a href="{{ route('pelanggan.pesanan.detail', $pesanan->id_pesanan) }}"
                   class="w-full h-10 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center">
                    Lihat Detail Pesanan
                </a>
            @endif
            <a href="{{ route('katalog') }}"
               class="w-full h-10 px-4 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-xs transition-colors flex items-center justify-center shadow-2xs">
                Kembali ke Katalog
            </a>
        </div>

    </div>
</div>
@endsection
