@php
    $rp        = fn ($amount): string => str_replace(' ', "\u{00A0}", format_rupiah($amount));
    $gLaba     = (float) ($groupSummary['total_laba'] ?? 0);
    $gLabaText = ($gLaba < 0 ? '-' : '') . $rp(abs($gLaba));
@endphp

@if ($showGroupHeader)
    <table class="month-head">
        <tr>
            <td class="month-title">{{ $groupLabel }}</td>
            <td class="month-count">{{ number_format($groupSummary['total_pesanan'] ?? 0, 0, ',', '.') }} pesanan</td>
        </tr>
    </table>
@endif

<div class="{{ $isMpdf ? '' : 'table-scroll' }}">
    <table class="ledger-table ledger-wide" style="{{ $isLastChunk ? '' : 'margin-bottom: 0; border-bottom: none;' }}">
        @if ($showTableHead)
            <thead>
                <tr>
                    <th style="width: 17%;" class="text-left">No. Pesanan</th>
                    <th style="width: 14%;" class="text-left">Pelanggan</th>
                    <th style="width: 29%;" class="text-left">Barang</th>
                    <th style="width: 13%;" class="text-right">Modal</th>
                    <th style="width: 14%;" class="text-right">Penjualan</th>
                    <th style="width: 13%;" class="text-right">Laba</th>
                </tr>
            </thead>
        @endif
        <tbody>
            @foreach ($orders as $order)
                @php
                    $orderModal = (float) $order->details->sum(
                        fn ($d) => (float) ($d->helm->harga_awal ?? 0) * (int) $d->qty
                    );
                    $orderTotal = (float) $order->grand_total;
                    $orderLaba  = $orderTotal - $orderModal;
                    $oLabaText  = ($orderLaba < 0 ? '-' : '') . $rp(abs($orderLaba));
                    $pelanggan  = $order->pelanggan->nama ?? ($order->penerima ?? 'Pelanggan Umum');
                    $tglWib     = $order->created_at ? $order->created_at->copy()->timezone('Asia/Jakarta') : null;
                    $applyColW  = (!$showTableHead && $loop->first);
                @endphp
                <tr>
                    <td @if($applyColW) style="width: 17%;" @endif>
                        <div class="cell-main nowrap">{{ $order->no_pesanan }}</div>
                        <div class="cell-sub">{{ $tglWib ? $tglWib->format('d/m/Y') : '-' }}</div>
                    </td>
                    <td @if($applyColW) style="width: 14%;" @endif>
                        <div>{{ $pelanggan }}</div>
                        <div class="cell-sub">{{ $order->metode_bayar_label }}</div>
                    </td>
                    <td @if($applyColW) style="width: 29%;" @endif>
                        @foreach ($order->details as $d)
                            @php
                                $helmNama = $d->helm->nama_helm ?? ($d->nama_helm ?? 'Helm');
                                $varian   = trim(implode(', ', array_filter([$d->warna, $d->ukuran])));
                            @endphp
                            <div class="item-line {{ $loop->last ? 'item-line-last' : '' }}">
                                {{ $d->qty }}x {{ $helmNama }}@if($varian) ({{ $varian }})@endif
                            </div>
                        @endforeach
                    </td>
                    <td @if($applyColW) style="width: 13%;" @endif class="text-right nowrap">{{ $rp($orderModal) }}</td>
                    <td @if($applyColW) style="width: 14%;" @endif class="text-right nowrap">{{ $rp($orderTotal) }}</td>
                    <td @if($applyColW) style="width: 13%;" @endif class="text-right nowrap">{{ $oLabaText }}</td>
                </tr>
            @endforeach

            @if ($showSubtotal)
                <tr class="total-row">
                    <td colspan="3" class="text-left">{{ $subLabel }}</td>
                    <td class="text-right nowrap">{{ $rp($groupSummary['total_modal'] ?? 0) }}</td>
                    <td class="text-right nowrap">{{ $rp($groupSummary['total_omzet'] ?? 0) }}</td>
                    <td class="text-right nowrap">{{ $gLabaText }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
