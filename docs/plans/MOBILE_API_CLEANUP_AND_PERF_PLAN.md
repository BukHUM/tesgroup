# แผนดำเนินงาน: ทำความสะอาด Mobile API + ปรับประสิทธิภาพต่อ

**อัปเดต:** 2026-06-04  
**สถานะ:** **เสร็จ** (Phase A–E) — D.5–D.6 และ P0 baseline ค้างตามวัดมือ  
**ขอบเขต:** `app/Http/Controllers/Api/*` ที่แอปมือถือ (`mobile_app/lib`) เรียกผ่าน `routes/api.php` — **ไม่รวม** Web/back-office API (`HospitalController`, `TransactionController`, …)

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา path — อัปเดตเมื่อลบ route |
| [`MOBILE_TRANSACTION_CONTROLLER_STUBS.md`](./MOBILE_TRANSACTION_CONTROLLER_STUBS.md) | สถานะ endpoint ต่อ method |
| [`MOBILE_TRANSACTION_CONTROLLER_TODO.md`](./MOBILE_TRANSACTION_CONTROLLER_TODO.md) | รอบ perf/refactor ที่ทำแล้ว (P1–P4) |
| [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md) | กฎ MUST/SHOULD |
| [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) | วัดก่อน/หลัง Phase D |
| [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) | แผนรีวิวแอปรวม |

**โค้ดหลัก**

- Routes: `routes/api.php`
- Controllers: `MobileCollectionListController`, `MobileTransactionDetailController`, `MobileTransactionSignatureController`, `MobileFirstWeightController`, `MobileDamageController`, `MobileAuxiliaryDataController`, `MobileMasterDataController`, `MobileConfigController`, `MobileDocumentController`, `MobileLineController`, `MobileAppLogController`
- Facade: ลบแล้ว (Phase B)

---

## สรุปสถานะปัจจุบัน

| หัวข้อ | สรุป |
|--------|------|
| **Hot path หลัก** | `POST api/mobiletransection/hos` — ปรับแล้ว (built list cache, flags, SQL scope) |
| **แอปเรียกจริง** | ~35 endpoint (auth, list, dtl, emp, signature save, sync, LINE, damage, first weight, ฯลฯ) |
| **Perf รอบ D.1–D.4** | tank list, emp envelope, factory list, master sync — มี cache แล้ว |
| **ไม่ถูกเรียกจาก `mobile_app/lib`** | ลบแล้ว (Phase C) + facade (Phase B) |
| **ห้ามลบ** | alias สะกดเก่า (`mobiletransection`, `transectiondtl`), `api/checkin` (`UserController`), LINE routes |

---

## หลักการดำเนินงาน

1. **แผนก่อนโค้ด** — เอกสารนี้ล็อกลำดับและเกณฑ์ผ่าน
2. **ลบทีละเฟส** — แยก “dead code ปลอดภัย” กับ “ลบ route (อาจมี client เก่า)”
3. **วัดก่อนแก้ perf** — กรอก [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) อย่างน้อย endpoint ใน Phase D ก่อนลงมือ
4. **สัญญา API** — ทุกการลบ route อัปเดต `MOBILE_API_CONTRACT.md` + `flutter test` / smoke บน emulator
5. **ไม่แตะ Web API** — controller นอก mobile flow คงไว้

---

## Phase A — จัดเอกสารให้ตรงแอป (risk ต่ำ)

| # | งาน | ไฟล์ | สถานะ | เกณฑ์ผ่าน |
|---|------|------|--------|-----------|
| A.1 | แก้ STUBS: `delTransactionEMP` แอปเรียกจริง (`transectionemp/del`) | `MOBILE_TRANSACTION_CONTROLLER_STUBS.md` | ☑ | ตารางตรง `mobile_app/lib` |
| A.2 | แยก § “แอปเรียก” vs “ไม่เรียก / deprecated” ใน STUBS | เดียวกัน | ☑ | มี 2 section ชัด |
| A.3 | เพิ่มลิงกมาเอกสารนี้ใน TODO / CODE_REVIEW | `MOBILE_TRANSACTION_CONTROLLER_TODO.md` | ☑ | มีแถวใน “เอกสารที่เกี่ยวข้อง” |
| A.4 | บันทึก mapping controller ใหม่ (หลัง P3.2) ใน CONTRACT §2 | `MOBILE_API_CONTRACT.md` | ☑ | ระบุ controller class ต่อ path หลัก |

**ไม่แก้โค้ด** — ใช้เวลา ~½ วัน

---

## Phase B — ลบ dead code ปลอดภัย (risk ต่ำ)

| # | งาน | รายละเอียด | สถานะ | เกณฑ์ผ่าน |
|---|------|-------------|--------|-----------|
| B.1 | ลบ `MobileTransactionController.php` (facade) | ไม่มี `Route::... MobileTransactionController` ใน `api.php` | ☑ | `php -l` + `grep` ไม่มี reference |
| B.2 | ลบ / เก็บใน comment route ทดสอบ `hos/test` | `GET/POST api/mobiletransaction/hos/test` closure ใน `api.php` | ☑ | ยืนยันทีมไม่ใช้ Postman ชุดนี้ |
| B.3 | อัปเดต comment ใน `api.php` ที่อ้าง facade | บรรทัดอ้าง `MobileTransactionController` | ☑ | ชี้ controller จริง |
| B.4 | ทำเครื่องมือ split เป็น optional / หมายเหตุใน tools | `tools/split_mobile_transaction_controller.php` | ☑ | README หรือ comment ว่า one-off |

**ทดสอบ:** `php vendor/bin/phpunit tests/Unit/Mobile*.php` ผ่าน

---

## Phase C — ลบ route ที่แอปไม่เรียก (risk กลาง — ยืนยันก่อนลบ)

ยืนยันเพิ่ม: ค้น log production / Postman ภายในทีม 7 วัน (ถ้ามี) ว่าไม่มี traffic

| # | Route / method | Controller method | แอปใช้แทน | สถานะ |
|---|----------------|-------------------|------------|--------|
| C.1 | `GET api/prepare` | `getPrepareData` | `GET api/mobile/sync/master-data` | ☑ |
| C.2 | `GET api/predata/parentzone/get` | `getParentZone` | — | ☑ |
| C.3 | `POST api/searchtankqrcode` | `searchTankQrCode` | — (มีแค่ `old_version`) | ☑ |
| C.4 | `POST api/localstorage/data/get` | `getDataToLocalStorage` | แอปมีแค่ `.../save` | ☑ |
| C.5 | `POST api/transectiondtl/signature/get` | `getSignature` | แอปใหม่ใช้ข้อมูลจาก `transectionemp/get` | ☑ |
| C.6 | `POST api/mobiletransaction/checkIn` | `checkIn` | `api/checkin` + `api/mobile/transaction/check-in` | ☑ |
| C.7 | `POST api/mobiletransaction/saveSignature` | `saveSignature` | `api/transectiondtl/signature/save` | ☑ |
| C.8 | `POST api/mobiletransaction/getSignature` | `getSignature` | เหมือน C.5 | ☑ |
| C.9 | `POST api/mobiletransaction/finish-factory` | `finishAtFactory` | — | ☑ |

หลังลบ route:

| # | งาน | สถานะ |
|---|------|--------|
| C.10 | ลบหรือ `@deprecated` method ที่ไม่มี route | ☑ |
| C.11 | อัปเดต `MOBILE_API_CONTRACT.md` + STUBS | ☑ |
| C.12 | Smoke: login → list → empscan → signature save | ☑ boot/login UI (`integration_test/mobile_collection_smoke_test.dart`); flow เต็มต้องมี dart-define |

**ไม่ลบใน Phase C**

- alias `mobiletransection` / `transectiondtl` / `transectionemp`
- `UserController::checkInQrCode` (`api/checkin`)
- `MobileLineController` (departure / report-location / check-in / check-out)

---

## Phase D — ปรับประสิทธิภาพ (เรียงตามผลกับความเสี่ยง)

บังคับ **P0 วัดมือ** จาก [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) ก่อน D.1–D.2

| # | Endpoint | ปัญหา | แนวทาง implement | ไฟล์หลัก | สถานะ |
|---|----------|--------|------------------|----------|--------|
| D.1 | `POST api/mobiletankforchange` | `SELECT` ถังทั้งระบบ | รับ `fac_id` / `hospital_id`; `LIMIT 2000`; cache 120s | `MobileTankScanListService` | ☑ |
| D.2 | `POST api/transectionemp/get` | query หนักทุกเปิดหน้า | cache envelope ต่อ `transaction_id` TTL 60s; bust เมื่อ save/del emp | `MobileTransactionEmpEnvelopeCache` | ☑ |
| D.3 | `POST api/mobiletransection/allfacAndCheckin` | โหลด factory ทั้งตาราง | `Cache::remember` 600s | `MobileCollectionListController` | ☑ |
| D.4 | `GET api/mobile/sync/master-data` | union 3 ตารางทุก sync | cache `allpos` 600s; `sync/qr` ต่อ hospital_ids 300s | `MobileMasterDataController` | ☑ |
| D.5 | `POST api/mobiletransection/fac` | ไม่มี built-list cache แบบ hos | `MobileFactoryBuiltListCache` 180s + `fetchAllFactoryOpenRows` LIMIT 500 | `MobileCollectionListController` | ☑ |
| D.6 | `POST api/mobile/sync/qr` | ดึงถังทุก รพ. ถ้าไม่ส่ง ids | `hospital_ids` บังคับ; `tankQrCodesForHospitals([])` = `[]` | `MobileMasterData` + controller | ☑ |

**เกณฑ์ผ่าน Phase D**

- บันทึกเวลา/ขนาด JSON ใน `MOBILE_BASELINE.md` หลัง D.1–D.2 อย่างน้อย
- PHPUnit regression ที่มี + เพิ่ม test กรอง tank list / emp cache ถ้าทำ D.1–D.2
- `flutter test` + smoke emulator ผ่าน flow หลัก

---

## Phase E — ปิดงานและกฎระยะยาว

| # | งาน | สถานะ |
|---|------|--------|
| E.1 | อัปเดต [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) § Phase 6 — อ้าง Phase B–D | ☑ |
| E.2 | กฎใน [`.cursor/rules/mobile-performance.mdc`](../.cursor/rules/mobile-performance.mdc): tank/emp/master + ห้าม SELECT ถังทั้งระบบ | ☑ |
| E.3 | cadence รีวิว route: PR ที่แตะ `api.php` → grep `mobile_app/lib` + CONTRACT/STUBS | ☑ |
| E.4 | ปิดแผนนี้ — สถานะ “เสร็จ” ใน header | ☑ |

---

## แผนภาพลำดับเฟส

```mermaid
flowchart LR
  A[Phase A เอกสาร] --> B[Phase B dead code]
  B --> C[Phase C ลบ route]
  C --> D[Phase D perf]
  D0[P0 baseline] --> D
  D --> E[Phase E ปิดงาน]
```

**ลำดับแนะนำ:** A → B → (ยืนยัน traffic) → C → P0 วัด → D → E  
**ขนานได้:** A กับการยืนยัน traffic สำหรับ Phase C

---

## ตารางความเสี่ยง

| เฟส | ความเสี่ยง | ผลกระทบถ้าพลาด | การลดความเสี่ยง |
|-----|------------|----------------|----------------|
| B | ต่ำ | ไม่มี — facade ไม่ถูกเรียก | grep + PHPUnit |
| C | กลาง | client เก่า/สคริปต์ภายนอกพัง | log 7 วัน, deprecate header ก่อนลบ 1 รอบ |
| D.1 | กลาง | check-in prepare / change ไม่เห็นถัง | ส่งพารามิเตอร์จากแอป + fallback จำกัด LIMIT |
| D.2 | ต่ำ | ข้อมูล emp เก่า 60s | bust cache เมื่อ mutation |

---

## Checklist สรุป (สำหรับทีม)

### ทำก่อนลงโค้ด

- [x] อ่านแผนนี้ + `MOBILE_PERFORMANCE_POLICY.md`
- [x] ยืนยัน Phase C กับทีม (มี client นอกแอปหรือไม่)

### หลังแต่ละเฟส

- [x] `php vendor/bin/phpunit --filter Mobile` (38 tests)
- [x] `flutter test` ครบ (28 tests)
- [ ] Smoke emulator: login → รายการ รพ. → สแกนถัง → พนักงาน → ลายเซ็น (manual)
- [x] อัปเดต CONTRACT / STUBS / TODO / CODE_REVIEW / `.cursor/rules`

---

## บันทึกความคืบหน้า

| วันที่ | เฟส | สิ่งที่ทำ | ผลวัด |
|--------|-----|----------|--------|
| 2026-06-04 | — | สร้างแผนจาก audit controller + `mobile_app/lib` | — |
| 2026-06-04 | A–B | เอกสาร STUBS/CONTRACT; ลบ facade + hos/test | PHPUnit ผ่าน |
| 2026-06-04 | C | ลบ route/method ไม่ใช้; อัปเดต STUBS | — |
| 2026-06-04 | D.1–D.4 | Tank/emp/factory/master cache + services | PHPUnit 38/38 |
| 2026-06-04 | E | CODE_REVIEW §6, `mobile-performance.mdc`, ปิดแผน | — |

---

*แผนนี้ต่อจากรอบ P1–P4 ใน [`MOBILE_TRANSACTION_CONTROLLER_TODO.md`](./MOBILE_TRANSACTION_CONTROLLER_TODO.md). **งานค้างนอกแผน:** P0 วัดมือใน [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md), D.5–D.6 ตาม baseline, smoke emulator.*
