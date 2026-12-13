@php
    $toko          = $pengaturan ?? \App\Models\Toko::first();
    $currentUser   = $user ?? auth()->user();
    $tanggalCetak  = $tanggal_cetak ?? (now()->translatedFormat('d M Y, H:i') . ' WIB');
    $printerName   = $currentUser->nama_lengkap ?? $currentUser->username ?? ($toko->nama_toko ?? 'Admin');

    $sum           = $summary ?? [];
    $monthlyGroups = collect($monthly_groups ?? []);
    $totalPesanan  = (int) ($total_pesanan ?? ($sum['total_pesanan'] ?? 0));
    $totalUnit     = (int) ($total_unit ?? ($sum['total_unit'] ?? 0));
    $totalOmzet    = (float) ($total_omzet ?? ($sum['total_omzet'] ?? 0));
    $totalModal    = (float) ($total_modal ?? ($sum['total_modal'] ?? 0));
    $totalLaba     = (float) ($total_laba ?? ($sum['total_laba'] ?? 0));
    $marginPersen  = (float) ($sum['margin_persen'] ?? ($totalOmzet > 0 ? round(($totalLaba / $totalOmzet) * 100, 1) : 0));
    $aov           = (float) ($sum['aov'] ?? ($totalPesanan > 0 ? $totalOmzet / $totalPesanan : 0));
    $totalTunai    = (float) ($total_tunai ?? ($sum['tunai_total'] ?? 0));
    $totalQris     = (float) ($total_qris ?? ($sum['qris_total'] ?? 0));
    $totalTransfer = (float) ($total_transfer ?? ($sum['transfer_total'] ?? 0));
    $totalLainnya  = (float) ($total_lainnya ?? ($sum['lainnya_total'] ?? 0));
    $unpricedCount = (int) ($sum['unpriced_produk_count'] ?? 0);
    $labaPrefix    = $totalLaba < 0 ? '-' : ($totalLaba > 0 ? '+' : '');
    $labaColor     = $totalLaba < 0 ? '#e11d48' : ($totalLaba > 0 ? '#059669' : '#0f172a');

    if (empty($logo_base64)) {
        $logoCandidates = [];
        if ($toko && !empty($toko->logo)) {
            $logoCandidates[] = public_path($toko->logo);
            $logoCandidates[] = public_path('assets/' . $toko->logo);
            $logoCandidates[] = public_path('uploads/toko/' . $toko->logo);
            $logoCandidates[] = public_path('storage/' . $toko->logo);
        }
        $logoCandidates[] = public_path('assets/logo.png');

        foreach ($logoCandidates as $logoPath) {
            if ($logoPath && is_file($logoPath)) {
                $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp'        => 'image/webp',
                    'gif'         => 'image/gif',
                    default       => 'image/png',
                };
                $logo_base64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
                break;
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan - {{ $toko->nama_toko ?? 'Bayeng Putra Helm' }}</title>
    <style>
        @page {
            margin: 13mm 14mm 13mm 14mm;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Helvetica, 'DejaVu Sans', sans-serif;
            font-size: 8.2pt;
            color: #1e293b;
            line-height: 1.4;
        }

        /* Kop Dokumen */
        .header-wrap {
            padding-bottom: 10px;
            margin-bottom: 14px;
            border-bottom: 1px solid #cbd5e1;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-table {
            border-collapse: collapse;
        }

        .brand-logo {
            width: 34px;
            vertical-align: middle;
        }

        .brand-logo img {
            max-width: 32px;
            max-height: 32px;
            display: block;
            border-radius: 4px;
        }

        .brand-info {
            vertical-align: middle;
            padding-left: 9px;
        }

        .brand-name {
            font-size: 11.5pt;
            font-weight: bold;
            color: #0f172a;
        }

        .brand-contact {
            font-size: 7.4pt;
            color: #64748b;
            margin-top: 1px;
        }

        .header-right {
            vertical-align: middle;
            text-align: right;
        }

        .doc-title {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
        }

        .doc-period {
            font-size: 8.2pt;
            color: #64748b;
            margin-top: 1px;
        }

        /* Ringkasan Tabel Bersih */
        .summary-wrap {
            margin-bottom: 16px;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-table td {
            width: 25%;
            padding: 9px 8px;
            vertical-align: top;
            border-right: 1px solid #f1f5f9;
        }

        .summary-table td:first-child {
            padding-left: 0;
        }

        .summary-table td:last-child {
            padding-right: 0;
            border-right: none;
        }

        .sum-label {
            font-size: 7.4pt;
            color: #64748b;
        }

        .sum-val {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
            white-space: nowrap;
        }

        .sum-sub {
            font-size: 7.2pt;
            color: #64748b;
            margin-top: 2px;
        }

        .pay-line {
            margin-top: 6px;
            font-size: 7.5pt;
            color: #64748b;
        }

        .pay-line strong {
            color: #334155;
            font-weight: bold;
        }

        /* Blok Bulanan */
        .month-block {
            margin-bottom: 16px;
        }

        .month-head {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }

        .month-title {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
        }

        .month-count {
            font-size: 7.8pt;
            color: #64748b;
            text-align: right;
        }

        /* Tabel Transaksi Tabular Clean */
        .tx-table {
            width: 100%;
            border-collapse: collapse;
        }

        .tx-table thead {
            display: table-header-group;
        }

        .tx-table tr {
            page-break-inside: avoid;
        }

        .tx-table th {
            padding: 6px 5px;
            font-size: 7.5pt;
            font-weight: bold;
            color: #475569;
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #94a3b8;
            white-space: nowrap;
        }

        .tx-table th:first-child,
        .tx-table td:first-child {
            padding-left: 4px;
        }

        .tx-table th:last-child,
        .tx-table td:last-child {
            padding-right: 4px;
        }

        .tx-table td {
            padding: 6.5px 5px;
            font-size: 7.8pt;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: top;
        }

        .tx-main {
            font-weight: bold;
            color: #0f172a;
            font-size: 7.8pt;
        }

        .tx-sub {
            font-size: 7pt;
            color: #64748b;
            margin-top: 1.5px;
        }

        .tx-item {
            font-size: 7.5pt;
            color: #334155;
            margin-bottom: 1.5px;
        }

        .tx-item:last-child {
            margin-bottom: 0;
        }

        .subtotal-row td {
            padding: 7px 5px;
            font-size: 7.9pt;
            font-weight: bold;
            color: #0f172a;
            background-color: #f8fafc;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }

        .grand-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1px solid #cbd5e1;
        }

        .grand-table td {
            padding: 8px 5px;
            font-size: 8.2pt;
            font-weight: bold;
            color: #0f172a;
        }

        .empty-box {
            padding: 24px 16px;
            text-align: center;
            color: #64748b;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            font-size: 8.2pt;
        }

        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .nowrap { white-space: nowrap; }
        .text-pos { color: #059669; font-weight: bold; }
        .text-neg { color: #e11d48; font-weight: bold; }
        .text-muted { color: #64748b; }

        .doc-footer {
            margin-top: 14px;
            padding-top: 7px;
            border-top: 0.5px solid #e2e8f0;
            font-size: 7pt;
            color: #94a3b8;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>
    <!-- Kop -->
    <div class="header-wrap">
        <table class="header-table">
            <tr>
                <td>
                    <table class="brand-table">
                        <tr>
                            @if (!empty($logo_base64))
                                <td class="brand-logo">
                                    <img src="{{ $logo_base64 }}" alt="Logo">
                                </td>
                            @endif
                            <td class="brand-info" style="{{ empty($logo_base64) ? 'padding-left: 0;' : '' }}">
                                <div class="brand-name">{{ $toko->nama_toko ?? 'Bayeng Putra Helm' }}</div>
                                <div class="brand-contact">
                                    {{ $toko->alamat ?? 'Jl. RE Martadinata No.49, Cijoho, Kuningan' }} &middot; {{ $toko->telepon ?? '0896-6426-9624' }}
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="header-right">
                    <div class="doc-title">Laporan Penjualan</div>
                    <div class="doc-period">{{ $periode ?? '-' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Ringkasan -->
    <div class="summary-wrap">
        <table class="summary-table">
            <tr>
                <td>
                    <div class="sum-label">Penjualan</div>
                    <div class="sum-val">{{ format_rupiah($totalOmzet) }}</div>
                    <div class="sum-sub">{{ number_format($totalPesanan, 0, ',', '.') }} pesanan &middot; {{ number_format($totalUnit, 0, ',', '.') }} pcs</div>
                </td>
                <td>
                    <div class="sum-label">Modal</div>
                    <div class="sum-val">{{ format_rupiah($totalModal) }}</div>
                    <div class="sum-sub">{{ $totalOmzet > 0 ? number_format(($totalModal / $totalOmzet) * 100, 1, ',', '.') . '% dari penjualan' : '-' }}</div>
                </td>
                <td>
                    <div class="sum-label">Laba Kotor</div>
                    <div class="sum-val" style="color: {{ $labaColor }};">{{ $labaPrefix }}{{ format_rupiah(abs($totalLaba)) }}</div>
                    <div class="sum-sub">Margin {{ number_format($marginPersen, 1, ',', '.') }}%</div>
                </td>
                <td>
                    <div class="sum-label">Rata-rata Transaksi</div>
                    <div class="sum-val">{{ format_rupiah($aov) }}</div>
                    <div class="sum-sub">Per pesanan</div>
                </td>
            </tr>
        </table>

        @if ($totalOmzet > 0)
            <div class="pay-line">
                Pembayaran:
                <strong>Tunai</strong> {{ format_rupiah($totalTunai) }} &middot;
                <strong>QRIS</strong> {{ format_rupiah($totalQris) }} &middot;
                <strong>Transfer</strong> {{ format_rupiah($totalTransfer) }}
                @if ($totalLainnya > 0)
                    &middot; <strong>Lainnya</strong> {{ format_rupiah($totalLainnya) }}
                @endif
            </div>
        @endif
    </div>

    <!-- Daftar Transaksi per Bulan -->
    @forelse ($monthlyGroups as $group)
        @php
            $gSummary = $group['summary'];
            $gLaba    = (float) $gSummary['total_laba'];
            $gPrefix  = $gLaba < 0 ? '-' : ($gLaba > 0 ? '+' : '');
            $gLabaCls = $gLaba < 0 ? 'text-neg' : ($gLaba > 0 ? 'text-pos' : '');
            $subLabel = $monthlyGroups->count() === 1 ? 'Total ' . $group['label'] : 'Subtotal ' . $group['label'];
        @endphp
        <div class="month-block">
            <table class="month-head">
                <tr>
                    <td class="month-title">{{ $group['label'] }}</td>
                    <td class="month-count">{{ number_format($gSummary['total_pesanan'], 0, ',', '.') }} pesanan</td>
                </tr>
            </table>

            <table class="tx-table">
                <thead>
                    <tr>
                        <th style="width: 21%;" class="text-left">Pesanan</th>
                        <th style="width: 15%;" class="text-left">Pelanggan</th>
                        <th style="width: 27%;" class="text-left">Produk</th>
                        <th style="width: 12%;" class="text-right">Modal</th>
                        <th style="width: 13%;" class="text-right">Penjualan</th>
                        <th style="width: 12%;" class="text-right">Laba</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['orders'] as $order)
                        @php
                            $orderModal = (float) $order->details->sum(
                                fn ($d) => (float) ($d->helm->harga_awal ?? 0) * (int) $d->qty
                            );
                            $orderTotal = (float) $order->grand_total;
                            $orderLaba  = $orderTotal - $orderModal;
                            $oPrefix    = $orderLaba < 0 ? '-' : ($orderLaba > 0 ? '+' : '');
                            $oClass     = $orderLaba < 0 ? 'text-neg' : ($orderLaba > 0 ? 'text-pos' : '');
                            $pelanggan  = $order->pelanggan->nama ?? ($order->penerima ?? 'Pelanggan Umum');
                            $tglWib     = $order->created_at ? $order->created_at->copy()->timezone('Asia/Jakarta') : null;
                        @endphp
                        <tr>
                            <td>
                                <div class="tx-main nowrap">{{ $order->no_pesanan }}</div>
                                <div class="tx-sub">
                                    {{ $tglWib ? $tglWib->translatedFormat('d M, H:i') : '-' }} &middot; {{ $order->metode_bayar_label }}
                                </div>
                            </td>
                            <td>
                                <div class="tx-main">{{ $pelanggan }}</div>
                            </td>
                            <td>
                                @foreach ($order->details as $d)
                                    @php
                                        $helmNama = $d->helm->nama_helm ?? ($d->nama_helm ?? 'Helm');
                                        $varian   = trim(implode(', ', array_filter([$d->warna, $d->ukuran])));
                                    @endphp
                                    <div class="tx-item">
                                        {{ $d->qty }}x {{ $helmNama }}@if($varian) ({{ $varian }})@endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="text-right text-muted nowrap">{{ format_rupiah($orderModal) }}</td>
                            <td class="text-right tx-main nowrap">{{ format_rupiah($orderTotal) }}</td>
                            <td class="text-right nowrap {{ $oClass }}">{{ $oPrefix }}{{ format_rupiah(abs($orderLaba)) }}</td>
                        </tr>
                    @endforeach

                    <tr class="subtotal-row">
                        <td colspan="3" class="text-left">{{ $subLabel }}</td>
                        <td class="text-right nowrap" style="color: #475569;">{{ format_rupiah($gSummary['total_modal']) }}</td>
                        <td class="text-right nowrap">{{ format_rupiah($gSummary['total_omzet']) }}</td>
                        <td class="text-right nowrap {{ $gLabaCls }}">{{ $gPrefix }}{{ format_rupiah(abs($gLaba)) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @empty
        <div class="empty-box">
            Belum ada transaksi pada {{ $periode ?? 'periode ini' }}.
        </div>
    @endforelse

    @if ($monthlyGroups->count() > 1)
        <table class="grand-table">
            <tr>
                <td style="width: 63%;" class="text-left">Total {{ $periode ?? '' }}</td>
                <td style="width: 12%; color: #475569;" class="text-right nowrap">{{ format_rupiah($totalModal) }}</td>
                <td style="width: 13%;" class="text-right nowrap">{{ format_rupiah($totalOmzet) }}</td>
                <td style="width: 12%; color: {{ $labaColor }};" class="text-right nowrap">{{ $labaPrefix }}{{ format_rupiah(abs($totalLaba)) }}</td>
            </tr>
        </table>
    @endif

    <!-- Footer -->
    <div class="doc-footer">
        <table class="footer-table">
            <tr>
                <td class="text-left">
                    Data pesanan selesai &middot; Modal sesuai harga produk saat cetak
                    @if ($unpricedCount > 0)
                        &middot; {{ $unpricedCount }} produk tanpa modal
                    @endif
                </td>
                <td class="text-right nowrap">Dicetak {{ $tanggalCetak }} oleh {{ $printerName }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
