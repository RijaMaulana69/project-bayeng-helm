@php
    $monthlyGroups = collect($monthly_groups ?? []);
@endphp

<div class="report-doc">
    @include('admin.laporan.pdf-chunks.overview', ['isMpdf' => $isMpdf])

    <div class="sec-title">Rincian Transaksi</div>

    @forelse ($monthlyGroups as $group)
        @php
            $subLabel = $monthlyGroups->count() === 1 ? 'Total ' . $group['label'] : 'Subtotal ' . $group['label'];
        @endphp
        @include('admin.laporan.pdf-chunks.orders-batch', [
            'groupLabel'      => $group['label'],
            'groupSummary'    => $group['summary'],
            'orders'          => $group['orders'],
            'showGroupHeader' => true,
            'showTableHead'   => true,
            'showSubtotal'    => true,
            'isLastChunk'     => true,
            'subLabel'        => $subLabel,
            'zebraOffset'     => 0,
            'isMpdf'          => $isMpdf,
        ])
    @empty
        <div class="empty-box">
            Belum ada transaksi selesai pada {{ $periode ?? 'periode ini' }}.
        </div>
    @endforelse

    @include('admin.laporan.pdf-chunks.grand-total', ['isMpdf' => $isMpdf])
</div>
