@php
    $storeInfo    = $store ?? ['nama' => 'Bayeng Putra Helm', 'alamat' => '', 'telepon' => ''];
    $sum          = $summary ?? [];
    $paymentRows  = collect($payment_rows ?? []);
    $activePays   = $paymentRows->filter(fn ($p) => (int) ($p['count'] ?? 0) > 0)->values();
    $periodRows   = collect($period_rows ?? []);

    $totalPesanan = (int) ($total_pesanan ?? ($sum['total_pesanan'] ?? 0));
    $totalUnit    = (int) ($total_unit ?? ($sum['total_unit'] ?? 0));
    $totalOmzet   = (float) ($total_omzet ?? ($sum['total_omzet'] ?? 0));
    $totalModal   = (float) ($total_modal ?? ($sum['total_modal'] ?? 0));
    $totalLaba    = (float) ($total_laba ?? ($sum['total_laba'] ?? 0));

    $rp       = fn ($amount): string => str_replace(' ', "\u{00A0}", format_rupiah($amount));
    $labaText = ($totalLaba < 0 ? '-' : '') . $rp(abs($totalLaba));

    $logoSrc = ($isMpdf && !empty($has_logo_var)) ? 'var:storeLogo' : ($logo_base64 ?? null);

    $rekapHeading = match ($jenis_laporan ?? 'bulanan') {
        'harian'  => 'Rekap Harian',
        'tahunan' => 'Rekap Tahunan',
        default   => 'Rekap Bulanan',
    };
@endphp

{{-- Kop Laporan --}}
<div class="doc-header">
    <table class="header-table">
        <tr>
            <td class="header-left" style="width: 65%; vertical-align: middle;">
                <table class="brand-table">
                    <tr>
                        @if (!empty($logoSrc))
                            <td class="brand-logo" width="98">
                                <img src="{{ $logoSrc }}"
                                     alt="Logo {{ $storeInfo['nama'] }}"
                                     width="92"
                                     style="width: 92px; display: block;">
                            </td>
                        @endif
                        <td class="brand-info" style="{{ empty($logoSrc) ? 'padding-left: 0;' : '' }}">
                            <div class="brand-name">{{ $storeInfo['nama'] }}</div>
                            @if (!empty($storeInfo['alamat']))
                                <div class="brand-line">{{ $storeInfo['alamat'] }}</div>
                            @endif
                            @if (!empty($storeInfo['telepon']))
                                <div class="brand-line">Telp. {{ $storeInfo['telepon'] }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
            <td class="header-right" style="width: 35%;">
                <div class="doc-title">Laporan Penjualan</div>
                <div class="doc-period">{{ $periode ?? '-' }}</div>
                <div class="doc-meta">Dicetak: {{ $tanggal_cetak ?? '-' }}</div>
            </td>
        </tr>
    </table>
</div>

{{-- Ringkasan & Metode Pembayaran Berdampingan --}}
<table class="dual-table">
    <tr>
        <td class="dual-col">
            <div class="box-panel">
                <div class="box-head">Ringkasan</div>
                <table class="kv-table">
                    <tr>
                        <td>Jumlah Pesanan</td>
                        <td class="kv-val">{{ number_format($totalPesanan, 0, ',', '.') }} pesanan</td>
                    </tr>
                    <tr>
                        <td>Barang Terjual</td>
                        <td class="kv-val">{{ number_format($totalUnit, 0, ',', '.') }} pcs</td>
                    </tr>
                    <tr>
                        <td>Total Penjualan</td>
                        <td class="kv-val">{{ $rp($totalOmzet) }}</td>
                    </tr>
                    <tr>
                        <td>Total Modal</td>
                        <td class="kv-val">{{ $rp($totalModal) }}</td>
                    </tr>
                    <tr class="kv-strong">
                        <td>Laba Kotor</td>
                        <td class="kv-val">{{ $labaText }}</td>
                    </tr>
                </table>
            </div>
        </td>
        <td class="dual-gap">&nbsp;</td>
        <td class="dual-col">
            <div class="box-panel">
                <div class="box-head">Metode Pembayaran</div>
                <table class="kv-table">
                    @forelse ($activePays as $pay)
                        <tr>
                            <td>{{ $pay['label'] }} ({{ number_format($pay['count'], 0, ',', '.') }})</td>
                            <td class="kv-val">{{ $rp($pay['total']) }}</td>
                        </tr>
                    @empty
                        <tr class="kv-last">
                            <td class="text-muted">Belum ada pembayaran</td>
                            <td class="kv-val">{{ $rp(0) }}</td>
                        </tr>
                    @endforelse
                    @if ($activePays->isNotEmpty())
                        <tr class="kv-strong">
                            <td>Total</td>
                            <td class="kv-val">{{ $rp($totalOmzet) }}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </td>
    </tr>
</table>

{{-- Rekap Periode (Hanya tampil jika lebih dari 0 transaksi; periode kosong disembunyikan) --}}
<div class="section-block">
    <table class="sec-head-table">
        <tr>
            <td class="sec-title-inline">{{ $rekapHeading }}</td>
            @if (!empty($period_rows_note) && $totalPesanan > 0)
                <td class="sec-note">{{ $period_rows_note }}</td>
            @endif
        </tr>
    </table>

    @if ($periodRows->isNotEmpty() && $totalPesanan > 0)
        <div class="{{ $isMpdf ? '' : 'table-scroll' }}">
            <table class="ledger-table ledger-wide">
                <thead>
                    <tr>
                        <th style="width: 24%;" class="text-left">{{ $period_unit_label ?? 'Periode' }}</th>
                        <th style="width: 11%;" class="text-right">Pesanan</th>
                        <th style="width: 9%;" class="text-right">Qty</th>
                        <th style="width: 18%;" class="text-right">Modal</th>
                        <th style="width: 20%;" class="text-right">Penjualan</th>
                        <th style="width: 18%;" class="text-right">Laba</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($periodRows as $row)
                        @php
                            $rLaba     = (float) $row['laba'];
                            $rLabaText = ($rLaba < 0 ? '-' : '') . $rp(abs($rLaba));
                        @endphp
                        <tr>
                            <td class="text-left cell-main">{{ $row['label'] }}</td>
                            <td class="text-right nowrap">{{ number_format($row['pesanan'], 0, ',', '.') }}</td>
                            <td class="text-right nowrap">{{ number_format($row['unit'], 0, ',', '.') }}</td>
                            <td class="text-right nowrap">{{ $rp($row['modal']) }}</td>
                            <td class="text-right nowrap">{{ $rp($row['omzet']) }}</td>
                            <td class="text-right nowrap">{{ $rLabaText }}</td>
                        </tr>
                    @endforeach
                    @if ($periodRows->count() > 1)
                        <tr class="total-row">
                            <td class="text-left">Total</td>
                            <td class="text-right nowrap">{{ number_format($totalPesanan, 0, ',', '.') }}</td>
                            <td class="text-right nowrap">{{ number_format($totalUnit, 0, ',', '.') }}</td>
                            <td class="text-right nowrap">{{ $rp($totalModal) }}</td>
                            <td class="text-right nowrap">{{ $rp($totalOmzet) }}</td>
                            <td class="text-right nowrap">{{ $labaText }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @else
        <div class="empty-box">
            Belum ada penjualan pada {{ $periode ?? 'periode ini' }}.
        </div>
    @endif
</div>
