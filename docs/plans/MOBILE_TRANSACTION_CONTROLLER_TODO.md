# To-do: `MobileTransactionController` และ API รายการขนส่งมือถือ

เอกสารนี้สรุปผล **รีวิวโค้ด** `app/Http/Controllers/Api/MobileTransactionController.php` (มิ.ย. 2026) — ใช้เป็น **checklist อ้างอิงก่อนลงมือแก้** ไม่ใช่สเปก API เต็ม

**อัปเดต:** 2026-06-04  
**สถานะรวม:** **ปิดรอบ perf/refactor + P3.2 + P3.4** (ยกเว้น P0 วัดมือ)  
**รอบ cleanup:** [`MOBILE_API_CLEANUP_AND_PERF_PLAN.md`](./MOBILE_API_CLEANUP_AND_PERF_PLAN.md) — **เสร็จ** Phase A–E (D.5–D.6 + P0 ค้างตามวัดมือ)

### คิวงานที่เหลือ (ลำดับทำ)

| ลำดับ | ID | งาน |
|-------|-----|-----|
| 1 | P1.6 | เอกสาร stub → [`MOBILE_TRANSACTION_CONTROLLER_STUBS.md`](./MOBILE_TRANSACTION_CONTROLLER_STUBS.md) |
| 2 | P2.3 | ลดกรอง schedule ซ้ำ (builder เชื่อ SQL) | ☑ |
| 3 | P2.5 | ลด LIMIT 350+100 | ☑ |
| 4 | P3.1 | `RespondsWithMobileJson` trait | ☑ |
| 5 | P3.3 | `getAppVersion` → `@deprecated` delegate | ☑ |
| 6 | P3.5 | route สะกดซ้ำ → `foreach` ใน `api.php` | ☑ |
| 7 | P4.1 | `getPrepareData` deprecated message | ☑ |
| 8 | P4.3 | `searchTankQrCode` prefix + LIMIT 50 | ☑ |
| 9 | P4.4 | `getTransactionDTL` เฉพาะคอลัมน์ + join QR | ☑ |
| 10 | P4.5 | PHPUnit search + trait tests | ☑ |
| 11 | P5.3 | `flutter test` hospital 12 tests | ☑ |
| 12 | P5.4–P5.6 | อัปเดต docs | ☑ |
| — | P0 / P5.1 | วัด baseline มือ — **ข้ามตามคำขอ** (บังคับก่อน Phase D ในแผน cleanup) |
| — | แผน cleanup | [`MOBILE_API_CLEANUP_AND_PERF_PLAN.md`](./MOBILE_API_CLEANUP_AND_PERF_PLAN.md) Phase A–E | ☑ |

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md) | MUST/SHOULD เร็ว, cache, payload |
| [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) | แผนรีวิวแอปทั้งหมด — §10 บันทึกว่า backend hos “ตรวจแล้ว” แต่ยังมีงานต่อในเอกสารนี้ |
| [`MOBILE_API_CLEANUP_AND_PERF_PLAN.md`](./MOBILE_API_CLEANUP_AND_PERF_PLAN.md) | ลบ API ไม่ใช้ + perf ต่อ (tank list, emp envelope, cache) |
| [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) | วัดก่อน/หลัง (บังคับก่อน Phase P1–P2) |
| [`TRANSACTION_PERFORMANCE_GUIDE.md`](./TRANSACTION_PERFORMANCE_GUIDE.md) | index / SQL / cache ฝั่ง Laravel |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา endpoint — อัปเดตเมื่อเปลี่ยน query/body |
| [`.cursor/rules/mobile-performance.mdc`](../.cursor/rules/mobile-performance.mdc) | กฎ AI เวลาแตะ controller นี้ |

**โค้ดหลัก**

- Controllers (P3.2): `MobileCollectionListController`, `MobileTransactionSignatureController`, `MobileTransactionDetailController`, `MobileFirstWeightController`, `MobileDamageController`, `MobileAuxiliaryDataController` — facade: `MobileTransactionController.php`
- Services: `app/Services/Mobile/MobileOpenTransactionListQuery.php`, `MobileHospitalCollectionListBuilder.php`, `MobileHomeCollectionStatsService.php`, `MobileListPagination.php`
- Routes: `routes/api.php` (มี path ซ้ำ `mobiletransaction` / `mobiletransection`)
- แอปเรียก list: `mobile_app/lib/hospitals/hospitals.controller.dart` → `api/mobiletransection/hos`

---

## สรุปวินิจฉัย (อ่านครั้งเดียว)

| หัวข้อ | สรุป |
|--------|------|
| **ความสะอาด** | Hot path HOS/FAC แยก service แล้ว — ดี; ทั้งไฟล์ ~1,200 บรรทัดยังเป็น God controller ปน stub ~20+ method, boilerplate JSON ซ้ำ, import ไม่ใช้ |
| **ซ้ำซ้อน** | `getAppVersion()` query DB ทุก response; `today_stats` ใน hos + `gethomecollectionstats`; `hoscode` ทุก list refresh; `getSignature` query ตารางเดียว 3 ครั้ง; route สะกดซ้ำ |
| **ความเร็วโหลดแอป** | คอขวดหลัก = **`getTransactionsHOS`**: ดึงสูงสุด ~700 แถว → build PHP → `array_slice` (load more ก็จ่ายเต็มอีกครั้ง); employee filter เป็น query ที่ 3; แอปไม่ส่ง `lat`/`lng` แต่ server ยัง sort ระยะทาง |
| **สิ่งที่ทำแล้ว (อย่าทิ้ง)** | JOIN aggregate แทน subquery ต่อแถว (P3), FAC paginate ใน SQL, แอป `HospitalListCache` SWR, hub ใช้ `today_stats` จาก hos |

---

## หลักการทำงาน

1. **วัดก่อนแก้** — กรอก [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) อย่างน้อย `POST api/mobiletransection/hos` (เวลา, จำนวน query, ขนาด JSON) รอบ `baseline-002-mobile-tx`
2. **ทีละ phase** — ไม่รื้อ controller ทั้งไฟล์ในครั้งเดียว
3. **สัญญาแอป** — เปลี่ยน field/query ต้องอัปเดต [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) + `flutter test` ที่เกี่ยวข้อง
4. **Perceived speed** — แอป cache ช่วยแล้ว; เป้า backend = **รอบแรก / load more / payload เล็กลง**

---

## Phase P0 — วัด baseline (บังคับก่อน P1)

| # | งาน | สถานะ | เกณฑ์ผ่าน |
|---|------|--------|-----------|
| P0.1 | บันทึกเวลา + ขนาด body `POST .../hos` (cold, มี cache แอป, load more หน้า 2) | ☐ | ตารางใน `MOBILE_BASELINE.md` |
| P0.2 | นับ DB query ต่อ request (Laravel Debugbar / Telescope / log) — hos, fac, signature/get | ☐ | บันทึกตัวเลขก่อนแก้ |
| P0.3 | บันทึก `GET gethomecollectionstats` เมื่อเปิด home แยกจาก hub | ☐ | รู้ว่า stats ซ้ำกี่ ms |

---

## Phase P1 — Quick wins (ผลเร็ว, risk ต่ำ)

| # | งาน | ไฟล์/จุด | สถานะ | หมายเหตุ |
|---|------|----------|--------|----------|
| P1.1 | **Cache `getAppVersion()`** — `Cache::remember` หรือ config; ไม่ `SELECT` ทุก response | `MobileAppVersionService` | ☑ | TTL 300s |
| P1.2 | **`hoscode` ไม่บังคับทุก list** — query param `include_hoscode=0` | Controller + `hospitals.controller.dart` | ☑ | load more / SWR ส่ง `0` |
| P1.3 | **`include_stats=0`** บน hos เมื่อ hub มี stats ใน cache แล้ว | Controller + `hospitals.controller.dart` | ☑ | + `MobileHomeCollectionStatsCache` 120s |
| P1.4 | ลบ **import ไม่ใช้** ใน controller | `MobileTransactionController.php` | ☑ | |
| P1.5 | **`getSignature`**: รวมเป็น 1 query; `data` = `[]` | Controller | ☑ | legacy order คงเดิม |
| P1.6 | เอกสาร **stub endpoint** | [`MOBILE_TRANSACTION_CONTROLLER_STUBS.md`](./MOBILE_TRANSACTION_CONTROLLER_STUBS.md) | ☑ | แยก stub ที่แอปเรียก vs ไม่เรียก |

---

## Phase P2 — Hot path `getTransactionsHOS` (ผลสูงสุดต่อโหลดแอป)

| # | งาน | ไฟล์/จุด | สถานะ | หมายเหตุ |
|---|------|----------|--------|----------|
| P2.1 | **Paginate ไม่ rebuild ทุก page** — cache built list 180s | `MobileHospitalBuiltListCache` + controller | ☑ | `refresh=1` bust; check-in/sign ล้าง cache |
| P2.2 | **รวม employee scope ใน query หลัก** | `MobileOpenTransactionListQuery` | ☑ | `IN (subquery)` แทน `pluck`+filter |
| P2.3 | ลด **กรอง schedule ซ้ำ** — builder จัดกลุ่มจาก `doc_date` เชื่อ SQL | Builder | ☑ | ไม่กรองซ้ำด้วย `hasScheduleToday` |
| P2.4 | **sort ตาม doc_date** เมื่อไม่มี GPS | `MobileHospitalCollectionListBuilder` | ☑ | ไม่ usort ระยะทางเมื่อไม่มี lat/lng |
| P2.5 | **ลด LIMIT** open 350 / completed 100 | `MobileOpenTransactionListQuery` | ☑ | index บน staging ยังทำแยก |
| P2.6 | **HTTP สม่ำเสมอ** — error ไม่ leak exception message | Controller hos catch | ☑ | ข้อความทั่วไป + log |

---

## Phase P3 — Refactor โครงสร้าง (คุณภาพระยะกลาง)

| # | งาน | สถานะ | หมายเหตุ |
|---|------|--------|----------|
| P3.1 | Trait `RespondsWithMobileJson` | `Concerns/RespondsWithMobileJson.php` | ☑ | ใช้ใน hos/fac/prepare/stats |
| P3.2 | แยก controller ตาม domain | 6 controller + facade | ☑ | `routes/api.php` ชี้ controller ใหม่; regenerate ด้วย `tools/split_mobile_transaction_controller.php` |
| P3.3 | **`getAppVersion`** `@deprecated` → `MobileAppVersionService` | Controller | ☑ | |
| P3.4 | Implement **stub** ที่แอปเรียก | Services + migration `2026_06_04_200000` | ☑ | ดู STUBS.md §ทำงานจริง |
| P3.5 | Route alias รวมด้วย `foreach` | `routes/api.php` | ☑ | URL เดิมครบ |

---

## Phase P4 — Endpoint อื่น + cache server

| # | งาน | สถานะ | หมายเหตุ |
|---|------|--------|----------|
| P4.1 | `getPrepareData` deprecated | Controller | ☑ | แนะนำ `master-data` |
| P4.2 | `gethomecollectionstats` — cache server 2 นาที | ☑ | `MobileHomeCollectionStatsCache` |
| P4.3 | `searchTankQrCode` prefix `LIKE` | Controller | ☑ | test `MobileTransactionSearchTankTest` |
| P4.4 | `getTransactionDTL` คอลัมน์เฉพาะ + join QR | Controller | ☑ | |
| P4.5 | PHPUnit regression | tests/Unit | ☑ | search + `RespondsWithMobileJsonTest` |

---

## Phase P5 — ทดสอบและปิดงาน

| # | งาน | สถานะ |
|---|------|--------|
| P5.1 | วัดซ้ำ P0 หลัง P1+P2 — บันทึกใน `MOBILE_BASELINE.md` | ☐ |
| P5.2 | PHPUnit / feature test สำหรับ hos pagination + employee scope | ☑ | cache + include flags + appver |
| P5.3 | `flutter test` hospital 12 tests | ☑ | |
| P5.4 | อัปเดต `MOBILE_CODE_REVIEW_PLAN` | ☑ | |
| P5.5 | อัปเดต `MOBILE_API_CONTRACT` §34c | ☑ | |
| P5.6 | อัปเดต `SECURITY_PERFORMANCE_CHECKLIST` PF3.6 | ☑ | |

---

## รายการ stub / ต้องตรวจก่อนลบ (ไม่ implement ใน Phase P1–P2)

Method ที่ยังเป็น placeholder (`// Implementation for...`) — ตรวจการเรียกจากแอปก่อนแตะ:

- `saveTanknoScanQrcode`, `saveEmployeeToTransaction`, `delTransactionEMP`
- `saveTransactionDtl`, `delTransactionDtl`
- `saveTanknoScanQrcodeTankChange`
- `saveFirstWeightByHospital`, `saveFirstWeightPositionHosFac`, `deleteFirstWeightByHospital`
- `deleteBinDamageWaitApprove`, `saveBinDamageWaitApprove`, `saveImageBinDamageWaitApprove`
- `saveDataRequestChangeByUser`, `saveDataLocalStorage`

Method ที่มี logic จริง (อย่า lump กับ stub): `getTransactionsHOS`, `getTransactionsFAC`, `checkIn`, `saveSignature`, `getSignature` (แต่ปรับ perf ได้), `getHomeCollectionStats`, `getDateTimeServer`

---

## ลำดับแนะนำเมื่อเริ่ม implement

```text
P0 วัด → P1.1 appver cache → P2.1–P2.2 hos SQL/pagination
      → P1.2–P1.3 hoscode/stats optional → P1.5 signature payload
      → P3 refactor (เมื่อ hot path นิ่ง) → P5 วัดปิด
```

**อย่าเริ่ม** P3 ก่อน P2 เสร็จ — มิฉะนั้นแยกไฟล์ซ้ำซ้อนโดยไม่เร็วขึ้น

---

## บันทึกความคืบหน้า (อัปเดตเมื่อทำงาน)

| วันที่ | Phase | สิ่งที่ทำ | ผลวัด |
|--------|-------|----------|--------|
| 2026-06-04 | — | สร้างเอกสาร to-do จากรีวิว | — |
| 2026-06-04 | P1+P2+P4.2 | `MobileAppVersionService`, built list cache, employee SQL scope, include_hoscode/stats, signature lean, แอป SWR flags | PHPUnit 8 passed |
| 2026-06-04 | P1.6–P5 (ยกเว้น P0,P3.2,P3.4) | STUBS doc, builder P2.3, LIMIT, trait, routes, prepare/search/dtl, tests | PHPUnit 12 + Flutter 12 |
| 2026-06-04 | P3.2 | แยก 6 domain controller; route ชี้ตรง; facade delegate; `split_mobile_transaction_controller.php` (brace count) | PHPUnit 12 OK |
| 2026-06-04 | P3.4 | Services บันทึกถัง/DTL/emp/firstweight/damage/auxiliary + migration ตาราง legacy | PHPUnit + migrate |

---

*แหล่งรีวิว: การสนทนา / รีวิว `MobileTransactionController.php` — เอกสารนี้ไม่แทน [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) ทั้งแอป แต่ลงรายละเอียด backend controller นี้โดยเฉพาะ*
