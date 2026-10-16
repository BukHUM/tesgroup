<!DOCTYPE html>
<html lang="th">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>เอกสาร ตช. — {{ $doc_no }}</title>
    <style>
        @font-face {
            font-family: '{{ $fontFamily }}';
            font-style: normal;
            font-weight: normal;
            src: url('{{ $fontRegular }}') format('truetype');
        }
        @font-face {
            font-family: '{{ $fontFamily }}';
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
            font-family: '{{ $fontFamily }}', DejaVu Sans, sans-serif;
            font-size: 11pt;
            color: #111;
            margin: 0;
            padding: 0;
            line-height: 1.15;
        }

        /* ความสูงเนื้อหา A5 landscape หลังหักขอบ — ดันท้ายเอกสารลงล่าง */
        .sheet {
            position: relative;
            width: 100%;
            height: 368pt;
            overflow: hidden;
        }
        .sheet-main {
            padding-bottom: 108pt;
        }

        .doc-no-block {
            text-align: right;
            font-size: 11pt;
            line-height: 1.15;
            margin-bottom: 1px;
            font-weight: normal;
        }
        .doc-no-block .code { font-weight: normal; font-size: 12pt; }

        .title-wrap {
            text-align: center;
            margin: 0 0 3px;
            padding: 0;
        }
        .title-wrap h1 {
            font-size: 13pt;
            font-weight: bold;
            margin: 0;
            line-height: 1.15;
        }

        .company-line {
            font-size: 11pt;
            font-weight: normal;
            margin: 0 0 3px;
            padding-bottom: 2px;
            border-bottom: 1px solid #333;
        }

        .veh-table { width: 100%; border-collapse: collapse; font-size: 11pt; margin-bottom: 3px; }
        .veh-table td { padding: 1px 2px; vertical-align: top; font-weight: normal; }

        .cert-text {
            font-size: 10.5pt;
            margin: 3px 0 2px;
            line-height: 1.15;
            font-weight: normal;
        }
        .cert-text .cert-label,
        .lbl,
        .title-wrap h1,
        table.grid th {
            font-weight: bold;
        }

        /*
         * TH Sarabun: DomPDF วาง baseline ค่อนลง — ช่องว่างบนมากกว่าล่าง
         * บีบ line-height + padding-bottom มากกว่าบน (ไม่ต่ำจนตัดสระ)
         */
        table.grid { width: 100%; border-collapse: collapse; margin: 0 0 3px; font-size: 10.5pt; }
        table.grid th, table.grid td {
            border: 1px solid #333;
            padding: 0 3px 2px;
            vertical-align: middle;
            line-height: 1.05;
        }
        table.grid th {
            text-align: center;
            font-size: 10pt;
            line-height: 1.05;
            padding: 0 3px 3px;
        }
        table.grid td { font-weight: normal; }
        .right { text-align: right; }
        .center { text-align: center; }

        .sign-img {
            max-height: 28px;
            max-width: 100px;
            height: auto;
            width: auto;
            display: block;
            margin: 0 auto;
        }
        .sign-img-inline {
            max-height: 26px;
            max-width: 90px;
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

        .confirm-meta { width: 100%; border-collapse: collapse; font-size: 11pt; margin-top: 1px; }
        .confirm-meta td { padding: 1px 3px; vertical-align: middle; font-weight: normal; }

        .section-title { font-size: 11.5pt; margin: 0 0 1px; font-weight: normal; }
        .factory-meta { font-size: 10.5pt; line-height: 1.15; margin-bottom: 2px; font-weight: normal; }

        /* เส้นแบ่งสถานที่กำจัด — หนาเท่าเส้นใต้ชื่อเอกชน (วงกลม 2) */
        .sheet-foot {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding-top: 6px;
            border-top: 1px solid #333;
        }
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
                    เลขที่ {{ $doc_no }}<br>
                    <span class="code">{{ $meta['code'] }}</span>
                </div>

                <div class="title-wrap">
                    <h1>{{ $meta['title'] }} {{ $meta['copy_note'] }}</h1>
                </div>

                <div class="company-line">
                    <strong class="lbl">ชื่อเอกชน/ผู้เก็บขน ที่อยู่</strong>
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
                            <strong class="lbl">ลักษณะพาหนะที่ใช้</strong>
                            &nbsp; ☑ 1. ปรับอุณหภูมิ 10°C หรือต่ำกว่าได้
                            &nbsp; ☐ 2. อื่นๆ ระบุ ........................
                        </td>
                    </tr>
                    <tr>
                        <td width="48%">เลขทะเบียน {{ $car_no }}</td>
                        <td>
                            <strong class="lbl">ชื่อคนขับรถ</strong> {{ $driver_name }}
                            &nbsp; โทรศัพท์
                            @if($driver_phone)
                                {{ $driver_phone }}
                            @else
                                ........................
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <strong class="lbl">ชื่อพนักงานเก็บขน</strong>
                            {{ $workers ? implode(', ', $workers) : '—' }}
                            &nbsp; โทรศัพท์
                            @if(!empty($workers_phone))
                                {{ $workers_phone }}
                            @else
                                ........................
                            @endif
                        </td>
                    </tr>
                </table>

                <p class="cert-text">
                    <strong class="cert-label">คำรับรองของผู้ก่อกำเนิด :</strong>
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
                            <th style="width:18%">ลายเซ็นต์</th>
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
                    <strong class="cert-label">คำรับรองของผู้ขนส่ง :</strong>
                    ข้าพเจ้าขอรับรองว่าได้รับมูลฝอยติดเชื้อตามที่ระบุข้างต้นแล้ว
                    และได้ขนส่งเป็นไปตามข้อกำหนดของกฎหมาย
                </p>
                <table class="confirm-meta">
                    <tr>
                        <td width="50%"><strong class="lbl">ชื่อตัวบรรจง</strong> {{ $tes_confirm_name }}</td>
                        <td>
                            ลายเซ็นต์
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
                <p class="section-title"><strong class="lbl">สถานที่กำจัด :</strong> {{ $factory_name }}</p>
                <div class="factory-meta">
                    @if($factory_address)
                        ที่อยู่ {{ $factory_address }}
                        &nbsp;
                    @endif
                    โทรศัพท์ {{ $factory_phone ?: '........................' }}
                    &nbsp; โทรสาร {{ !empty($factory_fax) ? $factory_fax : '........................' }}
                </div>
                <p class="cert-text">
                    <strong class="cert-label">คำรับรองของผู้กำจัด :</strong>
                    ข้าพเจ้าขอรับรองว่าได้รับมูลฝอยติดเชื้อตามที่ระบุข้างต้นนี้
                    ปริมาณสุทธิ <strong>{{ number_format($netKg, 2) }}</strong> กิโลกรัม
                </p>
                <table class="confirm-meta">
                    <tr>
                        <td width="34%">
                            <strong class="lbl">ชื่อตัวบรรจง</strong>
                            {{ $fac_confirm_name !== '—' ? $fac_confirm_name : '' }}
                            @if($fac_confirm_name === '—')
                                <span class="sign-line"></span>
                            @endif
                        </td>
                        <td width="33%">
                            <strong class="lbl">ลายเซ็นต์</strong>
                            @if(!empty($fac_sign_src))
                                <img class="sign-img-inline" src="{{ $fac_sign_src }}" alt="ลายเซ็น ศูนย์">
                            @else
                                <span class="sign-line"></span>
                            @endif
                        </td>
                        <td width="33%">
                            <strong class="lbl">ว.ด.ป. ที่รับมอบ</strong>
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
