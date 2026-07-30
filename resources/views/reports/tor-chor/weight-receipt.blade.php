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
        @page { margin: 14mm 12mm; }
        body { font-family: thsarabun, sarabun, DejaVu Sans, sans-serif; font-size: 12pt; color: #111; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .header-table td { vertical-align: middle; }
        .logo { height: 40px; width: auto; max-width: 150px; }
        h1 { font-size: 14pt; text-align: center; margin: 4px 0; font-weight: bold; }
        h2 { font-size: 12.5pt; text-align: center; margin: 0 0 10px; font-weight: normal; }
        .meta td { padding: 2px 6px; vertical-align: top; font-size: 11pt; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11pt; }
        table.grid th, table.grid td { border: 1px solid #333; padding: 4px 5px; }
        table.grid th { background: #eee; font-weight: bold; font-size: 10.5pt; }
        .right { text-align: right; }
        .muted { color: #888; }
        .sig { width: 100%; margin-top: 28px; }
        .sig td { width: 50%; text-align: center; vertical-align: top; padding-top: 24px; font-size: 11pt; }
        img.sign { max-height: 52px; max-width: 140px; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width:50%">
                @if(!empty($logoSrc))
                    <img class="logo" src="{{ $logoSrc }}" alt="TES Group">
                @endif
            </td>
            <td style="text-align:right;font-weight:bold">เลขที่ {{ $doc_no }}</td>
        </tr>
    </table>

    <h1>โครงการบริหารจัดการมูลฝอยติดเชื้อ (โรงพยาบาล)</h1>
    <h2>ใบตรวจรับน้ำหนักมูลฝอยติดเชื้อโรงพยาบาล {{ $hospital_name }}</h2>

    <table class="meta" width="100%">
        <tr>
            <td>วันที่ปฏิบัติงาน: {{ $doc_date }}</td>
            <td>เลขทะเบียนรถ: {{ $car_no }}</td>
        </tr>
        <tr>
            <td colspan="2">เจ้าหน้าที่บริษัทฯ:
                {{ $driver_name }}
                @if($workers) · {{ implode(', ', $workers) }} @endif
            </td>
        </tr>
        <tr>
            <td colspan="2">เข้า {{ $time_in }} / ออก {{ $time_out }}</td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width:12%">จำนวนถัง</th>
                <th>น้ำหนักมูลฝอยติดเชื้อรวมถัง (กก.)</th>
                <th>น้ำหนักถัง (กก.)</th>
                <th>น้ำหนักมูลฝอยติดเชื้อสุทธิ (กก.)</th>
                <th>หมายเหตุ</th>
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
                    <td class="right">{{ $i + 1 }}</td>
                    <td class="right">{{ number_format($gross, 2) }}</td>
                    <td class="right {{ $tank < 0.005 ? 'muted' : '' }}">{{ $tank < 0.005 ? '—' : number_format($tank, 2) }}</td>
                    <td class="right">{{ number_format($net, 2) }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center">ไม่มีรายการถัง</td>
                </tr>
            @endforelse
            <tr>
                <td colspan="3" class="right"><strong>คิดเป็นน้ำหนักมูลฝอยติดเชื้อสุทธิรวมทั้งสิ้น</strong></td>
                <td class="right"><strong>{{ number_format((float) $waste_weight, 2) }}</strong></td>
                <td>กิโลกรัม</td>
            </tr>
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td>
                @if($sign_hos && $sign_hos->imageDataUri())
                    <img class="sign" src="{{ $sign_hos->imageDataUri() }}" alt="hos"><br>
                @endif
                ........................................<br>
                เจ้าหน้าที่โรงพยาบาลที่ส่งมอบ<br>
                {{ $sign_hos?->sign_name ?? '' }}
            </td>
            <td>
                @if($sign_tes && $sign_tes->imageDataUri())
                    <img class="sign" src="{{ $sign_tes->imageDataUri() }}" alt="tes"><br>
                @endif
                ........................................<br>
                เจ้าหน้าที่บริษัทฯ ที่รับมอบ<br>
                {{ $sign_tes?->sign_name ?? $driver_name }}
            </td>
        </tr>
    </table>
</body>
</html>
