<!DOCTYPE html>
<html lang="th">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>ใบตรวจรับน้ำหนัก — {{ $doc_no }}</title>
    <style>
        @font-face {
            font-family: 'thsarabun';
            font-style: normal;
            font-weight: normal;
            src: url('{{ $fontRegular }}') format('truetype');
        }
        @font-face {
            font-family: 'thsarabun';
            font-style: normal;
            font-weight: bold;
            src: url('{{ $fontBold }}') format('truetype');
        }

        @page {
            size: A5 landscape;
            margin: 6mm 8mm 6mm 8mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: thsarabun, DejaVu Sans, sans-serif;
            font-size: 10pt;
            color: #111;
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }

        .top-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }
        .top-row td { vertical-align: top; font-size: 10pt; }
        .top-row .doc-no { width: 28%; text-align: left; }
        .top-row .title { width: 44%; text-align: center; font-size: 13pt; font-weight: bold; }
        .top-row .page-no { width: 28%; text-align: right; font-size: 10pt; }

        .subhead {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }
        .subhead td { vertical-align: bottom; padding: 1px 0; font-size: 10pt; }
        .subhead .form-title { white-space: nowrap; }
        .dot {
            display: inline-block;
            border-bottom: 1px dotted #333;
            min-width: 12mm;
            padding: 0 2px 1px;
            font-weight: bold;
            font-size: 11pt;
            line-height: 1.1;
        }
        .meta-right { text-align: right; white-space: nowrap; }
        .meta-right .dot { min-width: 18mm; text-align: center; }

        .staff-label { font-size: 10pt; margin: 2px 0 1px; }
        .staff-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
            font-size: 10pt;
        }
        .staff-table td {
            width: 50%;
            padding: 0 4px 1px 0;
            vertical-align: bottom;
        }
        .staff-table .slot-no { white-space: nowrap; }
        .staff-table .dot { width: 85%; min-width: 0; }

        .contract-line, .time-line {
            width: 100%;
            border-collapse: collapse;
            margin: 2px 0;
            font-size: 10pt;
        }
        .contract-line td, .time-line td { vertical-align: bottom; padding: 1px 0; }
        .contract-line .dot { min-width: 40mm; text-align: center; }
        .time-line .dot { min-width: 18mm; text-align: center; font-weight: bold; font-size: 11pt; }

        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            font-size: 9.5pt;
        }
        table.grid th, table.grid td {
            border: 1px solid #333;
            padding: 2px 3px;
            vertical-align: middle;
        }
        table.grid th {
            font-weight: bold;
            text-align: center;
            line-height: 1.15;
        }
        .center { text-align: center; }
        .right { text-align: right; }

        .total-line {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 10pt;
        }
        .total-line td { vertical-align: bottom; }
        .total-line .dot {
            min-width: 28mm;
            text-align: center;
            font-weight: bold;
            font-size: 11pt;
        }

        .sig {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 10pt;
        }
        .sig td { width: 50%; vertical-align: bottom; padding-top: 2px; }
        .sig .dot { min-width: 35mm; height: 28px; vertical-align: bottom; }
        .sig img.sign { max-height: 28px; max-width: 90px; display: block; margin: 0 auto 1px; }
        .sig .name { text-align: center; font-weight: bold; margin-top: 1px; }
    </style>
</head>
<body>
    @php
        $slots = $staff_slots ?? [];
    @endphp

    <table class="top-row">
        <tr>
            <td class="doc-no">เลขที่ : {{ $doc_no }}</td>
            <td class="title">โครงการบริหารจัดการมูลฝอยติดเชื้อ</td>
            <td class="page-no"></td>
        </tr>
    </table>

    <table class="subhead">
        <tr>
            <td class="form-title">
                ใบตรวจรับน้ำหนักมูลฝอยติดเชื้อโรงพยาบาล
                <span class="dot">{{ $hospital_name }}</span>
            </td>
            <td class="meta-right">
                วันที่ปฏิบัติงาน <span class="dot">{{ $doc_date }}</span>
                &nbsp;&nbsp;
                เลขทะเบียนรถ <span class="dot">{{ $car_no }}</span>
            </td>
        </tr>
    </table>

    <div class="staff-label">เจ้าหน้าที่บริษัทฯ ผู้รับผิดชอบ</div>
    <table class="staff-table">
        @for ($row = 1; $row <= 3; $row++)
            @php
                $left = $row;
                $right = $row + 3;
            @endphp
            <tr>
                <td>
                    <span class="slot-no">{{ $left }})</span>
                    <span class="dot">{{ $slots[$left] ?? '' }}</span>
                </td>
                <td>
                    <span class="slot-no">{{ $right }})</span>
                    <span class="dot">{{ $slots[$right] ?? '' }}</span>
                </td>
            </tr>
        @endfor
    </table>

    <table class="contract-line">
        <tr>
            <td>
                ทางบริษัทฯ ได้รับมอบมูลฝอยติดเชื้อตามสัญญาจ้างเลขที่
                <span class="dot">{{ $contract_no ?? '' }}</span>
                ลงวันที่
                <span class="dot">{{ $contract_date ?? '' }}</span>
            </td>
        </tr>
    </table>

    <table class="time-line">
        <tr>
            <td style="width:50%">
                เวลาเข้าโรงพยาบาล
                <span class="dot">{{ $time_in }}</span>
                น.
            </td>
            <td style="width:50%; text-align:right">
                เวลาออกจากโรงพยาบาล
                <span class="dot">{{ $time_out }}</span>
                น.
            </td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width:10%">จำนวนถัง</th>
                <th style="width:24%">น้ำหนักมูลฝอยติดเชื้อ<br>รวมถัง (กิโลกรัม)</th>
                <th style="width:16%">น้ำหนักถัง<br>(กิโลกรัม)</th>
                <th style="width:28%">คงเหลือน้ำหนักมูลฝอยติดเชื้อสุทธิ<br>(กิโลกรัม)</th>
                <th style="width:22%">หมายเหตุ</th>
            </tr>
        </thead>
        <tbody>
            @forelse($details as $i => $d)
                @php
                    $tank = (float) ($d->tank_weight ?? 0);
                    $waste = (float) ($d->waste_weight ?? 0);
                    $gross = (float) ($d->tank_waste_weight ?? 0);
                    if ($gross <= 0) {
                        $gross = $tank + $waste;
                    }
                    $net = $waste > 0 ? $waste : max(0, $gross - $tank);
                @endphp
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="center">{{ number_format($gross, 2) }}</td>
                    <td class="center">{{ number_format($tank, 2) }}</td>
                    <td class="center">{{ number_format($net, 2) }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="center">ไม่มีรายการถัง</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="total-line">
        <tr>
            <td>
                คิดเป็นน้ำหนักมูลฝอยติดเชื้อสุทธิรวมทั้งสิ้น
                ({{ (int) ($detail_count ?? count($details)) }} รายการ)
                <span class="dot">{{ number_format((float) $waste_weight, 2) }}</span>
                กิโลกรัม
            </td>
        </tr>
    </table>

    <table class="sig">
        <tr>
            <td>
                เจ้าหน้าที่โรงพยาบาลที่ส่งมอบ
                <span class="dot">
                    @if(!empty($hos_sign_src))
                        <img class="sign" src="{{ $hos_sign_src }}" alt="">
                    @endif
                </span>
                <div class="name">{{ $hos_confirm_name }}</div>
            </td>
            <td style="text-align:right">
                เจ้าหน้าที่บริษัทฯ ที่รับมอบ
                <span class="dot" style="text-align:center; display:inline-block">
                    @if(!empty($tes_sign_src))
                        <img class="sign" src="{{ $tes_sign_src }}" alt="">
                    @endif
                </span>
                <div class="name">{{ $tes_confirm_name }}</div>
            </td>
        </tr>
    </table>

    <x-csp-script type="text/php">
        if (isset($pdf) && isset($fontMetrics)) {
            $font = $fontMetrics->get_font('thsarabun', 'normal');
            $size = 9;
            $text = 'หน้า {PAGE_NUM} / {PAGE_COUNT}';
            $sample = 'หน้า 8 / 8';
            $tw = $fontMetrics->get_text_width($sample, $font, $size);
            $pdf->page_text($pdf->get_width() - 22 - $tw, 12, $text, $font, $size);
        }
    </x-csp-script>
</body>
</html>
