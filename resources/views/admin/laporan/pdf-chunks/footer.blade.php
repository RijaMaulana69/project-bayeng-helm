@php
    $sum           = $summary ?? [];
    $unpricedCount = (int) ($sum['unpriced_produk_count'] ?? 0);
@endphp
<table width="100%" style="border-top: 0.6px solid #d1d5db; padding-top: 5px; font-family: 'dejavusans', sans-serif; font-size: 7pt; color: #6b7280;">
    <tr>
        <td align="left">
            Hanya menghitung pesanan selesai. Modal mengikuti harga modal saat cetak.@if ($unpricedCount > 0) ({{ $unpricedCount }} produk belum memiliki harga modal.)@endif
        </td>
        <td align="right" style="white-space: nowrap;">
            Halaman {PAGENO} dari {nbpg}
        </td>
    </tr>
</table>
