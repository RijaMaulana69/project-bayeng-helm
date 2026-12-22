@php
    $rp            = fn ($amount): string => str_replace(' ', "\u{00A0}", format_rupiah($amount));
    $sum           = $summary ?? [];
    $monthlyGroups = collect($monthly_groups ?? []);
    $totalOmzet    = (float) ($total_omzet ?? ($sum['total_omzet'] ?? 0));
    $totalModal    = (float) ($total_modal ?? ($sum['total_modal'] ?? 0));
    $totalLaba     = (float) ($total_laba ?? ($sum['total_laba'] ?? 0));
    $unpricedCount = (int) ($sum['unpriced_produk_count'] ?? 0);
    $labaText      = ($totalLaba < 0 ? '-' : '') . $rp(abs($totalLaba));
@endphp

@if ($monthlyGroups->count() > 1)
    <div class="{{ $isMpdf ? '' : 'table-scroll' }}">
        <table class="grand-table ledger-wide">
            <tr>
                <td style="width: 60%;" class="text-left">Total Keseluruhan ({{ $periode ?? '-' }})</td>
                <td style="width: 13%;" class="text-right nowrap">{{ $rp($totalModal) }}</td>
                <td style="width: 14%;" class="text-right nowrap">{{ $rp($totalOmzet) }}</td>
                <td style="width: 13%;" class="text-right nowrap">{{ $labaText }}</td>
            </tr>
        </table>
    </div>
@endif

@if ($monthlyGroups->isNotEmpty())
    <table class="sign-wrap">
        <tr>
            <td class="sign-empty" style="width: 66%;">&nbsp;</td>
            <td class="sign-box">
                <div>Kuningan, {{ $tanggal_cetak ?? '-' }}</div>
                <div style="margin-top: 2px;">Pemilik Toko</div>
                <div class="sign-space">&nbsp;</div>
                <div class="sign-name">{{ $printer_name ?? ($store['nama'] ?? 'Bayeng Putra Helm') }}</div>
            </td>
        </tr>
    </table>
@endif

@if (!$isMpdf)
    <div class="doc-footer-static">
        <table class="footer-table">
            <tr>
                <td class="text-left">
                    Hanya menghitung pesanan selesai. Modal mengikuti harga modal saat cetak.@if ($unpricedCount > 0) ({{ $unpricedCount }} produk belum memiliki harga modal.)@endif
                </td>
                <td class="text-right nowrap">{{ $store['nama'] ?? 'Bayeng Putra Helm' }}</td>
            </tr>
        </table>
    </div>
@endif
