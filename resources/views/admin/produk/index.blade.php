@extends('layouts.admin')

@section('title', 'Produk')
@section('page-title', 'Produk')

@section('content')
<div class="space-y-4 w-full"
     x-data="{
        deleteModal: false,
        deleteUrl: '',
        deleteName: '',
        submittingDelete: false,
        confirmDelete(url, name) {
            this.deleteUrl = url;
            this.deleteName = name;
            this.submittingDelete = false;
            this.deleteModal = true;
        }
     }">

    {{-- 1. Toolbar Atas: Segmented Tabs & Tombol Tambah --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="inline-flex p-1 bg-slate-200/60 rounded-xl w-full sm:w-auto">
            <a href="{{ route('admin.produk.index') }}" wire:navigate
               class="flex-1 sm:flex-none px-3.5 py-1.5 rounded-lg text-xs whitespace-nowrap transition-all inline-flex items-center justify-center gap-1.5 {{ $tab === 'produk' ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                <span>Daftar Produk</span>
                <span class="text-[11px] tabular-nums {{ $tab === 'produk' ? 'text-slate-500' : 'text-slate-400' }}">({{ number_format($totalProduk, 0, ',', '.') }})</span>
            </a>

            <a href="{{ route('admin.produk.index', ['tab' => 'barang-masuk']) }}" wire:navigate
               class="flex-1 sm:flex-none px-3.5 py-1.5 rounded-lg text-xs whitespace-nowrap transition-all inline-flex items-center justify-center gap-1.5 {{ $tab === 'barang-masuk' ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                <span>Barang Masuk</span>
                @if(($totalBarangMasuk ?? 0) > 0)
                    <span class="text-[11px] tabular-nums {{ $tab === 'barang-masuk' ? 'text-slate-500' : 'text-slate-400' }}">({{ number_format($totalBarangMasuk, 0, ',', '.') }})</span>
                @endif
            </a>
        </div>

        @if ($tab === 'produk')
            <a href="{{ route('admin.produk.create') }}" wire:navigate
               class="h-9 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-2xs transition-colors shrink-0">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>Tambah Produk</span>
            </a>
        @endif
    </div>

    {{-- ========================================================================= --}}
    {{-- TAB 1: DAFTAR PRODUK                                                      --}}
    {{-- ========================================================================= --}}
    @if ($tab === 'produk')
        <div class="space-y-3">
            {{-- Ringkasan Produk (1 Strip Terpadu) --}}
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="dash-grid-3">
                    <div class="p-3.5 sm:p-4 space-y-1">
                        <p class="text-[11px] sm:text-xs font-medium text-slate-500">Total Produk</p>
                        <p class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums">
                            {{ number_format($totalProduk, 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">model</span>
                        </p>
                        <p class="text-[11px] text-slate-500 truncate tabular-nums">
                            {{ number_format($totalVarian, 0, ',', '.') }} varian &middot; {{ number_format($totalStokFisik, 0, ',', '.') }} pcs
                        </p>
                    </div>

                    <div class="p-3.5 sm:p-4 space-y-1">
                        <p class="text-[11px] sm:text-xs font-medium text-slate-500">Nilai Modal Stok</p>
                        <p class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums truncate">
                            Rp {{ number_format($totalNilaiModal, 0, ',', '.') }}
                        </p>
                        <p class="text-[11px] truncate {{ $belumIsiHppCount > 0 ? 'text-amber-700 font-medium' : 'text-slate-500' }}">
                            @if($belumIsiHppCount > 0)
                                {{ number_format($belumIsiHppCount, 0, ',', '.') }} produk belum diisi modal
                            @else
                                Semua harga modal sudah diisi
                            @endif
                        </p>
                    </div>

                    <div class="p-3.5 sm:p-4 space-y-1">
                        <p class="text-[11px] sm:text-xs font-medium text-slate-500">Perlu Restok</p>
                        <p class="text-lg sm:text-xl font-bold tracking-tight tabular-nums {{ $countPerluRestok > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                            {{ number_format($countPerluRestok, 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">model</span>
                        </p>
                        <p class="text-[11px] text-slate-500 truncate tabular-nums">
                            {{ number_format($habisCount, 0, ',', '.') }} varian habis &middot; {{ number_format($kritisCount, 0, ',', '.') }} menipis
                        </p>
                    </div>
                </div>
            </div>

            {{-- Filter Chips --}}
            @php
                $stockTabs = [
                    ['id' => 'all',          'label' => 'Semua',       'count' => $totalProduk],
                    ['id' => 'kritis_habis', 'label' => 'Perlu Restok','count' => $countPerluRestok],
                    ['id' => 'habis',        'label' => 'Stok Habis',  'count' => $countHabis],
                ];
                if ($belumIsiHppCount > 0) {
                    $stockTabs[] = ['id' => 'tanpa_hpp', 'label' => 'Belum Isi Modal', 'count' => $belumIsiHppCount];
                }
            @endphp
            <div class="hide-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5">
                @foreach($stockTabs as $st)
                    @php
                        $isActive = ($stokFilter === $st['id']) || ($st['id'] === 'all' && (!$stokFilter || $stokFilter === 'all'));
                        $tabParams = array_filter(request()->except(['stok_filter', 'page']));
                        if ($st['id'] !== 'all') {
                            $tabParams['stok_filter'] = $st['id'];
                        }
                    @endphp
                    <a href="{{ route('admin.produk.index', $tabParams) }}" wire:navigate
                       class="px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-colors inline-flex items-center gap-1.5 shrink-0 {{ $isActive ? 'bg-slate-900 text-white font-semibold shadow-2xs' : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200/80 font-medium' }}">
                        <span>{{ $st['label'] }}</span>
                        <span class="text-[11px] tabular-nums {{ $isActive ? 'text-slate-300' : 'text-slate-400' }}">
                            {{ number_format($st['count'], 0, ',', '.') }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Search & Filter Toolbar --}}
            <div class="bg-white p-2.5 sm:p-3 rounded-xl border border-slate-200/90 shadow-2xs">
                <form method="GET" action="{{ route('admin.produk.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 text-xs">
                    @if($stokFilter && $stokFilter !== 'all')
                        <input type="hidden" name="stok_filter" value="{{ $stokFilter }}">
                    @endif

                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari nama helm, merk, warna..."
                               class="w-full h-9 pl-9 pr-8 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-slate-900 transition-colors">
                        @if($search)
                            <a href="{{ route('admin.produk.index', array_filter(['stok_filter' => $stokFilter !== 'all' ? $stokFilter : null, 'merk' => $idMerk, 'kategori' => $idKategori])) }}"
                               class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs"
                               title="Hapus pencarian">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0 flex-wrap sm:flex-nowrap">
                        <select name="merk" onchange="this.form.submit()" class="h-9 px-2.5 text-xs rounded-lg bg-slate-50 border border-slate-200 text-slate-700 focus:bg-white focus:outline-none cursor-pointer">
                            <option value="all">Semua Merk</option>
                            @foreach ($merks as $m)
                                <option value="{{ $m->id_merk }}" {{ $idMerk == $m->id_merk ? 'selected' : '' }}>
                                    {{ $m->nama_merk }}
                                </option>
                            @endforeach
                        </select>

                        <select name="kategori" onchange="this.form.submit()" class="h-9 px-2.5 text-xs rounded-lg bg-slate-50 border border-slate-200 text-slate-700 focus:bg-white focus:outline-none cursor-pointer">
                            <option value="all">Semua Kategori</option>
                            @foreach ($kategoris as $k)
                                <option value="{{ $k->id_kategori }}" {{ $idKategori == $k->id_kategori ? 'selected' : '' }}>
                                    {{ $k->nama_kategori }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="h-9 px-3.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg transition-colors cursor-pointer shrink-0">
                            Cari
                        </button>

                        @if($search || $idMerk || $idKategori || ($stokFilter && $stokFilter !== 'all'))
                            <a href="{{ route('admin.produk.index') }}"
                               class="h-9 w-9 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-slate-800 hover:bg-slate-50 flex items-center justify-center text-xs shrink-0"
                               title="Reset Filter">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($produks->count() > 0)
                {{-- Desktop: Tabel Produk --}}
                <div class="hidden lg:block bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-4">Produk</th>
                                <th class="py-3 px-3">Harga Modal</th>
                                <th class="py-3 px-3">Harga Jual</th>
                                <th class="py-3 px-3">Margin</th>
                                <th class="py-3 px-3">Stok</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($produks as $produk)
                                @php
                                    $isHabis = ($produk->stok <= 0);
                                    $hasCritical = $produk->varians->contains(fn($v) => $v->stok <= 3);
                                    $modal = (float) $produk->harga_awal;
                                    $jual = (float) $produk->harga_jual;
                                    $margin = $jual - $modal;
                                    $marginPct = $jual > 0 ? round(($margin / $jual) * 100) : 0;
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors align-top">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-start gap-3">
                                            <a href="{{ route('katalog.detail', $produk->id_helm) }}"
                                               target="_blank"
                                               title="Lihat di toko"
                                               class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 hover:opacity-80 transition-opacity">
                                                <img src="{{ $produk->gambar_url }}" alt="{{ $produk->nama_helm }}" class="w-full h-full object-cover">
                                            </a>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                                        {{ $produk->merk->nama_merk ?? 'Helm' }}
                                                    </span>
                                                    <span class="text-slate-300 text-[10px]">&bull;</span>
                                                    <span class="text-[10px] text-slate-500 font-medium">
                                                        {{ $produk->kategori->nama_kategori ?? '-' }}
                                                    </span>
                                                </div>
                                                <a href="{{ route('katalog.detail', $produk->id_helm) }}"
                                                   target="_blank"
                                                   class="group font-bold text-slate-900 text-xs sm:text-sm hover:text-blue-600 transition-colors inline-flex items-center gap-1">
                                                    <span>{{ $produk->nama_helm }}</span>
                                                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-slate-300 group-hover:text-blue-600"></i>
                                                </a>
                                                <div class="flex items-center gap-1 flex-wrap mt-1">
                                                    @foreach ($produk->varians->take(3) as $v)
                                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] border {{ $v->stok <= 0 ? 'bg-rose-50 border-rose-200 text-rose-700' : ($v->stok <= 3 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-slate-200/80 text-slate-600') }}">
                                                            {{ $v->warna }} ({{ $v->ukuran }}): <strong>{{ $v->stok }}</strong>
                                                        </span>
                                                    @endforeach
                                                    @if($produk->varians->count() > 3)
                                                        <span class="text-[10px] text-slate-400 font-medium">+{{ $produk->varians->count() - 3 }} lainnya</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        @if($modal > 0)
                                            <span class="font-semibold text-slate-700 tabular-nums">
                                                Rp {{ number_format($modal, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-semibold">
                                                Belum diisi
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <span class="font-bold text-slate-900 tabular-nums">
                                            Rp {{ number_format($jual, 0, ',', '.') }}
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        <div class="space-y-0.5">
                                            <span class="font-bold tabular-nums {{ $margin >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                                {{ $margin < 0 ? '-' : '+' }}Rp {{ number_format(abs($margin), 0, ',', '.') }}
                                            </span>
                                            <div>
                                                <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $margin >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                                    {{ $marginPct }}%
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="py-3.5 px-3 whitespace-nowrap">
                                        @if($isHabis)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200">
                                                Habis
                                            </span>
                                        @elseif($hasCritical)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                                {{ $produk->stok }} pcs
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                                {{ $produk->stok }} pcs
                                            </span>
                                        @endif
                                        <span class="block text-[10px] text-slate-400 mt-1">
                                            {{ $produk->varians_count }} varian
                                        </span>
                                    </td>

                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('admin.produk.edit', $produk->id_helm) }}"
                                               class="h-8 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-2xs transition-colors">
                                                <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                                <span>Edit</span>
                                            </a>
                                            <button type="button"
                                                    @click="confirmDelete('{{ route('admin.produk.destroy', $produk->id_helm) }}', @js($produk->nama_helm))"
                                                    title="Hapus Produk"
                                                    class="w-8 h-8 rounded-lg border border-rose-200 hover:bg-rose-50 text-rose-600 flex items-center justify-center text-xs transition-colors cursor-pointer">
                                                <i class="fa-solid fa-trash text-[10px]"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile: Kartu Produk --}}
                <div class="lg:hidden space-y-2.5">
                    @foreach ($produks as $produk)
                        @php
                            $isHabis = ($produk->stok <= 0);
                            $hasCritical = $produk->varians->contains(fn($v) => $v->stok <= 3);
                            $modal = (float) $produk->harga_awal;
                            $jual = (float) $produk->harga_jual;
                            $margin = $jual - $modal;
                            $marginPct = $jual > 0 ? round(($margin / $jual) * 100) : 0;
                        @endphp
                        <div class="bg-white rounded-xl border border-slate-200/90 p-3 shadow-2xs space-y-2.5" x-data="{ showVariants: false }">
                            <div class="flex items-start gap-3">
                                <a href="{{ route('katalog.detail', $produk->id_helm) }}"
                                   target="_blank"
                                   class="w-13 h-13 rounded-lg bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0">
                                    <img src="{{ $produk->gambar_url }}" alt="{{ $produk->nama_helm }}" class="w-full h-full object-cover">
                                </a>

                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <div class="flex items-center gap-1.5 text-[10px]">
                                        <span class="font-bold text-slate-400 uppercase tracking-wider">{{ $produk->merk->nama_merk ?? 'Helm' }}</span>
                                        <span class="text-slate-300">&bull;</span>
                                        <span class="text-slate-500">{{ $produk->kategori->nama_kategori ?? '-' }}</span>
                                    </div>
                                    <a href="{{ route('katalog.detail', $produk->id_helm) }}"
                                       target="_blank"
                                       class="font-bold text-slate-900 text-xs sm:text-sm truncate block hover:text-blue-600">
                                        {{ $produk->nama_helm }}
                                    </a>
                                </div>

                                <div class="shrink-0 text-right">
                                    @if($isHabis)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200">Habis</span>
                                    @elseif($hasCritical)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">{{ $produk->stok }} pcs</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">{{ $produk->stok }} pcs</span>
                                    @endif
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $produk->varians_count }} varian</span>
                                </div>
                            </div>

                            {{-- Mini Grid Harga --}}
                            <div class="grid grid-cols-3 gap-1.5 p-2 rounded-lg bg-slate-50 border border-slate-100 text-[11px]">
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Modal</span>
                                    @if($modal > 0)
                                        <span class="font-semibold text-slate-700 tabular-nums">Rp {{ number_format($modal, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-amber-600 font-semibold">Belum diisi</span>
                                    @endif
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Harga Jual</span>
                                    <span class="font-bold text-slate-900 tabular-nums">Rp {{ number_format($jual, 0, ',', '.') }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 block">Margin ({{ $marginPct }}%)</span>
                                    <span class="font-bold tabular-nums {{ $margin >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ $margin < 0 ? '-' : '+' }}Rp {{ number_format(abs($margin), 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            <div class="pt-1 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1 flex-wrap flex-1 min-w-0">
                                    @foreach ($produk->varians->take(2) as $v)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] border {{ $v->stok <= 0 ? 'bg-rose-50 border-rose-200 text-rose-700' : ($v->stok <= 3 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-slate-200/80 text-slate-600') }}">
                                            {{ $v->warna }} ({{ $v->ukuran }}): <strong>{{ $v->stok }}</strong>
                                        </span>
                                    @endforeach
                                    @if($produk->varians->count() > 2)
                                        <button type="button" @click="showVariants = !showVariants" class="text-[10px] font-semibold text-blue-600 px-1 cursor-pointer">
                                            <span x-text="showVariants ? 'Tutup' : '+{{ $produk->varians->count() - 2 }} varian'"></span>
                                        </button>
                                    @endif
                                </div>

                                <div class="flex items-center gap-1 shrink-0">
                                    <a href="{{ route('admin.produk.edit', $produk->id_helm) }}"
                                       class="h-7 px-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold inline-flex items-center gap-1">
                                        <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                        <span>Edit</span>
                                    </a>
                                    <button type="button"
                                            @click="confirmDelete('{{ route('admin.produk.destroy', $produk->id_helm) }}', @js($produk->nama_helm))"
                                            class="w-7 h-7 rounded-lg border border-rose-200 hover:bg-rose-50 text-rose-600 flex items-center justify-center text-xs cursor-pointer">
                                        <i class="fa-solid fa-trash text-[10px]"></i>
                                    </button>
                                </div>
                            </div>

                            @if($produk->varians->count() > 2)
                                <div x-show="showVariants" x-cloak class="pt-1 flex items-center gap-1 flex-wrap">
                                    @foreach ($produk->varians->slice(2) as $v)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] border {{ $v->stok <= 0 ? 'bg-rose-50 border-rose-200 text-rose-700' : ($v->stok <= 3 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-slate-200/80 text-slate-600') }}">
                                            {{ $v->warna }} ({{ $v->ukuran }}): <strong>{{ $v->stok }}</strong>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($produks->hasPages())
                    <div class="p-2 sm:p-3 bg-white rounded-xl border border-slate-200/90 shadow-2xs">
                        {{ $produks->onEachSide(1)->links('partials.pagination-admin') }}
                    </div>
                @endif
            @else
                <div class="py-12 px-4 text-center text-slate-400 text-xs bg-white rounded-xl border border-slate-200/90 space-y-1.5">
                    <p class="font-semibold text-slate-700 text-sm">Produk tidak ditemukan</p>
                    <p class="text-xs text-slate-400">Tidak ada produk yang cocok dengan filter atau pencarian saat ini.</p>
                    @if($search || $idMerk || $idKategori || ($stokFilter && $stokFilter !== 'all'))
                        <div class="pt-2">
                            <a href="{{ route('admin.produk.index') }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition-colors">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                <span>Reset Filter</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>

    {{-- ========================================================================= --}}
    {{-- TAB 2: BARANG MASUK                                                       --}}
    {{-- ========================================================================= --}}
    @elseif ($tab === 'barang-masuk')
        @php
            $bmPeriods = [
                'all'        => 'Semua',
                'today'      => 'Hari Ini',
                'yesterday'  => 'Kemarin',
                '7days'      => '7 Hari',
                '30days'     => '30 Hari',
                'this_month' => 'Bulan Ini',
            ];
            $hasBmFilter = ($bmUser !== 'all')
                || ($bmMerk !== 'all')
                || ($bmKategori !== 'all')
                || ($bmPeriod !== 'all')
                || !empty($bmStartDate)
                || !empty($bmEndDate)
                || !empty($search);
        @endphp
        <div class="space-y-3">
            {{-- Ringkasan Barang Masuk (1 Strip Terpadu) --}}
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="dash-grid-3">
                    <div class="p-3.5 sm:p-4 space-y-1">
                        <p class="text-[11px] sm:text-xs font-medium text-slate-500">Unit Masuk</p>
                        <p class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums">
                            {{ number_format($bmKpi['total_unit'], 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">pcs</span>
                        </p>
                    </div>
                    <div class="p-3.5 sm:p-4 space-y-1">
                        <p class="text-[11px] sm:text-xs font-medium text-slate-500">Frekuensi Restok</p>
                        <p class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums">
                            {{ number_format($bmKpi['total_frekuensi'], 0, ',', '.') }} <span class="text-xs font-medium text-slate-400">kali</span>
                        </p>
                    </div>
                    <div class="p-3.5 sm:p-4 space-y-1">
                        <p class="text-[11px] sm:text-xs font-medium text-slate-500">Total Biaya Modal</p>
                        <p class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 tabular-nums">
                            {{ format_rupiah($bmKpi['total_modal']) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Filter & Pencarian Barang Masuk --}}
            <div class="bg-white p-3 rounded-xl border border-slate-200/90 shadow-2xs space-y-2.5">
                {{-- Filter Periode Cepat --}}
                <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-0.5">
                    @foreach ($bmPeriods as $pKey => $pLabel)
                        @php
                            $isPeriodActive = ($bmPeriod === $pKey);
                            $periodParams = array_filter([
                                'tab'         => 'barang-masuk',
                                'period'      => $pKey !== 'all' ? $pKey : null,
                                'user_id'     => $bmUser !== 'all' ? $bmUser : null,
                                'id_merk'     => $bmMerk !== 'all' ? $bmMerk : null,
                                'id_kategori' => $bmKategori !== 'all' ? $bmKategori : null,
                                'search'      => $search ?: null,
                            ]);
                        @endphp
                        <a href="{{ route('admin.produk.index', $periodParams) }}"
                           class="px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-colors shrink-0 {{ $isPeriodActive ? 'bg-slate-900 text-white font-semibold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900 font-medium' }}">
                            {{ $pLabel }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('admin.produk.index') }}" class="space-y-2 text-xs">
                    <input type="hidden" name="tab" value="barang-masuk">
                    @if ($bmPeriod !== 'all' && $bmPeriod !== 'custom')
                        <input type="hidden" name="period" value="{{ $bmPeriod }}">
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                        <select name="user_id"
                                onchange="this.form.submit()"
                                class="h-9 px-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900">
                            <option value="all" {{ $bmUser === 'all' ? 'selected' : '' }}>Semua Petugas</option>
                            @foreach ($petugasUsers as $u)
                                <option value="{{ $u->id_user }}" {{ (string) $bmUser === (string) $u->id_user ? 'selected' : '' }}>
                                    {{ $u->nama_lengkap ?? $u->username }}
                                </option>
                            @endforeach
                        </select>

                        <select name="id_merk"
                                onchange="this.form.submit()"
                                class="h-9 px-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900">
                            <option value="all" {{ $bmMerk === 'all' ? 'selected' : '' }}>Semua Merk</option>
                            @foreach ($merks as $merk)
                                <option value="{{ $merk->id_merk }}" {{ (string) $bmMerk === (string) $merk->id_merk ? 'selected' : '' }}>
                                    {{ $merk->nama_merk }}
                                </option>
                            @endforeach
                        </select>

                        <select name="id_kategori"
                                onchange="this.form.submit()"
                                class="h-9 px-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900">
                            <option value="all" {{ $bmKategori === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                            @foreach ($kategoris as $kat)
                                <option value="{{ $kat->id_kategori }}" {{ (string) $bmKategori === (string) $kat->id_kategori ? 'selected' : '' }}>
                                    {{ $kat->nama_kategori }}
                                </option>
                            @endforeach
                        </select>

                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="date"
                                   name="start_date"
                                   value="{{ $bmStartDate }}"
                                   title="Tanggal mulai"
                                   class="h-9 px-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900">
                            <input type="date"
                                   name="end_date"
                                   value="{{ $bmEndDate }}"
                                   title="Tanggal selesai"
                                   class="h-9 px-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-700 focus:bg-white focus:outline-none focus:border-slate-900">
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-magnifying-glass text-xs"></i>
                            </span>
                            <input type="text"
                                   name="search"
                                   value="{{ $search }}"
                                   placeholder="Cari produk, merk, warna, keterangan, atau petugas..."
                                   class="w-full h-9 pl-9 pr-8 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-slate-900 transition-colors">
                            @if ($search)
                                <a href="{{ route('admin.produk.index', array_filter(['tab' => 'barang-masuk', 'period' => $bmPeriod !== 'all' && $bmPeriod !== 'custom' ? $bmPeriod : null, 'user_id' => $bmUser !== 'all' ? $bmUser : null, 'id_merk' => $bmMerk !== 'all' ? $bmMerk : null, 'id_kategori' => $bmKategori !== 'all' ? $bmKategori : null, 'start_date' => $bmStartDate, 'end_date' => $bmEndDate])) }}"
                                   class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs"
                                   title="Hapus pencarian">
                                    <i class="fa-solid fa-xmark"></i>
                                </a>
                            @endif
                        </div>

                        <button type="submit"
                                class="h-9 px-3.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg transition-colors cursor-pointer shrink-0">
                            Terapkan
                        </button>

                        @if ($hasBmFilter)
                            <a href="{{ route('admin.produk.index', ['tab' => 'barang-masuk']) }}"
                               class="h-9 w-9 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-slate-800 hover:bg-slate-50 flex items-center justify-center text-xs shrink-0"
                               title="Reset Filter">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($stok_masuks->count() > 0)
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 text-xs bg-slate-50/50">
                        <span class="font-semibold text-slate-700 tabular-nums">
                            {{ number_format($stok_masuks->total(), 0, ',', '.') }} catatan barang masuk{{ $hasBmFilter ? ' ditemukan' : '' }}
                        </span>
                        @if ($stok_masuks->lastPage() > 1)
                            <span class="text-slate-400 text-[11px] tabular-nums">
                                Halaman {{ $stok_masuks->currentPage() }} dari {{ $stok_masuks->lastPage() }}
                            </span>
                        @endif
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach ($stok_masuks as $stok)
                            @php
                                $helm = $stok->helm;
                                $hargaModalUnit = (float) ($stok->harga_awal ?? 0);
                                $subtotalModal  = (float) $stok->jumlah * $hargaModalUnit;
                            @endphp
                            <div class="px-4 py-3.5 hover:bg-slate-50/70 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-lg bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0">
                                        @if ($helm && $helm->gambar_url)
                                            <img src="{{ $helm->gambar_url }}" alt="{{ $helm->nama_helm }}" class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-slate-400">
                                                <i class="fa-solid fa-helmet-safety text-xs"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            @if ($helm)
                                                <a href="{{ route('admin.produk.edit', $helm->id_helm) }}"
                                                   class="font-semibold text-slate-900 hover:text-blue-600 text-xs sm:text-sm transition-colors">
                                                    {{ $helm->nama_helm }}
                                                </a>
                                            @else
                                                <span class="font-semibold text-slate-500 text-xs sm:text-sm">Produk dihapus</span>
                                            @endif
                                            @if ($helm && $helm->merk)
                                                <span class="text-slate-400 text-[11px] font-medium">&middot; {{ $helm->merk->nama_merk }}</span>
                                            @endif
                                            @if ($helm && $helm->kategori)
                                                <span class="text-slate-400 text-[11px]">&middot; {{ $helm->kategori->nama_kategori }}</span>
                                            @endif
                                        </div>

                                        <p class="text-[11px] sm:text-xs text-slate-600">
                                            <span class="font-medium text-slate-700">{{ $stok->warna }}</span>, {{ $stok->ukuran }}
                                            @if ($stok->keterangan)
                                                <span class="text-slate-300 mx-1">&middot;</span>
                                                <span class="text-slate-500">{{ $stok->keterangan }}</span>
                                            @endif
                                        </p>

                                        <p class="text-[11px] text-slate-400 tabular-nums pt-0.5">
                                            {{ $stok->tgl_masuk ? $stok->tgl_masuk->translatedFormat('d M Y, H:i') : '-' }}
                                            <span class="text-slate-300 mx-1">&middot;</span>
                                            <span>{{ $stok->user->nama_lengkap ?? ($stok->user->username ?? 'Karyawan') }}</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-2 sm:block sm:text-right shrink-0">
                                    <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80 tabular-nums whitespace-nowrap inline-block">
                                        +{{ number_format($stok->jumlah, 0, ',', '.') }} pcs
                                    </span>
                                    <div class="text-right tabular-nums sm:mt-1">
                                        @if ($hargaModalUnit > 0)
                                            <p class="text-xs font-semibold text-slate-800">{{ format_rupiah($subtotalModal) }}</p>
                                            <p class="text-[10px] text-slate-400">{{ format_rupiah($hargaModalUnit) }}/pcs</p>
                                        @else
                                            <p class="text-[11px] text-slate-400">Modal belum diisi</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($stok_masuks->hasPages())
                    <div class="p-2 sm:p-3 bg-white rounded-xl border border-slate-200/90 shadow-2xs">
                        {{ $stok_masuks->onEachSide(1)->links('partials.pagination-admin') }}
                    </div>
                @endif
            @else
                <div class="py-12 px-4 text-center text-slate-400 text-xs bg-white rounded-xl border border-slate-200/90 space-y-1.5">
                    <p class="font-semibold text-slate-700 text-sm">
                        {{ $hasBmFilter ? 'Catatan barang masuk tidak ditemukan' : 'Belum ada catatan barang masuk' }}
                    </p>
                    <p class="text-xs text-slate-400">
                        {{ $hasBmFilter ? 'Coba ubah filter atau kata kunci pencarian.' : 'Penambahan stok produk akan tercatat di sini.' }}
                    </p>
                    @if ($hasBmFilter)
                        <div class="pt-2">
                            <a href="{{ route('admin.produk.index', ['tab' => 'barang-masuk']) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition-colors">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                <span>Reset Filter</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- MODAL KONFIRMASI HAPUS PRODUK (OWNER ONLY)                                --}}
    {{-- ========================================================================= --}}
    <div x-show="deleteModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="deleteModal = false">

        <div class="bg-white w-full max-w-sm rounded-2xl border border-slate-200 shadow-xl p-5 space-y-4"
             @click.outside="deleteModal = false">
            <div class="space-y-1.5">
                <h3 class="font-bold text-slate-900 text-sm">Hapus produk?</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Produk <span class="font-semibold text-slate-800" x-text="deleteName"></span> beserta seluruh variannya akan dihapus dari toko.
                </p>
            </div>

            <form :action="deleteUrl"
                  method="POST"
                  @submit="submittingDelete = true"
                  class="flex items-center justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button"
                        @click="deleteModal = false"
                        class="h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="submittingDelete"
                        :class="submittingDelete ? 'opacity-60 cursor-not-allowed' : 'hover:bg-rose-700 cursor-pointer'"
                        class="h-9 px-4 rounded-xl bg-rose-600 text-white text-xs font-semibold shadow-2xs transition-colors">
                    <span x-text="submittingDelete ? 'Menghapus...' : 'Ya, Hapus'">Ya, Hapus</span>
                </button>
            </form>
        </div>
    </div>

</div>
@endsection
