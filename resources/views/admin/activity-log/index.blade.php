@extends('layouts.admin')

@section('title', 'Riwayat Aktivitas')
@section('page-title', 'Riwayat Aktivitas')

@section('content')
@php
    $searchVal    = trim((string) request('search', ''));
    $startDateVal = $startDate ?? request('start_date', request('date_from', ''));
    $endDateVal   = $endDate ?? request('end_date', request('date_to', ''));
    $hasFilter    = $searchVal !== '' || request()->filled('action') || !empty($startDateVal) || !empty($endDateVal);
@endphp

<div class="space-y-4 max-w-5xl mx-auto">

    {{-- 1. Filter Bar --}}
    <div class="bg-white p-3.5 sm:p-4 rounded-xl border border-slate-200/90 shadow-2xs">
        <form method="GET" action="{{ route('admin.activity-log.index') }}" class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 text-xs items-end">
            {{-- Cari --}}
            <div class="col-span-2 sm:col-span-3 space-y-1">
                <label for="log_search" class="block text-[11px] font-semibold text-slate-600">Cari</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                    </span>
                    <input type="text"
                           id="log_search"
                           name="search"
                           value="{{ $searchVal }}"
                           placeholder="Nama, kode pesanan, catatan..."
                           class="w-full h-9 pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:border-slate-900 transition-colors">
                </div>
            </div>

            {{-- Jenis Aktivitas --}}
            <div class="col-span-2 sm:col-span-3 space-y-1">
                <label for="log_action" class="block text-[11px] font-semibold text-slate-600">Aktivitas</label>
                <select id="log_action"
                        name="action"
                        class="w-full h-9 px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:border-slate-900 cursor-pointer">
                    <option value="">Semua Aktivitas</option>
                    @foreach ($actions as $act)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>
                            {{ \App\Models\ActivityLog::labelForAction($act) }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Dari Tanggal --}}
            <div class="col-span-1 sm:col-span-2 space-y-1">
                <label for="log_start" class="block text-[11px] font-semibold text-slate-600">Dari</label>
                <input type="date"
                       id="log_start"
                       name="start_date"
                       value="{{ $startDateVal }}"
                       class="w-full h-9 px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-slate-900">
            </div>

            {{-- Sampai Tanggal --}}
            <div class="col-span-1 sm:col-span-2 space-y-1">
                <label for="log_end" class="block text-[11px] font-semibold text-slate-600">Sampai</label>
                <input type="date"
                       id="log_end"
                       name="end_date"
                       value="{{ $endDateVal }}"
                       class="w-full h-9 px-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-slate-900">
            </div>

            {{-- Tombol Aksi --}}
            <div class="col-span-2 sm:col-span-2 flex items-center gap-1.5">
                <button type="submit"
                        class="flex-1 h-9 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs inline-flex items-center justify-center gap-1.5 shadow-2xs transition-colors cursor-pointer">
                    <i class="fa-solid fa-filter text-[10px]"></i>
                    <span>Terapkan</span>
                </button>

                @if($hasFilter)
                    <a href="{{ route('admin.activity-log.index') }}"
                       title="Reset Filter"
                       aria-label="Reset Filter"
                       class="h-9 w-9 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center transition-colors shrink-0">
                        <i class="fa-solid fa-rotate-left text-xs"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- 2. Daftar Aktivitas --}}
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 text-xs bg-slate-50/50">
            <span class="font-semibold text-slate-700 tabular-nums">
                {{ number_format($logs->total(), 0, ',', '.') }} aktivitas{{ $hasFilter ? ' ditemukan' : '' }}
            </span>

            @if($logs->lastPage() > 1)
                <span class="text-slate-400 text-[11px] tabular-nums">
                    Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}
                </span>
            @endif
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($logs as $log)
                @php
                    $act = (string) ($log->action ?? '');
                    $badgeClass = match (true) {
                        in_array($act, ['login_failed', 'login_blocked', 'cancel_pesanan_pelanggan', 'cancel_pesanan'])
                            || str_starts_with($act, 'delete_')
                            => 'bg-rose-50 text-rose-700 border-rose-200/80',
                        in_array($act, ['upload_bukti', 'update_status_pesanan'])
                            => 'bg-amber-50 text-amber-700 border-amber-200/80',
                        in_array($act, ['checkout', 'pickup_completed', 'add_stok'])
                            || str_starts_with($act, 'create_')
                            => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                        str_starts_with($act, 'update_') || str_starts_with($act, 'export_')
                            => 'bg-blue-50 text-blue-700 border-blue-200/80',
                        default
                            => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                @endphp

                <div class="px-4 py-3.5 hover:bg-slate-50/70 transition-colors">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2 flex-wrap min-w-0">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $badgeClass }} shrink-0">
                                {{ $log->aksi_label }}
                            </span>
                            <span class="text-xs sm:text-sm font-semibold text-slate-900">
                                {{ $log->aktor_nama }}
                            </span>
                            <span class="text-[11px] text-slate-400">
                                &middot; {{ $log->aktor_peran }}
                            </span>
                        </div>

                        <span class="text-[11px] sm:text-xs font-medium text-slate-500 tabular-nums whitespace-nowrap shrink-0 pt-0.5">
                            {{ $log->created_at ? $log->created_at->translatedFormat('d M Y, H:i') : '-' }}
                        </span>
                    </div>

                    <div class="mt-1.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1 sm:gap-4">
                        <p class="text-xs text-slate-600 leading-relaxed break-words min-w-0">
                            {{ $log->description ?: '-' }}
                        </p>
                        <div class="text-[11px] text-slate-400 tabular-nums shrink-0 flex items-center gap-1.5 whitespace-nowrap">
                            @if($log->created_at)
                                <span>{{ $log->created_at->diffForHumans() }}</span>
                            @endif
                            @if($log->ip_address)
                                @if($log->created_at)<span>&middot;</span>@endif
                                <span class="font-mono">{{ $log->ip_address }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-12 px-4 text-center text-slate-400 space-y-2">
                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-slate-400">
                        <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    </div>
                    <p class="text-xs font-semibold text-slate-700">
                        {{ $hasFilter ? 'Tidak ada aktivitas yang sesuai filter' : 'Belum ada riwayat aktivitas' }}
                    </p>
                    <p class="text-[11px] text-slate-400">
                        {{ $hasFilter ? 'Coba ubah kata kunci atau rentang tanggal.' : 'Aktivitas login, pesanan, dan perubahan data akan tampil di sini.' }}
                    </p>
                    @if($hasFilter)
                        <div class="pt-1">
                            <a href="{{ route('admin.activity-log.index') }}"
                               class="h-8 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                <span>Reset Filter</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endforelse
        </div>

        @if ($logs->hasPages())
            <div class="p-3 sm:p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $logs->links('partials.pagination-admin') }}
            </div>
        @endif
    </div>

</div>
@endsection
