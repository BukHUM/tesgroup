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
            size: A5 landscape;
            margin: 4mm 5mm 3.5mm 5mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: thsarabun, DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            color: #111;
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }

        .page {
            page-break-after: always;
            page-break-inside: avoid;
            overflow: hidden;
        }
        .page:last-child { page-break-after: auto; }

        .top-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1px;
        }
        .top-row td { vertical-align: top; padding: 0; }
        .doc-no-block {
            text-align: right;
            font-size: 9pt;
            line-height: 1.15;
            white-space: nowrap;
        }
        .doc-no-block .code { font-weight: bold; font-size: 10pt; }

        .title-wrap {
            text-align: center;
            margin: 0 0 2px;
            padding: 0;
        }
        .title-wrap h1 {
            font-size: 11pt;
            font-weight: bold;
            margin: 0;
            line-height: 1.15;
        }

        .company-line {
            font-size: 9pt;
            margin: 0 0 2px;
            padding-bottom: 1px;
            border-bottom: 1px solid #333;
        }

        .veh-table { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 2px; }
        .veh-table td { padding: 0 2px; vertical-align: top; }

        .cert-text {
            font-size: 8.5pt;
            margin: 1px 0 1px;
            line-height: 1.15;
        }

        table.grid { width: 100%; border-collapse: collapse; margin: 0 0 2px; font-size: 8.5pt; }
        table.grid th, table.grid td { border: 1px solid #333; padding: 1px 2px; vertical-align: middle; }
        table.grid th {
            font-weight: bold;
            text-align: center;
            font-size: 8pt;
            line-height: 1.1;
        }
        .right { text-align: right; }
        .center { text-align: center; }

        .sign-img {
            max-height: 22px;
            max-width: 90px;
            height: auto;
            width: auto;
            display: block;
            margin: 0 auto;
        }
        .sign-img-inline {
            max-height: 20px;
            max-width: 85px;
            height: auto;
            width: auto;
            vertical-align: middle;
            display: inline-block;
        }
        .sign-line {
            display: inline-block;
            min-width: 70px;
            border-bottom: 1px dotted #555;
            height: 12px;
            vertical-align: bottom;
        }

        .confirm-meta { width: 100%; border-collapse: collapse; font-size: 9pt; margin-top: 0; }
        .confirm-meta td { padding: 0 2px; vertical-align: middle; }

        .disposal-box { margin-top: 1px; }
        .section-title { font-weight: bold; font-size: 9.5pt; margin: 0; }
        .factory-meta { font-size: 8pt; line-height: 1.15; }
    </style>
</head>
<body>
@foreach($pages as $page)
    @php
        $meta = $page['meta'];
        $netKg = (float) (($visit_net !== null && (float) $visit_net > 0) ? $visit_net : $total_weight);
        $facDate = $fac_confirm_at !== '—' ? $fac_confirm_at : ($visit_date ?: '');
    @endphp
    <div class="page">
        <table class="top-row">
            <tr>
                <td></td>
                <td class="doc-no-block" style="width:28%">
                    เลขที่ <strong>{{ $doc_no }}</strong>
                    &nbsp; <span class="code">{{ $meta['code'] }}</span>
                </td>
            </tr>
        </table>

        <div class="title-wrap">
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

        <table class="veh-table">
            <tr>
                <td colspan="2">
                    <strong>ลักษณะพาหนะที่ใช้</strong>
                    &nbsp; ☑ 1. ปรับอุณหภูมิ 10°C หรือต่ำกว่าได้
                    &nbsp; ☐ 2. อื่นๆ ระบุ ........................
                </td>
            </tr>
            <tr>
                <td width="48%"><strong>เลขทะเบียน</strong> {{ $car_no }}</td>
                <td>
                    <strong>ชื่อคนขับรถ</strong> {{ $driver_name }}
                    &nbsp; <strong>โทรศัพท์</strong>
                    @if($driver_phone)
                        {{ $driver_phone }}
                    @else
                        ........................
                    @endif
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <strong>ชื่อพนักงานเก็บขน</strong>
                    {{ $workers ? implode(', ', $workers) : '—' }}
                    &nbsp; <strong>โทรศัพท์</strong>
                    @if(!empty($workers_phone))
                        {{ $workers_phone }}
                    @else
                        ........................
                    @endif
                </td>
            </tr>
        </table>

        <p class="cert-text">
            <strong>คำรับรองของผู้ก่อกำเนิด :</strong>
            ข้าพเจ้าขอรับรองว่าได้ส่งมอบมูลฝอยติดเชื้อตามที่ระบุข้างต้นแล้ว
            คัดแยกประเภท บรรจุ ติดป้าย และฉลากอย่างเหมาะสมตามข้อกำหนดของกฎหมาย
        </p>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width:9%">ว.ด.ป.</th>
                    <th style="width:26%">ชื่อ/ที่อยู่ แหล่งกำเนิดมูลฝอยติดเชื้อ</th>
                    <th style="width:9%">เวลาเข้าเก็บ</th>
                    <th style="width:9%">เวลาออก</th>
                    <th style="width:11%">ปริมาณมูลฝอย (กก.)</th>
                    <th style="width:18%">ชื่อจนพ.รพ. ผู้ส่งมอบมูลฝอย(ตัวบรรจง)</th>
                    <th style="width:18%">ลายเซ็น</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="center">{{ $doc_date }}</td>
                    <td>{{ $hospital_name }}</td>
                    <td class="center">{{ $time_in }}</td>
                    <td class="center">{{ $time_out }}</td>
                    <td class="right">{{ number_format((float) $total_weight, 2) }}</td>
                    <td>{{ $hos_confirm_name }}</td>
                    <td class="center">
                        @if(!empty($hos_sign_src))
                            <img class="sign-img" src="{{ $hos_sign_src }}" alt="ลายเซ็น รพ.">
                        @else
                            <span class="sign-line"></span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <p class="cert-text">
            <strong>คำรับรองของผู้ขนส่ง :</strong>
            ข้าพเจ้าขอรับรองว่าได้รับมูลฝอยติดเชื้อตามที่ระบุข้างต้นแล้ว
            และได้ขนส่งเป็นไปตามข้อกำหนดของกฎหมาย
        </p>
        <table class="confirm-meta">
            <tr>
                <td width="50%"><strong>ชื่อตัวบรรจง</strong> {{ $tes_confirm_name }}</td>
                <td>
                    <strong>ลายเซ็นต์</strong>
                    @if(!empty($tes_sign_src))
                        <img class="sign-img-inline" src="{{ $tes_sign_src }}" alt="ลายเซ็น TES">
                    @else
                        <span class="sign-line"></span>
                    @endif
                </td>
            </tr>
        </table>

        <div class="disposal-box">
            <p class="section-title">สถานที่กำจัด {{ $factory_name }}</p>
            <div class="factory-meta">
                @if($factory_address)
                    ที่อยู่ {{ $factory_address }}
                    &nbsp;
                @endif
                โทรศัพท์ {{ $factory_phone ?: '........................' }}
                &nbsp; โทรสาร {{ !empty($factory_fax) ? $factory_fax : '........................' }}
            </div>

            <p class="cert-text">
                <strong>คำรับรองของผู้กำจัด :</strong>
                ข้าพเจ้าขอรับรองว่าได้รับมูลฝอยติดเชื้อตามที่ระบุข้างต้นนี้
                ปริมาณสุทธิ <strong>{{ number_format($netKg, 2) }}</strong> กิโลกรัม
            </p>
            <table class="confirm-meta">
                <tr>
                    <td width="34%">
                        <strong>ชื่อตัวบรรจง</strong>
                        {{ $fac_confirm_name !== '—' ? $fac_confirm_name : '' }}
                        @if($fac_confirm_name === '—')
                            <span class="sign-line"></span>
                        @endif
                    </td>
                    <td width="33%">
                        <strong>ลายเซ็นต์</strong>
                        @if(!empty($fac_sign_src))
                            <img class="sign-img-inline" src="{{ $fac_sign_src }}" alt="ลายเซ็น ศูนย์">
                        @else
                            <span class="sign-line"></span>
                        @endif
                    </td>
                    <td width="33%">
                        <strong>ว.ด.ป. ที่รับมอบ</strong>
                        {{ $facDate !== '' ? $facDate : '' }}
                        @if($facDate === '')
                            <span class="sign-line"></span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>
@endforeach
</body>
</html>
