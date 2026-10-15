# แผนงาน: Rules compliance backlog (เฟส 0–4)

- Requirement: ปรับโปรเจกต์ให้สอดคล้อง `AGENTS.md` + `.ai/rules/` โดยไม่ redesign UI ทั้งก้อน
- วันที่: 14 ต.ค. 2569 · สถานะ: **กำลังทำ** (เฟส 0–1 เกือบครบ · เฟส 2–4 ค้างบางส่วน)
- แผนย่อย: [เฟส 0](2026-10-14-rules-compliance-phase-0.md) · [FK phase 1](2026-10-14-fk-phase-1.md)
- Verification: [rules-compliance](../qa/verification-log/2026-10-14-rules-compliance.md) · [page-performance](../qa/verification-log/2026-10-14-page-performance.md) · [duplicate-query-triage](../qa/verification-log/2026-10-14-duplicate-query-triage.md)

> **Source of truth = ไฟล์นี้ใน `docs/plans/`**  
> แผนใน Cursor (`.cursor/plans/*.plan.md`) เป็นสำเนาทำงานของ agent — ไม่ใช่ที่ติดตามความคืบหน้าของทีม

---

## 1. สรุปสถานะ (อัปเดต 15 ต.ค. 2569 · TX detail + edit-flow Actions)

| เฟส | หัวข้อ | สถานะ | หมายเหตุ |
|---|---|---|---|
| 0 | Security + wire rules-kit | **เกือบครบ** | Blade nonce ครบ; ตัด script `unsafe-inline`; enforce = งาน ops |
| 1 | Performance hotspots | **เกือบครบ** | hydrator + portal list (service) AssertsQueries |
| 2 | UX/UI DRY | **เกือบครบ** | shell + settings + โมดูล admin ย้าย `<x-layouts.app>` แล้ว |
| 3 | DB docs + FormRequest / Policy | **ทำบางส่วน** | FK local ครบ; Policy + FR หลักครบ; FR จุด write อื่นเมื่อแตะ |
| 4 | Actions/Queries/Enums when touched | **ongoing** | TX CRUD + detail + edit-flow Actions; OfflineTransactionSyncStatus enum |

### Checklist ความคืบหน้า

#### เฟส 0 — Security + kit
- [x] Login throttle + generic auth errors (web + mobile path ที่แตะ)
- [x] XSS escape ใน global search highlight
- [x] `SecurityHeaders` + CSP **Report-Only**
- [x] `config/security.php` — `SECURITY_CSP_MODE` = report-only \| enforce \| off (default report-only; local skip)
- [x] `ProjectServiceProvider` / preferences / `tb_user_preferences`
- [x] `APP_TABLE_PREFIX=tb_` + ADR-0001
- [x] ThaiDate delegate / kit tests หลัก
- [ ] Enforce CSP จริงบน staging/prod (ตั้ง `SECURITY_CSP_MODE=enforce` หลังไล่ CSP report บน staging)
- [x] Blade `<script>` → `<x-csp-script>` ครบ + ตัด `'unsafe-inline'` จาก `script-src` (verify: `2026-10-15-csp-inline-inventory.md`)

#### เฟส 1 — Performance
- [x] `batchCheckoutStatus` batch queries
- [x] Memoize / reuse route filter options
- [x] Hydrator eager `thailandProvinces`
- [x] `PerPage` บน transactions index
- [x] Portal tab counts หนึ่ง query
- [x] DeployInfo ไม่ shell `git` บน web request
- [x] Perf/DB/QueryMonitor ไม่ผูก `APP_DEBUG` (default ปิด)
- [x] QueryMonitor triage (min count ≥ 3, ignore sessions/cache)
- [x] Feature `AssertsQueries` บน hydrator path ของ transactions index (`TransactionIndexQueryBudgetTest`)
- [x] Feature `AssertsQueries` บน portal list service path (`PortalListQueryBudgetTest`)
- [ ] Feature `AssertsQueries` บน portal / mobile HOS list (HTTP เต็ม — รอ MySQL integration)
- [x] รวม collection-satisfaction summary+paginate twin COUNT (aggregate 1 query + reuse knownTotal)

#### เฟส 2 — UX/UI DRY
- [x] Alpine ui-kit register + brand/ink tokens
- [x] List toolbar / pagination → PerPage + `x-ui.pagination`
- [x] Shared print-QR (`x-print-qr-modal` / `x-equipment-print-qr-modal`) รวม users/vehicles/equipment
- [x] ตัด `focus:border-*` ทั้ง `resources/views` (168 tokens / 80 ไฟล์ — เหลือ ring อย่างเดียว)
- [x] รวม equipment form: `equipment-form-field-classes` + `<x-equipment-form-layout>` (tanks/scales/printers/inverters/vehicles)
- [x] Settings notifications: `x-ui.tabs` + `x-ui.panel` (retention / dispatcher / import-env) + CSS subset ใน `app.css`
- [x] Settings mobile: `x-ui.tabs` + `field-subsection` → `x-ui.panel` (DB prefs แทน localStorage)
- [x] Shell bridge: `layouts/partials/authenticated-shell.blade.php` ใช้ร่วมกันโดย `layouts.app` + `<x-layouts.app>` (search / กระดิ่ง / deploy / FA nav / stacks / adminShell)
- [x] ย้ายหน้าแรกไป `<x-layouts.app>`: `settings/mobile.blade.php`
- [x] ย้าย `settings/notifications.blade.php` → `<x-layouts.app>`
- [x] ย้ายหน้า settings ที่เหลือทั้งหมด → `<x-layouts.app>` (index, audit-log, backup, maintenance, thailand-provinces, billing-rules, scripts)
- [x] ย้ายหน้าโมดูล admin ที่ใช้ `layouts.app` ทั้งหมด → `<x-layouts.app>` (~85 ไฟล์ + thermal-slip; portal/corporate ใช้ layout ของตัวเอง)

#### เฟส 3 — DB + validation + Policy
- [x] ERD / data-dictionary ให้สะท้อน schema จริงขึ้น
- [x] แผน FK phase 1 (`2026-10-14-fk-phase-1.md`)
- [x] Form Requests offline (create / weights / photos / signatures)
- [x] Orphan audit + FK Phase 1 บน local (`tesgroup`) — constraint มีครบ; staging/prod verify ก่อน migrate ถ้ายัง Pending
- [x] Form Request settings mobile write (`UpdateMobileSettingsRequest`)
- [x] Form Request auth/settings write: `LoginRequest`, `UpdateSecuritySettingsRequest`
- [x] Form Request settings notifications: retention / delivery-log / email / dispatcher / rules-preset
- [x] Form Request settings notifications: LINE / rules sync / test LINE·email / import-env
- [ ] Form Request จุด write อื่นที่เสี่ยง (โมดูลอื่นเมื่อแตะ)
- [x] Form Request `StoreWasteTypeRequest` / `UpdateWasteTypeRequest`
- [x] Form Request Printer / Scale / Inverter / Tank store·update + `EquipmentFormRules` / `TankFormRules`
- [x] Equipment store/update: `attributesForModel(validated())` แทน `$request->except` (กัน mass-assignment `_token`/`_method`) — verify `2026-10-15-equipment-mass-assignment.md`
- [x] Form Request ParentZone: region store / route store / update + sync staff·hospitals·factories
- [x] Form Request `StoreHospitalTypeRequest` / `UpdateHospitalTypeRequest` + `HospitalTypeFormRules`
- [x] Policy `HospitalPolicy` + `TransactionPolicy` + `authorize()` บน CRUD ใน controller
- [x] Policy `FactoryPolicy` + `ManagedUserPolicy` (User) + `authorize()` บน CRUD
- [x] Policy `CarPolicy` + `SupplierPolicy` + `authorize()` บน CRUD
- [x] Policy `WasteTypePolicy` + `ParentZonePolicy` + `authorize()` บน CRUD
- [x] Policy equipment (`TankQrcode` / `Printer` / `Scale` / `Inverter`) + trait `ChecksWebPermission` + `authorize()` บน CRUD
- [x] Policy `HospitalTypePolicy` (permission `hospitals`) + `authorize()` บน CRUD

#### เฟส 4 — Architecture when touched
- [x] Action `RecordLoginFailure`
- [x] Action `CreateFeedbackTicket` + `StoreFeedbackRequest` + `FeedbackAttachmentRules`
- [x] Action `ReplyFeedbackTicket` + `StoreFeedbackReplyRequest` + `FeedbackAttachmentStore`
- [x] Form Request Feedback merge / bulk-delete
- [x] Action `CreateTransaction` + `StoreTransactionRequest` + `TransactionWriteGuard`
- [x] Action `UpdateTransaction` + `UpdateTransactionRequest` (hospital lock ใน prepareForValidation)
- [x] Action `DestroyTransaction` + `DeleteTransactionRequest`
- [x] Actions TX detail (`Add` / `Update` / `DeleteTransactionDetail`) + Form Requests + `TransactionDetailFormRules`
- [x] Actions TX edit-flow (`Request` / `Approve` / `CompleteTransactionEdit`) + Form Requests
- [x] Enums `FactoryVisitStatus`, `CollectionCancelStatus`, `OfflineTransactionSyncStatus`
- [x] Query wrapper `TransactionIndexQuery`
- [x] `config/backup.php` แทน `env()` ใน BackupService
- [ ] ดึง write จาก fat controllers → Actions เมื่อแตะ (TX collection-status / signature / bulk, …)
- [ ] ย้าย read list หนัก → Queries เมื่อแตะ
- [ ] แปลง Support status ที่เหลือ → Enums ทีละตัว (`TransactionBulkStatus`, …)

---

## 2. หลักการรอบนี้

- คง look & feel ปัจจุบัน — ตัดซ้ำด้วย component/helper ไม่ redesign ทั้งแอป
- ย้าย Services → Actions/Queries ทีละฟีเจอร์ที่แตะ ไม่ big-bang
- Prefix จริง = `tb_` (ADR-0001)
- แผนและสถานะอัปเดตใน **ไฟล์นี้** หลังจบงานแต่ละก้อน + เขียน verification log

---

## 3. รายละเอียดเฟส (ขอบเขตเดิม)

### เฟส 0 — Security + เปิดใช้ rules-kit
Login throttle, XSS search, wire ProjectServiceProvider/preferences, prefix `tb_`, CSP report-only, ThaiDate, kit tests  
→ รายละเอียดสั้น: [2026-10-14-rules-compliance-phase-0.md](2026-10-14-rules-compliance-phase-0.md)

### เฟส 1 — Performance hotspots
batch checkout, route memoize, hydrator eager, PerPage, portal counts, AssertsQueries; ภายหลัง DeployInfo + diagnostic gating

### เฟส 2 — UX/UI DRY
ui-kit wire, list chrome, QR/form DRY, focus-ring only, settings panels + DB prefs, shell migration ทีละหน้า

### เฟส 3 — DB + FormRequest / Policy
ERD จริง, FK plan/migrate, Form Requests จุดเสี่ยง, Policy ทีละโมเดล  
→ FK: [2026-10-14-fk-phase-1.md](2026-10-14-fk-phase-1.md)

### เฟส 4 — Architecture when touched
Actions / Queries / Enums เมื่อแตะโค้ด; ห้าม rename ทั้งก้อน

---

## 4. ความปลอดภัย / ประสิทธิภาพ / ความเสี่ยง

| หัวข้อ | รายละเอียด |
|---|---|
| Security | CSP enforce ยังเสี่ยงพัง inline script — ทำทีหลัง; login throttle ทำแล้ว |
| Perf | งบ ≤ 15 queries/หน้า; เปิด `QUERY_MONITOR` เฉพาะตอน debug |
| FK | Orphan เก่า / lock ตารางใหญ่ — ต้อง backup + staging ก่อน |
| ไม่ทำใกล้ ๆ นี้ | Redesign ทั้งแอป, `migrate:fresh` บน DB จริง, commit WIP mobile/build ปน rules |

---

## 5. ลำดับงานถัดไป (แนะนำ — โฟกัสโค้ดในเครื่อง)

1. **เฟส 4:** TX collection-status / signature / bulk-status → Actions เมื่อแตะ  
2. **เฟส 4:** Enum จาก Support ที่เหลือ (`TransactionBulkStatus`, …)  
3. **เฟส 3:** Form Request จุด write อื่นใน fat controllers เมื่อแตะ  
4. **เฟส 0 (โค้ด):** ตัด `'unsafe-eval'` เมื่อสลับ Alpine → `@alpinejs/csp`

> งาน ops นอกเครื่อง (FK staging/prod, CSP enforce, AssertsQueries HTTP+MySQL) ไม่ใส่ในคิวนี้อีก — ทำเมื่อทีมมีสภาพแวดล้อมนั้น

อัปเดต checkbox ในไฟล์นี้ทุกครั้งที่จบงาน + เพิ่ม/แก้ verification log ที่เกี่ยวข้อง
