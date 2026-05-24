# แผนพัฒนา — แก้ไขรายการสร้างล่วงหน้า (Recurrence Series Edit)

**อัปเดต:** พ.ค. 2026  
**สถานะ:** Phase 1–3 implement แล้ว

เอกสารนี้ใช้ติดตามงานหลายเฟส: ทำข้อไหนแล้วให้เปลี่ยน `[ ]` เป็น `[x]` ในไฟล์นี้

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | ความสัมพันธ์ |
|--------|--------------|
| [`Requirement14052026.md`](./Requirement14052026.md) §2 Planning | เวลาตามสัญญา (key ล่วงหน้า) vs เวลาจริง |
| [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) | นิยาม `completed_at` / `checked_in_at` — ใช้ lock การแก้ไข |
| [`ขั้นตอนการเก็บขน.md`](./ขั้นตอนการเก็บขน.md) | EQM กำหนดแผนก่อนออกปฏิบัติงาน |
| โค้ดหลัก | `TransactionController@store`, `TransactionRecurrenceService`, `TransactionListStatus` |

---

## ปัญหา / ความต้องการ

เมื่อสร้างรายการเก็บขนล่วงหน้าตามสัญญาโรงพยาบาล (เช่น 1 ปี) ผู้ใช้ต้องสามารถ **แก้ไขรายการที่สร้างไว้แล้ว** ได้ เช่น เปลี่ยนคนขับ เวลา พนักงานเก็บขน โดย:

1. **แก้ไขเฉพาะรายการเดียว** — กรณีเปลี่ยนเฉพาะวัน/รอบนั้น
2. **แก้ไขรายการนี้และที่เหลือทั้งหมดในชุด** — กรณีเปลี่ยนคนขับประจำ / ทีมเก็บขนตั้งแต่รอบนี้เป็นต้นไป
3. **รายการที่เสร็จสิ้นแล้ว (`completed_at`) แก้ไขไม่ได้**

---

## สิ่งที่มีอยู่แล้ว (Create side)

### UI สร้างรายการซ้ำ

- หน้า `transactions/create` — checkbox **「สร้างรายการซ้ำล่วงหน้า」**
- ความถี่: ทุกวัน / สัปดาห์ / 2 สัปดาห์ / เดือน / **แบบยืดหยุ่น** (ตารางวัน–เวลาตามสัญญา รพ.)
- จำกัด `repeat_until` ไม่เกิน `contract_end_date` ของโรงพยาบาล
- Preview จำนวนรายการก่อนบันทึก (client-side)

### Backend สร้างชุด

- `App\Services\TransactionRecurrenceService` — สร้าง occurrences สูงสุด **366** รายการ
- `TransactionController@store` — loop สร้างหลาย record พร้อมกันใน transaction DB

### โครงสร้างข้อมูลชุด (Series)

| ฟิลด์ (`tb_transaction`) | ความหมาย |
|---------------------------|----------|
| `recurrence_series_id` | UUID ร่วมกันทั้งชุด |
| `recurrence_index` | ลำดับใน series (0 = รายการแรก) |
| `ref_transaction_id` | รายการถัดไปชี้กลับไปรายการแรก (anchor) |

Migration: `2026_05_21_120000_add_recurrence_to_tb_transaction.php`

### UI แสดงผล

- รายการ index แสดง badge **「สร้างล่วงหน้า #N」** ผ่าน `TransactionListStatus::seriesBadge()`
- Panel สัญญา รพ. (`hospital-contract-panel`) ดึงตารางเข้าเก็บ + วันสิ้นสุดสัญญา

---

## ช่องว่างปัจจุบัน (Edit side)

| จุด | สถานะ | ปัญหา |
|-----|--------|-------|
| `TransactionController@update` | ❌ | แก้ได้แค่ 1 record — ไม่รู้จัก series scope |
| Guard `completed_at` | ❌ | แก้/ลบรายการเสร็จแล้วได้ทั้ง UI และ API |
| หน้า `transactions/edit` | ❌ | ไม่แสดง context ชุดล่วงหน้า / ไม่มีตัวเลือก scope |
| Bulk update sibling | ❌ | ไม่มี service query `recurrence_series_id` |
| Metadata ตอนสร้าง | ⚠️ | ไม่เก็บ frequency / schedule_json ใน DB (regenerate ยากในอนาคต) |
| Tests | ❌ | ยังไม่มี unit/feature test สำหรับ edit series |

---

## นิยามสถานะที่แก้ไขได้

อ้างอิง `App\Support\TransactionListStatus` และ [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md):

```mermaid
flowchart TD
  A[รายการในชุดล่วงหน้า] --> B{completed_at?}
  B -->|ใช่| C[แก้ไขไม่ได้]
  B -->|ไม่| D{checked_in_at หรือ departure_started_at?}
  D -->|ใช่| E[แก้ไขจำกัด / ต้องอนุมัติ]
  D -->|ไม่| F{inactive = 1?}
  F -->|ใช่| C
  F -->|ไม่| G[แก้ไขได้เต็มที่]
```

| สถานะ | แก้ไขได้? | หมายเหตุ |
|--------|-----------|----------|
| `completed_at` มีค่า | **ไม่ได้** | มีข้อมูลภาคสนาม / เอกสารแล้ว |
| `checked_in_at` / `departure_started_at` | จำกัด | ใช้ flow ขออนุมัติ (`request_edit_by` / `approve_edit_by`) ที่มีอยู่ |
| `inactive = 1` | ไม่ได้ | ถูกยกเลิก |
| รอถึงวัน / รอดำเนินการ | **ได้** | กรณีหลักของ pre-create |

**ฟิลด์เวลา:** `time_in` / `time_out` = เวลาตามแผน (สัญญา) — `checked_in_at` / `completed_at` = เวลาจริงภาคสนาม (ไม่ควร overwrite ตอนแก้แผน)

---

## UX ที่ต้องออกแบบ — 2 โหมดแก้ไข

เมื่อกด **แก้ไข** รายการที่มี `recurrence_series_id` ให้เลือก scope ก่อนบันทึก:

### โหมด A: `single` — แก้ไขเฉพาะรายการนี้

- อัปเดต record ปัจจุบัน (ถ้ายัง editable)
- ไม่กระทบ sibling อื่น
- Use case: เปลี่ยนคนขับเฉพาะวันเดียว, เปลี่ยนเวลาเฉพาะรอบนั้น

### โหมด B: `this_and_following` — แก้ไขรายการนี้และที่เหลือ

- Query: `recurrence_series_id = X AND recurrence_index >= index ของรายการปัจจุบัน`
- อัปเดตเฉพาะรายการที่ editable (ยังไม่ completed / ไม่ inactive)
- ข้ามรายการที่ lock — แสดงสรุป เช่น 「อัปเดต 45 รายการ, ข้าม 3 รายการที่เสร็จแล้ว」
- Use case: เปลี่ยนคนขับประจำ, เปลี่ยนทีมเก็บขนทั้งชุดที่เหลือ

### Preview ก่อนยืนยัน (จำเป็น)

- จำนวนรายการที่จะถูกแก้
- รายการที่จะถูกข้าม (พร้อมเหตุผล)
- ฟิลด์ที่เปลี่ยน

---

## ฟิลด์ที่แก้ได้ — แยกตาม scope

| ฟิลด์ | โหมด A (เฉพาะรายการ) | โหมด B (ที่เหลือ) | หมายเหตุ |
|-------|---------------------|-------------------|---------|
| `driver_id` | ✅ | ✅ | use case หลัก |
| `worker_id1`–`worker_id5` | ✅ | ✅ | use case หลัก |
| `car_id` | ✅ | ✅ | |
| `time_in`, `time_out` | ✅ | ⚠️ | flexible schedule แต่ละวันเวลาต่างกัน — โหมด B ต้องตัดสิน: ตั้งเวลาเดียวทุกรายการ หรือ offset |
| `doc_date` | ✅ | ❌ | เปลี่ยนวันทั้งชุด = regenerate ไม่ใช่ update |
| `hospital_id`, `factory_id`, `route_parent_zone_id` | ⚠️ | ❌ | เปลี่ยนโครงสร้างชุด — ควรสร้างชุดใหม่ |
| `waste_type_id`, `qty` | ✅ | ⚠️ | ขึ้น business rule |
| `note` | ✅ | ❌ | มักเป็นรายการเดียว |

**Phase 1 แนะนำ:** รองรับ personnel + car + time ใน bulk — ยังไม่รองรับเปลี่ยน รพ./โรงกำจัด/สายงาน ในโหมด B

---

## สิ่งที่ต้องทำ — Checklist

### Phase 1: Guard + แก้ไขรายการเดียวที่ปลอดภัย

- [x] สร้าง `App\Support\TransactionEditEligibility` (หรือ service ใน `App\Services\`)
  - [x] `canEdit(Transaction $tx): bool`
  - [x] `canDelete(Transaction $tx): bool`
  - [x] `lockReason(Transaction $tx): ?string` — ข้อความแสดง UI
- [x] Guard ใน `TransactionController@update` และ `@destroy` — reject ถ้า completed / inactive
- [x] ซ่อน/disable ปุ่มแก้ไข+ลบ ใน `transactions/index.blade.php` เมื่อไม่ editable
- [x] ซ่อน/disable ปุ่มแก้ไข ใน `transactions/partials/show-header.blade.php` เมื่อไม่ editable
- [x] หน้า `transactions/edit` — แสดง banner ถ้ารายการอยู่ในชุดล่วงหน้า (`recurrence_series_id`, index, จำนวน sibling)
- [x] Unit tests สำหรับ eligibility rules

### Phase 2: Scope UX + Bulk update ใน series

- [x] สร้าง `App\Services\TransactionSeriesUpdateService`
  - [x] `preview(Transaction $anchor, string $scope): array` — นับจะแก้ / จะข้าม
  - [x] `apply(Transaction $anchor, string $scope, array $payload, int $userId): array` — ผลลัพธ์ bulk
  - [x] `partitionSeriesTargets` ใน `TransactionEditEligibility` (แทน editableSiblings แยก)
- [x] เพิ่ม request field `edit_scope`: `single` | `this_and_following` ใน `update`
- [x] Route/API preview: `GET transactions/{transaction}/series-edit-preview?scope=...`
- [x] UI หน้า edit — modal/radio เลือก scope ก่อน submit (แสดงเฉพาะเมื่อมี `recurrence_series_id`)
- [x] UI — preview dialog ก่อน bulk save (จำนวนรายการ + รายการที่ข้าม)
- [x] จำกัด bulk fields: `driver_id`, `worker_id1`–`5`, `car_id`, `time_in`, `time_out`
- [x] Audit log — บันทึก bulk update (series_id, scope, จำนวนรายการ, user)
- [x] Feature tests: single edit, bulk edit, skip completed siblings (มี unit tests แล้ว)

### Phase 3: จัดการชุด + ขยาย series (optional)

- [x] ตาราง `tb_transaction_recurrence_series` — เก็บ metadata ตอนสร้าง (frequency, schedule_json, repeat_until, hospital_id)
- [x] หน้า show / แผง sidebar — รายการอื่นในชุดเดียวกัน (ลิงก์ + สถานะ)
- [x] หน้าจัดการ series (`/transactions/recurrence-series/{id}`)
- [x] ขยาย series เมื่อสัญญาต่อ — สร้างรายการเพิ่มจนถึง repeat_until
- [x] Flag `recurrence_overridden` — รายการที่แก้เฉพาะรายการแล้วแตกจาก pattern เดิม
- [x] ลบเฉพาะรายการ / ลบรายการนี้และที่เหลือ (หน้า show + index)
- [x] Backfill metadata ชุดเก่า — `php artisan transactions:backfill-recurrence-series` (+ lazy backfill ตอนขยายชุด)

---

## Backend — รายละเอียด implement

### Query sibling (โหมด B)

```sql
SELECT * FROM tb_transaction
WHERE recurrence_series_id = :series_id
  AND recurrence_index >= :current_index
  AND inactive = 0
  AND completed_at IS NULL
ORDER BY recurrence_index;
```

รายการที่ `departure_started_at` หรือ `checked_in_at` ไม่ null — **Phase 1:** ข้ามใน bulk (หรือ Phase 2: ต้องอนุมัติก่อน — ตัดสินกับทีม)

### Payload ที่ sync ใน bulk (Phase 2)

```php
[
    'driver_id',
    'worker_id1', 'worker_id2', 'worker_id3', 'worker_id4', 'worker_id5',
    'car_id',
    'time_in', 'time_out',
    'update_by',
]
```

ไม่ sync: `doc_date`, `hospital_id`, `factory_id`, `route_parent_zone_id`, `recurrence_*`, timestamps ภาคสนาม

### การลบ

ใช้กฎเดียวกับแก้ไข:

- [x] ลบเฉพาะรายการ — ถ้า editable (หน้า show + index)
- [x] ลบรายการนี้และที่เหลือ — query เดียวกับ bulk update (หน้า show + index)
- [x] ห้ามลบ completed

---

## Edge cases

| สถานการณ์ | การจัดการที่แนะนำ |
|-----------|-------------------|
| แก้รายการ #5 ใน series 1 ปี, โหมด B | อัปเดต #5–#N ที่ editable; รายการ completed ก่อนหน้าไม่แตะ |
| แก้เฉพาะรายการ #5 | ไม่ต้อง split `recurrence_series_id` — แต่ละ record อิสระได้ |
| รายการ overdue ยังไม่ completed | ยังแก้ได้ |
| Archive (`TransactionArchive`) | อ่านอย่างเดียว — มี guard บางส่วนแล้ว |
| Flexible schedule — โหมด B เปลี่ยนเวลา | ตัดสิน: ตั้ง `time_in`/`time_out` เดียวกันทุกรายการที่เหลือ (Phase 2 default) |

---

## คำถามที่ต้องตัดสินกับทีม (ก่อน Phase 2)

| # | คำถาม | ตัวเลือก |
|---|--------|----------|
| 1 | รายการที่ `departure_started_at` แล้ว — แก้ในโหมด B ได้ไหม? | ข้าม / ต้องอนุมัติ / อนุญาต |
| 2 | Flexible schedule — โหมด B เปลี่ยนเวลา | เวลาเดียวทุกรายการ / offset ±N นาที |
| 3 | Bulk edit ต้องขออนุมัติครั้งเดียวหรือ per-record? | ครั้งเดียว / per-record |
| 4 | เปลี่ยนคนขับ — แจ้ง notification / mobile? | ใช่ / ไม่ (Phase 3) |

---

## ไฟล์ที่คาดว่าจะแตะ (เมื่อ implement)

| Layer | ไฟล์ |
|-------|------|
| Service | `app/Services/TransactionSeriesUpdateService.php` (ใหม่) |
| Support | `app/Support/TransactionEditEligibility.php` (ใหม่) |
| Controller | `app/Http/Controllers/TransactionController.php` |
| Views | `resources/views/transactions/edit.blade.php`, `index.blade.php`, `show.blade.php`, `partials/show-header.blade.php` |
| Routes | `routes/web.php` (preview route ถ้ามี) |
| Tests | `tests/Unit/TransactionEditEligibilityTest.php`, `tests/Feature/TransactionRecurrenceSeriesTest.php`, `tests/Unit/TransactionRecurrenceSeriesBackfillServiceTest.php` |
| Migration | Phase 3 เท่านั้น — `tb_transaction_recurrence_series` |

---

## สรุปสถานะ

| ด้าน | ปัจจุบัน | เป้าหมาย |
|------|---------|----------|
| สร้างล่วงหน้า | ✅ | — |
| แสดงชุดใน list | ✅ badge | ✅ context ใน edit/show + หน้าจัดการชุด |
| แก้ไข 1 รายการ | ✅ guard + eligibility | — |
| แก้ไขทั้งชุดที่เหลือ | ✅ Phase 2 | — |
| Lock รายการเสร็จแล้ว | ✅ Phase 1 | — |
