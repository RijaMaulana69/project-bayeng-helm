@if ($isMpdf)
* {
    box-sizing: border-box;
}

body {
    font-family: 'dejavusans', sans-serif;
    font-size: 8pt;
    color: #111827;
    line-height: 1.4;
}

table {
    border-collapse: collapse;
}
@else
@page {
    size: A4 portrait;
    margin: 13mm 13mm 15mm 13mm;
}

.report-doc * {
    box-sizing: border-box;
}

.report-doc {
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    font-size: 12px;
    color: #111827;
    line-height: 1.45;
}

.report-doc table {
    border-collapse: collapse;
}
@endif

/* Kop Laporan (Gaya Resmi Sederhana) */
.doc-header {
    padding-bottom: 10px;
    margin-bottom: 14px;
    border-bottom: 1.5px solid #111827;
}

.header-table,
.brand-table,
.dual-table,
.kv-table,
.sec-head-table,
.month-head,
.footer-table {
    width: 100%;
}

.header-table td,
.dual-table > tbody > tr > td,
.sec-head-table td,
.month-head td,
.footer-table td {
    padding: 0;
}

.brand-logo {
    width: {{ $isMpdf ? '98px' : '102px' }};
    padding: 0;
    vertical-align: middle;
}

.brand-info {
    vertical-align: middle;
    padding: 0 0 0 10px;
}

.brand-name {
    font-size: {{ $isMpdf ? '11.5pt' : '16px' }};
    font-weight: bold;
    color: #111827;
    line-height: 1.2;
}

.brand-line {
    font-size: {{ $isMpdf ? '7.2pt' : '11px' }};
    color: #4b5563;
    margin-top: 2px;
    line-height: 1.35;
}

.header-right {
    vertical-align: middle;
    text-align: right;
    width: 35%;
}

.doc-title {
    font-size: {{ $isMpdf ? '12.5pt' : '17px' }};
    font-weight: bold;
    color: #111827;
    line-height: 1.2;
}

.doc-period {
    font-size: {{ $isMpdf ? '8.5pt' : '12.5px' }};
    font-weight: bold;
    color: #374151;
    margin-top: 2px;
}

.doc-meta {
    font-size: {{ $isMpdf ? '7.1pt' : '11px' }};
    color: #6b7280;
    margin-top: 2px;
}

/* Dua Kotak Ringkasan (Ringkasan & Metode Pembayaran) */
.dual-table {
    margin-bottom: 14px;
    page-break-inside: avoid;
}

.dual-col {
    width: 48%;
    vertical-align: top;
}

.dual-gap {
    width: 4%;
}

.box-panel {
    border: 0.6px solid #d1d5db;
}

.box-head {
    background-color: #f3f4f6;
    border-bottom: 0.6px solid #d1d5db;
    padding: {{ $isMpdf ? '5px 8px' : '7px 10px' }};
    font-size: {{ $isMpdf ? '7.5pt' : '11px' }};
    font-weight: bold;
    color: #111827;
}

.kv-table td {
    padding: {{ $isMpdf ? '4.5px 8px' : '6px 10px' }};
    font-size: {{ $isMpdf ? '7.5pt' : '11.5px' }};
    border-bottom: 0.5px solid #e5e7eb;
    color: #374151;
}

.kv-table tr.kv-last td {
    border-bottom: none;
}

.kv-table tr.kv-strong td {
    border-top: 0.6px solid #9ca3af;
    border-bottom: none;
    background-color: #f9fafb;
    font-weight: bold;
    color: #111827;
}

.kv-val {
    text-align: right;
    color: #111827;
    white-space: nowrap;
}

/* Judul Bagian */
.section-block {
    margin-top: 12px;
    page-break-inside: avoid;
}

.sec-title {
    font-size: {{ $isMpdf ? '8.5pt' : '12.5px' }};
    font-weight: bold;
    color: #111827;
    margin-top: 12px;
    margin-bottom: 4px;
    page-break-after: avoid;
}

.sec-title-inline {
    font-size: {{ $isMpdf ? '8.5pt' : '12.5px' }};
    font-weight: bold;
    color: #111827;
}

.sec-note {
    font-size: {{ $isMpdf ? '7pt' : '10.5px' }};
    color: #6b7280;
    text-align: right;
}

.sec-head-table {
    margin-bottom: 4px;
}

/* Tabel Laporan Standar (Gaya mPDF example34 / Accurate) */
.ledger-table {
    width: 100%;
    border: 0.6px solid #d1d5db;
    margin-bottom: 6px;
}

.ledger-table thead {
    display: table-header-group;
}

.ledger-table tr {
    page-break-inside: avoid;
}

.ledger-table th {
    background-color: #f3f4f6;
    color: #111827;
    font-weight: bold;
    font-size: {{ $isMpdf ? '7.2pt' : '10.5px' }};
    padding: {{ $isMpdf ? '5px 6px' : '7px 8px' }};
    border-top: 0.8px solid #111827;
    border-bottom: 0.8px solid #111827;
    border-right: 0.5px solid #e5e7eb;
    white-space: nowrap;
}

.ledger-table th:last-child,
.ledger-table td:last-child {
    border-right: none;
}

.ledger-table td {
    padding: {{ $isMpdf ? '5px 6px' : '6.5px 8px' }};
    font-size: {{ $isMpdf ? '7.3pt' : '11px' }};
    color: #1f2937;
    border-bottom: 0.5px solid #e5e7eb;
    border-right: 0.5px solid #f3f4f6;
    vertical-align: top;
}

.ledger-table tr.total-row td {
    background-color: #f9fafb;
    font-weight: bold;
    font-size: {{ $isMpdf ? '7.4pt' : '11px' }};
    color: #111827;
    border-top: 0.8px solid #9ca3af;
    border-bottom: 1.2px solid #111827;
    padding: {{ $isMpdf ? '5.5px 6px' : '7px 8px' }};
}

.month-head {
    margin-top: 6px;
    margin-bottom: 3px;
    page-break-after: avoid;
}

.month-title {
    font-size: {{ $isMpdf ? '7.8pt' : '11.5px' }};
    font-weight: bold;
    color: #374151;
}

.month-count {
    font-size: {{ $isMpdf ? '7pt' : '10.5px' }};
    color: #6b7280;
    text-align: right;
}

.cell-main {
    font-weight: bold;
    color: #111827;
    font-size: {{ $isMpdf ? '7.2pt' : '11px' }};
}

.cell-sub {
    font-size: {{ $isMpdf ? '6.7pt' : '10px' }};
    color: #6b7280;
    margin-top: 1px;
}

.item-line {
    font-size: {{ $isMpdf ? '7.1pt' : '11px' }};
    color: #1f2937;
    margin-bottom: 1.5px;
}

.item-line-last {
    margin-bottom: 0;
}

.grand-table {
    width: 100%;
    border: 0.8px solid #111827;
    background-color: #f3f4f6;
    margin-top: 4px;
    page-break-inside: avoid;
}

.grand-table td {
    padding: {{ $isMpdf ? '6px 6px' : '8px 8px' }};
    font-size: {{ $isMpdf ? '7.6pt' : '11.5px' }};
    font-weight: bold;
    color: #111827;
    border-right: 0.5px solid #d1d5db;
}

.grand-table td:last-child {
    border-right: none;
}

.empty-box {
    padding: 12px 10px;
    border: 0.6px solid #d1d5db;
    background-color: #f9fafb;
    color: #6b7280;
    font-size: {{ $isMpdf ? '7.5pt' : '11px' }};
}

/* Blok Tanda Tangan Sederhana */
.sign-wrap {
    width: 100%;
    margin-top: 22px;
    page-break-inside: avoid;
}

.sign-box {
    width: 34%;
    text-align: center;
    font-size: {{ $isMpdf ? '7.4pt' : '11px' }};
    color: #374151;
}

.sign-space {
    height: {{ $isMpdf ? '42px' : '50px' }};
}

.sign-name {
    font-weight: bold;
    color: #111827;
    border-top: 0.6px solid #9ca3af;
    padding-top: 3px;
}

.text-left { text-align: left; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.nowrap { white-space: nowrap; }
.text-muted { color: #6b7280; }

.doc-footer-static {
    margin-top: 20px;
    padding-top: 8px;
    border-top: 0.6px solid #d1d5db;
    font-size: {{ $isMpdf ? '7pt' : '10.5px' }};
    color: #6b7280;
}

@if (!$isMpdf)
    .table-scroll {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .ledger-wide {
        min-width: 580px;
    }

    @media (max-width: 640px) {
        .header-table,
        .header-table tbody,
        .header-table tr,
        .header-table td.header-left,
        .header-table td.header-right {
            display: block;
            width: 100% !important;
        }

        .header-table td.header-right {
            text-align: left;
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px dashed #d1d5db;
        }

        .dual-table,
        .dual-table tbody,
        .dual-table tr,
        .dual-table td.dual-col {
            display: block;
            width: 100% !important;
        }

        .dual-table td.dual-gap {
            display: block;
            width: 100% !important;
            height: 10px;
        }

        .sign-wrap td.sign-empty {
            display: none;
        }

        .sign-wrap td.sign-box {
            display: block;
            width: 100% !important;
            max-width: 220px;
            margin-left: auto;
        }

        .footer-table,
        .footer-table tbody,
        .footer-table tr,
        .footer-table td {
            display: block;
            width: 100%;
            text-align: left !important;
        }

        .footer-table td + td {
            margin-top: 2px;
        }
    }

    @media print {
        .no-print {
            display: none !important;
        }

        body {
            background: #ffffff !important;
        }

        .preview-shell {
            padding: 0 !important;
        }

        .preview-paper {
            max-width: none !important;
            width: 100% !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
        }

        .table-scroll {
            overflow: visible !important;
        }

        .ledger-wide {
            min-width: 0 !important;
        }
    }
@endif
