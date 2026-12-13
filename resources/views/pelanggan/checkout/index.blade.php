@extends('layouts.pelanggan')
@section('title', 'Checkout - Bayeng Putra Helm')

@section('content')
@php
    $tokoNama = $toko?->nama_toko ?: 'Bayeng Putra Helm';
    $tokoAlamat = trim((string) ($toko?->alamat ?? '')) ?: 'Jl. RE Martadinata No. 49, Kuningan';
    $totalQty = (int) $carts->sum('qty');
@endphp

<div class="bg-[#f6f7f9] min-h-screen py-3 sm:py-6 pb-24 lg:pb-10"
     x-data="{
         metode: '{{ old('metode_bayar', 'bayar_di_toko') }}',
         submitting: false,
         submitCheckout() {
             if (this.submitting) return;
             const form = document.getElementById('checkout-form');
             if (form && !form.reportValidity()) return;
             this.submitting = true;
             form.submit();
         }
     }">
    <div class="max-w-5xl mx-auto px-2.5 sm:px-6 lg:px-8 space-y-4">

        {{-- Flash Alerts --}}
        @if(session('error'))
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center gap-2 shadow-2xs">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-sm shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Bar Atas --}}
        <div class="flex items-center gap-2.5">
            <a href="{{ route('pelanggan.cart') }}"
               class="w-9 h-9 rounded-xl bg-white border border-slate-200/90 text-slate-600 hover:text-slate-900 hover:bg-slate-50 flex items-center justify-center transition-colors shadow-2xs shrink-0"
               aria-label="Kembali ke keranjang">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <h1 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">Checkout</h1>
        </div>

        <form id="checkout-form" method="POST" action="{{ route('pelanggan.checkout.store') }}" @submit.prevent="submitCheckout()">
            @csrf

            <div class="bh-order-grid">

                {{-- Kolom Kiri: Lokasi Toko, Data Pengambil, Helm, Metode Pembayaran & Catatan --}}
                <div class="space-y-4 min-w-0">

                    {{-- 1. Lokasi Pengambilan --}}
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-store text-sm"></i>
                        </div>
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-xs font-bold text-slate-900">Ambil di {{ $tokoNama }}</p>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $tokoAlamat }}</p>
                            <p class="text-[11px] text-slate-400">Buka tiap hari 08.00–21.00 WIB</p>
                        </div>
                    </div>

                    {{-- 2. Data Pengambil --}}
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-3">
                        <h2 class="text-xs font-bold text-slate-900">Data Pengambil</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="penerima" class="block text-xs font-medium text-slate-700 mb-1">
                                    Nama lengkap <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       id="penerima"
                                       name="penerima"
                                       value="{{ old('penerima', $pelanggan->nama) }}"
                                       required
                                       placeholder="Nama penerima"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm sm:text-xs text-slate-900 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
                                @error('penerima')
                                    <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="telepon" class="block text-xs font-medium text-slate-700 mb-1">
                                    No. WhatsApp <span class="text-rose-500">*</span>
                                </label>
                                <input type="tel"
                                       id="telepon"
                                       name="telepon"
                                       value="{{ old('telepon', $pelanggan->telepon ?? $pelanggan->no_hp ?? '') }}"
                                       required
                                       placeholder="Contoh: 081234567890"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm sm:text-xs text-slate-900 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
                                @error('telepon')
                                    <p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- 3. Daftar Produk --}}
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                        <div class="px-4 sm:px-5 py-3 flex items-center justify-between border-b border-slate-100">
                            <h2 class="text-xs font-bold text-slate-900">Daftar Helm ({{ $totalQty }})</h2>
                            <a href="{{ route('pelanggan.cart') }}" class="text-xs font-semibold text-blue-600 hover:underline">Ubah</a>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach($carts as $item)
                                @php
                                    $itemVariants = $item->varian
                                        ? array_values(array_filter([
                                            ($item->varian->warna && $item->varian->warna !== '-') ? $item->varian->warna : null,
                                            ($item->varian->ukuran && $item->varian->ukuran !== '-') ? $item->varian->ukuran : null,
                                        ]))
                                        : [];
                                @endphp
                                <div class="p-4 sm:px-5 flex items-center gap-3 text-xs">
                                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0">
                                        <img src="{{ $item->helm->gambar_url }}" alt="{{ $item->helm->nama_helm }}" class="w-full h-full object-cover">
                                    </div>
                                    <div class="flex-1 min-w-0 space-y-0.5">
                                        <p class="font-bold text-slate-900 truncate">{{ $item->helm->nama_helm }}</p>
                                        @if(!empty($itemVariants))
                                            <p class="text-[11px] text-slate-500 truncate">
                                                {{ implode(' · ', $itemVariants) }}
                                            </p>
                                        @endif
                                        <p class="text-[11px] text-slate-400 tabular-nums">
                                            {{ $item->qty }} &times; {{ format_rupiah($item->helm->harga_jual ?? 0) }}
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="font-bold text-slate-900 tabular-nums">
                                            {{ format_rupiah(($item->helm->harga_jual ?? 0) * $item->qty) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- 4. Metode Pembayaran & Catatan --}}
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-4">
                        <div class="space-y-2.5">
                            <h2 class="text-xs font-bold text-slate-900">Metode Pembayaran</h2>

                            <div class="space-y-2">
                                <label @click="metode = 'bayar_di_toko'"
                                       class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
                                       :class="metode === 'bayar_di_toko' ? 'border-blue-600 bg-blue-50/20' : 'border-slate-200 hover:border-slate-300'">
                                    <input type="radio" name="metode_bayar" value="bayar_di_toko" x-model="metode" class="mt-0.5 w-4 h-4 text-blue-600 focus:ring-blue-500 border-slate-300">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-xs text-slate-900">Bayar di Toko</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Bayar tunai atau non-tunai di kasir saat ambil helm.</p>
                                    </div>
                                </label>

                                <label @click="metode = 'qris'"
                                       class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
                                       :class="metode === 'qris' ? 'border-blue-600 bg-blue-50/20' : 'border-slate-200 hover:border-slate-300'">
                                    <input type="radio" name="metode_bayar" value="qris" x-model="metode" class="mt-0.5 w-4 h-4 text-blue-600 focus:ring-blue-500 border-slate-300">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-xs text-slate-900">QRIS</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Minta QRIS resmi ke kasir via Chat Toko lalu unggah bukti bayar.</p>
                                    </div>
                                </label>

                                <label @click="metode = 'transfer'"
                                       class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors"
                                       :class="metode === 'transfer' ? 'border-blue-600 bg-blue-50/20' : 'border-slate-200 hover:border-slate-300'">
                                    <input type="radio" name="metode_bayar" value="transfer" x-model="metode" class="mt-0.5 w-4 h-4 text-blue-600 focus:ring-blue-500 border-slate-300">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-xs text-slate-900">Transfer Bank BCA</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Transfer ke BCA 123-456-7890 a.n. Bayeng Putra Helm.</p>
                                    </div>
                                </label>
                            </div>
                            @error('metode_bayar')
                                <p class="text-rose-500 text-[11px]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-3 border-t border-slate-100 space-y-1.5">
                            <label for="catatan" class="block text-xs font-semibold text-slate-700">
                                Catatan <span class="font-normal text-slate-400">(opsional)</span>
                            </label>
                            <input type="text"
                                   id="catatan"
                                   name="catatan"
                                   maxlength="255"
                                   value="{{ old('catatan') }}"
                                   placeholder="Catatan tambahan untuk kasir..."
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm sm:text-xs text-slate-900 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
                        </div>
                    </div>

                </div>

                {{-- Kolom Kanan Sticky Desktop: Ringkasan Belanja --}}
                <aside class="hidden lg:block bh-pdp-sticky">
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 space-y-4 shadow-2xs">
                        <h2 class="text-xs font-bold text-slate-900">Ringkasan Belanja</h2>

                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between text-slate-600">
                                <span>Total harga ({{ $totalQty }} helm)</span>
                                <span class="font-medium text-slate-900 tabular-nums">{{ format_rupiah($total) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-slate-600">
                                <span>Metode bayar</span>
                                <span class="font-semibold text-slate-800" x-text="metode === 'bayar_di_toko' ? 'Bayar di Toko' : (metode === 'qris' ? 'QRIS' : 'Transfer BCA')">Bayar di Toko</span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-baseline justify-between">
                            <span class="text-xs font-bold text-slate-900">Total tagihan</span>
                            <span class="text-lg font-extrabold text-slate-900 tabular-nums">
                                {{ format_rupiah($total) }}
                            </span>
                        </div>

                        <button type="submit"
                                :disabled="submitting"
                                class="w-full h-10 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 text-white font-bold text-xs shadow-sm active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed">
                            <span x-show="!submitting">Buat Pesanan</span>
                            <span x-show="submitting" x-cloak class="inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                                <span>Memproses...</span>
                            </span>
                        </button>
                    </div>
                </aside>

            </div>
        </form>

        {{-- Sticky Action Bar Bawah Mobile & Tablet (< lg) --}}
        <div class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 px-3.5 py-2.5 bh-sticky-bottom flex items-center justify-between gap-3 shadow-lg">
            <div class="min-w-0">
                <span class="text-[10px] text-slate-500 block leading-tight">Total tagihan</span>
                <span class="text-sm font-extrabold text-slate-900 leading-tight tabular-nums">
                    {{ format_rupiah($total) }}
                </span>
            </div>

            <button type="button"
                    @click="submitCheckout()"
                    :disabled="submitting"
                    class="h-10 px-6 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 text-white font-bold text-xs shadow-sm active:scale-95 transition-all flex items-center justify-center gap-1.5 cursor-pointer disabled:cursor-not-allowed shrink-0">
                <span x-show="!submitting">Buat Pesanan</span>
                <span x-show="submitting" x-cloak class="inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                    <span>Memproses...</span>
                </span>
            </button>
        </div>

    </div>
</div>
@endsection
