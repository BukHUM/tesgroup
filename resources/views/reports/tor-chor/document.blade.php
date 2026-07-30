<!DOCTYPE html>
<html lang="th">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>เอกสาร ตช. — {{ $doc_no }}</title>
    <style>
        /* TH Sarabun New only — อย่าผสม Google Sarabun (สระซ้อน) */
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
            margin: 10mm 11mm 10mm 11mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: thsarabun, DejaVu Sans, sans-serif;
            font-size: 13pt;
            color: #111;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }

        .page {
            page-break-after: always;
            position: relative;
        }
        .page:last-child { page-break-after: auto; }

        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 2px; }
        .header-table td { vertical-align: middle; padding: 0; }
        .logo { height: 48px; width: auto; max-width: 170px; }
        .doc-no-block { text-align: right; font-size: 12pt; line-height: 1.35; }
        .doc-no-block .code { font-weight: bold; font-size: 13pt; }

        .title-wrap {
            text-align: center;
            margin: 2px 0 4px;
            padding: 4px 6px;
            border: 1.5px solid #333;
        }
        .title-wrap h1 {
            font-size: 15pt;
            font-weight: bold;
            margin: 0;
            line-height: 1.35;
        }
        .title-wrap .copy-note {
            font-size: 12.5pt;
            margin: 1px 0 0;
            font-weight: bold;
        }

        .company-line {
            font-size: 12pt;
            margin: 4px 0 6px;
            border-bottom: 1px solid #333;
            padding-bottom: 3px;
        }

        .section-box {
            border: 1px solid #333;
            margin-bottom: 6px;
            padding: 5px 7px;
        }
        .section-title {
            font-weight: bold;
            font-size: 12.5pt;
            margin: 0 0 3px;
        }
        .veh-table { width: 100%; border-collapse: collapse; font-size: 12pt; }
        .veh-table td { padding: 1px 2px; vertical-align: top; }

        .cert-text {
            font-size: 11.5pt;
            margin: 0 0 4px;
            line-height: 1.4;
        }

        table.grid { width: 100%; border-collapse: collapse; margin: 2px 0 6px; font-size: 11.5pt; }
        table.grid th, table.grid td { border: 1px solid #333; padding: 3px 4px; vertical-align: middle; }
        table.grid th {
            background: #f3f4f6;
            font-weight: bold;
            text-align: center;
            font-size: 10.5pt;
            line-height: 1.3;
        }
        .right { text-align: right; }
        .center { text-align: center; }
        .small { font-size: 10.5pt; color: #333; }

        .confirm-block {
            border: 1px solid #333;
            padding: 5px 7px;
            margin-bottom: 6px;
        }
        .confirm-meta { width: 100%; border-collapse: collapse; font-size: 12pt; margin-top: 3px; }
        .confirm-meta td { padding: 2px 4px; vertical-align: top; }
        .confirm-badge {
            display: inline-block;
            border: 1px solid #333;
            padding: 1px 6px;
            font-size: 11pt;
            background: #f8fafc;
        }

        .disposal-box {
            border: 1px solid #333;
            padding: 5px 7px;
            margin-bottom: 4px;
        }

        .footer {
            margin-top: 4px;
            font-size: 10pt;
            color: #555;
            border-top: 1px solid #ccc;
            padding-top: 3px;
        }

        .accent-blue { background: #dbeafe; }
        .accent-plain { background: #f8fafc; }
        .accent-yellow { background: #fef9c3; }
        .accent-pink { background: #fce7f3; }
        .accent-green { background: #ecfdf5; }
        .accent-teal { background: #ccfbf1; }
    </style>
</head>
<body>
@foreach($pages as $page)
    @php
        $meta = $page['meta'];
        $accent = $meta['accent'] ?? 'accent-plain';
    @endphp
    <div class="page">
        {{-- Header: logo + เลขที่ / รหัสฉบับ --}}
        <table class="header-table">
            <tr>
                <td style="width:58%">
                    @if(!empty($logoSrc))
                        <img class="logo" src="{{ $logoSrc }}" alt="TES Group">
                    @else
                        <strong style="font-size:16pt">TES GROUP</strong>
                    @endif
                </td>
                <td class="doc-no-block">
                    เลขที่ <strong>{{ $doc_no }}</strong><br>
                    <span class="code">{{ $meta['code'] }}</span>
                </td>
            </tr>
        </table>

        <div class="title-wrap {{ $accent }}">
            <h1>{{ $meta['title'] }} {{ $meta['copy_note'] }}</h1>
        </div>

        <div class="company-line">
            <strong>ชื่อเอกชน/ผู้เก็บขน ที่อยู่</strong>
            {{ $company_name }}
            @if(!empty($company_address))
                {{ $company_address }}
            @endif
            @if($company_phone)
                โทรศัพท์ {{ $company_phone }}
            @endif
        </div>

        {{-- พาหนะ / พนักงาน --}}
        <div class="section-box">
            <table class="veh-table">
                <tr>
                    <td colspan="2">
                        <strong>ลักษณะพาหนะที่ใช้</strong>
                        &nbsp; ☑ 1. ปรับอุณหภูมิ 10°C หรือต่ำกว่าได้
                        &nbsp; ☐ 2. อื่นๆ ระบุ ........................
                    </td>
                </tr>
                <tr>
                    <td width="50%"><strong>เลขทะเบียน</strong> {{ $car_no }}</td>
                    <td>
                        <strong>ชื่อคนขับรถ</strong> {{ $driver_name }}
                        @if($driver_phone)
                            &nbsp; <strong>โทรศัพท์</strong> {{ $driver_phone }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <strong>ชื่อพนักงานเก็บขน</strong>
                        {{ $workers ? implode(', ', $workers) : '—' }}
                        @if(!empty($workers_phone))
                            &nbsp; <strong>โทรศัพท์</strong> {{ $workers_phone }}
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        {{-- คำรับรองผู้ออกกำเนิด + ตาราง --}}
        <div class="confirm-block">
            <p class="cert-text">
                <strong>คำรับรองของผู้ออกกำเนิด :</strong>
                ข้าพเจ้าขอรับรองว่าได้ส่งมอบมูลฝอยติดเชื้อตามที่ระบุข้างต้นแล้ว
                คัดแยกประเภท บรรจุ ติดป้าย และฉลากอย่างเหมาะสมตามข้อกำหนดของกฎหมาย
            </p>
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width:10%">ว.ด.ป.</th>
                        <th style="width:26%">ชื่อ/ที่อยู่ แหล่งกำเนิดมูลฝอยติดเชื้อ</th>
                        <th style="width:9%">เวลาเข้าเก็บ</th>
                        <th style="width:9%">เวลาออก</th>
                        <th style="width:11%">ปริมาณมูลฝอย (กก.)</th>
                        <th style="width:18%">ชื่อจนพ.รพ. ผู้ส่งมอบมูลฝอย (ตัวบรรจง)</th>
                        <th style="width:17%">หลักฐานยืนยันในระบบ</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="center">{{ $doc_date }}</td>
                        <td>
                            {{ $hospital_name }}
                            @if($hospital_address)
                                <div class="small">{{ $hospital_address }}</div>
                            @endif
                        </td>
                        <td class="center">{{ $time_in }}</td>
                        <td class="center">{{ $time_out }}</td>
                        <td class="right">{{ number_format((float) $total_weight, 2) }}</td>
                        <td>{{ $hos_confirm_name }}</td>
                        <td class="center">
                            <span class="confirm-badge">{{ $hos_confirm_method }}</span>
                            <div class="small" style="margin-top:2px">{{ $hos_confirm_at }}</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- คำรับรองผู้ขนส่ง --}}
        <div class="confirm-block">
            <p class="cert-text">
                <strong>คำรับรองของผู้ขนส่ง :</strong>
                ข้าพเจ้าขอรับรองว่าได้รับมูลฝอยติดเชื้อตามที่ระบุข้างต้นแล้ว
                และได้ขนส่งเป็นไปตามข้อกำหนดของกฎหมาย
            </p>
            <table class="confirm-meta">
                <tr>
                    <td width="45%"><strong>ชื่อตัวบรรจง</strong> {{ $tes_confirm_name }}</td>
                    <td>
                        <strong>หลักฐานยืนยัน</strong>
                        <span class="confirm-badge">{{ $tes_confirm_method }}</span>
                        &nbsp; {{ $tes_confirm_at }}
                    </td>
                </tr>
            </table>
        </div>

        {{-- สถานที่กำจัด + คำรับรองผู้กำจัด --}}
        <div class="disposal-box">
            <p class="section-title" style="margin-bottom:2px">สถานที่กำจัด</p>
            <div><strong>{{ $factory_name }}</strong></div>
            @if($factory_address)
                <div class="small">ที่อยู่ {{ $factory_address }}</div>
            @endif
            @if($factory_phone)
                <div class="small">โทรศัพท์ {{ $factory_phone }}</div>
            @endif

            <p class="cert-text" style="margin-top:6px">
                <strong>คำรับรองของผู้กำจัด :</strong>
                ข้าพเจ้าขอรับรองว่าได้รับมูลฝอยติดเชื้อตามที่ระบุข้างต้นนี้
                ปริมาณสุทธิ <strong>{{ number_format((float) ($visit_net ?: $total_weight), 2) }}</strong> กิโลกรัม
            </p>
            <table class="confirm-meta">
                <tr>
                    <td width="40%"><strong>ชื่อตัวบรรจง</strong> {{ $fac_confirm_name }}</td>
                    <td>
                        <strong>หลักฐานยืนยัน</strong>
                        <span class="confirm-badge">{{ $fac_confirm_method }}</span>
                    </td>
                    <td width="28%"><strong>ว.ด.ป. ที่รับมอบ</strong> {{ $fac_confirm_at !== '—' ? $fac_confirm_at : ($visit_date ?: '—') }}</td>
                </tr>
            </table>
        </div>

        <div class="footer">
            TES Group — {{ $meta['code'] }} · เลขที่ {{ $doc_no }}
            · แทนลายเซ็นด้วยหลักฐานยืนยันในระบบ (ไม่พิมพ์รหัส PIN)
        </div>
    </div>
@endforeach
</body>
</html>
