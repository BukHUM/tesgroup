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
            margin: 5mm 6mm 4.5mm 6mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: thsarabun, DejaVu Sans, sans-serif;
            font-size: 10pt;
            color: #111;
            margin: 0;
            padding: 0;
            line-height: 1.22;
        }

        /* ความสูงเนื้อหา A5 landscape หลังหักขอบ — ดันท้ายเอกสารลงล่าง ลดช่องว่างแดง */
        .sheet {
            position: relative;
            width: 100%;
            height: 388pt;
            overflow: hidden;
        }
        .sheet-main {
            padding-bottom: 118pt;
        }
        .sheet-foot {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
        }

        .doc-no-block {
            text-align: right;
            font-size: 10pt;
            line-height: 1.22;
            margin-bottom: 2px;
        }
        .doc-no-block .code { font-weight: bold; font-size: 11pt; }

        .title-wrap {
            text-align: center;
            margin: 0 0 4px;
            padding: 0;
        }
        .title-wrap h1 {
            font-size: 12pt;
            font-weight: bold;
            margin: 0;
            line-height: 1.22;
        }

        .company-line {
            font-size: 10pt;
            margin: 0 0 5px;
            padding-bottom: 3px;
            border-bottom: 1px solid #333;
        }

        .veh-table { width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 5px; }
        .veh-table td { padding: 1px 2px; vertical-align: top; }

        .cert-text {
            font-size: 9.5pt;
            margin: 4px 0 3px;
            line-height: 1.22;
        }

        table.grid { width: 100%; border-collapse: collapse; margin: 0 0 5px; font-size: 9.5pt; }
        table.grid th, table.grid td { border: 1px solid #333; padding: 3px 3px; vertical-align: middle; }
        table.grid th {
            font-weight: bold;
            text-align: center;
            font-size: 9pt;
            line-height: 1.15;
        }
        .right { text-align: right; }
        .center { text-align: center; }

        .sign-img {
            max-height: 30px;
            max-width: 105px;
            height: auto;
            width: auto;
            display: block;
            margin: 0 auto;
        }
        .sign-img-inline {
            max-height: 28px;
            max-width: 95px;
            height: auto;
            width: auto;
            vertical-align: middle;
            display: inline-block;
        }
        .sign-line {
            display: inline-block;
            min-width: 85px;
            border-bottom: 1px dotted #555;
            height: 14px;
            vertical-align: bottom;
        }

        .confirm-meta { width: 100%; border-collapse: collapse; font-size: 10pt; margin-top: 2px; }
        .confirm-meta td { padding: 2px 3px; vertical-align: middle; }

        .section-title { font-weight: bold; font-size: 10.5pt; margin: 0 0 2px; }
        .factory-meta { font-size: 9.5pt; line-height: 1.22; margin-bottom: 3px; }
    </style>
</head>
<body>
@foreach($pages as $page)
    @php
        $meta = $page['meta'];
        $netKg = (float) (($visit_net !== null && (float) $visit_net > 0) ? $visit_net : $total_weight);
        $facDate = $fac_confirm_at !== '—' ? $fac_confirm_at : ($visit_date ?: '');
    @endphp
    <div @if (! $loop->last) style="page-break-after: always;" @endif>
        <div class="sheet">
            <div class="sheet-main">
                <div class="doc-no-block">
                    เลขที่ <strong>{{ $doc_no }}</strong><br>
                    <span class="code">{{ $meta['code'] }}</span>
                </div>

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
            </div>

            <div class="sheet-foot">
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
    </div>
@endforeach
</body>
</html>
