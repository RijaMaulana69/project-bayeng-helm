@extends('layouts.admin')

@section('title', 'Karyawan')
@section('page-title', 'Karyawan')

@section('content')
<div class="space-y-4 max-w-5xl mx-auto"
     x-data="{
         search: '',
         deleteModal: false,
         deleteUrl: '',
         deleteName: '',
         submittingDelete: false,
         openDelete(url, name) {
             this.deleteUrl = url;
             this.deleteName = name;
             this.submittingDelete = false;
             this.deleteModal = true;
         },
         matches(text) {
             const q = this.search.trim().toLowerCase();
             return !q || text.toLowerCase().includes(q);
         },
         get visibleCount() {
             const q = this.search.trim().toLowerCase();
             const items = this.$refs.userList ? Array.from(this.$refs.userList.querySelectorAll('[data-search]')) : [];
             if (!q) return items.length;
             return items.filter(el => (el.dataset.search || '').toLowerCase().includes(q)).length;
         }
     }">

    {{-- 1. Toolbar Pencarian & Tambah --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="relative flex-1 sm:max-w-sm">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
            </span>
            <input type="text"
                   x-model="search"
                   placeholder="Cari nama atau username..."
                   class="w-full h-9 pl-9 pr-8 rounded-xl bg-white border border-slate-200/90 text-xs text-slate-900 placeholder:text-slate-400 shadow-2xs focus:outline-none focus:border-slate-900 transition-colors">
            <button type="button"
                    x-show="search.length > 0"
                    x-cloak
                    @click="search = ''"
                    aria-label="Hapus pencarian"
                    class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <div class="flex items-center justify-between sm:justify-end gap-3">
            <span class="text-xs font-medium text-slate-500 tabular-nums">
                {{ number_format($users->count(), 0, ',', '.') }} karyawan
            </span>

            <a href="{{ route('admin.user.create') }}"
               class="h-9 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs inline-flex items-center justify-center gap-1.5 shadow-2xs transition-colors shrink-0">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>Tambah Karyawan</span>
            </a>
        </div>
    </div>

    {{-- 2. Daftar Karyawan --}}
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="divide-y divide-slate-100" x-ref="userList">
            @forelse ($users as $u)
                @php
                    $roleLabel = match(strtolower($u->role->nama_role ?? '')) {
                        'karyawan' => 'Kasir',
                        'owner'    => 'Pemilik',
                        default    => ucfirst($u->role->nama_role ?? 'Karyawan'),
                    };
                    $isActiveRecently = $u->last_active && $u->last_active->diffInMinutes(now()) <= 30;
                    $searchText = trim($u->nama_lengkap . ' ' . $u->username . ' ' . $roleLabel);
                @endphp
                <div data-search="{{ $searchText }}"
                     x-show="matches($el.dataset.search || '')"
                     class="px-4 py-3.5 hover:bg-slate-50/70 transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-100 text-slate-700 font-bold text-xs sm:text-sm flex items-center justify-center shrink-0 border border-slate-200/70">
                            {{ strtoupper(substr($u->nama_lengkap, 0, 1)) }}
                        </div>

                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-xs sm:text-sm text-slate-900">
                                    {{ $u->nama_lengkap }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200/70">
                                    {{ $roleLabel }}
                                </span>
                            </div>

                            <div class="text-[11px] sm:text-xs text-slate-500 flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-slate-600">&#64;{{ $u->username }}</span>
                                <span class="text-slate-300">&middot;</span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isActiveRecently ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                    <span>
                                        @if ($u->last_active)
                                            Aktif {{ $u->last_active->diffForHumans() }}
                                        @else
                                            Belum pernah login
                                        @endif
                                    </span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('admin.user.edit', $u->id_user) }}"
                           title="Ubah"
                           aria-label="Ubah {{ $u->nama_lengkap }}"
                           class="h-8 px-2.5 sm:px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                            <i class="fa-solid fa-pen text-[10px]"></i>
                            <span class="hidden sm:inline">Ubah</span>
                        </a>

                        @if ($u->id_user !== auth()->id())
                            <button type="button"
                                    @click="openDelete('{{ route('admin.user.destroy', $u->id_user) }}', @js($u->nama_lengkap))"
                                    title="Hapus"
                                    aria-label="Hapus {{ $u->nama_lengkap }}"
                                    class="h-8 px-2.5 sm:px-3 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-medium inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                <i class="fa-solid fa-trash text-[10px]"></i>
                                <span class="hidden sm:inline">Hapus</span>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-slate-400 space-y-2">
                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-slate-400">
                        <i class="fa-solid fa-users text-sm"></i>
                    </div>
                    <p class="text-xs font-semibold text-slate-700">Belum ada karyawan terdaftar</p>
                    <p class="text-[11px] text-slate-400">Tambahkan akun kasir agar staf gerai bisa login dan memproses pesanan.</p>
                </div>
            @endforelse
        </div>

        @if ($users->isNotEmpty())
            <div x-show="search.trim() !== '' && visibleCount === 0"
                 x-cloak
                 class="py-12 px-4 text-center text-slate-400 space-y-2">
                <p class="text-xs font-semibold text-slate-700">Karyawan tidak ditemukan</p>
                <p class="text-[11px] text-slate-400">Coba periksa kembali nama atau username yang dicari.</p>
            </div>
        @endif
    </div>

    {{-- Modal Konfirmasi Hapus --}}
    <div x-show="deleteModal"
         x-cloak
         class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="deleteModal = false">
        <div class="w-full max-w-sm rounded-2xl bg-white border border-slate-200 shadow-xl p-5 space-y-4"
             @click.outside="deleteModal = false">
            <div class="space-y-1.5">
                <h3 class="text-sm font-bold text-slate-900">Hapus karyawan?</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Akun <span class="font-semibold text-slate-800" x-text="deleteName"></span> akan dihapus permanen dan tidak bisa digunakan untuk login lagi.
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
                        class="h-9 px-4 rounded-xl bg-rose-600 text-white text-xs font-semibold transition-colors">
                    <span x-text="submittingDelete ? 'Menghapus...' : 'Ya, Hapus'">Ya, Hapus</span>
                </button>
            </form>
        </div>
    </div>

</div>
@endsection
