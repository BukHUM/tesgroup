# แผนพัฒนา — ตรวจสอบความว่างของคนขับ / พนักงานเก็บขน / รถ (Personnel Availability)

**อัปเดต:** มิ.ย. 2026  
**สถานะ:** ตกลงกฎ trip-aware (ห้ามซ้ำข้ามทีม) — **implement แล้ว** (มิ.ย. 2026)

เอกสารนี้สรุป requirement จากผู้ใช้งาน EQM สำหรับหน้า **สร้าง/แก้ไขรายการเก็บขน** — เมื่อเลือกวันที่แล้ว รายชื่อ **คนขับรถ (1)**, **พนักงานเก็บขน (2)**, **ทะเบียนรถ (3)** ต้อง **ไม่แสดง** บุคลากร/รถที่ถูกมอบหมายในรายการอื่นของวันเดียวกันแล้ว เพื่อกันการเลือกซ้ำผิดพลาด

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | ความสัมพันธ์ |
|--------|--------------|
| [`ขั้นตอนการเก็บขน.md`](./ขั้นตอนการเก็บขน.md) | EQM กำหนดแผนก่อนออกภาคสนาม — 1 รายการต่อ 1 โรงพยาบาล |
| [`PLAN_TRANSACTION_RECURRENCE_EDIT.md`](./PLAN_TRANSACTION_RECURRENCE_EDIT.md) | สร้างซ้ำล่วงหน้า / แก้ไขเป็นชุด |
| [`TRANSACTION_BULK_STATUS.md`](./TRANSACTION_BULK_STATUS.md) | ยกเลิกรายการ (`inactive = 1`) |
| [`PLAN_BACKLOG_RESOLUTION.md`](./PLAN_BACKLOG_RESOLUTION.md) | ยกเลิก / รวมรายการค้าง |
| [`PLAN_DATABASE_SCHEMA_MIGRATION.md`](./PLAN_DATABASE_SCHEMA_MIGRATION.md) | `tb_transaction_worker` แทน `worker_id1–5` |
| [`PLAN_OPERATIONAL_DASHBOARD_FACTORY_WORKFLOW.md`](./PLAN_OPERATIONAL_DASHBOARD_FACTORY_WORKFLOW.md) | มุมมองรถปฏิบัติงาน — รวมหลายรายการต่อคัน/วัน |

---

## Requirement (จากผู้ใช้งาน)

### ตัวอย่าง

วันที่ **14/06/2026** สร้างรายการ A แล้วระบุ:

- คนขับ: **นายเอกพล ภิญโย**
- พนักงานเก็บขน: คนที่ 1, 2
- ทะเบียนรถ: (คันที่เลือก)

เมื่อสร้างรายการ B **วันเดียวกัน** ค่าเหล่านี้ **ต้องไม่ปรากฏใน dropdown** อีก

### หลักการ

| หลัก | รายละเอียด |
|------|------------|
| คนขับ | ขับรถได้ทีละที่ — ห้ามมอบหมายซ้ำวันเดียวกัน |
| พนักงานเก็บขน | ไปหลายสถานที่พร้อมกันไม่ได้ |
| รถ | รถคันเดียวกันไปสองที่พร้อมกันไม่ได้ |
| ยกเว้น | รายการที่ **ยกเลิก** แล้ว → คืนสิทธิ์ให้เลือกได้อีก |

---

## สถานะปัจจุบัน (As-Is)

### 1. ฟอร์มสร้าง/แก้ไขรายการ

| ไฟล์ | บทบาท |
|------|--------|
| `resources/views/transactions/create.blade.php` | หน้าสร้าง |
| `resources/views/transactions/edit.blade.php` | หน้าแก้ไข (ใช้ partial เดียวกับ create) |
| `resources/views/transactions/partials/create-section-personnel.blade.php` | UI คนขับ / รถ / พนักงาน 1–5 |
| `resources/views/transactions/partials/create-scripts.blade.php` | กรอง dropdown ฝั่ง client |

**ข้อมูล dropdown โหลดครั้งเดียวตอน render หน้า** (ไม่มี API แยกตามวันที่):

```php
// TransactionController::create / edit
$users = $this->usersForTransactionForm();  // User active ทั้งหมด + work_route_ids
$cars  = $this->carsForTransactionForm();   // Car active ทั้งหมด + work_route_ids
```

### 2. การกรองที่มีอยู่แล้ว (client-side เท่านั้น)

| กฎ | รายละเอียด | ไฟล์ |
|----|------------|------|
| สายงาน | คนขับ / พนักงาน / รถ ต้องมี `work_route_ids` ตรงกับสายที่เลือก | `personnelMatchesRoute()`, `carMatchesRoute()` |
| แผนก | คนขับ = แผนก `501`; พนักงานเก็บขน = `101` | `create-scripts.blade.php` |
| ไม่ซ้ำในฟอร์ม | พนักงานแต่ละช่องห้ามเลือกคนเดียวกัน | `getWorkerPoolForSlot()`, `assertDistinctWorkerSlots()` |
| คนขับใน pool พนักงาน | คนขับที่เลือกแล้ว เพิ่มเข้า dropdown พนักงานได้ (กรณีขับ+เก็บ) | `getWorkerPoolForSlot()` |

**ไม่มี** การกรองตาม `doc_date` หรือรายการที่บันทึกแล้วในฐานข้อมูล

### 3. การ validate ฝั่ง server (store / update)

`TransactionController::store()` และ `update()` ตรวจ:

- สายงาน / โรงพยาบาล / โรงกำจัดสอดคล้องกัน
- `assertPersonnelMatchesRoute()` — บุคลากรอยู่ในสาย
- `assertCarMatchesRoute()` — รถอยู่ในสาย
- `assertDistinctWorkerSlots()` — ไม่ซ้ำในฟอร์ม

**ไม่มี** `assertPersonnelAvailableForDate()` หรือเทียบเท่า

### 4. โครงสร้างข้อมูลที่เกี่ยวข้อง

#### ตาราง `tb_transaction`

| คอลัมน์ | ความหมาย |
|---------|----------|
| `doc_date` | วันเข้าเก็บขน |
| `driver_id` | คนขับ (หัวรายการ — ยังเขียนทุกครั้ง) |
| `car_id` | ทะเบียนรถ |
| `factory_id`, `route_parent_zone_id`, `hospital_id` | บริบทรายการ |
| `inactive` | `1` = ยกเลิก |
| `merged_into_transaction_id` | รายการต้นทางที่ถูกรวม/ยกเลิกจาก backlog |
| `completed_at` | ปิดงานแล้ว |

#### ตาราง `tb_transaction_worker` (แหล่งหลัก Phase 4/7)

| คอลัมน์ | ความหมาย |
|---------|----------|
| `transaction_id` | FK รายการ |
| `user_id` | ผู้ใช้ |
| `role` | `driver` / `worker` |
| `seq` | 1–5 สำหรับ worker |
| `inactive` | `0` = ใช้งาน |

`TransactionPersonnelService::persistPersonnel()` sync จาก `driver_id` + `worker_id1–5` ทุกครั้งบันทึก

#### Legacy

คอลัมน์ `worker_id1`–`worker_id5` บน `tb_transaction` ยัง resolve ได้ผ่าน `TransactionPersonnelService::resolveWorkerId()` — query ควรอ่าน **ทั้ง junction + legacy**

### 5. การปลดล็อกทรัพยากร (เมื่อไหร่ “ว่าง” อีกครั้ง)

| เหตุการณ์ | ผลต่อ `inactive` | ทรัพยากรว่าง? |
|-----------|------------------|---------------|
| Bulk ยกเลิก | `inactive = 1` | ✅ ตาม requirement |
| Backlog ยกเลิก / รวม | `inactive = 1` (+ merge) | ✅ |
| ลบรายการ (destroy) | **hard delete** (`delete()`) | ✅ |
| ปิดงาน (`completed_at`) | ยัง `inactive = 0` | ⚠️ ต้องตัดสินใจ (ดู § ตัดสินใจ) |

### 6. การเปลี่ยนวันที่ในฟอร์ม

- `doc_date` ใช้ Flatpickr + hidden `#doc_date`
- event `change` ใช้กับ recurrence / validation ล่วงหน้า
- **ยังไม่** reload รายชื่อคนขับ/รถ/พนักงานเมื่อเปลี่ยนวันที่

---

## ช่องว่าง (Gap)

| # | ช่องว่าง | ผลกระทบ |
|---|---------|----------|
| G1 | ไม่ query รายการ active ตาม `doc_date` | เลือกคนขับ/รถ/พนักงานซ้ำวันเดียวกันได้ |
| G2 | ไม่ validate ฝั่ง server | bypass ได้ด้วย POST ตรง |
| G3 | ไม่ refresh dropdown เมื่อเปลี่ยนวันที่ | UX ไม่สะท้อนความจริง |
| G4 | สร้าง recurrence หลายวัน | ต้องเช็คทุก `doc_date` ใน batch |
| G5 | แก้ไขรายการ / ชุดล่วงหน้า | ต้อง **ยกเว้น** รายการที่กำลังแก้ |
| G6 | Multi-hospital วันเดียวกัน | กฎ “ห้ามซ้ำทุกรายการ” อาจ **ขัด** workflow ปัจจุบัน (ดู § คำถามสำคัญ) |

---

## คำถามสำคัญ — Multi-hospital วันเดียวกัน

### พฤติกรรมระบบปัจจุบัน

1 รถ + 1 ทีม มักมี **หลายรายการ** (`tb_transaction`) ในวันเดียวกัน — **คนละโรงพยาบาล** แต่ `driver_id`, `car_id`, พนักงานชุดเดียวกัน

`FactoryTruckOperationsService` จัดกลุ่มเป็น “รถปฏิบัติงาน” ด้วย key:

```
car_id | factory_id | route_parent_zone_id
```

และนับ **หลายจุดเก็บ** (หลาย transaction) ภายใต้กลุ่มเดียวกัน

### ความขัดแย้งกับ requirement แบบตรงตัว

ถ้าใช้กฎ **“user/car ห้ามอยู่ในรายการ active อื่นของวันเดียวกันเลย”**:

- สร้างรายการโรงพยาบาลที่ 2 วันเดียวกัน → **เลือกคนขับ/รถเดิมไม่ได้**
- ขัดกับ workflow จริงที่ทีมเดียวเก็บหลาย รพ. ต่อวัน

### ทางเลือกกฎ (ต้องตกลงก่อน implement)

| 选项 | กฎ | ข้อดี | ข้อเสีย |
|------|-----|-------|---------|
| **A — เข้มงวด (ตามถ้อยคำ)** | ห้ามซ้ำทุกรายการ active ในวัน `doc_date` | เข้าใจง่าย | **ทำลาย** multi-hospital ปัจจุบัน |
| **B — รายการเดียวต่อทีมต่อวัน (แนะนำ)** | ห้ามซ้ำ **ข้ามทีม** — ทีม = `(doc_date, car_id, factory_id, route_parent_zone_id)`; ภายในทีมเดียวกัน **อนุญาต** คน/รถซ้ำ (หลาย รพ.) | สอดคล้อง dashboard + ภาคสนาม | ต้องเลือก รถ+โรงกำจัด+สาย ก่อน filter จะแม่นยำ |
| **C — หนึ่ง assignment ต่อ user/car ต่อวัน** | อนุญาตซ้ำเฉพาะรายการที่ `car_id`+`factory_id`+`route` **ตรงกับรายการที่มีอยู่แล้ว** | กันเลือกคนขับไปคนละรถ/โรง | logic ฝั่งฟอร์มซับซ้อนขึ้น |

**คำแนะนำเบื้องต้น:** ใช้ **选项 B/C (trip-aware)** — บล็อกเมื่อทรัพยากรถูกใช้ใน **ทีม/เที่ยวอื่น** วันเดียวกัน ไม่บล็อกเมื่อเพิ่มโรงพยาบาลในทีมเดิม

**ตัดสินใจแล้ว (มิ.ย. 2026):** ใช้ **ห้ามซ้ำข้ามทีม** — ทีมเดียวเก็บหลายโรงพยาบาลได้

---

## นิยามทางเทคนิค (ร่าง — หลังตกลง 选项)

### รายการที่ “จอง” ทรัพยากร

```sql
-- รายการที่นับว่ายังจองอยู่
WHERE inactive = 0
  AND merged_into_transaction_id IS NULL
  -- (optional) AND completed_at IS NULL  ← ถ้าต้องการปล่อยหลังปิดงาน
```

### ชุด user ที่ถือว่า “ไม่ว่าง”

| แหล่ง | เงื่อนไข |
|-------|----------|
| `tb_transaction.driver_id` | `> 0` |
| `tb_transaction_worker` | `inactive = 0`, ทุก role |
| Legacy `worker_id1`–`5` | ถ้ายังมีค่าและไม่มีใน junction |

### ชุด car ที่ไม่ว่าง

| แหล่ง | เงื่อนไข |
|-------|----------|
| `tb_transaction.car_id` | `> 0` |

### ยกเว้นตอนแก้ไข

```
exclude_transaction_id = รายการที่เปิดอยู่ (+ รายการในชุดเดียวกันถ้า scope = this_and_following)
```

### Trip key (选项 B)

```
trip_key = (doc_date, car_id, factory_id, route_parent_zone_id)
```

Conflict เมื่อ: ทรัพยากรถูกใช้ในรายการ active วันเดียวกัน **และ** `trip_key` **ต่างจาก** บริบทฟอร์มปัจจุบัน

---

## แนวทาง implement (To-Be)

### Phase 1 — Service + API

| รายการ | รายละเอียด |
|--------|------------|
| `TransactionPersonnelAvailabilityService` | `busyUserIds(date, context)`, `busyCarIds(date, context)` |
| Route | `GET /transactions/personnel-availability?doc_date=&route_id=&factory_id=&car_id=&exclude_id=` |
| Response | `{ busy_user_ids: [], busy_car_ids: [], conflicts: [{ type, id, transaction_id, hospital_name }] }` |

### Phase 2 — Backend validation

เรียกใน `store()`, `update()`, และ loop สร้าง recurrence:

```php
$this->availability->assertAvailable($docDate, $driverId, $workerIds, $carId, $excludeIds);
```

ข้อความ error เป็นภาษาไทย เช่น  
`"นายเอกพล ภิญโย ถูกมอบหมายในรายการ #1234 (โรงพยาบาล X) วันที่ 14/06/2026 แล้ว"`

### Phase 3 — Frontend

| จุด | การทำ |
|-----|--------|
| เปลี่ยน `doc_date` | fetch availability → filter `allDrivers`, `allCars`, worker pools |
| เปลี่ยน `car_id` / `factory_id` / สาย | refresh availability (trip-aware) |
| แก้ไข | ส่ง `exclude_id` |
| UX | ถ้าเลือกค้างแล้วกลายเป็น busy → clear + toast |

### Phase 4 — ทดสอบ

| Case | คาดหวัง |
|------|---------|
| สร้าง A แล้วสร้าง B วันเดียวกัน คนขับเดิม | ไม่แสดงใน dropdown (กฎ A) หรือแสดงได้ถ้า trip เดิม (กฎ B) |
| ยกเลิก A | กลับมาเลือกได้ |
| แก้ไข A เปลี่ยนคนขับ | คนขับเดิมของ A ไม่ถือว่า busy สำหรับ A |
| Recurrence 30 วัน | validate ทุกวัน; แจ้งวันที่ conflict |
| POST ตรง bypass UI | server 422 |

---

## สรุป As-Is vs To-Be

| หัวข้อ | As-Is | To-Be |
|--------|-------|-------|
| กรอง dropdown ตามวันที่ | ❌ | ✅ |
| กรองคนขับ / พนักงาน / รถ ซ้ำ | ❌ | ✅ |
| Server-side enforcement | ❌ | ✅ |
| ยกเลิกแล้วเลือกใหม่ | N/A (ไม่มีกฎ) | ✅ |
| Multi-hospital ทีมเดียวกัน | ซ้ำได้เสมอ | ⚠️ ต้องตกลง 选项 A/B/C |
| Mobile API สร้างรายการ | ไม่มี endpoint สร้างจากแอป | ใช้ service เดียวถ้ามีในอนาคต |

---

## Checklist ก่อนเริ่ม code

- [x] **ตกลงกฎ multi-hospital** — trip-aware (ห้ามซ้ำข้ามทีม)
- [x] **ตกลงว่า `completed_at` ปล่อยทรัพยากรหรือไม่** — ยังจองจนกว่ายกเลิก (`inactive=1`)
- [ ] **ตกลงขอบเขต recurrence** — validate ทุกวันใน batch (implement แล้วใน store)
- [x] implement Phase 1–3

---

## ไฟล์ที่คาดว่าจะแก้ (เมื่อ implement)

| ไฟล์ | การเปลี่ยน |
|------|------------|
| `app/Services/Transaction/TransactionPersonnelAvailabilityService.php` | **ใหม่** |
| `app/Http/Controllers/TransactionController.php` | API + assert ใน store/update |
| `routes/web.php` | route availability |
| `resources/views/transactions/partials/create-scripts.blade.php` | fetch + filter |
| `tests/Unit/TransactionPersonnelAvailabilityServiceTest.php` | **ใหม่** |
| `tests/Feature/TransactionPersonnelAvailabilityTest.php` | **ใหม่** |
