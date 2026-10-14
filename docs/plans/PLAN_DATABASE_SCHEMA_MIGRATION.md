# แผน Migration — ปรับโครงสร้างฐานข้อมูล WTMS (Normalization & Integrity)

**อัปเดต:** พ.ค. 2026  
**สถานะ:** Phase 0–7 เสร็จครบ (รวม 5.3 อีเมล รพ. + DROP `email011`–`05`); พร้อม deploy หลังทดสอบ Web + Mobile  
**ฐานอ้างอิง:** `tesgroup` (MariaDB) — สถานะข้อมูล ณ วันวิเคราะห์

| ตาราง | แถว (โดยประมาณ) |
|--------|------------------|
| `tb_transaction` (live) | 11,609 |
| `tb_transaction_archive` | 169,759 |
| `tb_transaction_dtl` | 22,418 |
| `tb_hospital` | 2,935 |
| `tb_tank_qrcde` | 102 |
| `tb_hospital_contract` | 0 |
| `tb_transaction_emp` | 0 |

เอกสารนี้ใช้ติดตามงานหลายเฟส: ทำข้อไหนแล้วให้เปลี่ยน `[ ]` เป็น `[x]` ในไฟล์นี้

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | ความสัมพันธ์ |
|--------|--------------|
| [`PRODUCTION_MIGRATE.md`](./PRODUCTION_MIGRATE.md) | วิธี deploy migration บน production อย่างปลอดภัย |
| [`TRANSACTION_PERFORMANCE_GUIDE.md`](./TRANSACTION_PERFORMANCE_GUIDE.md) | Index / cache / query ธุรกรรม |
| [`TESTING_DATABASE_SAFETY.md`](./TESTING_DATABASE_SAFETY.md) | ความปลอดภัยเมื่อรัน test กับ DB |
| [`PLAN_TRANSACTION_RECURRENCE_EDIT.md`](./PLAN_TRANSACTION_RECURRENCE_EDIT.md) | `recurrence_series_id` — อย่าแตะ logic series โดยไม่ประสาน |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | API mobile ที่อาจอ้าง `tank_ids`, workers |

---

## เป้าหมาย

1. **ความถูกต้องข้อมูล** — Foreign Key + ลด orphan records  
2. **ลดความซ้ำซ้อน** — สัญญา, พนักงาน, ถัง, อีเมล, ประเภท รพ.  
3. **รักษาประสิทธิภาพ** — ไม่ทำลายกลยุทธ์ live/archive และ index ที่มีอยู่  
4. **Migration แบบเป็นขั้น** — แต่ละเฟส deploy ได้แยก มี rollback ชัดเจน

---

## หลักการทำงาน (ทุกเฟส)

### ก่อนเริ่มแต่ละเฟส

```bash
# สำรอง (บังคับบน production)
mysqldump -u USER -p tesgroup > backup_$(date +%Y%m%d_%H%M)_before_phaseN.sql

php artisan migrate:check-pending
php artisan migrate:status
```

### ลำดับมาตรฐานต่อ 1 เฟส

1. **Data audit** — SQL/report หาแถวที่ violate กฎใหม่  
2. **Data fix** — Artisan command หรือ migration แบบ `DB::statement` (idempotent)  
3. **Schema migration** — เพิ่มคอลัมน์/ตารางใหม่ก่อน ยังไม่ drop ของเก่า  
4. **Application deploy** — อ่าน/เขียนทั้งสองแบบ (dual-write ถ้าจำเป็น)  
5. **Backfill** — คัดลอกข้อมูลเก่า → โครงใหม่  
6. **Switch read** — ให้ UI/API ใช้โครงใหม่เป็นหลัก  
7. **Deprecate** — mark คอลัมน์เก่า nullable / ไม่เขียนแล้ว  
8. **Drop (เฟสถัดไป)** — ลบคอลัมน์/ตารางเก่าหลังยืนยัน production นิ่ง  

### กฎ production

- ใช้ `php artisan migrate --force` เท่านั้น — **ห้าม** `migrate:fresh` / `db:wipe`  
- ทุก migration ที่แก้ `tb_transaction_archive` / view ต้อง mirror กับ live (ดูแบบ `2026_05_22_000001_add_checked_in_at_to_tb_transaction.php`)  
- รัน `EXPLAIN` บน query หลักก่อน–หลังเพิ่ม/ลบ index  

---

## ภาพรวมเฟส

```mermaid
flowchart LR
    P0[Phase 0\nเตรียมความพร้อม]
    P1[Phase 1\nFK + audit]
    P2[Phase 2\nสัญญา รพ.]
    P3[Phase 3\ntank_ids → dtl]
    P4[Phase 4\nworkers junction]
    P5[Phase 5\nlookup FK]
    P6[Phase 6\nindex tune]
    P7[Phase 7\ncleanup legacy]

    P0 --> P1 --> P2
    P1 --> P3
    P1 --> P4
    P2 --> P5
    P3 --> P6
    P4 --> P6
    P5 --> P7
```

| Phase | หัวข้อ | ความเสี่ยง | แนะนำช่วง deploy |
|-------|--------|-----------|------------------|
| 0 | เตรียมความพร้อม + audit scripts | ต่ำ | ทันที |
| 1 | Foreign Key (child tables) | กลาง | หลัง audit ผ่าน |
| 2 | รวมสัญญาโรงพยาบาล (`hos_id` / inline fields) | กลาง | แยกจาก mobile release ใหญ่ |
| 3 | เลิก `tank_ids` CSV → `_dtl` | สูง | ต้อง sync Web + Mobile API |
| 4 | `tb_transaction_worker` แทน `worker_id1–5` | สูง | คู่กับ Phase 3 หรือหลัง |
| 5 | `hospital_type_id`, tank material/color FK, อีเมล | กลาง | ทำทีละตาราง |
| 6 | ปรับ index + แนวทาง query archive | กลาง | หลัง schema นิ่ง |
| 7 | ลบ legacy (`transaction_emp`, คอลัมน์เก่า) | ต่ำ–กลาง | หลัง 1–2 sprint นิ่ง |

---

## Phase 0 — เตรียมความพร้อม

**เป้าหมาย:** มีเครื่องมือวัดและรายงานก่อนเปลี่ยน schema

### งาน

- [x] สร้าง Artisan `php artisan db:schema-audit` (`DatabaseSchemaAuditCommand`, `DatabaseSchemaAuditService`)
- [x] บันทึก baseline → [`DATABASE_SCHEMA_AUDIT_BASELINE.md`](./DATABASE_SCHEMA_AUDIT_BASELINE.md)
- [x] บันทึก baseline `EXPLAIN` — `php artisan db:explain-baseline --write` → [`QUERY_EXPLAIN_BASELINE.md`](./QUERY_EXPLAIN_BASELINE.md)
- [x] อัปเดต [`PRODUCTION_MIGRATE.md`](./PRODUCTION_MIGRATE.md) อ้างอิง `db:schema-audit`

### ไฟล์ที่เกี่ยวข้อง

- `app/Services/TransactionUnifiedQueryService.php`
- `app/Support/TransactionTables.php`
- `app/Services/TransactionArchiveService.php`

---

## Phase 1 — Foreign Key & Integrity

**เป้าหมาย:** บังคับความสัมพันธ์ parent–child ระดับธุรกรรม

### 1.1 Data audit (รันก่อน migrate)

```sql
-- ตัวอย่าง: dtl ไม่มีหัวรายการ
SELECT COUNT(*) FROM tb_transaction_dtl d
LEFT JOIN tb_transaction t ON t.id = d.transaction_id
WHERE t.id IS NULL;

-- archive ด้วย (ถ้ามี archive dtl)
-- ทำซ้ำกับ tb_transaction_sign
```

- [x] orphan dtl/sign = 0 (ตรวจแล้ว)
- [x] แก้ `car_id = 0` → รถ sentinel (`2026_05_26_200000_fix_transaction_car_id_zero_for_fk`)

### 1.2 Schema

ตารางเป้าหมาย (ลำดับเพิ่ม FK):

| ตาราง | FK | on delete |
|--------|-----|-----------|
| `tb_transaction_dtl` | `transaction_id` → `tb_transaction.id` | `CASCADE` หรือ `RESTRICT`* |
| `tb_transaction_sign` | `transaction_id` → `tb_transaction.id` | เหมือนกัน |
| `tb_transaction` | `hospital_id`, `factory_id`, `car_id`, `waste_type_id` | `RESTRICT` |
| `tb_tank_qrcde` | `hospital_id` | `NULL ON DELETE` (มีแล้วบาง env) |

\* แนะนำ `RESTRICT` บน live ถ้าไม่ต้องการลบ dtl อัตโนมัติเมื่อลบหัวรายการผิดพลาด

### 1.3 Migration (รันแล้ว)

- [x] `2026_05_26_200000_fix_transaction_car_id_zero_for_fk`
- [x] `2026_05_26_2000009_align_columns_for_foreign_keys`
- [x] `2026_05_26_200001_add_fk_tb_transaction_children` — `fk_tx_dtl_transaction`, `fk_tx_sign_transaction`
- [x] `2026_05_26_200002_add_fk_tb_transaction_masters` — hospital, factory, car, waste_type
- [x] archive tables ไม่ใส่ FK (ตามแผน)

**ยังไม่ทำใน Phase 1:** FK `tb_transaction_dtl.qr_id` → `tb_tank_qrcde` (รอ Phase 3 backfill — ข้อมูล legacy ~22k แถว)

### 1.4 ทดสอบ

- [x] `tests/Unit/DatabaseSchemaAuditServiceTest.php`
- [x] `tests/Feature/DatabaseSchemaAuditCommandTest.php` (MySQL)
- [ ] Feature test: insert dtl ด้วย `transaction_id` ปลอม → fail (optional)

---

## Phase 2 — สัญญาโรงพยาบาล (Single source of truth)

**ปัญหาปัจจุบัน**

- `tb_hospital`: `contract_id`, `contract_start_date`, `contract_end_date`, ไฟล์สัญญาในแถว รพ.
- `tb_hospital_contract`: มีทั้ง `hospital_id` และ `hos_id` + คอลัมน์แบบ transaction (`driver_id`, `worker_id1`…)
- Model `HospitalContract` ใช้ `hos_id` แต่ migration ต้นฉบับสร้าง `hospital_id`
- ตาราง contract **ว่าง** แต่ schema รก

### 2.1 ตัดสินใจ (ทางเลือก A — implement แล้ว)

| ทางเลือก | คำอธิบาย |
|----------|-----------|
| **A (แนะนำ)** | สัญญาหลายฉบับ → `tb_hospital_contract` เท่านั้น; ฟิลด์บน `tb_hospital` เหลือแค่ cache สัญญา *ปัจจุบัน* (`current_contract_id`) หรือลบทิ้ง |
| B | สัญญาเดียวต่อ รพ. → เก็บบน `tb_hospital` อย่างเดียว ยุบ `tb_hospital_contract` |

**แผนนี้สมมติทางเลือก A**

### 2.2 Schema

- [x] `2026_05_26_210000_consolidate_hospital_contract_hospital_id` — sync, drop `hos_id`, FK `fk_hospital_contract_hospital`
- [x] ย้าย `worker_id1–5` + `tank_ids` → `tb_hospital_contract_worker` / `tb_hospital_contract_tank` (`280000`–`280001`); API ใช้ `HospitalContractSql`

**แหล่งวันที่สัญญาสำหรับ Web/recurrence:** ยังใช้ `tb_hospital.contract_start_date` / `contract_end_date` (inline)

### 2.3 Application

- [x] `HospitalContract` — `hospital_id` + accessor `hos_id` (legacy)
- [x] `Hospital::contracts()` → `hospital_id`
- [x] `Api\HospitalController@getHospitalContract` — `hospital_id` / `hos_id` + subquery legacy columns
- [x] `saveDataContract` / `getTransactionContract` — implement + sync junction

### 2.4 ทดสอบ

- [x] `tests/Unit/HospitalContractTest.php`
- [ ] Manual: mobile API สัญญา (เมื่อมีข้อมูลใน `tb_hospital_contract`)

---

## Phase 3 — เลิก `tank_ids` (CSV) ใช้ `tb_transaction_dtl` อย่างเดียว

**ปัญหาปัจจุบัน**

- `tb_transaction.tank_ids` ใช้งาน ~84% ของ live transactions
- รายละเอียดถังควรอยู่ที่ `tb_transaction_dtl` (`qr_id`, weights)

### 3.1 Backfill

- [x] Command `php artisan transaction:backfill-tanks-from-csv` (`--dry-run` default, `--run` เพื่อ insert)
- [x] `TransactionTankBackfillService`, `TransactionTankIds`
- [ ] รันเต็มบน production หลัง review dry-run
- [ ] รันกับ `tb_transaction_archive` แยก (`--table=tb_transaction_archive`)

### 3.2 Dual-read + sync (implement แล้ว)

- [x] `TransactionTankService` — อ่านจาก dtl ก่อน, sync `tank_ids` หลังบันทึก
- [x] `Transaction::display_tank_ids`, `hasTankInfo()`
- [x] Web: `TransactionController` (store/update/detail), ฟอร์ม + หน้า show
- [x] Mobile API: `Api/TransactionController@saveDataTransaction`, `MobileTransactionController` (SQL coalesce)
- [x] `TransactionTankSql::coalescedTankIdsColumn()`
- [x] `tests/Unit/TransactionTankServiceTest.php`

### 3.3 Switch & drop (ยังไม่ทำ)

- [x] หยุดรับ `tank_ids` ในฟอร์ม Web (ใช้รายละเอียดถังเท่านั้น)
- [x] (Phase 7) `DROP COLUMN tank_ids` บน live + archive

### 3.4 ทดสอบ

- [ ] สร้างรายการใหม่ไม่มี `tank_ids` แต่ dtl ครบ
- [ ] รายงานน้ำหนักรวมตรงกับเดิม (sample 100 รายการ)

---

## Phase 4 — พนักงาน: `tb_transaction_worker`

**ปัญหาปัจจุบัน**

- `worker_id1` … `worker_id5` ใน `tb_transaction` (wide table)
- `tb_transaction_emp` มี 0 แถว — ไม่ใช้งานจริง

### 4.1 Schema ใหม่

```sql
CREATE TABLE tb_transaction_worker (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role VARCHAR(20) NOT NULL COMMENT 'driver|worker|...',
    seq SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    inactive SMALLINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_tx_worker_role_seq (transaction_id, role, seq),
    KEY idx_tx_worker_user (user_id, transaction_id)
);
```

- [x] FK `user_id` → `tb_user` (ไม่มี FK `transaction_id` — รองรับ archive id)
- [x] Migration `2026_05_26_220000_create_tb_transaction_worker_table.php`

### 4.2 Backfill

| คอลัมน์เดิม | role |
|-------------|------|
| `driver_id` | `driver` |
| `worker_id1` … `worker_id5` | `worker` seq 1–5 |

- [x] backfill จาก `tb_transaction` + `tb_transaction_archive` (~333k แถว junction)
- [ ] Artisan แยกสำหรับ re-backfill บน production ช้า (optional)

### 4.3 Application

- [x] `Transaction` model: `transactionWorkers()` + `resolvedDriverId()` / `resolvedWorkerId()`
- [x] `TransactionPersonnelService` — junction หลักอ่าน, คอลัมน์เก่า fallback; `afterSave` sync junction จาก header
- [x] Web `TransactionController`, `TransactionSeriesUpdateService`, `TransactionFormValues`
- [x] API `Api\TransactionController`
- [x] Mobile API รับ `workers` เป็น JSON/array (`TransactionPersonnelPayload::fromRequest`) — ยังรองรับ `worker_id1–5`
- [x] หลัง save: sync junction จากคอลัมน์ header (คอลัมน์เก่ายังเป็นที่ Web/API เขียน)

### 4.4 Deprecate

- [ ] หยุดเขียน `worker_id1–5` / `driver_id` (หรือเก็บเป็น cache ชั่วคราว)
- [ ] Phase 7: drop columns (live + archive)

**ไฟล์:** `app/Models/TransactionWorker.php`, `app/Services/TransactionPersonnelService.php`, `tests/Unit/TransactionPersonnelServiceTest.php`

---

## Phase 5 — Lookup & repeating groups

### 5.1 ประเภทโรงพยาบาล

- [x] เพิ่ม `tb_hospital.hospital_type_id` (nullable FK → `tb_hospital_type.id`)
- [x] Backfill จาก `hospital_type` string (`2026_05_26_230000_add_hospital_type_id_to_tb_hospital.php`)
- [x] `HospitalTypeSyncService` — หลัง save sync FK; อ่าน FK ก่อน string
- [x] Web + API hospital save เรียก `afterSave`
- [ ] deprecate / drop คอลัมน์ `hospital_type` string (Phase 7)

**ไฟล์:** `Hospital` model, `HospitalController`, `Api/HospitalController`, `HospitalTypeSyncService`

### 5.2 ถัง — material / color

- [x] เพิ่ม `material_option_id`, `color_option_id` → `tb_tank_option` + FK
- [x] Backfill จาก `material`, `color` string (`2026_05_26_230001_add_tank_option_ids_to_tb_tank_qrcde.php`)
- [x] ฟอร์ม tanks ยังส่งชื่อ string; `TankOptionSyncService` sync FK หลัง save
- [ ] deprecate คอลัมน์ `material`, `color` string (Phase 7)

**ไฟล์:** `TankQrcode` model, `TankController`, `TankOptionSyncService`

### 5.3 อีเมลโรงพยาบาล

- [x] `tb_hospital_email` + FK (`2026_05_26_270000_create_tb_hospital_email_table.php`)
- [x] Backfill จาก `email011`…`email05`
- [x] `HospitalEmailSyncService` — junction หลัก; sync กลับคอลัมน์ legacy สำหรับ Mobile API
- [x] Web + API hospital save เรียก `afterSave`
- [x] `Hospital::resolvedPrimaryEmail()` + accessor อ่าน legacy columns
- [ ] DROP คอลัมน์ `email011`…`email05` (Phase 7 รอบถัดไป)

**ไฟล์:** `HospitalEmail.php`, `HospitalEmailSyncService.php`, `HospitalEmailPayload.php`

---

## Phase 6 — Performance tuning

**เป้าหมาย:** ลด index ซ้ำซ้อน โดยไม่ทำให้ query หลักช้าลง

### 6.1 ทบทวน index `tb_transaction`

Index ที่อาจซ้อน (ตรวจด้วย `EXPLAIN` ก่อนลบ):

| Index | หมายเหตุ |
|-------|---------|
| `idx_transaction_date_inactive` | ซ้อนกับ `idx_transaction_docdate_inactive_created_at` บางส่วน |
| `idx_transaction_factory_date` vs `idx_transaction_factory_time` | ใช้คนละ filter — อย่าลบโดยไม่วัด |
| `idx_transaction_time_out` | อาจถูกครอบโดย composite อื่น |

- [x] `2026_05_26_240000_drop_redundant_transaction_indexes_phase6.php` — ลบ `idx_transaction_date_inactive` (live + archive)
- [x] มี `2026_05_08_000001` ลบ `idx_transaction_car_id` / `factory_id` ซ้ำแล้ว

### 6.2 แนวทาง query `vw_transaction_all`

- [x] `TransactionUnifiedQueryService::resolveIndexTable()` + `indexTableAlias()`
- [x] หน้า index ใช้ live เมื่อช่วงวันล่าสุด; overdue/search ใช้ unified
- [x] บันทึกใน [`TRANSACTION_PERFORMANCE_GUIDE.md`](./TRANSACTION_PERFORMANCE_GUIDE.md) + `config/transaction.php`

### 6.3 `tb_transaction_dtl`

- [x] ลบ index `idx_transaction_dtl_qrcode_inactive` — ใน `2026_05_26_260000_phase7_drop_legacy_columns.php` (พร้อมคอลัมน์ `qrcode`)

---

## Phase 7 — Cleanup legacy

**ทำเมื่อ Phase 1–5 นิ่งบน production ≥ 2 สัปดาห์**

| รายการ | เงื่อนไขก่อนลบ |
|--------|----------------|
| `tb_transaction.tank_ids` | Phase 3 dual-read ปิดแล้ว |
| `tb_transaction.worker_id1–5` | Phase 4 backfill + API เปลี่ยนแล้ว |
| `tb_transaction_dtl.qrcode` | อ่านจาก join `tb_tank_qrcde` ได้ทุกที่ |
| `tb_hospital.email011`… | Phase 5.3 เสร็จ |
| `tb_hospital.hospital_type` (string) | Phase 5.1 เสร็จ |
| `tb_transaction_emp` + archive | ยืนยัน 0 แถว + ไม่มีแผนใช้; ถอดจาก `TransactionArchiveService` |

- [x] `2026_05_26_250000_mark_legacy_columns_deprecated_phase7.php` — COMMENT `DEPRECATED`
- [x] `2026_05_26_260000_phase7_drop_legacy_columns.php` — DROP คอลัมน์/ตาราง legacy + อัปเดต Web/API
- [x] อีเมล รพ. (`email011`–`05`) — `2026_05_26_270001_drop_hospital_email_legacy_columns.php` + `HospitalEmailSql` สำหรับ Mobile API

---

## รายการไฟล์โค้ดที่ต้องแตะ (สรุป)

| พื้นที่ | ไฟล์หลัก |
|--------|----------|
| Transaction CRUD | `app/Http/Controllers/TransactionController.php` |
| Mobile API | `app/Http/Controllers/Api/TransactionController.php`, `MobileTransactionController.php` |
| Models | `Transaction.php`, `TransactionDtl.php`, `Hospital.php`, `HospitalContract.php`, `TankQrcode.php` |
| Archive | `TransactionArchiveService.php`, `TransactionTables.php` |
| Views | `resources/views/transactions/**` |
| Tests | `tests/Feature/*Transaction*`, `TransactionRecurrenceSeriesTest.php` |
| Console | `MergeDuplicateUsers.php` (อัปเดตถ้า drop columns) |

---

## Checklist ก่อน deploy แต่ละ Phase

- [ ] Backup DB แล้ว
- [ ] `php artisan migrate:check-pending` ไม่มี destructive แปลก
- [ ] รัน audit SQL ของเฟสนั้น = 0 issues
- [ ] Unit/Feature tests ผ่าน
- [ ] Staging ทดสอบ Web + Mobile flow หลัก
- [ ] Rollback script / `down()` ทดสอบบน staging
- [ ] แจ้งทีม mobile ถ้า API response เปลี่ยน

---

## Rollback แนวทาง

| สถานการณ์ | การตอบสนอง |
|-----------|------------|
| Migration schema ล้มเหลว | `php artisan migrate:rollback --step=1` (ถ้า `down()` ปลอดภัย) |
| ข้อมูลเพี้ยนหลัง backfill | Restore จาก backup + deploy code เวอร์ชันก่อนหน้า |
| App ใหม่ + schema เก่า | หลีกเลี่ยง — deploy schema ก่อน หรือ feature flag |

---

## ลำดับแนะนำสำหรับทีม (สรุป)

1. **Phase 0 + 1** — ความปลอดภัยข้อมูล (FK)  
2. **Phase 2** — สัญญา (schema สะอาด, model ตรง DB)  
3. **Phase 3 + 4** — ร่วมกับ release mobile ถ้าเป็นไปได้  
4. **Phase 5** — ทีละหัวข้อ (type → tank → email)  
5. **Phase 6** — หลัง workload จริงวัดได้  
6. **Phase 7** — ลบของเก่า  

---

## ประวัติการแก้ไขเอกสาร

| วันที่ | รายการ |
|--------|--------|
| พ.ค. 2026 | สร้างแผนจากการวิเคราะห์ schema + ข้อมูลจริงใน `tesgroup` |
| พ.ค. 2026 | Phase 0–1: `db:schema-audit`, FK live tables, baseline report |
| พ.ค. 2026 | Phase 2: hospital_contract `hospital_id` + FK; Phase 3: backfill command |
| พ.ค. 2026 | Phase 3: dual-read, sync header, mobile SQL, views |
| พ.ค. 2026 | Phase 4–5: transaction_worker, hospital_type_id, tank option FK |
| พ.ค. 2026 | Phase 6–7: drop redundant index, live query, deprecate column comments |
| พ.ค. 2026 | Phase 5.3 + 7b: `tb_hospital_email`, DROP email columns, API subquery |
| พ.ค. 2026 | สัญญา รพ. junction, EXPLAIN baseline, ลบฟอร์ม tank_ids, workers array |
