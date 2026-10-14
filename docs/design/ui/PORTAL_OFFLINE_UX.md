# Portal UX — งาน Offline / Emergency หลัง Sync

เอกสารนี้ล็อก **ประสบการณ์ลูกค้า (โรงพยาบาล)** บน portal เมื่องานถูกบันทึกบนเครื่องพนักงานก่อน แล้ว sync ขึ้น server

**อ้างอิง:** [`PLAN_OFFLINE_EMERGENCY_TRANSACTION.md`](./PLAN_OFFLINE_EMERGENCY_TRANSACTION.md), [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) §2.2

**หลักการ:** ลูกค้า **ไม่เห็น** คำว่า offline, outbox, ฉุกเฉิน, sync — เห็นเฉพาะสถานะงานที่เข้าใจได้

---

## 1. สถานะที่ลูกค้าเห็น

### 1.1 ตาราง mapping

| สถานะภายใน (server) | เงื่อนไข | ข้อความลูกค้า | แสดงในรายการ? |
|---------------------|----------|---------------|---------------|
| `not_visible` | ยังไม่มี `tb_transaction` (อยู่แค่บนเครื่องพนักงาน) | — | ไม่ |
| `syncing` | มี transaction แต่ `sync_status=pending` หรือยังไม่ครบ dtl/รูป | "ทีมเก็บขนกำลังบันทึกข้อมูล" | ได้ (optional: ซ่อนจนกว่ามีน้ำหนัก) |
| `awaiting_evidence` | sync หัวรายการแล้ว แต่ยังไม่ครบน้ำหนักหรือรูป | "กำลังบันทึกน้ำหนักและรูปหลักฐาน" | ได้ |
| `ready_to_confirm` | ครบน้ำหนัก + รูป + PIN active, ยังไม่ยืนยัน | "กรุณายืนยันการเก็บขน" | ได้ |
| `confirmed` | `customer_confirmed` / `confirmed_at` | "ยืนยันแล้ว" | ได้ |
| `sync_failed` | `sync_status=failed` | ไม่แสดงต่อลูกค้า | ไม่ |

### 1.2 State diagram (มุมมองลูกค้า)

```mermaid
stateDiagram-v2
  [*] --> Hidden: ยังไม่ sync
  Hidden --> Recording: ปรากฏบน server
  Recording --> ReadyToConfirm: ครบน้ำหนักและรูป
  ReadyToConfirm --> Confirmed: PIN ถูกต้อง
  Confirmed --> [*]
```

---

## 2. หน้ารายการ (`portal/transactions/index`)

**ไฟล์:** [`resources/views/portal/transactions/index.blade.php`](../resources/views/portal/transactions/index.blade.php)

### Badge บนการ์ดรายการ

| Badge | สี (แนะนำ) | เมื่อ |
|-------|------------|------|
| นัดเก็บขน / รอเก็บขน | ม่วง/ส้ม | ยังไม่เริ่มเก็บขน (ไม่ทับด้วยสถานะ sync) |
| กำลังบันทึกข้อมูล | เหลือง | `syncing` หลังเริ่มปฏิบัติการ |
| กำลังเก็บขน | เขียว | `awaiting_evidence` หลังเริ่มปฏิบัติการ |
| รอยืนยัน | น้ำเงิน/primary | `ready_to_confirm` |
| ยืนยันแล้ว | เขียว | `confirmed` |

### กฎ

- ไม่แสดงรายการที่ `not_visible`
- เรียงรอยืนยันก่อน (เหมือนเดิม) — เพิ่ม filter `tab=awaiting_confirm` ได้ตามเดิม
- ไม่ใช้คำว่า "ฉุกเฉิน" หรือ "offline"

---

## 3. หน้ารายละเอียด (`portal/transactions/show`)

**ไฟล์:** [`resources/views/portal/transactions/show.blade.php`](../resources/views/portal/transactions/show.blade.php)  
**Presenter:** [`PortalCollectionConfirmPresenter`](../app/Services/Portal/PortalCollectionConfirmPresenter.php)

### 3.1 แถบสถานะด้านบน

แสดงใต้หัวเลขที่อ้างอิง (`display_ref_no`):

```
[ไอคอน] ทีมเก็บขนกำลังบันทึกข้อมูล
```

หรือ

```
[ไอคอน] กรุณายืนยันการเก็บขน — กรอก PIN ด้านล่าง
```

### 3.2 Checklist หลักฐาน (เมื่อยังไม่ `ready_to_confirm`)

| รายการ | แหล่งข้อมูล |
|--------|-------------|
| น้ำหนักบันทึกแล้ว | `total_kg > 0` หรือมี weights |
| รูปหลักฐานครบ | `photos_complete` จาก confirmation status |
| พร้อมยืนยัน PIN | `pin_active` |

แสดงเป็นรายการ ✓ / ○ ไม่ใช่ข้อความเทคนิค

### 3.3 ตารางน้ำหนัก

| โหมด | คอลัมน์ |
|------|---------|
| ถังปกติ | ถัง \| น้ำหนักรวม (กก.) |
| ถุง (`tankcar=N`) | รายการ \| จำนวนถุง \| น้ำหนักรวม (กก.) |

- **ห้าม** แสดงตาราง QR ถังเปล่า ขณะ `awaiting_evidence`
- ถ้ายังไม่มีน้ำหนัก: ข้อความ "ข้อมูลน้ำหนักจะแสดงเมื่อทีมเก็บขนบันทึกเสร็จ"

### 3.4 ฟอร์ม PIN

| สถานะ | พฤติกรรม |
|--------|----------|
| `ready_to_confirm` | แสดงฟอร์ม PIN ตามเดิม |
| อื่น ๆ | **ซ่อน** ฟอร์ม PIN; แสดงข้อความว่าต้องรอขั้นตอนก่อนหน้า |

อ้างอิง logic ปัจจุบัน: `canConfirm` ใน show blade — ขยายให้รวม `portal_sync_state === 'ready_to_confirm'`

### 3.5 ฟิลด์ presenter ที่เสนอเพิ่ม

```php
// PortalCollectionConfirmPresenter::forTransaction()
'portal_sync_state' => 'not_visible|syncing|awaiting_evidence|ready_to_confirm|confirmed|sync_failed',
'evidence_checklist' => [
    'weights_complete' => bool,
    'photos_complete' => bool,
    'pin_active' => bool,
],
```

---

## 4. ใบเสร็จ (`portal/transactions/receipt`)

**ไฟล์:** route `portal.transactions.receipt`

| สถานะ | พฤติกรรม |
|--------|----------|
| `confirmed` | แสดงใบเสร็จตามเดิม |
| อื่น ๆ | ข้อความ: "ใบเสร็จจะพร้อมหลังยืนยันการเก็บขน" + ลิงก์กลับรายละเอียด |

---

## 5. สิ่งที่ลูกค้าไม่ควรเห็น

- คำว่า offline, outbox, sync, ฉุกเฉิน, client_txn_id
- รายการ QR ถังเปล่า / error 500 จาก ingest
- ปุ่ม PIN ที่กดแล้วได้ error เพราะ transaction ยังไม่พร้อม
- งาน `sync_failed` (ให้ TES แก้ฝั่ง admin)

---

## 6. งานถุงติดเชื้อ (`tankcar=N`)

สอดคล้อง [`show-waste-collection`](../resources/views/transactions/partials/show-waste-collection.blade.php) และ presenter ถุง:

- Portal แสดง **จำนวนถุง + น้ำหนักรวม** แทนตาราง QR ถัง
- ข้อความโหมด: "เก็บถุงติดเชื้อ" (ไม่ใช่ "ห้ามขนย้ายถัง")

---

## 7. การแจ้งเตือน (optional เฟสถัดไป)

| เหตุการณ์ | ช่องทาง |
|-----------|---------|
| งานเข้าสู่ `ready_to_confirm` | LINE / อีเมล (ถ้ามี notification settings) |
| ยืนยันแล้ว | ลิงก์ใบเสร็จ |

ไม่บังคับในเฟส implement แรก — ลูกค้า refresh หน้ารายการได้

---

## 8. ไฟล์ที่จะกระทบเมื่อ implement

| ไฟล์ | การเปลี่ยน |
|------|------------|
| `app/Services/Portal/PortalCollectionConfirmPresenter.php` | เพิ่ม `portal_sync_state`, checklist |
| `resources/views/portal/transactions/show.blade.php` | แถบสถานะ, ซ่อน PIN, checklist |
| `resources/views/portal/transactions/index.blade.php` | badge รอข้อมูล / รอยืนยัน |
| `app/Http/Controllers/Portal/PortalTransactionController.php` | ส่ง state ไป view |
| `resources/views/portal/transactions/receipt.blade.php` | gate ตาม confirmed |

---

## 9. Copy ภาษาไทย (ล็อก)

| Key | ข้อความ |
|-----|---------|
| `portal.sync.recording` | ทีมเก็บขนกำลังบันทึกข้อมูล |
| `portal.sync.awaiting_evidence` | กำลังบันทึกน้ำหนักและรูปหลักฐาน |
| `portal.sync.ready` | กรุณายืนยันการเก็บขน |
| `portal.sync.confirmed` | ยืนยันการเก็บขนแล้ว |
| `portal.receipt.not_ready` | ใบเสร็จจะพร้อมหลังยืนยันการเก็บขน |
| `portal.weights.pending` | ข้อมูลน้ำหนักจะแสดงเมื่อทีมเก็บขนบันทึกเสร็จ |

---

## ประวัติ

| วันที่ | สรุป |
|--------|------|
| ก.ค. 2026 | ฉบับแรก — สถานะลูกค้า, checklist, กฎ PIN/receipt |
