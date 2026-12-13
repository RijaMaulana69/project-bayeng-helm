@extends('layouts.admin')

@section('title', 'Kategori & Merk')
@section('page-title', 'Kategori & Merk')

@section('content')
@php
    $searchPlaceholder = match($tab) {
        'kategori' => 'Cari kategori...',
        'warna'    => 'Cari warna...',
        default    => 'Cari merk...',
    };
    $kategoriIcons = [
        'fa-solid fa-helmet-safety' => 'Helm',
        'fa-solid fa-motorcycle'    => 'Motor',
        'fa-solid fa-shield-halved' => 'Perisai',
        'fa-solid fa-road'          => 'Jalan',
        'fa-solid fa-bolt'          => 'Sport',
        'fa-solid fa-layer-group'   => 'Lainnya',
    ];
@endphp

<div class="space-y-4 max-w-5xl mx-auto"
     x-data="{
        tab: '{{ $tab }}',
        submitting: false,

        // Delete Modal
        deleteModal: false,
        deleteUrl: '',
        deleteName: '',
        deleteType: '',
        confirmDelete(url, name, type) {
            this.deleteUrl = url;
            this.deleteName = name;
            this.deleteType = type;
            this.submitting = false;
            this.deleteModal = true;
        },

        // Modal Merk
        merkModal: false,
        merkMode: 'add',
        merkNama: '',
        merkDeskripsi: '',
        merkLogoUrl: '',
        merkActionUrl: '{{ route('admin.merk.store') }}',
        openAddMerk() {
            this.merkMode = 'add';
            this.merkNama = '';
            this.merkDeskripsi = '';
            this.merkLogoUrl = '';
            this.merkActionUrl = '{{ route('admin.merk.store') }}';
            this.submitting = false;
            this.merkModal = true;
        },
        openEditMerk(id, nama, deskripsi, logoUrl) {
            this.merkMode = 'edit';
            this.merkNama = nama || '';
            this.merkDeskripsi = deskripsi || '';
            this.merkLogoUrl = logoUrl || '';
            this.merkActionUrl = '{{ url('admin/merk') }}/' + id;
            this.submitting = false;
            this.merkModal = true;
        },

        // Modal Kategori
        kategoriModal: false,
        kategoriMode: 'add',
        kategoriNama: '',
        kategoriDeskripsi: '',
        kategoriIcon: 'fa-solid fa-helmet-safety',
        kategoriActionUrl: '{{ route('admin.kategori.store') }}',
        openAddKategori() {
            this.kategoriMode = 'add';
            this.kategoriNama = '';
            this.kategoriDeskripsi = '';
            this.kategoriIcon = 'fa-solid fa-helmet-safety';
            this.kategoriActionUrl = '{{ route('admin.kategori.store') }}';
            this.submitting = false;
            this.kategoriModal = true;
        },
        openEditKategori(id, nama, deskripsi, icon) {
            this.kategoriMode = 'edit';
            this.kategoriNama = nama || '';
            this.kategoriDeskripsi = deskripsi || '';
            this.kategoriIcon = icon || 'fa-solid fa-helmet-safety';
            this.kategoriActionUrl = '{{ url('admin/kategori') }}/' + id;
            this.submitting = false;
            this.kategoriModal = true;
        },

        // Modal Warna
        warnaModal: false,
        warnaMode: 'add',
        warnaNama: '',
        warnaHex: '#1E293B',
        warnaFinishing: 'glossy',
        warnaActionUrl: '{{ route('admin.warna.store') }}',
        openAddWarna() {
            this.warnaMode = 'add';
            this.warnaNama = '';
            this.warnaHex = '#1E293B';
            this.warnaFinishing = 'glossy';
            this.warnaActionUrl = '{{ route('admin.warna.store') }}';
            this.submitting = false;
            this.warnaModal = true;
        },
        openEditWarna(id, nama, hex, finishing) {
            this.warnaMode = 'edit';
            this.warnaNama = nama || '';
            this.warnaHex = hex || '#1E293B';
            this.warnaFinishing = finishing || 'glossy';
            this.warnaActionUrl = '{{ url('admin/warna') }}/' + id;
            this.submitting = false;
            this.warnaModal = true;
        }
     }">

    {{-- Validasi Form Error --}}
    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-700 space-y-1">
            @foreach ($errors->all() as $err)
                <p class="font-medium">{{ $err }}</p>
            @endforeach
        </div>
    @endif

    {{-- 1. Toolbar: Tab Segmented, Pencarian & Tombol Tambah --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        {{-- Segmented Tabs --}}
        <div class="inline-flex p-1 bg-slate-200/60 rounded-xl overflow-x-auto hide-scrollbar w-full sm:w-auto">
            <a href="{{ route('admin.atribut.index', ['tab' => 'merk']) }}"
               class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-all inline-flex items-center justify-center gap-1.5 {{ $tab === 'merk' ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                <span>Merk</span>
                <span class="text-[11px] tabular-nums {{ $tab === 'merk' ? 'text-slate-500' : 'text-slate-400' }}">({{ number_format($totalMerk, 0, ',', '.') }})</span>
            </a>

            <a href="{{ route('admin.atribut.index', ['tab' => 'kategori']) }}"
               class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-all inline-flex items-center justify-center gap-1.5 {{ $tab === 'kategori' ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                <span>Kategori</span>
                <span class="text-[11px] tabular-nums {{ $tab === 'kategori' ? 'text-slate-500' : 'text-slate-400' }}">({{ number_format($totalKategori, 0, ',', '.') }})</span>
            </a>

            <a href="{{ route('admin.atribut.index', ['tab' => 'warna']) }}"
               class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg text-xs whitespace-nowrap transition-all inline-flex items-center justify-center gap-1.5 {{ $tab === 'warna' ? 'bg-white text-slate-900 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                <span>Warna</span>
                <span class="text-[11px] tabular-nums {{ $tab === 'warna' ? 'text-slate-500' : 'text-slate-400' }}">({{ number_format($totalWarna, 0, ',', '.') }})</span>
            </a>
        </div>

        {{-- Search & Add Button --}}
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <form method="GET" action="{{ route('admin.atribut.index') }}" class="relative flex-1 sm:w-44">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                </span>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="{{ $searchPlaceholder }}"
                       class="w-full h-9 pl-9 pr-8 rounded-xl bg-white border border-slate-200/90 text-xs text-slate-900 placeholder:text-slate-400 shadow-2xs focus:outline-none focus:border-slate-900 transition-colors">
                @if($search)
                    <a href="{{ route('admin.atribut.index', ['tab' => $tab]) }}"
                       aria-label="Hapus pencarian"
                       class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-700">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </a>
                @endif
            </form>

            <button type="button"
                    x-show="tab === 'merk'"
                    @if($tab !== 'merk') x-cloak @endif
                    @click="openAddMerk()"
                    class="h-9 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs inline-flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer shrink-0">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>Tambah Merk</span>
            </button>

            <button type="button"
                    x-show="tab === 'kategori'"
                    @if($tab !== 'kategori') x-cloak @endif
                    @click="openAddKategori()"
                    class="h-9 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs inline-flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer shrink-0">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>Tambah Kategori</span>
            </button>

            <button type="button"
                    x-show="tab === 'warna'"
                    @if($tab !== 'warna') x-cloak @endif
                    @click="openAddWarna()"
                    class="h-9 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs inline-flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer shrink-0">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>Tambah Warna</span>
            </button>
        </div>
    </div>

    {{-- ================= TAB 1: MERK ================= --}}
    @if ($tab === 'merk')
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse ($merks as $m)
                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-lg bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 flex items-center justify-center p-1">
                            @if($m->logo_url)
                                <img src="{{ $m->logo_url }}" alt="{{ $m->nama_merk }}" class="w-full h-full object-contain">
                            @else
                                <span class="font-bold text-slate-600 text-xs tracking-wider">
                                    {{ strtoupper(substr($m->nama_merk, 0, 3)) }}
                                </span>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <h3 class="font-bold text-slate-900 text-xs sm:text-sm truncate">
                                {{ $m->nama_merk }}
                            </h3>
                            @if($m->deskripsi)
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                    {{ $m->deskripsi }}
                                </p>
                            @endif
                            <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                                {{ number_format($m->helms_count, 0, ',', '.') }} produk
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                @click="openEditMerk({{ $m->id_merk }}, @js($m->nama_merk), @js($m->deskripsi), @js($m->logo_url))"
                                class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors cursor-pointer"
                                title="Edit Merk"
                                aria-label="Edit {{ $m->nama_merk }}">
                            <i class="fa-solid fa-pen text-[10px]"></i>
                        </button>
                        <button type="button"
                                @click="confirmDelete('{{ route('admin.merk.destroy', $m->id_merk) }}', @js($m->nama_merk), 'merk')"
                                class="w-8 h-8 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 flex items-center justify-center transition-colors cursor-pointer"
                                title="Hapus Merk"
                                aria-label="Hapus {{ $m->nama_merk }}">
                            <i class="fa-solid fa-trash text-[10px]"></i>
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-xl border border-slate-200/90 py-12 px-4 text-center space-y-1.5">
                    <p class="text-xs font-semibold text-slate-700">
                        {{ $search ? 'Merk tidak ditemukan' : 'Belum ada merk terdaftar' }}
                    </p>
                    <p class="text-[11px] text-slate-400">
                        {{ $search ? 'Coba kata kunci lain atau hapus pencarian.' : 'Klik Tambah Merk untuk menambahkan merk helm.' }}
                    </p>
                </div>
            @endforelse
        </div>

    {{-- ================= TAB 2: KATEGORI ================= --}}
    @elseif ($tab === 'kategori')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @forelse ($kategoris as $k)
                <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 border border-slate-200/70 shrink-0 flex items-center justify-center text-sm">
                            <i class="{{ $k->icon ?: 'fa-solid fa-helmet-safety' }}"></i>
                        </div>

                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-bold text-slate-900 text-xs sm:text-sm">
                                    {{ $k->nama_kategori }}
                                </h3>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600 tabular-nums">
                                    {{ number_format($k->helms_count, 0, ',', '.') }} produk
                                </span>
                            </div>
                            @if($k->deskripsi)
                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                    {{ $k->deskripsi }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                @click="openEditKategori({{ $k->id_kategori }}, @js($k->nama_kategori), @js($k->deskripsi), @js($k->icon))"
                                class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors cursor-pointer"
                                title="Edit Kategori"
                                aria-label="Edit {{ $k->nama_kategori }}">
                            <i class="fa-solid fa-pen text-[10px]"></i>
                        </button>
                        <button type="button"
                                @click="confirmDelete('{{ route('admin.kategori.destroy', $k->id_kategori) }}', @js($k->nama_kategori), 'kategori')"
                                class="w-8 h-8 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 flex items-center justify-center transition-colors cursor-pointer"
                                title="Hapus Kategori"
                                aria-label="Hapus {{ $k->nama_kategori }}">
                            <i class="fa-solid fa-trash text-[10px]"></i>
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-xl border border-slate-200/90 py-12 px-4 text-center space-y-1.5">
                    <p class="text-xs font-semibold text-slate-700">
                        {{ $search ? 'Kategori tidak ditemukan' : 'Belum ada kategori terdaftar' }}
                    </p>
                    <p class="text-[11px] text-slate-400">
                        {{ $search ? 'Coba kata kunci lain atau hapus pencarian.' : 'Klik Tambah Kategori untuk mengelompokkan tipe helm.' }}
                    </p>
                </div>
            @endforelse
        </div>

    {{-- ================= TAB 3: WARNA ================= --}}
    @elseif ($tab === 'warna')
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
            @forelse ($warnas as $w)
                @php
                    $finishingLabel = match($w->jenis_finishing) {
                        'doff'     => 'Doff / Matte',
                        'metallic' => 'Metallic',
                        'carbon'   => 'Carbon',
                        'graphic'  => 'Grafis',
                        default    => 'Glossy',
                    };
                    $finishingBadge = match($w->jenis_finishing) {
                        'doff'     => 'bg-slate-100 text-slate-700 border-slate-200',
                        'metallic' => 'bg-amber-50 text-amber-800 border-amber-200',
                        'carbon'   => 'bg-zinc-800 text-zinc-200 border-zinc-700',
                        'graphic'  => 'bg-purple-50 text-purple-700 border-purple-200',
                        default    => 'bg-blue-50 text-blue-700 border-blue-100',
                    };
                @endphp
                <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full border border-slate-200 shadow-2xs shrink-0"
                             style="background-color: {{ $w->kode_hex ?: '#1e293b' }};">
                        </div>

                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-900 text-xs sm:text-sm truncate">
                                {{ $w->nama_warna }}
                            </h3>
                            <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                <span class="font-mono text-[10px] text-slate-500 font-semibold uppercase">
                                    {{ $w->kode_hex ?: '#1E293B' }}
                                </span>
                                <span class="text-slate-300">&middot;</span>
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold border {{ $finishingBadge }}">
                                    {{ $finishingLabel }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button"
                                @click="openEditWarna({{ $w->id_warna }}, @js($w->nama_warna), @js($w->kode_hex), @js($w->jenis_finishing))"
                                class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors cursor-pointer"
                                title="Edit Warna"
                                aria-label="Edit {{ $w->nama_warna }}">
                            <i class="fa-solid fa-pen text-[10px]"></i>
                        </button>
                        <button type="button"
                                @click="confirmDelete('{{ route('admin.warna.destroy', $w->id_warna) }}', @js($w->nama_warna), 'warna')"
                                class="w-8 h-8 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 flex items-center justify-center transition-colors cursor-pointer"
                                title="Hapus Warna"
                                aria-label="Hapus {{ $w->nama_warna }}">
                            <i class="fa-solid fa-trash text-[10px]"></i>
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-xl border border-slate-200/90 py-12 px-4 text-center space-y-1.5">
                    <p class="text-xs font-semibold text-slate-700">
                        {{ $search ? 'Warna tidak ditemukan' : 'Belum ada warna terdaftar' }}
                    </p>
                    <p class="text-[11px] text-slate-400">
                        {{ $search ? 'Coba kata kunci lain atau hapus pencarian.' : 'Klik Tambah Warna untuk membuat daftar warna helm.' }}
                    </p>
                </div>
            @endforelse
        </div>
    @endif

    {{-- ================= MODAL TAMBAH / EDIT MERK ================= --}}
    <div x-show="merkModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="merkModal = false">
        <div class="bg-white w-full max-w-md rounded-2xl border border-slate-200 shadow-xl overflow-hidden"
             @click.outside="merkModal = false">
            <div class="px-4 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
                <h3 class="font-bold text-slate-900 text-sm" x-text="merkMode === 'add' ? 'Tambah Merk' : 'Edit Merk'"></h3>
                <button type="button" @click="merkModal = false" class="text-slate-400 hover:text-slate-600 text-xs p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form :action="merkActionUrl"
                  method="POST"
                  enctype="multipart/form-data"
                  @submit="submitting = true"
                  class="p-4 space-y-4 text-xs">
                @csrf
                <template x-if="merkMode === 'edit'">
                    @method('PUT')
                </template>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-slate-700">
                        Nama Merk <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="nama_merk"
                           x-model="merkNama"
                           required
                           placeholder="Contoh: KYT, NHK, INK"
                           class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors">
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-slate-700">
                        Deskripsi
                    </label>
                    <input type="text"
                           name="deskripsi"
                           x-model="merkDeskripsi"
                           placeholder="Keterangan singkat (opsional)"
                           class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors">
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-slate-700">
                        Logo Merk
                    </label>
                    <div class="flex items-center gap-3">
                        <template x-if="merkMode === 'edit' && merkLogoUrl">
                            <div class="w-10 h-10 rounded-lg border border-slate-200 bg-slate-50 p-1 flex items-center justify-center shrink-0 overflow-hidden">
                                <img :src="merkLogoUrl" alt="Logo saat ini" class="w-full h-full object-contain">
                            </div>
                        </template>
                        <input type="file"
                               name="logo"
                               accept="image/png,image/jpeg,image/webp"
                               class="w-full text-xs text-slate-500 file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-900 file:text-white hover:file:bg-slate-800 file:cursor-pointer cursor-pointer border border-slate-200 rounded-xl p-1.5">
                    </div>
                    <p class="text-[11px] text-slate-400">JPG, PNG, atau WebP &middot; Maks. 2 MB (opsional)</p>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button type="button"
                            @click="merkModal = false"
                            class="h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="submitting"
                            :class="submitting ? 'opacity-60 cursor-not-allowed' : 'hover:bg-slate-800 cursor-pointer'"
                            class="h-9 px-4 rounded-xl bg-slate-900 text-white font-semibold transition-colors">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ================= MODAL TAMBAH / EDIT KATEGORI ================= --}}
    <div x-show="kategoriModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="kategoriModal = false">
        <div class="bg-white w-full max-w-md rounded-2xl border border-slate-200 shadow-xl overflow-hidden"
             @click.outside="kategoriModal = false">
            <div class="px-4 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
                <h3 class="font-bold text-slate-900 text-sm" x-text="kategoriMode === 'add' ? 'Tambah Kategori' : 'Edit Kategori'"></h3>
                <button type="button" @click="kategoriModal = false" class="text-slate-400 hover:text-slate-600 text-xs p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form :action="kategoriActionUrl"
                  method="POST"
                  @submit="submitting = true"
                  class="p-4 space-y-4 text-xs">
                @csrf
                <template x-if="kategoriMode === 'edit'">
                    @method('PUT')
                </template>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-slate-700">
                        Nama Kategori <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="nama_kategori"
                           x-model="kategoriNama"
                           required
                           placeholder="Contoh: Full Face, Half Face, Retro"
                           class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors">
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-slate-700">
                        Deskripsi
                    </label>
                    <textarea name="deskripsi"
                              x-model="kategoriDeskripsi"
                              rows="2"
                              placeholder="Keterangan singkat kategori (opsional)"
                              class="w-full p-3 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors leading-relaxed"></textarea>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-slate-700">
                        Ikon
                    </label>
                    <input type="hidden" name="icon" x-model="kategoriIcon">
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($kategoriIcons as $iconClass => $iconLabel)
                            <button type="button"
                                    @click="kategoriIcon = '{{ $iconClass }}'"
                                    :class="kategoriIcon === '{{ $iconClass }}' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                    class="h-9 px-2.5 rounded-xl border text-xs font-medium inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                <i class="{{ $iconClass }} text-xs"></i>
                                <span>{{ $iconLabel }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button type="button"
                            @click="kategoriModal = false"
                            class="h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="submitting"
                            :class="submitting ? 'opacity-60 cursor-not-allowed' : 'hover:bg-slate-800 cursor-pointer'"
                            class="h-9 px-4 rounded-xl bg-slate-900 text-white font-semibold transition-colors">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ================= MODAL TAMBAH / EDIT WARNA ================= --}}
    <div x-show="warnaModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="warnaModal = false">
        <div class="bg-white w-full max-w-md rounded-2xl border border-slate-200 shadow-xl overflow-hidden"
             @click.outside="warnaModal = false">
            <div class="px-4 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
                <h3 class="font-bold text-slate-900 text-sm" x-text="warnaMode === 'add' ? 'Tambah Warna' : 'Edit Warna'"></h3>
                <button type="button" @click="warnaModal = false" class="text-slate-400 hover:text-slate-600 text-xs p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form :action="warnaActionUrl"
                  method="POST"
                  @submit="submitting = true"
                  class="p-4 space-y-4 text-xs">
                @csrf
                <template x-if="warnaMode === 'edit'">
                    @method('PUT')
                </template>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-slate-700">
                        Nama Warna <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="nama_warna"
                           x-model="warnaNama"
                           required
                           placeholder="Contoh: Hitam Doff, Nardo Grey"
                           class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="space-y-1.5">
                        <label class="block font-semibold text-slate-700">
                            Kode Warna <span class="text-rose-500">*</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input type="color"
                                   x-model="warnaHex"
                                   class="w-10 h-10 p-0.5 rounded-xl border border-slate-200 bg-white cursor-pointer shrink-0">
                            <input type="text"
                                   name="kode_hex"
                                   x-model="warnaHex"
                                   required
                                   placeholder="#1E293B"
                                   class="w-full h-10 px-3 bg-white border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-900 uppercase focus:outline-none focus:border-slate-900">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block font-semibold text-slate-700">
                            Finishing <span class="text-rose-500">*</span>
                        </label>
                        <select name="jenis_finishing"
                                x-model="warnaFinishing"
                                required
                                class="w-full h-10 px-3 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-800 focus:outline-none focus:border-slate-900 cursor-pointer">
                            <option value="glossy">Glossy</option>
                            <option value="doff">Doff / Matte</option>
                            <option value="metallic">Metallic</option>
                            <option value="carbon">Carbon</option>
                            <option value="graphic">Grafis</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button type="button"
                            @click="warnaModal = false"
                            class="h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="submitting"
                            :class="submitting ? 'opacity-60 cursor-not-allowed' : 'hover:bg-slate-800 cursor-pointer'"
                            class="h-9 px-4 rounded-xl bg-slate-900 text-white font-semibold transition-colors">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ================= MODAL KONFIRMASI HAPUS ================= --}}
    <div x-show="deleteModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="deleteModal = false">
        <div class="bg-white w-full max-w-sm rounded-2xl border border-slate-200 shadow-xl p-5 space-y-4"
             @click.outside="deleteModal = false">
            <div class="space-y-1.5">
                <h3 class="font-bold text-slate-900 text-sm">Hapus <span x-text="deleteType"></span>?</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Data <span class="font-semibold text-slate-800" x-text="deleteName"></span> akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.
                </p>
            </div>

            <form :action="deleteUrl"
                  method="POST"
                  @submit="submitting = true"
                  class="flex items-center justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button"
                        @click="deleteModal = false"
                        class="h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        :disabled="submitting"
                        :class="submitting ? 'opacity-60 cursor-not-allowed' : 'hover:bg-rose-700 cursor-pointer'"
                        class="h-9 px-4 rounded-xl bg-rose-600 text-white text-xs font-semibold shadow-2xs transition-colors">
                    <span x-text="submitting ? 'Menghapus...' : 'Ya, Hapus'">Ya, Hapus</span>
                </button>
            </form>
        </div>
    </div>

</div>
@endsection
