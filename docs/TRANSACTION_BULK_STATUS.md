# Bulk เปลี่ยนสถานะรายการขนส่งมูลฝอย

เอกสารนี้อธิบายฟีเจอร์ **เลือกหลายรายการแล้วเปลี่ยนสถานะพร้อมกัน** บนหน้า「รายการขนส่งมูลฝอย」 (`/transactions`) — ใช้เคลียร์งานค้าง (เช่น กรอง「เกินกำหนด」) ได้ทีเดียว

อ้างอิงสถานะปกติ: [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md), helper `App\Support\TransactionListStatus`

---

## จุดประสงค์

- แอดมินเลือกหลายแถวในตาราง → เลือกสถานะปลายทาง → อัปเดตพร้อมกัน
- **ไม่ส่ง LINE** ระหว่าง bulk (ต่างจาก flow ภาคสนามทีละรายการ)
- เติม timestamp ขั้นตอนก่อนหน้าที่ขาดโดยอัตโนมัติ (admin override) เพื่อให้ข้ามไปสถานะที่ต้องการได้

---

## สถานะที่เลือกได้

| ค่า `status` | ป้ายใน UI | ผลลัพธ์ | ใช้เมื่อ |
|--------------|-----------|---------|----------|
| `in_progress` | กำลังดำเนินการ | ตั้ง `departure_started_at` (ถ้ายังไม่มี) + `checked_in_at` | บันทึกว่าถึง รพ. แล้ว แต่ยังไม่เช็คเอาท์ |
| `en_route_factory` | กำลังส่งไปยังศูนย์กำจัด | ขั้นก่อนหน้า + `hospital_checked_out_at`, `time_out`, `survey_token` | ออกจาก รพ. แล้ว กำลังส่งไปศูนย์ |
| `completed` | เสร็จสิ้น (รับมอบที่ศูนย์กำจัด) | ขั้นก่อนหน้า + `completed_at` | **เคลียร์งานค้าง** — ปิดงานที่ศูนย์กำจัด |
| `cancelled` | ยกเลิก | `inactive = 1` | งานไม่เกิดขึ้นจริง / ยกเลิกแผน |

### ทำไมไม่มี「กำลังเดินทาง」ใน bulk?

- ขั้น「กำลังเดินทาง」ปกติส่ง LINE + เปิด track token (`start-departure`)
- Bulk ออกแบบให้เคลียร์ backlog โดยไม่ spam ลูกค้า — ถ้าต้องการขั้นกลาง ให้เลือก「กำลังดำเนินการ」หรือข้ามไป「เสร็จสิ้น」แทน

---

## รายการที่เลือก bulk ได้

เลือกได้เฉพาะรายการที่:

- ยังไม่ archive
- `inactive = 0` (ไม่ถูกยกเลิก)
- ยังไม่มี `completed_at`

รายการที่เสร็จ / ยกเลิก / archive จะแสดง checkbox ปิดใช้งานพร้อม tooltip เหตุผล

---

## การตั้งเวลา (timestamp)

| กรณี | เวลาที่บันทึก |
|------|----------------|
| `doc_date` เป็นวันในอดีต (งานค้าง) | ใช้ `time_out` หรือ `time_in` ตามแผนในวัน `doc_date` — ถ้าไม่มีใช้ 17:00 |
| `doc_date` เป็นวันนี้หรืออนาคต | ใช้เวลาปัจจุบัน (`now()`) |

ฟิลด์ที่อาจถูกเติมตามลำดับ:

1. `departure_started_at`, `next_hospital_id`
2. `checked_in_at`
3. `hospital_checked_out_at`, `time_out`, `track_expires_at`, `survey_token`
4. `completed_at`

---

## UI / API

### หน้าเว็บ

- ตารางมีคอลัมน์ checkbox + 「เลือกทั้งหมดในหน้านี้」
- แถบ bulk ปรากฏเมื่อเลือก ≥ 1 รายการ: dropdown สถานะ + ปุ่ม「อัปเดตสถานะ」
- ยืนยันผ่าน SweetAlert2 ก่อนส่ง

ไฟล์ที่เกี่ยวข้อง:

- `resources/views/transactions/partials/index-table.blade.php` — checkbox (`showBulkSelect`)
- `resources/views/transactions/partials/bulk-status-bar.blade.php`
- `resources/views/transactions/partials/bulk-status-scripts.blade.php`

### Endpoint

```
POST /transactions/bulk-status
Permission: web.permission:transactions
```

**Body (JSON):**

```json
{
  "status": "completed",
  "ids": [75891772, 75891773]
}
```

**Response (JSON):**

```json
{
  "success": true,
  "message": "เปลี่ยนสถานะเป็น「เสร็จสิ้น (รับมอบที่ศูนย์กำจัด)」สำเร็จ 2 รายการ",
  "redirect": "/transactions?status=overdue&...",
  "processed": 2,
  "skipped": []
}
```

### Backend

| ชิ้นส่วน | ไฟล์ |
|---------|------|
| ตัวเลือกสถานะ | `App\Support\TransactionBulkStatus` |
| Logic อัปเดต | `App\Services\TransactionBulkStatusService` |
| Controller | `TransactionController::bulkStatusAction` |
| Route | `transactions.bulk-status` |
| Audit log | `AuditLogRecorder::recordBulk` — action `bulk_status_{status}` |

---

## ข้อจำกัดและข้อควรระวัง

1. **ไม่ส่ง LINE / notification ภาคสนาม** — ใช้เฉพาะเคลียร์ข้อมูลในระบบ ไม่แทน flow มือถือ
2. **สูงสุด 500 รายการ** ต่อคำขอ
3. **เฉพาะหน้าปัจจุบัน** — checkbox เลือกได้แค่รายการในหน้า pagination นั้น (ไม่ข้ามหน้า)
4. รายการที่อยู่ในสถานะเป้าหมายแล้วจะถูก **ข้าม** พร้อมเหตุผลใน `skipped`
5. การยกเลิก (`cancelled`) ไม่ลบข้อมูล — ตั้ง `inactive` เท่านั้น

---

## ตัวอย่างการใช้งาน: เคลียร์งานเกินกำหนด

1. เปิด `/transactions`
2. ตั้งช่วงวันที่ให้ครอบคลุมงานค้าง
3. กรองสถานะ「เกินกำหนด」
4. เลือกทั้งหมดในหน้า (หรือเลือกเฉพาะที่ต้องการ)
5. เลือกสถานะ「เสร็จสิ้น (รับมอบที่ศูนย์กำจัด)」→ อัปเดต
6. ทำซ้ำหน้าถัดไปจนครบ

---

## ทดสอบ

```bash
php artisan test --filter=TransactionBulkStatus
```

Unit tests: `tests/Unit/TransactionBulkStatusTest.php`
