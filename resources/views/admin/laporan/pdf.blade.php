@php
    $storeInfo = $store ?? ['nama' => 'Bayeng Putra Helm'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan - {{ $storeInfo['nama'] }}</title>
    @include('admin.laporan._pdf-styles', ['isMpdf' => true])
</head>
<body>
    <htmlpagefooter name="reportFooter">
        @include('admin.laporan.pdf-chunks.footer')
    </htmlpagefooter>
    <sethtmlpagefooter name="reportFooter" value="on" />

    @include('admin.laporan._pdf-content', ['isMpdf' => true])
</body>
</html>
