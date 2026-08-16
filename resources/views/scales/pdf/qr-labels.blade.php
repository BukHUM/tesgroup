<!DOCTYPE html>
<html lang="th">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>พิมพ์ QR Code เครื่องชั่งน้ำหนัก</title>
    <style>
        @font-face {
            font-family: 'sarabun';
            font-style: normal;
            font-weight: normal;
            src: url('{{ $fontRegular }}') format('truetype');
        }

        @font-face {
            font-family: 'sarabun';
            font-style: normal;
            font-weight: bold;
            src: url('{{ $fontBold }}') format('truetype');
        }

        @page {
            size: A4 portrait;
            margin: 8mm;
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
            page-break-inside: avoid;
        }

        .sheet:last-child {
            page-break-after: auto;
        }

        .sheet-header {
            margin: 0 0 1.5mm;
            padding: 0 0 1.2mm;
            border-bottom: 0.3mm solid #d1d5db;
        }

        .sheet-header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sheet-header-table td {
            vertical-align: top;
            padding: 0;
        }

        .sheet-header-text {
            width: 68%;
        }

        .sheet-header-logo {
            width: 32%;
            text-align: right;
        }

        .company-logo {
            max-width: 48mm;
            max-height: 11mm;
            width: auto;
            height: auto;
        }

        .sheet-header h1 {
            font-size: 10pt;
            font-weight: bold;
            margin: 0 0 0.6mm;
            line-height: 1.2;
        }

        .sheet-header p {
            margin: 0;
            line-height: 1.25;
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
            padding: 0.6mm 0.4mm;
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
            margin: 0 auto 0.6mm;
        }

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
            margin-top: 0.4mm;
            line-height: 1.1;
            max-height: 4.5mm;
            overflow: hidden;
            word-break: break-word;
        }

        .page-no {
            text-align: right;
            font-size: 7pt;
            color: #6b7280;
            margin: 0.8mm 0 0;
            line-height: 1;
            height: 3mm;
        }
    </style>
</head>
<body>
@foreach($pages as $pageIndex => $pageItems)
    @php
        extract(\App\Support\QrLabelSheetLayout::forPage((int) $pageIndex, $pageItems, (int) $cols, (int) $rows, (float) $qrMm, count($pages)));
    @endphp
    <div class="sheet">
        @if($hasHeader)
            <div class="sheet-header">
                <table class="sheet-header-table">
                    <tr>
                        <td class="sheet-header-text">
                            <h1>สติกเกอร์ QR Code เครื่องชั่งน้ำหนัก — TES Group</h1>
                            <p class="route-title">{{ $meta['route_label'] }}</p>
                            @if(!empty($meta['hospital_label']) && $meta['hospital_label'] !== 'ทุกโรงพยาบาลในสายงาน')
                                <p><strong>โรงพยาบาล:</strong> {{ $meta['hospital_label'] }}</p>
                            @endif
                            <p><strong>จำนวน:</strong> {{ $meta['count'] }} เครื่อง · พิมพ์เมื่อ {{ $meta['printed_at'] }}</p>
                        </td>
                        @if(!empty($logoSrc))
                            <td class="sheet-header-logo">
                                <img src="{{ $logoSrc }}" alt="TES Group" class="company-logo">
                            </td>
                        @endif
                    </tr>
                </table>
            </div>
        @endif

        <table class="grid">
            @foreach($rowsData as $row)
                <tr>
                    @foreach($row as $item)
                        <td style="height: {{ number_format($cellHeightMm, 2, '.', '') }}mm;">
                            @if($item)
                                <div class="label-inner" style="max-height: {{ number_format($cellHeightMm - 1.2, 2, '.', '') }}mm;">
                                    <img src="{{ $item['qr_src'] }}" alt=""
                                         style="width: {{ number_format($qrDisplayMm, 2, '.', '') }}mm; height: {{ number_format($qrDisplayMm, 2, '.', '') }}mm;">
                                    <div class="display-code">{{ $item['display_code'] }}</div>
                                    @if(!empty($item['subtitle']))
                                        <div class="subtitle-line">{{ $item['subtitle'] }}</div>
                                    @endif
                                    <div class="route-line">{{ $item['route_label'] }}</div>
                                </div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </table>

        @if($showPageNo)
            <div class="page-no">หน้า {{ $pageIndex + 1 }} / {{ count($pages) }}</div>
        @endif
    </div>
@endforeach
</body>
</html>
