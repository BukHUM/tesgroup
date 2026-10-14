# แผน QR Code พนักงานภาคสนาม (ผู้ใช้และสิทธิ์ › พนักงาน)

เอกสารสรุปสถานะระบบ ช่องว่างที่ต้องเติม และแผน implement สำหรับ **สร้าง / พิมพ์ QR บัตรพนักงาน** ให้สแกนในแอปมือถือได้ — อ้างอิงรูปแบบงานจาก **อุปกรณ์ & QR** (ถัง / เครื่องชั่ง / ปริ๊นเตอร์ ฯลฯ)

**อัปเดต:** 2026-06-04  
**สถานะ:** §3.1 Backend + §3.2 UI **implement แล้ว** — ทดสอบ E2E สแกนมือถือ / backfill ข้อมูลจริงยังทำได้ต่อ

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | `POST /addEmployeeToTransection` — สแกนพนักงานบนรายการ |
| [`MOBILE_QUICK_LOGIN_PLAN.md`](./MOBILE_QUICK_LOGIN_PLAN.md) | สแกนบัตร QR สำหรับ login (เฟสอนาคต — แยกจากงานนี้แต่ใช้ค่า `qrcode` เดียวกัน) |
| [`USER_ACCOUNTS.md`](./USER_ACCOUNTS.md) | โครงสร้าง `tb_user` / บทบาท |
| [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md) | นโยบาย cache / API มือถือ |
| [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md) | ความปลอดภัย re-auth / audit |

---

## 1. เป้าหมายธุรกิจ

| หัวข้อ | รายละเอียด |
|--------|------------|
| **ผู้ใช้** | พนักงานภาคสนาม (คนขับ / ลูกทีม / เก็บขน) |
| **การใช้งานจริง** | สแกน QR บนบัตรเพื่อ **ยืนยันตัวตน** ในแอป (เช่น ลงทะเบียนคนขับ–ลูกทีมบนรายการเก็บขน) |
| **หลังบ้าน** | หน้า **ผู้ใช้และสิทธิ์ › พนักงาน** ต้อง **สร้างรหัส QR** และ **พิมพ์** (เดี่ยว / หลายคน) ได้คล้ายเมนูอุปกรณ์ |
| **นอกขอบเขตรอบแรก (แนะนำ)** | Quick login ด้วย QR อย่างเดียว — ดู [`MOBILE_QUICK_LOGIN_PLAN.md`](./MOBILE_QUICK_LOGIN_PLAN.md) §4.3 |

---

## 2. สถานะระบบวันนี้

### 2.1 ฐานข้อมูลและโมเดล

| ส่วน | สถานะ |
|------|--------|
| คอลัมน์ `tb_user.qrcode` (VARCHAR 50) | มีแล้ว — comment «รหัส QR Code» |
| `User::$fillable` รวม `qrcode` | มีแล้ว |
| Unique index บน `qrcode` | **ยังไม่มี** — ควรเพิ่มก่อน production |
| `UserController` create/update | **ไม่รับ/ไม่บันทึก** `qrcode` |
| หน้า users (index / create / edit / show) | **ไม่แสดง** QR |

### 2.2 แอปมือถือ (สแกนพนักงานบนรายการ)

Flow ปัจจุบัน (`mobile_app/lib/empscan/`):

1. หน้ารายการ → สแกน **คนขับ** (`dt_group=driver`) หรือ **ลูกทีม** (`dt_group=worker`)
2. `ScanQrEmp` ส่ง `POST api/addEmployeeToTransection` พร้อม `qrcode`, `dt_group`, `transection_id`, พิกัด
3. Backend `MobileTransactionEmpService::resolveTarget()` ค้นหา:
   - `car_no` → `tb_car.qrcode`
   - อื่น ๆ → `tb_user` ที่ `inactive=0` และ (`qrcode` = ค่าที่สแกน **หรือ** `uname` = ค่าที่สแกน)

```208:217:app/Services/Mobile/MobileTransactionEmpService.php
        $user = DB::table('tb_user')
            ->where('inactive', 0)
            ->where(function ($q) use ($qrcode) {
                $q->where('qrcode', $qrcode)->orWhere('uname', $qrcode);
            })
            ->first(['id']);
```

**สรุป:** แอปพร้อมสแกนแล้ว **ถ้า** หลังบ้านใส่ค่า `tb_user.qrcode` ให้พนักงาน — ไม่จำเป็นต้องแก้ API รอบแรก (ยกเว้นต้องการ validation เพิ่ม เช่น บังคับมี QR / ห้ามใช้ `uname` เป็น fallback)

### 2.3 ข้อมูลทดสอบ / legacy

| รายการ | หมายเหตุ |
|--------|----------|
| Emulator | `scan_qr_emp.dart` ใส่ `02-0000001` เมื่อไม่ใช่มือถือจริง |
| Seeder admin | `qrcode = ADMIN001` |
| รูปแบบเก่า (สันนิษฐาน) | `02-XXXXXXX` — อาจมาจากระบบเดิม / `tb_qrcode_pre_fix` |

ตาราง `tb_qrcode_pre_fix` มีใน DB แต่ **ไม่ได้ผูกกับ generator อุปกรณ์ปัจจุบัน** (อุปกรณ์ใช้ prefix คงที่ใน PHP เช่น `SCA-`, `PRT-`)

### 2.4 อุปกรณ์ & QR (แบบอย่างที่จะเลียนแบบ)

| ความสามารถ | ตัวอย่างในโค้ด |
|------------|----------------|
| สร้างรหัสอัตโนมัติ | `ScaleQrCodeGenerator` → `SCA-YYMMDDXXXX` + cache lock |
| สร้างตอนเพิ่มรายการ | `ScaleController::store` ใส่ `qr_code` ทันที |
| ฟอร์ม readonly + preview | `scales/partials/form-qr-fields.blade.php` + `form-qr-script.blade.php` |
| รายการ: คลิกดู QR modal | `scales/index.blade.php` |
| API สร้างถ้ายังไม่มี | `POST /scales/{scale}/generate-qr` |
| พิมพ์ PDF หลายใบ (A4, grid) | `ScaleQrPdfExporter` + `scales/pdf/qr-labels.blade.php` + `GET /scales/print-qr-pdf` |
| พิมพ์เดี่ยวจาก modal | QR Server API + `window.print()` |

---

## 3. ช่องว่างที่ต้องทำ (Gap)

### 3.1 Backend ✅

| # | งาน | สถานะ |
|---|-----|--------|
| B1 | `UserQrCodeGenerator` (`EMP-{รหัสพนักงาน}`) | ✅ `app/Services/UserQrCodeGenerator.php` |
| B2 | Auto `qrcode` ตอน create + `POST users/{user}/generate-qr` | ✅ `UserController`, `UserEmployeeQrService` |
| B3 | Unique `(qrcode, inactive)` + immutable (ไม่รับแก้ในฟอร์ม) | ✅ migration + service |
| B4 | `UserQrPdfExporter` + `users/pdf/qr-labels.blade.php` | ✅ |
| B5 | `GET users/print-qr-pdf`, `generate-qr`, `rotate-qr`, `print-qr` | ✅ `routes/web.php` |
| B6 | Migration index/unique | ✅ `2026_06_04_210000_add_tb_user_qrcode_indexes.php` |
| B7 | `php artisan users:backfill-employee-qr` (`--mobile-only`, `--execute`) | ✅ |
| B8 | Audit `generate_qr` / `rotate_qr` / `print_qr` | ✅ |
| B9 | `MobileTransactionEmpService` — เฉพาะ `qrcode` (ไม่ fallback `uname`) | ✅ |

### 3.2 หลังบ้าน (UI) — พนักงาน ✅

| # | งาน | สถานะ |
|---|-----|--------|
| U1 | Section «บัตร QR» ใน create/edit + preview จากรหัสพนักงาน | ✅ `form-qr-fields`, `form-qr-script` |
| U2 | หน้า show: QR + ดู/พิมพ์/สร้าง/rotate | ✅ `show-qr-section` |
| U3 | index: คอลัมน์ QR + modal | ✅ + `user-qr-shared` |
| U4 | ปุ่ม «พิมพ์ QR Code» + modal แผนก/สถานะ | ✅ `print-qr-modal` |
| U5 | ปุ่ม «สร้าง QR» แถวที่ยังไม่มี (AJAX) | ✅ `data-user-generate-qr` |

สิทธิ์: ใช้ `web.permission:users` (เมนูพนักงานมีอยู่แล้ว) — ไม่ต้องแยก permission ใหม่เว้นแต่ธุรกิจต้องการจำกัดย่อย

### 3.3 แอปมือถือ

| # | งาน | หมายเหตุ |
|---|-----|----------|
| M1 | **ไม่บังคับ** รอบแรก — API รองรับแล้ว | |
| M2 | ลบ/จำกัด mock `02-0000001` ใน production build | ต่ำ |
| M3 | ข้อความ error จาก server แสดงชัด («ไม่พบคิวอาร์โค้ด») | ต่ำ |
| M4 | (อนาคต) Quick login สแกนบัตร | [`MOBILE_QUICK_LOGIN_PLAN.md`](./MOBILE_QUICK_LOGIN_PLAN.md) |

### 3.4 ทดสอบ

| # | งาน |
|---|-----|
| T1 | Unit: `UserQrCodeGenerator` (EMP-รหัสพนักงาน, validation อักขระ) |
| T2 | Feature: สร้าง user → มี qrcode → สแกนผ่าน `MobileTransactionEmpService` |
| T3 | PDF: มี GD, ฟอนต์ไทย, จำนวนสูงสุดต่อไฟล์ |

---

## 4. ข้อเสนอรูปแบบรหัส QR

### 4.1 รูปแบบที่ใช้: `EMP-{รหัสพนักงาน}` ✅

| ส่วน | รายละเอียด |
|------|------------|
| Prefix | `EMP-` (คงที่) |
| ตัวระบุ | ค่า `tb_user.user_code` (รหัสพนักงาน) — ตัดช่องว่าง แล้ว **แปลงเป็นตัวพิมพ์ใหญ่ทั้งหมด** |
| อักขระที่รองรับ | `a-z` `A-Z` `0-9` `.` `_` `-` (ป้อนเล็ก/ใหญ่ได้ — บันทึกใน QR เป็นตัวใหญ่) |
| ความยาว | รวม prefix ไม่เกิน 50 ตัวอักษร (`qrcode` column) |

**ตัวอย่าง:** รหัสพนักงาน `epm025` → QR `EMP-EPM025` · `admin001` → `EMP-ADMIN001`

**ข้อกำหนดหลังบ้าน:**

- สร้างพนักงานใหม่ต้องมี **รหัสพนักงาน** (required) จึงจะออก QR อัตโนมัติได้
- `users:backfill-employee-qr` ข้ามแถวที่ไม่มี `user_code`
- **Rotate บัตรหาย:** ถ้า `EMP-{รหัส}` ซ้ำกับบัตรเดิม ระบบออก `EMP-{รหัส}-2`, `-3`, … จนกว่าจะไม่ซ้ำ

### 4.2 สิ่งที่ไม่ควรใช้เป็น payload QR

| แบบ | เหตุผล |
|-----|--------|
| `user_code` อย่างเดียว (ไม่มี prefix) | สับสนกับรหัสอื่น / legacy — ใช้ `EMP-` นำหน้าเสมอ |
| `uname` | ใช้ล็อกอินได้ — ไม่ใช้เป็น QR |
| รหัสผ่าน / token | ห้ามเด็ดขาด |

### 4.3 Legacy `02-...`

- ข้อมูลเก่าที่มี `02-0000001` ยัง resolve ได้ถ้าตรง `tb_user.qrcode`
- พนักงานใหม่ใช้ `EMP-...` เป็นหลัก
- (ทางเลือก) เก็บ mapping ในเอกสารปฏิบัติการ — ไม่ต้อง migrate ถ้า backfill ครบ

### 4.4 นโยบายหลังออกบัตร

| นโยบาย | คำอธิบาย |
|--------|----------|
| **Immutable (แนะนำรอบแรก)** | สร้างครั้งเดียว readonly เหมือน `qr_code` อุปกรณ์ |
| **Rotate** | เมื่อพนักงานลาออก / บัตรหาย — สร้างรหัสใหม่ + บัตรเก่าใช้ไม่ได้ (ต้องมีปุ่ม admin + audit) |

---

## 5. สถาปัตยกรรม (เป้าหมาย)

```mermaid
flowchart LR
  subgraph Web["หลังบ้าน — พนักงาน"]
    UI[users index / form / show]
    Gen[UserQrCodeGenerator]
    PDF[UserQrPdfExporter]
    DB[(tb_user.qrcode)]
    UI --> Gen --> DB
    UI --> PDF
  end

  subgraph Mobile["แอปมือถือ"]
    Scan[ScanQrEmp]
    API[POST addEmployeeToTransection]
    Svc[MobileTransactionEmpService]
    Scan --> API --> Svc --> DB
  end

  Print[พิมพ์บัตรกระดาษ] --> Scan
  UI --> Print
```

---

## 6. แผนเฟส implement

### เฟส 1 — รหัส + บันทึก (MVP)

1. `UserQrCodeGenerator` + migration index/unique
2. `UserController@store` — สร้าง `qrcode` อัตโนมัติ (หรือ checkbox «สร้าง QR» default เปิด)
3. Partial `users/partials/form-qr-fields.blade.php` + script preview
4. `POST users/{user}/generate-qr` (ถ้ายังไม่มี)
5. แสดง QR ใน `show` + คอลัมน์ใน `index`

**ผลลัพธ์:** HR สร้างพนักงานแล้วมีรหัส สแกนในแอปได้ทันที

### เฟส 2 — พิมพ์

1. `UserQrPdfExporter` + `resources/views/users/pdf/qr-labels.blade.php`  
   - ป้ายต่อใบ: QR + `full_name` + `user_code` (และโลโก้บริษัทถ้ามี)
2. `GET users/print-qr-pdf` — กรอง: แผนก, สถานะ active, (ทางเลือก) เฉพาะ role ที่ `allow_mobile_login`
3. Modal พิมพ์จาก index (คัดลอกจาก scales)
4. พิมพ์เดี่ยวจาก show (modal + `window.print` หรือ PDF 1 แถว)

**ผลลัพธ์:** ปริ๊นต์บัตรแจกภาคสนามได้เป็น batch

### เฟส 3 — ข้อมูลเก่า + ความปลอดภัย

1. Artisan `users:backfill-employee-qr` (dry-run / limit)
2. ปุ่ม rotate QR + ยืนยัน SweetAlert + audit
3. (ถ้าต้องการ) ปิด fallback `uname` ใน `MobileTransactionEmpService`
4. อัปเดต [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) — ระบุรูปแบบ `EMP-` และข้อกำหนด `qrcode`

### เฟส 4 — (อนาคต) Login ด้วยบัตร

เชื่อม [`MOBILE_QUICK_LOGIN_PLAN.md`](./MOBILE_QUICK_LOGIN_PLAN.md) §4.3 — ใช้ `tb_user.qrcode` เดียวกับบัตร แต่ต้องมี device binding / rate limit

---

## 7. รายละเอียดเทคนิค (อ้างอิงอุปกรณ์)

### 7.1 ไฟล์ใหม่ที่คาดว่าจะเพิ่ม

| ไฟล์ | บทบาท |
|------|--------|
| `app/Services/UserQrCodeGenerator.php` | สร้างรหัส `EMP-...` |
| `app/Services/UserQrPdfExporter.php` | รวม PDF ป้าย |
| `resources/views/users/partials/form-qr-fields.blade.php` | ฟิลด์ + preview |
| `resources/views/users/partials/form-qr-script.blade.php` | JS preview |
| `resources/views/users/partials/print-qr-modal.blade.php` | เลือกเงื่อนไขพิมพ์ |
| `resources/views/users/partials/print-qr-script.blade.php` | เปิด modal / submit PDF |
| `resources/views/users/pdf/qr-labels.blade.php` | layout ป้าย A4 |
| `database/migrations/..._add_tb_user_qrcode_unique.php` | index/unique |
| `tests/Unit/UserQrCodeGeneratorTest.php` | unit test |

### 7.2 Routes (ตัวอย่าง)

```php
Route::get('users/print-qr-pdf', [UserController::class, 'printQrPdf'])->name('users.print-qr-pdf');
Route::post('users/{user}/generate-qr', [UserController::class, 'generateQR'])->name('users.generate-qr');
Route::post('users/{user}/print-qr', [UserController::class, 'printQR'])->name('users.print-qr');
```

ลงทะเบียนในกลุ่ม `web.permission:users` เหมือน resource `users` อื่น ๆ

### 7.3 PDF / QR image

- ใช้ **chillerlan/php-qrcode** + **GD** เหมือน `ScaleQrPdfExporter` (ไม่พึ่ง QR Server ใน PDF)
- Preview ในฟอร์มอาจใช้ QR Server API แบบ equipment (offline ไม่กระทบ PDF)

### 7.4 กรองรายการพิมพ์รวม

| ตัวกรอง | เหตุผล |
|---------|--------|
| `inactive = 0` | ไม่พิมพ์คนระงับ |
| `qrcode IS NOT NULL` | เฉพาะที่มีบัตร |
| แผนก / บทบาท | จำกัดเฉพาะภาคสนาม |
| สูงสุด ~500 ต่อไฟล์ | เหมือน scales — แยก batch ถ้าเกิน |

---

## 8. คำถามธุรกิม (ตอบก่อนเฟส 2–3)

| # | คำถาม | ผลต่อการออกแบบ |
|---|--------|----------------|
| Q1 | พนักงาน 1 คนมีหลายแถว `tb_user` (หลายตำแหน่ง) — QR **ต่อคน (uname)** หรือ **ต่อแถว (id)**? | ต่อแถว = QR หลายใบ; ต่อ uname = share QR |
| Q2 | บัตรหาย — **rotate** ทันทีหรือแจ้ง HR อย่างเดียว? | ปุ่ม rotate + audit |
| Q3 | ต้องพิมพ์เฉพาะ role คนขับ/ลูกทีม หรือทุกแผนกที่ login mobile ได้? | เงื่อนไข PDF filter |
| Q4 | ขนาดป้าย / จำนวนต่อแผ่น A4 (4×6 เหมือนเครื่องชั่ง?) | Blade layout |
| Q5 | ใช้รหัส legacy `02-...` ต่อหรือย้ายเป็น `EMP-` ทั้งหมด? | backfill + สื่อสารภาคสนาม |

**ข้อเสนอเริ่มต้น:** QR **ต่อแถว `tb_user.id`** (สอดคล้องการแก้ไขทีละตำแหน่งในเมนูพนักงาน) — ถ้าต้องการบัตรใบเดียวต่อคนจริง ๆ ค่อย sync `qrcode` ทุกแถวที่ `uname` เดียวกันใน service layer

---

## 9. Checklist ก่อนปิดงาน

- [ ] พนักงานภาคสนามใหม่ได้ `qrcode` อัตโนมัติเมื่อสร้างจากหลังบ้าน
- [ ] สแกน QR บนรายการ (`driver` / `worker`) ผ่าน `addEmployeeToTransection`
- [ ] พิมพ์ PDF หลายคนและพิมพ์เดี่ยวจากหน้า show/index
- [ ] ไม่มี `qrcode` ซ้ำระหว่างผู้ใช้ active
- [ ] Audit / เอกสารรูปแบบรหัสอัปเดตใน `MOBILE_API_CONTRACT.md`
- [ ] Backfill พนักงานเดิมที่ยังไม่มี QR (รายชื่อ + dry-run)

---

## 10. สรุปสั้น ๆ

| หัวข้อ | สรุป |
|--------|------|
| **มีแล้ว** | คอลัมน์ `qrcode`, API สแกนพนักงาน, แอป `ScanQrEmp` |
| **ยังไม่มี** | UI สร้าง/พิมพ์ในหน้าพนักงาน, generator, PDF, unique index |
| **แนวทาง** | คัดลอก pattern จาก **อุปกรณ์ & QR** (`ScaleQrCodeGenerator` + `ScaleQrPdfExporter` + partials) |
| **รหัสที่ใช้** | `EMP-{รหัสพนักงาน}` |
| **ลำดับงาน** | เฟส 1 บันทึกรหัส → เฟส 2 พิมพ์ → เฟส 3 backfill/rotate → เฟส 4 login ด้วยบัตร (แยกเอกสาร) |

เมื่อตอบคำถาม §8 แล้ว สามารถแตก task เป็น PR ย่อยตาม [`split-to-prs` skill](../.cursor/skills-cursor/split-to-prs/SKILL.md) หรือเริ่ม implement เฟส 1 ได้ทันที
