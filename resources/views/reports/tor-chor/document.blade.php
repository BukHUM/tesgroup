<!DOCTYPE html>
<html lang="th">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>เอกสาร ตช. — {{ $doc_no }}</title>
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
            size: A4 portrait;
            margin: 12mm 12mm 12mm 12mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: thsarabun, sarabun, DejaVu Sans, sans-serif;
            font-size: 12pt;
            color: #111;
            margin: 0;
            padding: 0;
            line-height: 1.35;
        }

        .page {
            page-break-after: always;
            position: relative;
            min-height: 250mm;
        }
        .page:last-child { page-break-after: auto; }

        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header-table td { vertical-align: middle; padding: 0; }
        .logo { height: 42px; width: auto; max-width: 160px; }
        .doc-no {
            text-align: right;
            font-size: 11pt;
            font-weight: bold;
            white-space: nowrap;
        }
        .doc-code-badge {
            display: inline-block;
            margin-top: 2px;
            font-size: 10pt;
            font-weight: bold;
            padding: 1px 8px;
            border-radius: 3px;
        }

        .title-bar {
            text-align: center;
            padding: 6px 8px;
            margin: 4px 0 8px;
            border: 1px solid #333;
            border-radius: 2px;
        }
        .title-bar h1 {
            font-size: 14pt;
            font-weight: bold;
            margin: 0 0 2px;
        }
        .title-bar .copy-note {
            font-size: 11pt;
            margin: 0;
        }

        .company { font-size: 11pt; margin-bottom: 6px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 11pt; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }

        .cert { font-size: 10.5pt; margin: 6px 0; }

        table.grid { width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 11pt; }
        table.grid th, table.grid td { border: 1px solid #333; padding: 4px 5px; }
        table.grid th { background: #f0f0f0; font-weight: bold; text-align: center; font-size: 10.5pt; }
        .right { text-align: right; }
        .center { text-align: center; }

        table.sig { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 10.5pt; }
        table.sig td {
            border: 1px solid #333;
            padding: 6px 8px;
            height: 95px;
            vertical-align: top;
            width: 33.33%;
        }
        .sig-label { font-size: 10pt; color: #444; margin-bottom: 4px; }
        img.sign { max-height: 48px; max-width: 130px; display: block; margin: 4px 0; }

        .footer {
            margin-top: 10px;
            font-size: 9.5pt;
            color: #555;
            border-top: 1px solid #ccc;
            padding-top: 4px;
        }

        /* Copy accent colors */
        .accent-blue { background: #dbeafe; border-color: #2563eb; }
        .accent-blue .doc-code-badge { background: #2563eb; color: #fff; }
        .accent-plain { background: #f8fafc; border-color: #64748b; }
        .accent-plain .doc-code-badge { background: #64748b; color: #fff; }
        .accent-yellow { background: #fef9c3; border-color: #ca8a04; }
        .accent-yellow .doc-code-badge { background: #ca8a04; color: #fff; }
        .accent-pink { background: #fce7f3; border-color: #db2777; }
        .accent-pink .doc-code-badge { background: #db2777; color: #fff; }
        .accent-green { background: #ecfdf5; border-color: #059669; }
        .accent-green .doc-code-badge { background: #059669; color: #fff; }
        .accent-teal { background: #ccfbf1; border-color: #0d9488; }
        .accent-teal .doc-code-badge { background: #0d9488; color: #fff; }
    </style>
</head>
<body>
@foreach($pages as $page)
    @php
        $meta = $page['meta'];
        $accent = $meta['accent'] ?? 'accent-plain';
    @endphp
    <div class="page">
        <table class="header-table">
            <tr>
                <td style="width:55%">
                    @if(!empty($logoSrc))
                        <img class="logo" src="{{ $logoSrc }}" alt="TES Group">
                    @else
                        <strong>TES GROUP</strong>
                    @endif
                </td>
                <td class="doc-no">
                    {{ $doc_no }}
                    <div><span class="doc-code-badge">{{ $meta['code'] }}</span></div>
                </td>
            </tr>
        </table>

        <div class="title-bar {{ $accent }}">
            <h1>{{ $meta['title'] }}</h1>
            <p class="copy-note">{{ $meta['copy_note'] }}</p>
        </div>

        <div class="company">
            <strong>{{ $company_name }}</strong>
            @if($company_phone)
                · โทร {{ $company_phone }}
            @endif
        </div>

        <table class="meta-table">
            <tr>
                <td width="55%">ลักษณะรถ: ☑ ปรับอุณหภูมิ 10°C หรือต่ำกว่าได้ &nbsp; ☐ อื่นๆ ระบุ............</td>
                <td>ทะเบียนรถ: <strong>{{ $car_no }}</strong></td>
            </tr>
            <tr>
                <td>พนักงานขับรถ: {{ $driver_name }}@if($driver_phone) โทร {{ $driver_phone }}@endif</td>
                <td>พนักงานเก็บขน: {{ $workers ? implode(', ', $workers) : '—' }}</td>
            </tr>
        </table>

        <p class="cert">
            ข้าพเจ้าผู้ก่อกำเนิดมูลฝอยติดเชื้อขอรับรองว่าได้มีการแยก บรรจุ และติดฉลากมูลฝอยติดเชื้อตามที่กฎหมายกำหนดไว้แล้ว
        </p>

        <table class="grid">
            <thead>
                <tr>
                    <th style="width:12%">ว.ด.ป.</th>
                    <th>ชื่อ/ที่อยู่แหล่งกำเนิด</th>
                    <th style="width:10%">เวลาถึง</th>
                    <th style="width:10%">เวลาออก</th>
                    <th style="width:12%">ปริมาณ (กก.)</th>
                    <th style="width:16%">เจ้าหน้าที่ รพ.</th>
                    <th style="width:14%">ลายเซ็น</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="center">{{ $doc_date }}</td>
                    <td>
                        {{ $hospital_name }}
                        @if($hospital_address)
                            <div style="font-size:9.5pt;color:#555">{{ $hospital_address }}</div>
                        @endif
                    </td>
                    <td class="center">{{ $time_in }}</td>
                    <td class="center">{{ $time_out }}</td>
                    <td class="right">{{ number_format((float) $total_weight, 2) }}</td>
                    <td>{{ $sign_hos?->sign_name ?? '—' }}</td>
                    <td class="center">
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
                    <div class="sig-label">ผู้รับมอบ (ผู้ขนส่ง)</div>
                    <div>{{ $sign_tes?->sign_name ?? $driver_name }}</div>
                    @if($sign_tes && $sign_tes->imageDataUri())
                        <img class="sign" src="{{ $sign_tes->imageDataUri() }}" alt="tes">
                    @endif
                </td>
                <td>
                    <div class="sig-label">สถานที่กำจัดมูลฝอยติดเชื้อ</div>
                    <div><strong>{{ $factory_name }}</strong></div>
                    @if($factory_address)
                        <div style="font-size:9.5pt;color:#555">{{ $factory_address }}</div>
                    @endif
                    @if($factory_phone)
                        <div style="font-size:9.5pt">โทร {{ $factory_phone }}</div>
                    @endif
                    <div style="margin-top:6px">นน.สุทธิที่รับ: <strong>{{ number_format((float) ($visit_net ?: $total_weight), 2) }}</strong> กก.</div>
                </td>
                <td>
                    <div class="sig-label">ผู้รับที่ศูนย์กำจัด</div>
                    <div>{{ $sign_fac?->sign_name ?? '—' }}</div>
                    @if($sign_fac && $sign_fac->imageDataUri())
                        <img class="sign" src="{{ $sign_fac->imageDataUri() }}" alt="fac">
                    @endif
                    <div style="margin-top:8px">วันที่ {{ $visit_date ?: '—' }}</div>
                </td>
            </tr>
        </table>

        <div class="footer">TES Group — {{ $meta['code'] }} · เลขที่ {{ $doc_no }}</div>
    </div>
@endforeach
</body>
</html>
