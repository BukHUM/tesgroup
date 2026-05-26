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
            margin: 10mm 8mm 10mm 8mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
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
            margin-bottom: 3mm;
            padding-bottom: 2mm;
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
            max-width: 52mm;
            max-height: 14mm;
            width: auto;
            height: auto;
        }

        .sheet-header h1 {
            font-size: 11pt;
            font-weight: bold;
            margin: 0 0 1mm;
        }

        .sheet-header p {
            margin: 0;
            line-height: 1.4;
            color: #374151;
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
            padding: 1.5mm 1mm;
            border: 0.15mm dashed #e5e7eb;
        }

        .label-inner {
            display: inline-block;
            max-width: 100%;
        }

        .label-inner img {
            width: {{ $qrMm }}mm;
            height: {{ $qrMm }}mm;
            display: block;
            margin: 0 auto 1mm;
        }

        .display-code {
            font-size: 8.5pt;
            font-weight: bold;
            line-height: 1.2;
            word-break: break-all;
        }

        .subtitle-line,
        .route-line {
            font-size: 6.5pt;
            color: #1f2937;
            margin-top: 0.6mm;
            line-height: 1.2;
            word-break: break-word;
        }

        .page-no {
            text-align: right;
            font-size: 7pt;
            color: #6b7280;
            margin-top: 2mm;
        }
    </style>
</head>
<body>
@foreach($pages as $pageIndex => $pageItems)
    <div class="sheet">
        @if($pageIndex === 0)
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

        @php
            $itemsOnPage = count($pageItems);
            $rowCount = max(1, (int) ceil($itemsOnPage / $cols));
            $rowsData = array_chunk($pageItems, $cols);
            foreach ($rowsData as &$gridRow) {
                while (count($gridRow) < $cols) {
                    $gridRow[] = null;
                }
            }
            unset($gridRow);

            $pageUsableMm = 277;
            $headerMm = $pageIndex === 0 ? 22 : 0;
            $footerMm = 5;
            $gridMm = $pageUsableMm - $headerMm - $footerMm;
            $cellHeightMm = min(48, $gridMm / $rowCount);
            $minCellMm = $qrMm + 11;
            if ($cellHeightMm < $minCellMm) {
                $cellHeightMm = $minCellMm;
            }
        @endphp
        <table class="grid">
            @foreach($rowsData as $row)
                <tr>
                    @foreach($row as $item)
                        <td style="height: {{ number_format($cellHeightMm, 1, '.', '') }}mm;">
                            @if($item)
                                <div class="label-inner">
                                    <img src="{{ $item['qr_src'] }}" alt="">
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

        @if(count($pages) > 1)
            <div class="page-no">หน้า {{ $pageIndex + 1 }} / {{ count($pages) }}</div>
        @endif
    </div>
@endforeach
</body>
</html>
