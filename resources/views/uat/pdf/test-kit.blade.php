<!DOCTYPE html>
<html lang="th">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>ชุดทดสอบ UAT แอปมือถือ WTMS</title>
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
            margin: 12mm 10mm 12mm 10mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: sarabun, sans-serif;
            font-size: 9pt;
            color: #111;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }

        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }

        h1 {
            font-size: 16pt;
            margin: 0 0 3mm;
        }

        h2 {
            font-size: 12pt;
            margin: 0 0 2mm;
            color: #1e3a5f;
        }

        h3 {
            font-size: 10pt;
            margin: 4mm 0 2mm;
            color: #374151;
        }

        p { margin: 0 0 2mm; }

        .muted { color: #6b7280; font-size: 8pt; }

        .cover-header {
            border-bottom: 0.4mm solid #d1d5db;
            padding-bottom: 4mm;
            margin-bottom: 5mm;
        }

        .cover-header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cover-header-table td { vertical-align: top; }

        .company-logo {
            max-width: 55mm;
            max-height: 16mm;
        }

        table.info {
            width: 100%;
            border-collapse: collapse;
            margin: 3mm 0;
        }

        table.info th,
        table.info td {
            border: 0.2mm solid #d1d5db;
            padding: 1.5mm 2mm;
            text-align: left;
            vertical-align: top;
        }

        table.info th {
            background: #f3f4f6;
            width: 32%;
            font-weight: bold;
        }

        .hint-box {
            background: #eff6ff;
            border: 0.2mm solid #bfdbfe;
            padding: 2.5mm 3mm;
            margin: 3mm 0;
            font-size: 8.5pt;
        }

        .section-intro {
            margin-bottom: 4mm;
        }

        table.qr-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.qr-grid td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            padding: 3mm 2mm;
            border: 0.2mm dashed #e5e7eb;
        }

        table.qr-grid.single td {
            width: 100%;
        }

        .qr-card img {
            width: 42mm;
            height: 42mm;
            display: block;
            margin: 0 auto 2mm;
        }

        .qr-card.large img {
            width: 55mm;
            height: 55mm;
        }

        .qr-payload {
            font-size: 11pt;
            font-weight: bold;
            word-break: break-all;
        }

        .qr-title {
            font-size: 9pt;
            margin-top: 1mm;
        }

        .qr-subtitle {
            font-size: 8pt;
            color: #4b5563;
        }

        table.checklist {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }

        table.checklist th,
        table.checklist td {
            border: 0.2mm solid #d1d5db;
            padding: 1.2mm 1.5mm;
            vertical-align: top;
        }

        table.checklist th {
            background: #f9fafb;
            font-weight: bold;
        }

        .phase-title {
            background: #1e3a5f;
            color: #fff;
            font-weight: bold;
            padding: 1.5mm 2mm;
            margin-top: 3mm;
            font-size: 9pt;
        }

        .checkbox {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
        }

        .page-footer {
            margin-top: 4mm;
            text-align: right;
            font-size: 7pt;
            color: #9ca3af;
        }
    </style>
</head>
<body>

{{-- หน้าปก + สรุปข้อมูล --}}
<div class="page">
    <div class="cover-header">
        <table class="cover-header-table">
            <tr>
                <td style="width: 68%;">
                    <h1>ชุดทดสอบ UAT แอปมือถือ WTMS</h1>
                    <p>QR Code จากฐานข้อมูลจริง — พิมพ์หรือเปิดบนจอแล้วสแกนด้วยแอป</p>
                    <p class="muted">สร้างเมื่อ {{ $data['exported_at'] }} · รันใหม่: <code>php artisan uat:export-mobile-pdf</code></p>
                </td>
                @if(!empty($logoSrc))
                    <td style="width: 32%; text-align: right;">
                        <img src="{{ $logoSrc }}" alt="TES Group" class="company-logo">
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <h2>รายการขนส่งแนะนำ (ลูปเต็ม)</h2>
    @if($data['transaction'])
        <table class="info">
            <tr>
                <th>เลขที่</th>
                <td>{{ $data['transaction']->ref_no }}</td>
            </tr>
            <tr>
                <th>Transaction ID</th>
                <td>{{ $data['transaction']->id }}</td>
            </tr>
            <tr>
                <th>วันที่ / โรงพยาบาล</th>
                <td>{{ $data['transaction']->doc_date }} — {{ $data['transaction']->hospital_name }}</td>
            </tr>
            <tr>
                <th>คนขับ</th>
                <td>
                    @if($data['driver'])
                        {{ $data['driver']->full_name ?: $data['driver']->uname }}
                        ({{ $data['driver']->uname }}) · QR <strong>{{ $data['driver']->qrcode }}</strong>
                    @else
                        —
                    @endif
                </td>
            </tr>
            <tr>
                <th>รถ</th>
                <td>
                    @if($data['car'])
                        {{ $data['car']->car_no }} · QR <strong>{{ $data['car']->qrcode }}</strong>
                    @else
                        —
                    @endif
                </td>
            </tr>
        </table>
    @else
        <p class="hint-box">ไม่พบรายการขนส่งเปิด — สร้างแผนวันนี้ในเว็บ admin ก่อนทดสอบ</p>
    @endif

    @if($data['open_transactions']->count() > 1)
        <h3>รายการเปิดอื่น (เลือกใช้ทั้งลูปหนึ่งรายการ)</h3>
        <table class="info">
            <tr>
                <th>เลขที่</th>
                <th>รพ.</th>
                <th>Driver ID</th>
                <th>Car ID</th>
            </tr>
            @foreach($data['open_transactions'] as $tx)
                <tr>
                    <td>{{ $tx->ref_no }}</td>
                    <td>{{ $tx->hospital_name }}</td>
                    <td>{{ $tx->driver_id }}</td>
                    <td>{{ $tx->car_id }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <h2>สภาพแวดล้อม</h2>
    <table class="info">
        <tr>
            <th>API (staging)</th>
            <td>https://staging.wtms.thaien.co.th/</td>
        </tr>
        <tr>
            <th>API (emulator local)</th>
            <td>http://10.0.2.2/tesgroup/public/</td>
        </tr>
        <tr>
            <th>Admin เว็บ</th>
            <td>pairor@gmail.com / password123 (ดู USER_ACCOUNTS.md)</td>
        </tr>
    </table>

    @if($data['factories']->isNotEmpty())
        <h3>โรงกำจัด (เลือกตอนเช็คอินเช้า)</h3>
        <table class="info">
            @foreach($data['factories'] as $factory)
                <tr>
                    <th>ID {{ $factory->id }}</th>
                    <td>{{ $factory->full_name }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <div class="hint-box">
        <strong>วิธีใช้:</strong> หน้าถัดไปเป็น QR จริงจากระบบ — สแกนด้วยแอป WTMS ตาม Phase ใน checklist ท้ายเอกสาร
        · อัปเดตข้อมูลก่อนทดสอบทุกครั้งด้วยคำสั่งด้านบน
    </div>
</div>

{{-- หน้า QR แยกตามหมวด --}}
@foreach($data['qr_sections'] as $section)
    <div class="page">
        <h2>{{ $section['title'] }}</h2>
        <div class="section-intro">
            <p>{{ $section['hint'] }}</p>
        </div>

        @php
            $items = $section['items'];
            $single = count($items) === 1;
            $rows = array_chunk($items, $single ? 1 : 2);
        @endphp

        <table class="qr-grid {{ $single ? 'single' : '' }}">
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $item)
                        <td>
                            <div class="qr-card {{ $single ? 'large' : '' }}">
                                <img src="{{ $item['qr_src'] }}" alt="">
                                <div class="qr-payload">{{ $item['display_code'] }}</div>
                                <div class="qr-title">{{ $item['title'] }}</div>
                                @if(!empty($item['subtitle']))
                                    <div class="qr-subtitle">{{ $item['subtitle'] }}</div>
                                @endif
                            </div>
                        </td>
                    @endforeach
                    @if(!$single && count($row) < 2)
                        <td></td>
                    @endif
                </tr>
            @endforeach
        </table>

        <div class="page-footer">WTMS UAT · {{ $section['title'] }}</div>
    </div>
@endforeach

{{-- Checklist ย่อ --}}
<div class="page">
    <h2>Checklist ลูปเต็ม (ย่อ)</h2>
    <p class="muted">รายละเอียดเต็ม: docs/uat/MOBILE_FULL_LOOP_UAT.md</p>

    <div class="phase-title">Phase 0 — เตรียมระบบ (เว็บ)</div>
    <table class="checklist">
        <tr><th style="width:6%">#</th><th>งาน</th><th style="width:8%">ผ่าน</th></tr>
        <tr><td>0.1</td><td>Login admin · มีรายการขนส่งวันนี้ยังไม่ปิด</td><td class="checkbox">☐</td></tr>
        <tr><td>0.2</td><td>ผูกคนขับ + รถ + โรงกำจัด · เปิดเมนูมือถือ / IMEI</td><td class="checkbox">☐</td></tr>
        <tr><td>0.3</td><td>มีถัง QR active ที่โรงกำจัด</td><td class="checkbox">☐</td></tr>
    </table>

    <div class="phase-title">Phase 1 — Login แอป</div>
    <table class="checklist">
        <tr><td>1.1</td><td>ล็อกอินเข้า Home · เมนูตาม role ถูกต้อง</td><td class="checkbox">☐</td></tr>
    </table>

    <div class="phase-title">Phase 2 — เช็คอินเช้า + ถังขึ้นรถ</div>
    <table class="checklist">
        <tr><td>2.1</td><td>เลือกโรงกำจัด · สแกนบัตรคนขับ (QR หน้าก่อนหน้า)</td><td class="checkbox">☐</td></tr>
        <tr><td>2.2</td><td>สแกน QR รถ · สแกนถังขึ้นรถ ≥ 1 ใบ</td><td class="checkbox">☐</td></tr>
        <tr><td>2.3</td><td>Negative: สแกนถังก่อนรถ → แจ้งเตือน</td><td class="checkbox">☐</td></tr>
    </table>

    <div class="phase-title">Phase 3 — รายการ รพ. + ออกเดินทาง</div>
    <table class="checklist">
        <tr><td>3.1</td><td>เปิดรายการ รพ. · ออกเดินทาง / ติดตามสถานะ</td><td class="checkbox">☐</td></tr>
    </table>

    <div class="phase-title">Phase 4 — ถึง รพ. สแกนทีม</div>
    <table class="checklist">
        <tr><td>4.1</td><td>สแกนบัตรเก็บขน (QR พนักงาน) คนละคน</td><td class="checkbox">☐</td></tr>
    </table>

    <div class="phase-title">Phase 5–7 — ชั่ง · รูป · PIN · เช็คเอาท์ รพ.</div>
    <table class="checklist">
        <tr><td>5</td><td>ชั่งน้ำหนัก · สแกนถังลง · บันทึกรายการ</td><td class="checkbox">☐</td></tr>
        <tr><td>6</td><td>ถ่ายรูป · สร้าง/ยืนยัน PIN ลูกค้า</td><td class="checkbox">☐</td></tr>
        <tr><td>7</td><td>เช็คเอาท์ออกจาก รพ.</td><td class="checkbox">☐</td></tr>
    </table>

    <div class="phase-title">Phase 8–10 — โรงกำจัด · ปิดวัน · ตรวจเว็บ</div>
    <table class="checklist">
        <tr><td>8</td><td>ถึงโรงกำจัด · ชั่ง/สแกนถังตาม flow</td><td class="checkbox">☐</td></tr>
        <tr><td>9</td><td>ปิดวัน / สรุปงาน</td><td class="checkbox">☐</td></tr>
        <tr><td>10</td><td>ตรวจผลบนเว็บ admin ตรงกับที่ทำบนแอป</td><td class="checkbox">☐</td></tr>
    </table>

    <p style="margin-top:5mm;"><strong>เลขที่รายการที่ใช้ทั้งลูป:</strong> ________________________</p>
    <p><strong>ผู้ทดสอบ / วันที่:</strong> ________________________</p>
</div>

</body>
</html>
