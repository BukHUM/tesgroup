<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>{{ $meta['code'] }} — {{ $doc_no }}</title>
    <style>
        @page { margin: 18mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 14px; margin: 0 0 4px; text-align: center; }
        .sub { text-align: center; font-size: 10px; margin-bottom: 8px; }
        .meta { font-size: 10px; margin-bottom: 8px; }
        .meta td { padding: 1px 4px; vertical-align: top; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.grid th, table.grid td { border: 1px solid #333; padding: 4px 5px; }
        table.grid th { background: #f3f3f3; font-size: 10px; }
        .sig { width: 100%; margin-top: 14px; border-collapse: collapse; }
        .sig td { border: 1px solid #333; padding: 6px; height: 70px; vertical-align: top; width: 33%; }
        .muted { color: #555; font-size: 9px; }
        .doc-no { float: right; font-weight: bold; }
        img.sign { max-height: 48px; max-width: 120px; }
        .clear { clear: both; }
    </style>
</head>
<body>
    <div class="doc-no">{{ $doc_no }}</div>
    <div class="clear"></div>
    <h1>{{ $meta['title'] }}</h1>
    <div class="sub">{{ $meta['copy_note'] }}</div>
    <div class="meta">
        <strong>{{ $company_name }}</strong>
        @if($company_phone) · โทร {{ $company_phone }} @endif
    </div>

    <table class="meta" width="100%">
        <tr>
            <td width="50%">ลักษณะรถ: ☑ ปรับอุณหภูมิ 10°C หรือต่ำกว่าได้ &nbsp; ☐ อื่นๆ</td>
            <td>ทะเบียนรถ: <strong>{{ $car_no }}</strong></td>
        </tr>
        <tr>
            <td>พนักงานขับรถ: {{ $driver_name }} @if($driver_phone) โทร {{ $driver_phone }} @endif</td>
            <td>พนักงานเก็บขน: {{ $workers ? implode(', ', $workers) : '—' }}</td>
        </tr>
    </table>

    <p style="margin: 8px 0 4px; font-size: 10px;">
        ข้าพเจ้าผู้ก่อกำเนิดมูลฝอยติดเชื้อขอรับรองว่าได้มีการแยกบรรจุและติดฉลากตามที่กฎหมายกำหนด
    </p>

    <table class="grid">
        <thead>
            <tr>
                <th>ว.ด.ป.</th>
                <th>ชื่อ/ที่อยู่ แหล่งกำเนิด</th>
                <th>เวลาถึง</th>
                <th>เวลาออก</th>
                <th>ปริมาณ (กก.)</th>
                <th>เจ้าหน้าที่ รพ.</th>
                <th>ลายเซ็น</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $doc_date }}</td>
                <td>{{ $hospital_name }}</td>
                <td>{{ $time_in }}</td>
                <td>{{ $time_out }}</td>
                <td style="text-align:right">{{ number_format((float) $total_weight, 2) }}</td>
                <td>{{ $sign_hos?->sign_name ?? '—' }}</td>
                <td>
                    @if($sign_hos && $sign_hos->imageDataUri())
                        <img class="sign" src="{{ $sign_hos->imageDataUri() }}" alt="hos">
                    @else
                        —
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td>
                <div class="muted">ผู้รับมอบ (ผู้ขนส่ง)</div>
                <div>{{ $sign_tes?->sign_name ?? $driver_name }}</div>
                @if($sign_tes && $sign_tes->imageDataUri())
                    <img class="sign" src="{{ $sign_tes->imageDataUri() }}" alt="tes">
                @endif
            </td>
            <td>
                <div class="muted">สถานที่กำจัด</div>
                <div>{{ $factory_name }}</div>
                <div class="muted">{{ $factory_address }}</div>
                <div>นน.สุทธิที่รับ: {{ number_format((float) ($visit_net ?: $total_weight), 2) }} กก.</div>
            </td>
            <td>
                <div class="muted">ผู้รับที่ศูนย์กำจัด</div>
                <div>{{ $sign_fac?->sign_name ?? '—' }}</div>
                @if($sign_fac && $sign_fac->imageDataUri())
                    <img class="sign" src="{{ $sign_fac->imageDataUri() }}" alt="fac">
                @endif
                <div class="muted">วันที่ {{ $visit_date ?: '—' }}</div>
            </td>
        </tr>
    </table>

    <p class="muted" style="margin-top:12px">สร้างจากระบบ TES Group — {{ $meta['code'] }}</p>
</body>
</html>
