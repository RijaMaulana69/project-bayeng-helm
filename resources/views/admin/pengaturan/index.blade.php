@extends('layouts.admin')

@section('title', 'Pengaturan')
@section('page-title', 'Pengaturan')

@section('content')
<div class="max-w-2xl mx-auto">

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden"
         x-data="{
             namaToko: @js(old('nama_toko', $toko->nama_toko ?? '')),
             previewUrl: null,
             logoError: '',
             submitting: false,
             previewImage(e) {
                 const file = e.target.files[0];
                 this.logoError = '';
                 if (!file) {
                     this.previewUrl = null;
                     return;
                 }
                 const allowed = ['image/jpeg', 'image/png', 'image/webp'];
                 if (!allowed.includes(file.type)) {
                     this.logoError = 'Format logo harus JPG, PNG, atau WebP.';
                     this.clearImage();
                     return;
                 }
                 if (file.size > 2 * 1024 * 1024) {
                     this.logoError = 'Ukuran logo maksimal 2 MB.';
                     this.clearImage();
                     return;
                 }
                 const reader = new FileReader();
                 reader.onload = (ev) => { this.previewUrl = ev.target.result; };
                 reader.readAsDataURL(file);
             },
             clearImage() {
                 this.previewUrl = null;
                 const input = document.getElementById('logo-input');
                 if (input) input.value = '';
             }
         }">

        <form method="POST"
              action="{{ route('admin.pengaturan.update') }}"
              enctype="multipart/form-data"
              @submit="submitting = true">
            @csrf
            @method('PUT')

            {{-- Header Logo & Identitas Toko --}}
            <div class="p-4 sm:p-5 bg-slate-50/60 border-b border-slate-100">
                <div class="flex items-center gap-3.5 sm:gap-4">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-xl border border-slate-200/90 bg-white flex items-center justify-center shrink-0 overflow-hidden p-1.5 shadow-2xs">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="Preview logo toko" class="w-full h-full object-contain">
                        </template>
                        <template x-if="!previewUrl">
                            <div class="w-full h-full flex items-center justify-center">
                                @if ($toko && $toko->logo_url)
                                    <img src="{{ $toko->logo_url }}" alt="{{ $toko->nama_toko ?? 'Logo toko' }}" class="w-full h-full object-contain">
                                @else
                                    <span class="text-xs font-bold text-slate-400">BH</span>
                                @endif
                            </div>
                        </template>
                    </div>

                    <div class="min-w-0 flex-1 space-y-1.5">
                        <p class="text-sm font-bold text-slate-900 truncate" x-text="namaToko || 'Bayeng Putra Helm'">
                            {{ $toko->nama_toko ?? 'Bayeng Putra Helm' }}
                        </p>

                        <div class="flex items-center gap-2 flex-wrap">
                            <label for="logo-input"
                                   class="h-8 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shadow-2xs transition-colors cursor-pointer">
                                <i class="fa-solid fa-camera text-[10px] text-slate-400"></i>
                                <span>Ubah Logo</span>
                            </label>

                            <button type="button"
                                    x-show="previewUrl"
                                    x-cloak
                                    @click="clearImage(); logoError = ''"
                                    class="h-8 px-2.5 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-medium inline-flex items-center transition-colors cursor-pointer">
                                Batal
                            </button>

                            <span class="text-[11px] text-slate-400">
                                JPG, PNG, WebP &middot; Maks. 2 MB
                            </span>
                        </div>
                    </div>
                </div>

                <input type="file"
                       id="logo-input"
                       name="logo"
                       accept="image/jpeg,image/png,image/webp"
                       @change="previewImage"
                       class="hidden">

                <p x-show="logoError" x-cloak x-text="logoError" class="mt-2 text-[11px] text-rose-600 font-medium"></p>
                @error('logo')
                    <p class="mt-2 text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Form Informasi Toko --}}
            <div class="p-4 sm:p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Nama Toko --}}
                    <div class="space-y-1.5">
                        <label for="nama_toko" class="block text-xs font-semibold text-slate-700">
                            Nama Toko <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="nama_toko"
                               name="nama_toko"
                               x-model="namaToko"
                               value="{{ old('nama_toko', $toko->nama_toko ?? '') }}"
                               required
                               placeholder="Bayeng Putra Helm"
                               class="w-full h-10 px-3.5 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors @error('nama_toko') border-rose-300 ring-1 ring-rose-400 @enderror">
                        @error('nama_toko')
                            <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Nomor Telepon --}}
                    <div class="space-y-1.5">
                        <label for="telepon" class="block text-xs font-semibold text-slate-700">
                            Telepon <span class="text-rose-500">*</span>
                        </label>
                        <input type="text"
                               id="telepon"
                               name="telepon"
                               inputmode="tel"
                               value="{{ old('telepon', $toko->telepon ?? '') }}"
                               required
                               placeholder="089664269624"
                               class="w-full h-10 px-3.5 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors tabular-nums @error('telepon') border-rose-300 ring-1 ring-rose-400 @enderror">
                        @error('telepon')
                            <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Alamat Toko --}}
                <div class="space-y-1.5">
                    <label for="alamat" class="block text-xs font-semibold text-slate-700">
                        Alamat Toko <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="alamat"
                              name="alamat"
                              rows="3"
                              required
                              placeholder="Jl. RE Martadinata No.49, Cijoho, Kuningan, Jawa Barat"
                              class="w-full p-3 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors leading-relaxed @error('alamat') border-rose-300 ring-1 ring-rose-400 @enderror">{{ old('alamat', $toko->alamat ?? '') }}</textarea>
                    @error('alamat')
                        <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Footer Aksi --}}
            <div class="px-4 py-3.5 sm:px-5 bg-slate-50/60 border-t border-slate-100 flex items-center justify-end">
                <button type="submit"
                        :disabled="submitting"
                        :class="submitting ? 'opacity-60 cursor-not-allowed' : 'hover:bg-slate-800 cursor-pointer'"
                        class="w-full sm:w-auto h-9 px-5 rounded-xl bg-slate-900 text-white font-semibold text-xs inline-flex items-center justify-center gap-1.5 shadow-2xs transition-colors">
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
