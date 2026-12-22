@php
    $storeInfo = $store ?? ['nama' => 'Bayeng Putra Helm'];
    $exportParams = $export_params ?? ['jenis_laporan' => $jenis_laporan ?? 'bulanan'];
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pratinjau Laporan - {{ $storeInfo['nama'] }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('admin.laporan._pdf-styles', ['isMpdf' => false])
</head>
<body class="min-h-full bg-slate-100 text-slate-800 antialiased">

    {{-- Bar Aksi Sticky (Responsif HP & Desktop) --}}
    <header class="no-print sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/90 px-3 sm:px-6 py-2.5">
        <div class="mx-auto flex items-center justify-between gap-2.5" style="max-width: 820px;">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('admin.laporan.penjualan', $exportParams) }}"
                   class="h-9 px-2.5 sm:px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shadow-2xs transition-colors shrink-0">
                    <i class="fa-solid fa-arrow-left text-[11px]"></i>
                    <span>Kembali</span>
                </a>

                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-900 truncate">Pratinjau PDF</p>
                    <p class="text-[11px] text-slate-500 truncate">{{ $periode ?? '-' }}</p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <button type="button"
                        onclick="window.print()"
                        class="h-9 w-9 sm:w-auto sm:px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-2xs transition-colors cursor-pointer"
                        title="Cetak lewat browser">
                    <i class="fa-solid fa-print text-[11px] text-slate-500"></i>
                    <span class="hidden sm:inline">Cetak</span>
                </button>

                <a href="{{ route('admin.laporan.export-pdf', array_merge($exportParams, ['download' => 1])) }}"
                   class="h-9 px-3.5 sm:px-4 rounded-xl bg-slate-900 hover:bg-slate-800 active:scale-[0.99] text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-2xs transition-all">
                    <i class="fa-solid fa-download text-[11px]"></i>
                    <span>Unduh PDF</span>
                </a>
            </div>
        </div>
    </header>

    {{-- Kertas Dokumen Laporan --}}
    <main class="preview-shell p-2.5 sm:p-6 lg:py-8">
        <div class="preview-paper mx-auto bg-white border border-slate-200/90 rounded-2xl shadow-sm p-4 sm:p-8 lg:p-10" style="max-width: 820px;">
            @include('admin.laporan._pdf-content', ['isMpdf' => false])
        </div>
    </main>

</body>
</html>
