@extends('layouts.admin')

@section('title', 'Edit Karyawan')
@section('page-title', 'Edit Karyawan')

@section('content')
<div class="max-w-xl mx-auto space-y-3 sm:space-y-4">

    <div>
        <a href="{{ route('admin.user.index') }}"
           class="inline-flex items-center gap-1.5 text-xs text-slate-500 hover:text-slate-900 font-medium transition-colors">
            <i class="fa-solid fa-arrow-left text-[10px]"></i>
            <span>Kembali</span>
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center gap-3.5 bg-slate-50/60">
            <div class="w-11 h-11 rounded-full bg-slate-900 text-white font-bold text-sm flex items-center justify-center shrink-0">
                {{ strtoupper(substr($user->nama_lengkap, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-slate-900 truncate">{{ $user->nama_lengkap }}</h2>
                <p class="text-xs text-slate-500 font-mono truncate">&#64;{{ $user->username }}</p>
            </div>
        </div>

        <form method="POST"
              action="{{ route('admin.user.update', $user->id_user) }}"
              x-data="{
                  showPass: false,
                  updatePass: {{ $errors->has('password') ? 'true' : 'false' }},
                  newPass: '',
                  confirmPass: '',
                  submitting: false
              }"
              @submit="submitting = true"
              class="p-4 sm:p-5 space-y-4 text-xs">
            @csrf
            @method('PUT')

            {{-- Username (Read-only) --}}
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700">Username</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 font-mono text-xs">&#64;</span>
                    <input type="text"
                           value="{{ $user->username }}"
                           readonly
                           tabindex="-1"
                           class="w-full h-10 pl-8 pr-10 rounded-xl bg-slate-50 border border-slate-200 font-mono text-xs sm:text-sm text-slate-500 cursor-not-allowed select-none focus:outline-none">
                    <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 text-xs" title="Username tidak dapat diubah">
                        <i class="fa-solid fa-lock text-[11px]"></i>
                    </span>
                </div>
            </div>

            {{-- Nama Lengkap & Peran --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="nama_lengkap"
                           name="nama_lengkap"
                           value="{{ old('nama_lengkap', $user->nama_lengkap) }}"
                           required
                           placeholder="Nama lengkap karyawan"
                           class="w-full h-10 px-3.5 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors @error('nama_lengkap') border-rose-300 ring-1 ring-rose-400 @enderror">
                    @error('nama_lengkap')
                        <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="id_role" class="block text-xs font-semibold text-slate-700">
                        Peran <span class="text-rose-500">*</span>
                    </label>
                    <select id="id_role"
                            name="id_role"
                            required
                            class="w-full h-10 px-3 rounded-xl bg-white border border-slate-200 font-medium text-xs sm:text-sm text-slate-900 focus:outline-none focus:border-slate-900 cursor-pointer @error('id_role') border-rose-300 ring-1 ring-rose-400 @enderror">
                        @foreach ($roles as $role)
                            <option value="{{ $role->id_role }}" {{ old('id_role', $user->id_role) == $role->id_role ? 'selected' : '' }}>
                                {{ strtolower($role->nama_role) === 'karyawan' ? 'Kasir' : ucfirst($role->nama_role) }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_role')
                        <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Kata Sandi Opsional --}}
            <div class="pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between gap-2 py-1">
                    <div>
                        <span class="block text-xs font-semibold text-slate-700">Kata Sandi</span>
                        <span class="block text-[11px] text-slate-400">Kosongkan bila tidak ingin diganti</span>
                    </div>
                    <button type="button"
                            @click="updatePass = !updatePass; if (!updatePass) { newPass = ''; confirmPass = ''; showPass = false; }"
                            class="text-xs font-semibold text-blue-600 hover:text-blue-700 px-3 py-1.5 rounded-lg hover:bg-blue-50 transition-colors cursor-pointer shrink-0">
                        <span x-text="updatePass ? 'Batal' : 'Ganti Sandi'">Ganti Sandi</span>
                    </button>
                </div>

                <div x-show="updatePass" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3 pt-3 border-t border-slate-100">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-xs font-semibold text-slate-700">
                                Sandi Baru
                            </label>
                            <button type="button"
                                    @click="showPass = !showPass"
                                    class="text-[11px] text-slate-400 hover:text-slate-700 font-medium cursor-pointer">
                                <span x-text="showPass ? 'Sembunyikan' : 'Lihat'">Lihat</span>
                            </button>
                        </div>
                        <input :type="showPass ? 'text' : 'password'"
                               id="password"
                               name="password"
                               x-model="newPass"
                               :disabled="!updatePass"
                               autocomplete="new-password"
                               placeholder="Minimal 8 karakter"
                               class="w-full h-10 px-3.5 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors @error('password') border-rose-300 ring-1 ring-rose-400 @enderror">
                        @error('password')
                            <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-700">
                            Ulangi Sandi Baru
                        </label>
                        <input :type="showPass ? 'text' : 'password'"
                               id="password_confirmation"
                               name="password_confirmation"
                               x-model="confirmPass"
                               :disabled="!updatePass"
                               autocomplete="new-password"
                               placeholder="Ketik ulang sandi"
                               class="w-full h-10 px-3.5 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-slate-900 transition-colors">
                    </div>
                </div>
            </div>

            {{-- Footer Aksi --}}
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                <a href="{{ route('admin.user.index') }}"
                   class="h-9 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold inline-flex items-center justify-center transition-colors">
                    Batal
                </a>
                <button type="submit"
                        :disabled="submitting"
                        :class="submitting ? 'opacity-60 cursor-not-allowed' : 'hover:bg-slate-800 cursor-pointer'"
                        class="h-9 px-5 rounded-xl bg-slate-900 text-white font-semibold inline-flex items-center justify-center shadow-2xs transition-colors">
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
