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
    </style>
    @include('partials.pdf.qr-label-sheet-styles')
</head>
<body>
@foreach($pages as $pageIndex => $pageItems)
    @php
        extract(\App\Support\QrLabelSheetLayout::forPage((int) $pageIndex, $pageItems, (int) $cols, (int) $rows, (float) $qrMm, count($pages)));
    @endphp
    <div class="sheet">
        <table class="sheet-edge"><tr><td>&nbsp;</td></tr></table>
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
        <table class="sheet-edge"><tr><td>&nbsp;</td></tr></table>
    </div>
@endforeach
</body>
</html>
