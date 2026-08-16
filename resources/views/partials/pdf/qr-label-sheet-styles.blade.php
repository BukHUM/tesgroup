{{-- Shared DomPDF styles for A4 QR sticker sheets. Expects $cols. --}}
<style>
    @page {
        size: A4 portrait;
        /* Must match App\Support\QrLabelSheetLayout margin constants. */
        margin: 10mm 12mm;
    }

    * {
        box-sizing: border-box;
    }

    html, body {
        font-family: sarabun, sans-serif;
        font-size: 8pt;
        color: #111;
        margin: 0;
        padding: 0;
    }

    .sheet {
        page-break-after: always;
    }

    .sheet:last-child {
        page-break-after: auto;
    }

    .sheet-header {
        margin: 0 0 2mm;
        padding: 0 1mm 1.5mm;
        border-bottom: 0.3mm solid #d1d5db;
    }

    .sheet-header-table {
        width: 100%;
        border-collapse: collapse;
    }

    .sheet-header-table td {
        vertical-align: middle;
        padding: 0;
    }

    .sheet-header-text {
        width: 68%;
        padding-right: 3mm;
    }

    .sheet-header-logo {
        width: 32%;
        text-align: right;
        padding-left: 2mm;
    }

    .company-logo {
        max-width: 42mm;
        max-height: 10mm;
        width: auto;
        height: auto;
    }

    .sheet-header h1 {
        font-size: 10pt;
        font-weight: bold;
        margin: 0 0 0.5mm;
        line-height: 1.2;
    }

    .sheet-header p {
        margin: 0;
        line-height: 1.2;
        color: #374151;
        font-size: 7.5pt;
    }

    .route-title {
        font-weight: bold;
    }

    table.grid {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    table.grid td {
        width: {{ 100 / $cols }}%;
        vertical-align: middle;
        text-align: center;
        padding: 0.5mm 0.4mm;
        border: 0.12mm dashed #e5e7eb;
        overflow: hidden;
    }

    .label-inner {
        display: block;
        width: 100%;
        overflow: hidden;
        text-align: center;
    }

    .label-inner img {
        display: block;
        margin: 0 auto 0.5mm;
    }

    .tank-code,
    .display-code {
        font-size: 8pt;
        font-weight: bold;
        line-height: 1.15;
        max-height: 6.5mm;
        overflow: hidden;
        word-break: break-all;
    }

    .subtitle-line,
    .route-line {
        font-size: 6pt;
        color: #1f2937;
        margin-top: 0.3mm;
        line-height: 1.1;
        max-height: 4.5mm;
        overflow: hidden;
        word-break: break-word;
    }

    .page-no {
        text-align: right;
        font-size: 7pt;
        color: #6b7280;
        margin: 1mm 0 0;
        line-height: 1;
        height: 3.5mm;
    }
</style>
