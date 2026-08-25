# แผนพัฒนา — จัดการรายการเก็บขนค้าง (Backlog Resolution)

**อัปเดต:** มิ.ย. 2026  
**สถานะ:** Phase 1 backend implement แล้ว — รอ Mobile/Web UI (Phase 2–3)

เอกสารนี้สรุป requirement สำหรับ **รายการเก็บขนที่ค้าง** — งานที่กำหนดให้เก็บในวันนั้นแต่ยังเก็บไม่เสร็จ — จากเดิมที่ต้องเคลียร์ให้หมดก่อนทำงานวันนี้ เป็นให้ **พนักงานปฏิบัติการเลือกวิธีจัดการ** (ยกเลิก / รวมวัน) พร้อม **log + แจ้ง LINE + แสดงใน Portal**

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | ความสัมพันธ์ |
|--------|--------------|
| [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) | นิยามสถานะภาคสนาม / ฟิลด์ timestamp |
| [`TRANSACTION_BULK_STATUS.md`](./TRANSACTION_BULK_STATUS.md) | วิธีเคลียร์ backlog ปัจจุบันบนเว็บ (admin bulk) |
| [`PLAN_TRANSACTION_RECURRENCE_EDIT.md`](./PLAN_TRANSACTION_RECURRENCE_EDIT.md) | รายการสร้างล่วงหน้า / recurrence series |
| [`ขั้นตอนการเก็บขน.md`](./ขั้นตอนการเก็บขน.md) | Flow ปฏิบัติงาน EQM → ภาคสนาม |
| [`PLAN_CUSTOMER_PORTAL_LINE.md`](./PLAN_CUSTOMER_PORTAL_LINE.md) | Portal ลูกค้า — แสดงประวัติการจัดการงานค้าง |
| [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md) | UX มือถือ / backlog gate |

---

## สรุป requirement (จากผู้ใช้งาน)

| หัวข้อ | เดิม (As-Is) | ใหม่ (To-Be) |
|--------|-------------|--------------|
| งานค้าง vs งานวันนี้ | ถ้ามีรายการค้าง → **ห้าม**ดำเนินการรายการอื่นต่อจนกว่าจะเคลียร์ | ยัง **บังคับให้จัดการงานค้างก่อน** แต่ไม่จำเป็นต้อง「ทำเก็บขนจริง」ในวันเดิม — ให้เลือก **วิธีแก้ไข** ได้ |
| วิธีจัดการ | เคลียร์โดยทำงานจริง / admin bulk เปลี่ยนสถานะ | พนักงานเลือกหลายรายการค้าง → **ยกเลิก** หรือ **รวมกับวันนี้/วันอื่น** — บังคับปิดงานในระบบตอนทำจริง (ไม่มีเคสลืมปิด) |
| บันทึก | audit bulk แบบกว้าง (`bulk_status_*`) | **log เฉพาะ** action, รายการต้นทาง/ปลายทาง, reason_code, หมายเหตุ, ผู้แก้ไข |
| เหตุผล | — | **dropdown สำเร็จรูป + หมายเหตุเพิ่ม** |
| แจ้งลูกค้า | — | **LINE** ทุกครั้งที่ยกเลิก/เลื่อน · **Portal** แสดง action + ชื่อผู้แก้ไข |
| รวมกับรายการล่วงหน้า | ไม่มี flow เฉพาะ | ถ้าวันปลายทาง **มีรายการตั้งล่วงหน้าแล้ว** → ใช้รายการนั้นเป็น **หลัก** + ใส่ **หมายเหตุ** ว่ามีการรวมรายการมา |

---

## ตัดสินใจแล้ว (Phase 0 — มิ.ย. 2026)

| # | ประเด็น | คำตอบที่ตกลง |
|---|--------|--------------|
| 1 | งานเก็บไปแล้วแต่ลืมปิดในระบบ | **ไม่มีเคสนี้** — บังคับให้ปิดงานในระบบตอนทำภาคสนาม (ไม่ใช้ bulk เสร็จสิ้นเป็น workaround สำหรับงานค้าง) |
| 2 | จัดการทีละรายการ vs หลายรายการ | **เลือกหลายรายการค้างได้** — เห็นจำนวนค้าง → เลือกหลายแถว → ยกเลิก หรือ รวมเข้าวันที่กำหนด (รวมวันนี้/วันอื่น) ครั้งเดียว |
| 3 | เหตุผล | **ทั้งสอง** — dropdown สำเร็จรูป + ช่องหมายเหตุเพิ่ม |
| 4 | แจ้งลูกค้า | **LINE** เมื่อยกเลิก/เลื่อน · **Portal** แสดงรายละเอียด (ยกเลิก / เลื่อนไปวันอื่น ฯลฯ) + **ชื่อผู้แก้ไข** |
| 5 | นิยามงานค้าง | **งานที่กำหนดให้เก็บในวันนั้น แต่ยังเก็บไม่เสร็จ** — ใช้เกณฑ์เดียวกันทั้งแอปและเว็บ |

### นิยามงานค้าง (To-Be — ภาษางาน)

> **งานค้าง** = รายการที่ **วันนั้นกำหนดให้ไปเก็บ แต่ยังเก็บไม่เสร็จในระบบ**

**ตัวอย่าง:** วันนี้แผน 20 แห่ง ทำเสร็จ 19 แห่ง → **ค้าง 1 แห่ง**

| มิติ | ความหมาย |
|------|----------|
| ภายในวัน | แผนวันนี้ยังมีรายการที่ยังไม่ปิดงาน (`completed_at` ว่าง) |
| ข้ามวัน | รายการที่ `doc_date` เป็นวันก่อนหน้าและยังไม่ปิด → ต้อง **จัดการค้าง** ก่อนทำงานวันใหม่ (backlog gate) |
| ไม่นับ | รายการที่ยกเลิก / จัดการค้างแล้ว (resolve) / ปิดงานครบแล้ว |

### เกณฑ์เทคนิคร่วม (แอป + เว็บ + dashboard)

```sql
-- งานค้าง (หลัง implement)
WHERE inactive = 0
  AND completed_at IS NULL
  AND backlog_resolved_at IS NULL
  -- ไม่ใช้ time_out IS NULL แยก mobile/web อีก
```

**Gate (มือถือ):** ถ้ามีงานค้างจาก **วันก่อนวันนี้** (`doc_date < today`) ที่ยังไม่ resolve → บล็อกรายการวันนี้จนกว่าจะจัดการครบ (ตาม config เดิม)

---

## สถานะปัจจุบันในระบบ (As-Is)

### 1. นิยาม「งานค้าง / backlog」

ระบบใช้นิยาม **ไม่เหมือนกันทุกจุด** — ต้อง align ตอน implement:

| จุดในระบบ | เงื่อนไขหลัก | ไฟล์อ้างอิง |
|-----------|--------------|-------------|
| **Mobile backlog gate** (`pending_backlog`) | `inactive=0`, `completed_at IS NULL`, `time_out IS NULL`, `doc_date < today` | `MobileOpenTransactionListQuery::countHospitalPastPendingForUser` |
| **Web filter「เกินกำหนด」** | `inactive=0`, `completed_at IS NULL`, `doc_date < today` | `TransactionUnifiedQueryService` |
| **Dashboard overdue** | `doc_date < today AND completed_at IS NULL` | `DashboardTransactionScopes::overdueSql` |

```mermaid
flowchart LR
  subgraph mobile_gate [Mobile Gate — pending_backlog]
    A[doc_date ก่อนวันนี้]
    B[ยังไม่ completed]
    C[ยังไม่ time_out]
    D[inactive = 0]
  end
  A --> B --> C --> D
```

**ผลกระทบ:** รายการที่ admin bulk เป็น「กำลังส่งไปศูนย์ / เสร็จสิ้น」จะมี `time_out` → **หายจาก mobile backlog count** แต่ web overdue อาจยังนับถ้า `completed_at` ยังว่าง

### 2. Backlog gate บนมือถือ

เมื่อตั้งค่า `mobile_block_today_when_backlog_pending = 1`:

- ถ้า `pending_backlog > 0` → **ซ่อน/บล็อกรายการวันนี้** จนกว่าจะไม่มีงานค้าง
- Bypass ได้ผ่าน super user / training / demo flag

| ชิ้นส่วน | ไฟล์ |
|---------|------|
| Policy | `mobile_app/lib/utils/mobile_app_policy.dart` — `enforceBacklogGate()` |
| UI บล็อก | `mobile_app/lib/hospitals/hospitals.page.dart` — `_todayListBlocked`, `_backlogGateActive` |
| Config | `App\Services\Mobile\MobileRemoteConfigService` |
| Stats API | `MobileHomeCollectionStatsService`, `MobileCollectionListController` |

### 3. วิธีเคลียร์ backlog ที่มีอยู่แล้ว

| ช่องทาง | พฤติกรรม | ข้อจำกัด |
|---------|----------|----------|
| **ทำงานจริง** | check-in → check-out → ส่งศูนย์ → complete | ถูกต้องตาม flow แต่ช้าเมื่องานค้างหลายวัน |
| **Bulk สถานะ (เว็บ)** | `completed` / `cancelled` / `in_progress` / `en_route_factory` | ไม่มี「เหตุผลการจัดการค้าง」; ไม่มี merge; ไม่ส่ง LINE | 
| **แก้/ลบรายการ (เว็บ)** | edit / delete ตาม `TransactionEditEligibility` | ไม่ได้ออกแบบสำหรับ backlog resolution |

ดูรายละเอียด bulk: [`TRANSACTION_BULK_STATUS.md`](./TRANSACTION_BULK_STATUS.md)

---

## เป้าหมาย To-Be — Backlog Resolution Workflow

### หลักการ

1. **Gate ยังอยู่** — ตราบใดที่ยังมีรายการค้างที่「ยังไม่ได้ resolve」พนักงานต้องจัดการก่อนเห็นงานวันนี้ (ยกเว้น bypass ตาม config เดิม)
2. **Resolve ≠ Complete ทุกกรณี** — การยกเลิกหรือย้ายวัน **ปิดงานค้างในระบบ** โดยไม่บังคับว่าต้องมี timestamp ภาคสนามครบเหมือน bulk `completed`
3. **ทุก action ต้องมี log** — เก็บ structured data สำหรับรายงาน (ใคร / เมื่อไหร่ / เลือกอะไร / รายการไหน / หมายเหตุ)
4. **Merge ใช้รายการปลายทางเป็นหลัก** — ไม่สร้างแผนซ้ำถ้ามีรายการล่วงหน้าอยู่แล้ว

### ตัวเลือกการจัดการ (Resolution Actions)

| Action code | ป้าย UI (ร่าง) | ความหมาย | ผลต่อรายการต้นทาง (backlog) | ผลต่อรายการปลายทาง |
|-------------|----------------|----------|------------------------------|---------------------|
| `cancel` | ยกเลิกรายการ | งานไม่เกิดขึ้น / ลูกค้าไม่ให้เก็บ / ยกเลิกแผน | `inactive = 1` (หรือสถานะ resolved) — **ออกจาก backlog** | — |
| `merge_to_today` | รวมเก็บกับวันนี้ | ย้ายแผนมาทำวันนี้ | ปิด + ลิงก์ไป target | รายการ `doc_date = today` ของ รพ. เดียวกัน |
| `merge_to_date` | รวมเก็บกับวันที่… | ย้ายไปวันอื่นที่กำหนด | ปิด + ลิงก์ไป target | รายการ `doc_date = วันที่เลือก` ของ รพ. เดียวกัน |

**หมายเหตุ (บังคับ):** เลือก **reason_code** จาก dropdown + ช่อง **reason_note** เพิ่มเติม (ถ้ามี)

### Flow การรวมรายการ (Merge)

```mermaid
flowchart TD
  S[รายการค้าง A<br/>hospital H, doc_date เก่า] --> Q{วันปลายทาง D<br/>มีรายการเปิดของ H อยู่แล้ว?}
  Q -->|ใช่ — รายการ B| M[ใช้ B เป็น primary<br/>append หมายเหตุบน B]
  Q -->|ไม่มี| N[สร้างรายการใหม่ C<br/>doc_date = D<br/>copy แผนจาก A]
  M --> R[ปิด A — resolved/merged]
  N --> R
  R --> L[บันทึก resolution log<br/>source=A, target=B|C, action=merge_*]
```

#### กฎ merge (เสนอ)

| กฎ | รายละเอียด |
|----|-------------|
| Primary row | รายการที่ `doc_date = วันปลายทาง` และ `hospital_id` เดียวกัน, `inactive=0`, ยังไม่ `completed_at` — **เลือกรายการที่มี `recurrence_series_id` / สร้างล่วงหน้าก่อน** ถ้ามีหลายแถวให้กำหนด tie-break (เช่น `time_in` เร็วสุด, หรือ `id` น้อยสุด) |
| หมายเหตุบน primary | append ใน `note` เช่น `[รวมรายการ] จาก TN-xxxx (dd/mm), TN-yyyy (dd/mm) และอีก N รายการ โดย {ชื่อพนักงาน} เมื่อ {datetime} ({เหตุผล})` — **หนึ่ง batch = หนึ่งบรรทัด** (`App\Support\BacklogMergeNote`) และคุมความยาวไม่ให้เกิน varchar(255) ด้วย `App\Support\TransactionNote` (บรรทัดเก่าที่ถูกตัดขึ้น `…` — รายละเอียดเต็มอยู่ใน resolution log) |
| Source row | ตั้ง `inactive=1` **หรือ** ฟิลด์ `backlog_resolved_at` + `merged_into_transaction_id` — **ไม่นับใน backlog** แต่ยัง audit ได้ |
| ไม่ merge ถ้า target locked | ถ้ารายการปลายทาง `completed_at` / เริ่มดำเนินการแล้ว → แจ้ง error / ให้เลือกวันอื่น |
| Recurrence | merge **หลายรายการพร้อมกันได้** — แต่ละ source บันทึก log แยกแถว (group ด้วย `batch_id`) |

#### reason_code (dropdown — ร่าง)

| code | ป้าย |
|------|------|
| `customer_postpone` | ลูกค้าเลื่อนนัด |
| `customer_cancel` | ลูกค้ายกเลิก / ไม่ให้เก็บ |
| `route_combined` | รวมสายรถ |
| `vehicle_breakdown` | รถ/อุปกรณ์ขัดข้อง |
| `staff_shortage` | คนขับ/ทีมไม่พอ |
| `other` | อื่น ๆ (ระบุใน reason_note) |

#### กรณีไม่มีรายการล่วงหน้าในวันปลายทาง

- สร้างรายการใหม่จาก snapshot แผนของ source (driver, car, waste, factory, time_in/out, qty ฯลฯ)
- หรือ **เลื่อน `doc_date`** ของ source ไปวันปลายทาง (ถ้าไม่ชน duplicate) — **แนะนำแยก action `reschedule` vs `merge`** เพื่อ log ชัดเจน

> **ข้อเสนอ:** ใช้คำว่า `merge` เมื่อมี target อยู่แล้ว; ใช้ `reschedule` เมื่อเลื่อนแถวเดิมไปวันใหม่ (ไม่มี target) — ทั้งคู่ปิด backlog ได้เหมือนกัน

---

## โครงสร้างข้อมูล (เสนอ)

### ตารางใหม่: `tb_transaction_backlog_resolutions`

เก็บ **หนึ่งแถวต่อหนึ่งการ resolve** — ออกแบบให้ query รายงานง่าย

| คอลัมน์ | ชนิด | ความหมาย |
|---------|------|----------|
| `id` | bigint PK | |
| `batch_id` | uuid nullable | กลุ่ม action เดียวกันเมื่อเลือกหลายรายการพร้อมกัน |
| `source_transaction_id` | bigint FK → `tb_transaction` | รายการค้างที่จัดการ |
| `action` | varchar | `cancel` \| `merge_to_today` \| `merge_to_date` \| `reschedule` |
| `target_transaction_id` | bigint nullable | รายการหลักหลัง merge (null ถ้า cancel อย่างเดียว) |
| `target_doc_date` | date nullable | วันปลายทางที่เลือก |
| `reason_code` | varchar | enum จาก dropdown — **บังคับเลือก** |
| `reason_note` | text nullable | หมายเหตุเพิ่มจากพนักงาน |
| `resolved_by` | bigint FK → users | |
| `resolved_at` | datetime | |
| `client` | varchar nullable | `mobile` \| `web` |
| `meta_json` | json nullable | snapshot ก่อน/หลัง, hospital_id, series_id |

**Index แนะนำ:** `(source_transaction_id)`, `(target_transaction_id)`, `(resolved_at)`, `(action)`

### ฟิลด์เสริมบน `tb_transaction` (optional แต่ช่วย query gate)

| ฟิลด์ | ความหมาย |
|-------|----------|
| `backlog_resolved_at` | มีค่า = ปิดงานค้างโดย resolution (ไม่ใช่ complete ภาคสนาม) |
| `merged_into_transaction_id` | ชี้ไป primary เมื่อ action เป็น merge/reschedule |

### Audit log

ใช้ **`AuditLogRecorder::recordWorkflow`** คู่กับตาราง resolutions:

| action key | คำอธิบาย |
|------------|----------|
| `backlog_resolve_cancel` | ยกเลิกงานค้าง |
| `backlog_resolve_merge` | รวมงานค้าง |
| `backlog_resolve_reschedule` | เลื่อนวันงานค้าง |

`meta` ควรมี: `batch_id`, `resolution_id`, `source_id`, `target_id`, `action`, `target_doc_date`, `reason_code`, `reason_note`, `resolved_by_name`

### แจ้งลูกค้า (LINE + Portal)

| ช่องทาง | พฤติกรรม |
|---------|----------|
| **LINE** | ส่งเมื่อ action = ยกเลิก / รวมหรือเลื่อนวัน — ข้อความระบุ รพ., วันเดิม, วันใหม่ (ถ้ามี), ประเภทการจัดการ, ชื่อผู้แก้ไข |
| **Portal ลูกค้า** | แสดงใน timeline / รายละเอียดรายการ — ยกเลิก, เลื่อนไปดำเนินการวันอื่น, รวมเข้าวัน… + **ชื่อผู้แก้ไข** + วันเวลา |

อ้างอิงโครง Portal: [`PLAN_CUSTOMER_PORTAL_LINE.md`](./PLAN_CUSTOMER_PORTAL_LINE.md)

---

## ผลกระทบต่อ Backlog Gate & สถิติ

หลัง implement ต้อง **อัปเดต query นับ backlog** ให้สอดคล้อง:

```sql
-- แนวคิด: ไม่นับแถวที่ resolve แล้ว
WHERE inactive = 0
  AND completed_at IS NULL
  AND backlog_resolved_at IS NULL   -- ใหม่
  AND doc_date < :today
  ...
```

| จุดที่ต้องแก้ | ไฟล์ |
|--------------|------|
| Mobile count | `MobileOpenTransactionListQuery::countHospitalPastPendingForUser` |
| Mobile list flag | `MobileHospitalCollectionListBuilder` |
| Home stats | `MobileHomeCollectionStatsService` |
| Web overdue | `TransactionUnifiedQueryService`, `DashboardTransactionScopes` |
| Flutter gate | ใช้ stats จาก API — ไม่ต้องแก้ logic ถ้า backend ถูก |

**Gate behavior หลัง resolve:** เมื่อ `pending_backlog` ลดเป็น 0 → ปลดบล็อกรายการวันนี้อัตโนมัติ (เหมือนเดิม)

---

## UX / ช่องทางใช้งาน (เสนอ)

### Mobile (หลัก — พนักงานปฏิบัติการ)

1. หน้า hub / filter **「งานค้าง」** — แสดง **จำนวนค้าง** (`HospitalStatsFilter.pendingBacklog`)
2. รายการค้าง — **checkbox เลือกหลายรายการ** (หลาย รพ. / หลายวันได้)
3. แถบ action: **「จัดการงานค้าง」** → wizard:
   - เลือก action: **ยกเลิก** / **รวมกับวันนี้** / **เลือกวันอื่น**
   - เลือก **reason_code** (dropdown) + **reason_note** (optional)
   - ถ้า merge → preview ว่าแต่ละ รพ. จะไปรวมกับรายการ #ref ไหน (หรือสร้างใหม่)
   - ยืนยัน — ส่ง **ครั้งเดียว** หลาย `source_transaction_id`
4. หลังสำเร็จ → refresh stats + list → ส่ง LINE + Portal อัปเดต → gate ปลดเมื่อค้างจากวันก่อนหมด

### Web (รอง — EQM / back office)

- หน้า `/transactions?status=overdue` — เพิ่ม action เดียวกัน (ไม่แทน bulk admin)
- หน้า `hospitals/{id}/collection-jobs` — action จากรายการค้างของ รพ.

### API (ร่าง)

```
POST /api/mobile/transactions/resolve-backlog
POST /transactions/resolve-backlog   (web)
```

**Body (หลายรายการ):**

```json
{
  "ids": [75891772, 75891773],
  "action": "merge_to_date",
  "target_doc_date": "2026-06-14",
  "reason_code": "customer_postpone",
  "reason_note": "ลูกค้าเลื่อนนัด รวมกับรอบเช้า"
}
```

**Response:** `{ success, batch_id, processed, skipped[], resolutions[] }`

---

## สิทธิ์ & ข้อจำกัด

| หัวข้อ | เสนอ |
|--------|------|
| ใครทำได้ | พนักงานที่อยู่ใน scope รายการ (driver/collector ตาม `MobileEmployeeTransactionScope`) + web permission `transactions` |
| รายการที่ resolve ได้ | งานค้างตามนิยาม To-Be — ยังไม่ `completed_at`, ยังไม่ `backlog_resolved_at`, `inactive=0` |
| รายการที่เริ่มงานแล้ว | มี `departure_started_at` / `checked_in_at` → **ไม่ให้** resolve — ต้องทำต่อจนปิดในระบบ (ไม่มีเคสลืมปิด) |
| Multi-select | **รองรับตั้งแต่ Phase 1** — สูงสุด N รายการต่อคำขอ (เช่น 50) |
| LINE | **ส่ง** เมื่อยกเลิก / รวม / เลื่อน — คู่กับ Portal |

---

## ความสัมพันธ์กับ Bulk Status เดิม

| ฟีเจอร์ | ใช้เมื่อ | เก็บ log / แจ้งลูกค้า |
|---------|---------|----------------------|
| **Backlog Resolution (ใหม่)** | จัดการงานค้าง — เลือกหลายรายการ, ยกเลิก/รวมวัน | ✅ log + LINE + Portal |
| **Bulk Status (เดิม)** | Admin override อื่น ๆ (ไม่ใช่ workaround งานค้าง) | ❌ bulk audit ทั่วไป · ไม่แจ้ง LINE |

**งานค้างไม่ใช้ bulk `completed`** — พนักงานต้องปิดงานในระบบตอนทำจริง; ถ้าเก็บไม่ทันในวันให้ใช้ flow จัดการค้าง

---

## รายงานในอนาคต (จาก log)

ตัวอย่างรายงานที่ query จาก `tb_transaction_backlog_resolutions`:

| รายงาน | มิติ |
|--------|------|
| สรุปงานค้างที่ยกเลิก | action=cancel, ช่วงเวลา, ต่อ รพ./สาย |
| งานที่ถูกเลื่อน/รวม | action=merge_*, target_doc_date |
| ผู้ปฏิบัติการ | resolved_by |
| อายุงานค้างก่อน resolve | `resolved_at - source.doc_date` |

---

## แผน implement เป็นขั้น (Checklist)

### Phase 0 — ตกลงรายละเอียด ✅

- [x] ตอบข้อ 1–5 — ดูหัวข้อ「ตัดสินใจแล้ว (Phase 0)」
- [x] action: ยกเลิก / รวมวันนี้ / รวมวันอื่น (+ เลื่อนเมื่อไม่มีแผนล่วงหน้า)
- [x] multi-select หลายรายการค้างในครั้งเดียว
- [x] reason: dropdown + หมายเหตุเพิ่ม
- [x] LINE + Portal + ชื่อผู้แก้ไข
- [x] นิยามงานค้าง — เก็บไม่เสร็จในวัน, เกณฑ์เดียวกันทั้งระบบ
- [ ] tie-break เมื่อ รพ. + วันเดียวกัน มีหลายรายการ — ใช้แถวไหนเป็นหลัก (ถ้า EQM ต้องการระบุเพิ่ม)

### Phase 1 — Backend core

- [x] Migration `tb_transaction_backlog_resolutions` (+ `batch_id`, columns บน `tb_transaction`)
- [x] TransactionBacklogResolutionService — validate multi-ids, merge logic, note append
- [x] LINE notifier — ยกเลิก / รวม / เลื่อน (+ ชื่อผู้แก้ไข)
- [x] Portal — timeline รายการ (action + ชื่อผู้แก้ไข)
- [x] Controller + routes — batch API
- [x] AuditLogRecorder::recordWorkflow
- [x] อัปเดต backlog count — เกณฑ์ To-Be, ไม่แยก `time_out IS NULL` บน mobile
- [x] Unit tests: multi-cancel, multi-merge, LINE payload, ปฏิเสธเมื่อเริ่มงานแล้ว

### Phase 2 — Mobile UI

- [x] งานค้าง — checkbox หลายรายการ + wizard (reason dropdown + note)
- [x] batch API + refresh gate
- [ ] ทดสอบ gate ครบ flow

### Phase 3 — Web UI

- [x] overdue + collection-jobs — multi-select resolve
- [x] ประวัติ resolution บน transaction show

### Phase 4 — รายงาน

- [ ] export / dashboard KPI ตามนิยาม To-Be

---

## สรุปความเข้าใจ (TL;DR)

1. **งานค้าง** = กำหนดเก็บในวันนั้นแต่ยังไม่เสร็จ (เช่น แผน 20 ทำได้ 19) — เกณฑ์เดียวกันทั้งแอปและเว็บ
2. **Gate:** งานค้างจากวันก่อนต้องจัดการก่อนทำวันนี้ — เลือก **หลายรายการ** → ยกเลิก หรือ รวมวัน
3. **ไม่มีเคสลืมปิด** — ต้องปิดในระบบตอนทำจริง; ไม่ใช้ bulk เสร็จสิ้นแก้ค้าง
4. **เหตุผล:** dropdown + หมายเหตุ · **แจ้ง LINE + Portal** (ระบุ action และชื่อผู้แก้ไข)
5. **Merge:** ใช้รายการล่วงหน้าเป็นหลัก + หมายเหตุ「มีการรวมรายการมา」· log ใน 	b_transaction_backlog_resolutions

**ถัดไป:** Phase 4 รายงาน/KPI · ทดสอบ gate flow บน mobile/emulator
