<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>นโยบายความเป็นส่วนตัว — TES - WTMS</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, 'Segoe UI', 'Noto Sans Thai', sans-serif;
            background: #f0f4f8;
            color: #1f2937;
            line-height: 1.65;
            font-size: 15px;
        }
        .wrap {
            max-width: 720px;
            margin: 0 auto;
            padding: 20px 16px 40px;
        }
        .card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 4px 24px rgba(15, 23, 42, .07);
            overflow: hidden;
        }
        .head {
            background: linear-gradient(135deg, #0d47a1 0%, #1565c0 55%, #1e88e5 100%);
            color: #fff;
            padding: 24px 20px;
        }
        .head h1 {
            margin: 0 0 6px;
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: .02em;
        }
        .head .sub {
            margin: 0;
            font-size: .9rem;
            opacity: .92;
        }
        .badge {
            display: inline-block;
            margin-top: 12px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(255,255,255,.15);
            border: 1px solid rgba(255,255,255,.25);
            font-size: .75rem;
        }
        .body { padding: 22px 20px 28px; }
        h2 {
            margin: 1.5rem 0 .5rem;
            font-size: 1.05rem;
            color: #0d47a1;
        }
        h2:first-child { margin-top: 0; }
        p { margin: .5rem 0; }
        ul {
            margin: .4rem 0 .8rem;
            padding-left: 1.25rem;
        }
        li { margin: .35rem 0; }
        .muted { color: #6b7280; font-size: .9rem; }
        .contact {
            margin-top: 1.25rem;
            padding: 14px 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }
        .contact a { color: #1565c0; word-break: break-all; }
        footer {
            margin-top: 20px;
            text-align: center;
            font-size: .8rem;
            color: #9ca3af;
        }
    </style>
</head>
<body>
<div class="wrap">
    <article class="card">
        <header class="head">
            <h1>นโยบายความเป็นส่วนตัว</h1>
            <p class="sub">แอปมือถือ TES - WTMS (E-Manifest System)</p>
            <span class="badge">เวอร์ชัน {{ $version }}</span>
        </header>
        <div class="body">
            <p class="muted">
                นโยบายฉบับนี้อธิบายการเก็บรวบรวม ใช้ และเปิดเผยข้อมูลส่วนบุคคลเมื่อท่านใช้งานแอปพลิเคชัน
                <strong>TES - WTMS</strong> ของ <strong>{{ config('app.company_name') }}</strong> (“TES Group”, “เรา”)
                ตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 (PDPA)
            </p>

            <h2>1. ขอบเขตการใช้งาน</h2>
            <p>
                แอปนี้จัดทำสำหรับ <strong>พนักงานและผู้ใช้งานที่ได้รับบัญชีจาก TES Group</strong>
                เพื่อบันทึกและติดตามงานเก็บขนมูลฝอยทางการแพทย์ (E-Manifest) ไม่ได้เปิดให้สมัครใช้งานเองโดยบุคคลทั่วไป
            </p>

            <h2>2. ข้อมูลที่เราเก็บรวบรวม</h2>
            <ul>
                <li><strong>ข้อมูลบัญชีผู้ใช้</strong> — รหัสพนักงาน/ชื่อผู้ใช้ ชื่อ-นามสกุล บทบาท สายงาน และข้อมูลที่จำเป็นเพื่อยืนยันตัวตน</li>
                <li><strong>ข้อมูลอุปกรณ์</strong> — รหัสอุปกรณ์ (เช่น Android ID / IMEI ตามที่ระบบและนโยบายแพลตฟอร์มอนุญาต) รุ่นเครื่อง ระบบปฏิบัติการ และเวอร์ชันแอป</li>
                <li><strong>ตำแหน่งที่ตั้ง (GPS)</strong> — พิกัดละติจูด/ลองจิจูดเมื่อเช็คอิน เช็คเอาท์ แจ้งการเดินทาง หรือขั้นตอนงานที่กำหนดให้บันทึกตำแหน่ง</li>
                <li><strong>กล้อง (สแกน QR)</strong> — ใช้สแกนรหัส QR ของรถ ถัง อุปกรณ์ และจุดทำงาน ภาพจากกล้องไม่ถูกเก็บเพื่อวัตถุประสงค์อื่นนอกจากการสแกน ยกเว้นกรณีที่ระบบกำหนดให้แนบรูปในขั้นตอนงาน</li>
                <li><strong>ข้อมูลการปฏิบัติงาน</strong> — รายการเก็บขน โรงพยาบาล/โรงงาน น้ำหนัก จำนวนถัง ลายเซ็น รูปถ่าย (ถ้ามี) สถานะงาน และเวลาที่บันทึก</li>
                <li><strong>บลูทูธ (ถ้าเปิดใช้)</strong> — การเชื่อมต่อเครื่องชั่งหรืออุปกรณ์สนามที่รองรับ</li>
                <li><strong>บันทึกการใช้งาน (log)</strong> — เหตุการณ์ข้อผิดพลาด การเชื่อมต่อ API และข้อมูลทางเทคนิคเพื่อแก้ปัญหาและรักษาความปลอดภัย (ไม่บันทึกรหัสผ่านลง log)</li>
            </ul>

            <h2>3. วัตถุประสงค์ในการใช้ข้อมูล</h2>
            <ul>
                <li>ยืนยันตัวตนและควบคุมสิทธิ์การเข้าใช้ระบบ</li>
                <li>บันทึกและส่งข้อมูลงานเก็บขนมูลฝอยเข้าระบบ WTMS กลาง</li>
                <li>ยืนยันว่าผู้ปฏิบัติงานอยู่ในพื้นที่หรือจุดที่กำหนด (เช่น การเช็คอินที่โรงพยาบาล)</li>
                <li>ติดตามสถานะงาน แจ้งลูกค้า (เช่น ผ่าน LINE ตามการตั้งค่าขององค์กร) และจัดทำรายงานภายใน</li>
                <li>รองรับการทำงานเมื่อสัญญาณไม่เสถียร (คิวส่งข้อมูลชั่วคราวในเครื่อง)</li>
                <li>ปรับปรุงความปลอดภัย ความเสถียร และการสนับสนุนผู้ใช้</li>
            </ul>

            <h2>4. ฐานทางกฎหมาย</h2>
            <p>
                เราประมวลผลข้อมูลตามความจำเป็นเพื่อการปฏิบัติตามสัญญาหรือข้อตกลงการจ้างงาน/การใช้บริการภายในองค์กร
                ความจำเป็นเพื่อประโยชน์โดยชอบด้วยกฎหมายของ TES Group ในการบริหารงานขนส่งมูลฝอย
                และตามหน้าที่ตามกฎหมายที่เกี่ยวข้อง (รวมถึงการบันทึก E-Manifest)
            </p>

            <h2>5. การเก็บรักษาและการส่งต่อข้อมูล</h2>
            <p>
                ข้อมูลถูกส่งไปยังเซิร์ฟเวอร์ WTMS ของ TES Group ผ่านการเชื่อมต่อที่เข้ารหัส (HTTPS)
                และเก็บรักษาตามระยะเวลาที่จำเป็นต่อการดำเนินธุรกิจ การปฏิบัติตามกฎหมาย และการตรวจสอบภายใน
                เราไม่ขายข้อมูลส่วนบุคคลของท่านให้บุคคลภายนอก
            </p>
            <p>
                อาจเปิดเผยข้อมูลแก่ผู้ให้บริการโครงสร้างพื้นฐาน (โฮสติ้ง) หรือหน่วยงานที่กฎหมายกำหนด
                เท่าที่จำเป็นและภายใต้มาตรการคุ้มครองที่เหมาะสม
            </p>

            <h2>6. สิทธิ์ของท่าน</h2>
            <p>ภายใต้ PDPA ท่านอาจมีสิทธิขอเข้าถึง แก้ไข ลบ จำกัด หรือคัดค้านการประมวลผลข้อมูลส่วนบุคคล
                และขอให้โอนย้ายข้อมูล (ตามที่กฎหมายอนุญาต) โดยติดต่อช่องทางด้านล่าง
                การปิดบัญชีหรือเพิกถอนสิทธิ์บางอย่างอาจส่งผลให้ไม่สามารถใช้งานแอปได้</p>

            <h2>7. ความปลอดภัย</h2>
            <p>
                เราใช้มาตรการทางเทคนิคและการบริหารจัดการที่เหมาะสม เช่น การยืนยันตัวตน การเข้ารหัสการสื่อสาร
                และการจำกัดสิทธิ์ตามบทบาท อย่างไรก็ตาม ไม่มีระบบใดปลอดภัยได้อย่างสมบูรณ์ 100%
            </p>

            <h2>8. การเปลี่ยนแปลงนโยบาย</h2>
            <p>
                เราอาจปรับปรุงนโยบายนี้เป็นครั้งคราว โดยจะแสดงเวอร์ชันล่าสุดบนหน้านี้
                การใช้งานแอปต่อไปหลังมีการเปลี่ยนแปลงถือว่าท่านทราบนโยบายฉบับปรับปรุง
            </p>

            <h2>9. ติดต่อเรา</h2>
            <div class="contact">
                <p><strong>ผู้ควบคุมข้อมูล:</strong> {{ config('app.company_name') }} (TES Group)</p>
                @if($contactEmail)
                    <p>อีเมล: <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></p>
                @else
                    <p>อีเมล: กรุณาติดต่อผู้ดูแลระบบ WTMS ภายในองค์กร</p>
                @endif
                @if($contactPhone)
                    <p>โทรศัพท์: {{ $contactPhone }}</p>
                @endif
            </div>
        </div>
    </article>
    <footer>
        © {{ date('Y') }} TES Group — {{ config('app.company_name') }}
    </footer>
</div>
</body>
</html>
