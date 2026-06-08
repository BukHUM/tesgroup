# Mobile migration — สิ่งที่เหลือ / ลำดับทำ / Checklist

ไฟล์นี้ใช้ **ติดตามงานที่ยังไม่ปิด** และ **อัปเดต checkbox ทุกครั้งที่ทำต่อ**  
แผนหลักและสัญญา API: [`MOBILE_APP_API_MIGRATION_PLAN.md`](./MOBILE_APP_API_MIGRATION_PLAN.md) · [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md)

---

## สรุปสั้น — ทำแล้ว (ไม่ต้องติ๊กซ้ำในรายการด้านล่างถ้าไม่ต้องการ)

- เฟส 0: contract + mapping เอกสารแทน `eqmPDF`, base URL (`ApiConfig`), เลิก Z.com / `host1` / `getwwwAPI` / `eqmPDF` ใน `mobile_app/lib/`
- Laravel: `GET /api/mobile/documents/a5` (PNG รวม `doc=receipt`, ลายเซ็นจาก DB, `ext-gd`)
- Flutter: `AppApiClient` + `Services` (token, `appver`, dialog); ลายเซ็น + DocA5 + ใบเสร็จ PNG + แชร์ใบเสร็จจาก `PrintReceipt`
- Widget tests: login smoke + เมนูหน้าแรกเทียบ `old_version` (`test/widget_test.dart`, `test/home_menu_parity_test.dart`)

---

## สรุป — ยังเหลืออะไร (หัวข้อใหญ่)

| หัวข้อ | สถานะโดยย่อ |
|--------|----------------|
| Refactor API ต่อจาก `AppApiClient` | ยังไม่มี retry / logging / รวม JSON model / ย้าย `postData` เป็น JSON |
| เปลี่ยน `apiUrl` เป็น path canonical บน Flutter | ยังใช้ legacy alias ตาม contract ได้อยู่ |
| Flow ธุรกรรม + สแกน + tank ครบ + E2E | ยังไม่ปิดการทดสอบรวม |
| Check-in + `localstorage` | ยังไม่ปิด |
| โมดูล damage / firstweight / reqchangepos / empscan | ยังไม่ไล่ครบทั้ง analyzer + อุปกรณ์ |
| เอกสาร “ทางการ” | PDF ไบนารีหรือ HTML จาก Laravel แบบเต็มฟอร์ม — ยังไม่ทำ (ตอนนี้ PNG สรุป) |
| พิมพ์ Bluetooth ESC/POS | ยังปิด (แพ็กเกจเดิมชน dependency) — มีทางแชร์ PNG แทน |
| อัปเกรดแพ็กเกจ / `flutter analyze` ทั้ง `lib/` | ยังมีโมดูล + lint/warning |
| `appver` + release | ยังไม่ล็อกนโยบายรวมทีม |

---

## ลำดับแนะนำ: ทำก่อน vs ทำหลัง

### ก่อน (ลดความเสี่ยง / ใช้งานจริงก่อน)

1. **ทดสอบบนอุปกรณ์จริง** — login → home → รพ. / โรงงาน → เปิดรายการ → สแกน (อย่างน้อยหนึ่ง flow) บันทึกผลใน checklist ด้านล่าง  
2. **Flow ธุรกรรม + สแกน + tank** — ยืนยัน Laravel endpoint ที่แอปเรียกตรงกับ DB และสิทธิ์  
3. **Check-in + `api/localstorage/data/save`** — sync manual หลัง login  
4. **ไล่ `mobile_scanner` แทน `barcode_scan`** ในโมดูลที่เหลือ (ดูรายการ checklist)  
5. **`flutter analyze lib/`** — ไล่แก้ทีละโฟลเดอร์จนเหลือเฉพาะที่ยอมรับได้

### หลัง (เมื่อ core flow นิ่งแล้ว)

6. **Refactor API ต่อ** — JSON body, error model, timeout, optional `Dio`/interceptors (ถ้าทีมเลือก)  
7. **เอกสาร PDF/HTML ฉบับเต็ม** บน Laravel + แอปเรียกเมื่อต้องการ (คู่กับ PNG ปัจจุบัน)  
8. **Bluetooth thermal** — เลือกแพ็กเกจที่เข้ากับ `image` / `signature` แล้วต่อจาก `PrintReceipt`  
9. **นโยบาย `appver` + release** — ล็อกกับ backend และ store listing

---

## Checklist — อัปเดตเมื่อทำงานต่อ (ติ๊ก `[x]` เมื่อเสร็จ)

คัดลอกสัญลักษณ์: `[ ]` ยังไม่ทำ · `[~]` ทำบางส่วนแล้ว · `[x]` เสร็จ

### A. โครงสร้าง API / แอป

- [x] Base URL เดียวจาก `ApiConfig` + ไม่ใช้ Z.com / `eqmPDF` / `host1` ใน `lib/`
- [x] `AppApiClient` แยก HTTP จาก `Services`
- [~] Timeout บน `AppApiClient` + แมป `TimeoutException` / `ClientException` ใน `Services.getData` / `postData` (ยังไม่ retry อัตโนมัติ)
- [ ] Retry เฉพาะที่ idempotent + ข้อความ error กลางแบบเป็นทางการ
- [ ] ย้าย `postData` ไป JSON ตามที่ contract แนะนำ (ประสาน Laravel)
- [ ] รวม response เป็น typed model (อย่างน้อยกลุ่ม auth + list transaction)

### B. Auth / session / home

- [~] Login + restore session (`getUserLogin`) — ใช้งานได้; ยังไม่ E2E ครบ role
- [ ] **IMEI login (ตามเฟส)** — ดู [`MOBILE_IMEI_LOGIN_PLAN.md`](./MOBILE_IMEI_LOGIN_PLAN.md)
  - [x] P1 DB: `mobile_device_id`, `mobile_login_mode`
  - [x] P2 API: `POST /auth/login-imei` + enforce mode + tests
  - [x] P3 Web: section มือถือใน `/users`
  - [x] P4 Flutter: โหมด IMEI + ปุ่มสลับ username
  - [ ] P5 UAT คนขับ
- [x] **Home ตาม role + เมนูต่อ role** — [`MOBILE_ROLE_DASHBOARD_PLAN.md`](./MOBILE_ROLE_DASHBOARD_PLAN.md)
  - [x] M1 DB + Resolver + `home_layout` ใน API
  - [x] M2 UI `/settings/mobile` → แท็บ Home ตามบทบาท
  - [x] M3 Flutter filter widget + เมนู
  - [x] M4 API enforce โมดูล (`MobileMenuGate` + middleware)
  - [x] M5 Executive stats scope (`stats_scope: work_routes`)
  - [ ] UAT คนขับ / หลังบ้าน (manual)
- [ ] ทดสอบ manual: login / logout / token หมดอายุ
- [~] `getdatetime` + `gethomecollectionstats` — ต่อ API แล้ว; ยืนยันบน production-like URL

### C. รายการ HOS / FAC และธุรกรรม

- [ ] Hospital list + เปิดรายการ + โหลดรายละเอียด (`transectiondtl/get`)
- [ ] สแกน QR ถัง + บันทึก (`transectiondtl/save`, `tanknoscan/changeto`, ลบแถว)
- [ ] Factory flow เทียบเท่า (ตามสิทธิ์)
- [ ] E2E บนเครื่อง: อย่างน้อย 1 เคสครบจบที่โรงพยาบาลหรือโรงงาน

### D. Check-in / localstorage / change

- [ ] `checkin` + `checkinprepare` + `mobiletransection/*` บนเครื่องจริง
- [ ] `api/localstorage/data/save` หลัง login (manual data)
- [ ] `change` / `savetanknoscanqrcode` / `mobiletankforchange` ตาม flow เดิม

### E. ลายเซ็น + เอกสาร + ใบเสร็จ

- [x] `signature/save` + `signature/get` ต่อ Laravel + DB
- [x] DocA5 + receipt เป็น PNG จาก `GET .../documents/a5`
- [x] แชร์ PNG ใบเสร็จจากแอป
- [ ] PDF หรือ HTML ฟอร์มทางการจาก Laravel (ถ้าต้องการคู่กับ PNG)
- [ ] Bluetooth ESC/POS ใบเสร็จ (หลังเลือกแพ็กเกจ)

### F. โมดูลอื่น + เทคหนี้บ้าน

- [ ] Damage (`api/damage/binswaitapprove/*`) — ทดสอบบนเครื่องหลัง crop/upload
- [ ] First weight (`api/firstweight/*`)
- [ ] Request change position (`api/requestchange/*`)
- [ ] Emp scan (`transectionemp`, `addEmployeeToTransection`)
- [ ] Manual (ถ้ายังใช้) — endpoint ที่เกี่ยวข้องใน contract
- [x] สแกน QR/บาร์โค้ดผ่าน `scanBarcodeOrQr` + `mobile_scanner` (`lib/utils/qr_scan.dart`) ในโมดูลหลักแล้ว — ไม่พึ่งแพ็กเกจ `barcode_scan`

### G. คุณภาพ / release

- [ ] `flutter analyze` บน `lib/` เหลือ 0 error และโควตา warning ที่ทีมยอมรับ
- [ ] อัปเกรด dependencies ตาม `flutter pub outdated` (ทีละกลุ่ม)
- [ ] นโยบาย `appver` (บังคับอัปเดตแอปหรือไม่) + checklist store release
- [ ] Integration / E2E เพิ่มตาม flow ที่ล็อก (เช่น หลัง login จริง)

### H. เอกสาร (repo)

- [~] [`MOBILE_APP_API_MIGRATION_PLAN.md`](./MOBILE_APP_API_MIGRATION_PLAN.md) §8 — sync กับไฟล์นี้เป็นระยะ
- [ ] อัปเดต [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) เมื่อเพิ่ม endpoint หรือเปลี่ยน body

---

## บันทึกการทำงาน (optional)

| วันที่ | ผู้ทำ | สิ่งที่ทำ (สั้นๆ) |
|--------|--------|---------------------|
| 2026-05-13 | repo | `AppApiClient` เพิ่ม timeout GET/POST; แก้ empty catch ใน `Services`; checklist F สแกน = done |
| | | |

---

*อัปเดตล่าสุด: พ.ค. 2026 — สร้างไฟล์นี้เพื่อใช้เป็น checklist หลักเวลาสรุปงานต่อ*
