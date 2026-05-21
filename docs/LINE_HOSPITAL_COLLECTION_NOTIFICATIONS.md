# แจ้งเติน LINE สถานะการเก็บขนที่โรงพยาบาล (ลูกค้า)

เอกสารสรุปการวิเคราะห์ข้อมูลที่ต้องเก็บ ช่องทาง LINE Official และลำดับพัฒนา — **ยังไม่ implement** (อัปเดตตามการวิเคราะห์ในโปรเจกต์)

**เอกสารที่เกี่ยวข้อง**

- **[`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md)** — **ลำดับก่อน–หลัง + To-Do ติ๊กลงมือได้เลย**
- [`Requirement14052026.md`](./Requirement14052026.md) — ความต้องการรวม (LINE, ประเมิน, แอปภาคสนาม)
- [`PLAN_LINE_REALTIME_DRIVER_TRACKING.md`](./PLAN_LINE_REALTIME_DRIVER_TRACKING.md) — แผน LINE 2 ขั้น (กำลังไป / ใกล้ถึง) + **ติดตามลูกค้าบนเว็บ** (แผนที่โฮสต์ server, ไม่มีแผนที่บนมือถือ)
- [`NOTIFICATION_SYSTEM.md`](./NOTIFICATION_SYSTEM.md) — การแจ้งเตือนในเว็บ (พนักงาน) ไม่ใช่ LINE ลูกค้า

---

## 1. เป้าหมาย (3 สถานะ)

| ลำดับ | สถานะที่ลูกค้าเห็น | เหตุการณ์ในระบบ (ร่าง) |
|------|-------------------|------------------------|
| **1** | กำลังจะไป | พนักงานกดในแอปว่า **เริ่มเดินทางไป** โรงพยาบาลถัดไป (หลังจบจุดก่อนหน้า) |
| **2** | ใกล้จะถึง | พิกัดพนักงานเข้ารัศมีระยะที่ตั้งไว้ (เช่น 3–4 กม.) จากโรงพยาบาลปลายทาง — **ส่งครั้งเดียวต่อขา** |
| **3** | เก็บขนสำเร็จ + ประเมิน | เก็บเสร็จที่โรงพยาบาล — ส่ง LINE พร้อมลิงก์เอกสาร/สลิป และ **แบบประเมินความพึงพอใจ** |

> **ประเด็นที่ต้องตกลงกับทีมงาน:** ขั้นที่ 3 ยิงตอน **ลายเซ็นโรงพยาบาล** (`sign_type = hos`) หรือตอน **จบทั้งเที่ยว** (`time_out` / ลายเซ็นโรงงาน `fac`) — ดู [§7 ประเด็นเปิด](#7-ประเด็นที่ต้องตกลงกับทีมงานก่อนลงมือ)

---

## 2. สถานะปัจจุบันในโค้ดเบส

| ส่วน | มีแล้ว | ยังไม่มี |
|------|--------|---------|
| **Master โรงพยาบาล** (`tb_hospital`) | ชื่อ, โทร, อีเมล, lat/lng, สายงาน, `collection_schedule_note` | `line_user_id`, ผู้รับแจ้งหลายคน, เปิด/ปิดแจ้ง LINE, ระยะกม. “ใกล้ถึง” |
| **รายการขนส่ง** (`tb_transaction`) | โรงพยาบาล, รถ, พนักงาน, `time_in` / `time_out`, ลายเซ็น | สถานะเฉพาะ “กำลังไป / ใกล้ถึง”; flag/timestamp ว่าส่ง LINE แต่ละขั้นแล้ว |
| **แจ้งเตือน** | ตาราง `notifications` — แจ้ง **ผู้ใช้ในเว็บ** | **LINE Messaging API** (Push จาก Official Account) |
| **ประเมิน** | `tb_feedback_tickets` — คำขอ/feedback **พนักงานและแอดมิน** | แบบประเมินสำหรับ **ลูกค้าผ่าน LINE/LIFF** |

**สถานะรายการขนส่งในมือถือ (ปัจจุบัน)** — จาก `MobileTransactionController`:

- `pending` — ยังไม่มี `time_in`
- `in_progress` — มี `time_in` แต่ยังไม่มี `time_out`
- `completed` — มี `time_out`

ไม่มี state แยก “กำลังเดินทางไปปลายทาง” / “ใกล้ถึง” โดยตรง — ต้องเพิ่มใน Phase 1–2

---

## 3. ข้อมูลโรงพยาบาล — ใช้ได้แล้ว vs ควรเพิ่ม

### 3.1 ใช้ได้จาก `tb_hospital` อยู่แล้ว

| ฟิลด์ | ใช้กับ LINE / การเก็บขน |
|-------|-------------------------|
| `hospital_name`, `hospital_code` | ข้อความใน LINE |
| `latitude`, `longitude` | คำนวณระยะ “ใกล้ถึง” (ควรบังคับ/เตือนถ้าเปิดแจ้ง LINE แต่ไม่มีพิกัด) |
| `tel`, `email011`–`email05` | ช่องทางสำรอง — **ไม่ใช่** LINE Push |
| `parent_zone_id` | จัดกลุ่มลูกค้า / สายงาน |
| `collection_schedule_note` | บริบทในแอปหรือข้อความ (ไม่จำเป็นต่อ API LINE) |
| `time_in`, `time_out` (ที่ master) | เวลาเปิด–ปิดของโรงพยาบาล (ไม่สับสนกับ `time_in`/`time_out` ของ `tb_transaction`) |

### 3.2 ควรเพิ่ม — ระดับ Master (โรงพยาบาล)

| ฟิลด์ / ตาราง | ความหมาย | จำเป็น |
|---------------|----------|--------|
| `line_notify_enabled` (0/1) | เปิด/ปิดแจ้ง LINE รายนี้ | แนะนำ |
| `line_near_distance_km` (nullable) | ระยะแจ้ง “ใกล้ถึง” เฉพาะราย (null = ใช้ค่า global เช่น `LINE_NEAR_DISTANCE_KM`) | แนะนำ |
| `line_user_id` **หรือ** ตารางผู้รับ | **จำเป็น** — LINE Push ต้องมี `userId` (รูปแบบ `U…`) ของผู้รับ | **จำเป็น** |

**แนะนำตารางผู้รับ (1 โรงพยาบาล หลายคน)**

```text
tb_hospital_line_recipient
  - id
  - hospital_id
  - line_user_id          -- จาก LINE Webhook / LIFF
  - display_name          -- เช่น เจ้าหน้าที่ติดต่อ
  - role                  -- primary | backup (optional)
  - is_active
  - linked_at, linked_by
  - opt_in_at             -- PDPA / ยินยอมรับข้อความ
  - created_at, updated_at
```

### 3.3 ควรเพิ่ม — ระดับรายการขนส่ง / ขาเดินทาง

เก็บ **ต่อ transaction (หรือต่อ “ขา” ถ้าแยก entity)** — ไม่ใช่แค่ที่ master

| ฟิลด์ | ความหมาย |
|-------|----------|
| `line_departure_sent_at` | ส่ง “กำลังจะไป” แล้ว |
| `line_near_arrival_sent_at` | ส่ง “ใกล้จะถึง” แล้ว |
| `line_completed_sent_at` | ส่ง “สำเร็จ + ประเมิน” แล้ว |
| `departure_started_at` (optional) | เวลาเริ่มเดินทาง |
| `next_hospital_id` (optional) | ปลายทางขณะ “กำลังไป” (ถ้า flow หลายจุดต่อเที่ยว) |

### 3.4 บันทึกการส่ง (audit / debug)

```text
tb_line_message_log
  - id
  - hospital_id
  - transaction_id (nullable)
  - message_type       -- departure | near_arrival | completed_survey
  - line_user_id
  - status             -- sent | failed
  - line_request_id    -- จาก response LINE (ถ้ามี)
  - error_message
  - payload_snapshot   -- JSON ข้อความที่ส่ง (optional)
  - sent_at
```

### 3.5 ขั้นที่ 3 — ประเมินความพึงพอใจ

| รายการ | ความหมาย |
|--------|----------|
| ลิงก์ **LIFF** หรือเว็บสั้น | แบบประเมิน + อ้าง `transaction_id` + token ครั้งเดียว |
| (optional) `tb_collection_satisfaction` | คะแนน, ความคิดเห็น, วันที่ — **แยก**จาก `tb_feedback_tickets` (feedback พนักงาน) |

---

## 4. แจ้งลูกค้าทาง LINE Official ทำอย่างไร

### 4.1 ภาพรวม

```text
[แอปพนักงาน]  →  API Laravel  →  ตรวจเงื่อนไข + ดึง line_user_id ของโรงพยาบาล
                              ↓
                    LINE Messaging API (Push Message)
                    Authorization: Bearer LINE_CHANNEL_ACCESS_TOKEN
                              ↓
                    ลูกค้า (แอป LINE)  — ต้อง Add Friend Official Account แล้ว
```

### 4.2 สิ่งที่ต้องมีก่อนส่งได้จริง

1. **LINE Official Account** + **Messaging API channel** ที่ [LINE Developers](https://developers.line.biz)
2. ค่าใน `.env` (ไม่ commit): `LINE_CHANNEL_SECRET`, `LINE_CHANNEL_ACCESS_TOKEN`
3. **Webhook HTTPS** — รับ event เมื่อลูกค้า add friend / ส่งข้อความ → ได้ `userId` → ผูกกับ `hospital_id`
4. **วิธีผูกบัญชี** (เลือกอย่างใดอย่างหนึ่งหรือผสม):
   - **A:** ลูกค้าส่งข้อความหา OA ครั้งแรก → Webhook รับ `userId` → แอดมินหรือระบบผูกกับรหัสโรงพยาบาล
   - **B:** Rich Menu / **LIFF** “ผูกบัญชี” + รหัสโรงพยาบาล / QR
   - **C:** แอดมินผูก `line_user_id` มือในหน้าโรงพยาบาล (ทดสอบ / กรณีพิเศษ)
5. **Push message** — ข้อความธรรมดาหรือ **Flex Message** (ปุ่ม “ประเมินบริการ”, “ดูสลิป”)
6. **ไม่มี `line_user_id`** — log ใน `tb_line_message_log`, ไม่ crash; แจ้งพนักงานในแอปว่า “ลูกค้ายังไม่ผูก LINE”

### 4.3 ตัวอย่างโครงข้อความ (ร่าง — ตกลงข้อความจริงภายหลัง)

| ประเภท | เนื้อหาโดยสาร |
|--------|----------------|
| กำลังจะไป | ทีม TES กำลังเดินทางไป [ชื่อโรงพยาบาล] รหัสงาน [ref_no] |
| ใกล้จะถึง | ใกล้ถึง [ชื่อโรงพยาบาล] แล้ว (ประมาณ X กม.) |
| สำเร็จ + ประเมิน | เก็บขนสำเร็จ รหัสงาน [ref_no] — กรุณาประเมินบริการ [ลิงก์ LIFF] / ดูสลิป [ลิงก์] |

---

## 5. สิ่งที่ควรเพิ่มในฟอร์มโรงพยาบาล (เว็บ)

นอกจากฟิลด์ทั่วไปที่มีอยู่แล้ว แนะนำเพิ่มใน master:

1. **เปิดแจ้ง LINE** (checkbox) — `line_notify_enabled`
2. **รายการผู้รับ LINE** — ชื่อ, `line_user_id`, สถานะผูกแล้ว, primary/backup
3. **ปุ่ม / QR “ให้ลูกค้าผูก LINE”** — ลิงก์ไป OA หรือ LIFF
4. **ระยะแจ้งใกล้ถึง (กม.)** — optional ต่อราย
5. **แสดงสถานะพิกัด** — เตือนถ้าเปิด LINE แต่ไม่มี lat/lng

ลิงก์จากหน้ารายการ: [`hospitals.index`](../routes/web.php) → เมนู **ประเภทโรงพยาบาล** / แก้ไขโรงพยาบาล

---

## 6. ลำดับพัฒนาที่แนะนำ

สอดคล้อง [`PLAN_LINE_REALTIME_DRIVER_TRACKING.md`](./PLAN_LINE_REALTIME_DRIVER_TRACKING.md) และขยายขั้นที่ 3

| Phase | งานหลัก | ผลลัพธ์ |
|-------|---------|----------|
| **0** | LINE OA + Webhook + migrate ผู้รับ LINE + ทดสอบ push | ส่งข้อความทดสอบได้ |
| **1** | ข้อมูลขาเดินทาง + API “เริ่มเดินทาง” | LINE **กำลังจะไป** |
| **2** | API รับพิกัด + Haversine + เกณฑ์กม. | LINE **ใกล้จะถึง** (ไม่สแปม) |
| **3** | จบเก็บที่ รพ. + LIFF ประเมิน + ลิงก์สลิป | LINE **สำเร็จ + ประเมิน** |
| **4** | หน้าเว็บจัดการผู้รับ LINE + log + เอกสาร PDPA | ใช้งาน production ได้ |

**ค่า config ตัวอย่าง (.env)**

```env
LINE_CHANNEL_SECRET=
LINE_CHANNEL_ACCESS_TOKEN=
LINE_NEAR_DISTANCE_KM=3
```

---

## 7. ประเด็นที่ต้องตกลงกับทีมงานก่อนลงมือ

| # | ประเด็น | ทางเลือก |
|---|---------|----------|
| 1 | ผู้รับ LINE ต่อ 1 โรงพยาบาล | คนเดียว / หลายคน / แผนก |
| 2 | ยิง “สำเร็จ” ตอนไหน | ลายเซ็น รพ. (`hos`) / จบทั้งเที่ยว (`fac` + `time_out`) |
| 3 | รูปแบบประเมิน | คะแนน 1–5, NPS, แยก complaint เป็น ticket |
| 4 | PDPA | opt-in รับ LINE, เก็บพิกัดพนักงานระหว่างทาง |
| 5 | ไม่มีพิกัดโรงพยาบาล | ข้าม “ใกล้ถึง” / บังคับกรอก master |
| 6 | ข้อความ LINE | ภาษาไทยมาตรฐาน + แนบ ref_no / วันที่ |

---

## 8. สรุปสั้น (TL;DR)

- **ขาดหลักที่ master:** `line_user_id` (หรือตารางผู้รับ), สวิตช์เปิดแจ้ง, พิกัดครบสำหรับระยะ “ใกล้ถึง”
- **ขาดที่ระดับงาน:** timestamp / flag การส่ง LINE แต่ละขั้น + `tb_line_message_log`
- **ช่องทาง:** LINE Official **Push** (Messaging API) — อีเมล/โทรที่มีอยู่ใช้แทนไม่ได้
- **ขั้นที่ 3:** ต้องออกแบบ **LIFF / ลิงก์ประเมิน** แยกจากระบบ feedback ในเว็บ
- **เริ่ม implement แนะนำ:** Phase 0 + ฟิลด์/ตารางผู้รับ LINE ในหน้าโรงพยาบาล → แล้วต่อ API สามขั้น

---

## 9. ประวัติเอกสาร

| วันที่ | รายการ |
|--------|--------|
| 2026-05 | สร้างเอกสารจากการวิเคราะห์ codebase + requirement — รวม 3 สถานะ (กำลังไป / ใกล้ถึง / สำเร็จ+ประเมิน) |

---

*เมื่อเริ่ม implement ให้อัปเดต checkbox ใน [`PLAN_LINE_REALTIME_DRIVER_TRACKING.md`](./PLAN_LINE_REALTIME_DRIVER_TRACKING.md) และบันทึกการตัดสินใจข้อ [§7](#7-ประเด็นที่ต้องตกลงกับทีมงานก่อนลงมือ) ในเอกสารนี้*
