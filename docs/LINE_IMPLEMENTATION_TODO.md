# LINE แจ้งลูกค้า — ลำดับก่อน–หลัง & To-Do (พร้อมลงมือ)

เอกสารนี้เป็น **แผนปฏิบัติการ** สำหรับทีม dev — ทำตามลำดับ ติ๊ก `[x]` เมื่อเสร็จ  
อ้างอิง: [`LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md`](./LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md) · [`PLAN_LINE_REALTIME_DRIVER_TRACKING.md`](./PLAN_LINE_REALTIME_DRIVER_TRACKING.md)

---

## สรุปภาพรวม: ต้องทำอะไรก่อน–หลัง

**สถาปัตยกรรมที่ตกลง (พ.ค. 2026):** แผนที่โฮสต์ **server** → ลูกค้าเปิด **ลิงก์จาก LINE** ดูตำแหน่งบนเว็บ · มือถือ **ส่งพิกัดทุก 1–2 นาที** · **ไม่มีแผนที่ในแอป** — ดู [`PLAN_LINE_REALTIME_DRIVER_TRACKING.md`](./PLAN_LINE_REALTIME_DRIVER_TRACKING.md)

```text
[Gate A] ตัดสินใจธุรกิจ ──blocking──┐
                                    ▼
[Phase 0] LINE OA + Webhook + DB ผู้รับ
                                    │
        ┌───────────────────────────┼───────────────────────────┐
        ▼                           ▼                           ▼
[Phase 1] เริ่มเดินทาง + LINE 1 + track token   [Phase 4a] ฟอร์ม รพ.
        ▼
[Phase 2] พิกัด + ระยะ + LINE 2
        ▼
[Phase 3] แอป Flutter (ส่งพิกัด 1–2 นาที, ไม่มีแผนที่)
        │
        ├──────────────────────┬──────────────────────┐
        ▼                      ▼                      ▼
[Phase 7a] tiles บน server   [Phase 7b] หน้า /track/{token}   [Phase 5] สำเร็จ+ประเมิน
        │                      │
        └──────────┬───────────┘
                   ▼
[Phase 4b] UAT + PDPA
                   ▼
[Phase 6] Go-live
```

| ลำดับ | Phase | ทำเมื่อไหร่ | ผลที่ได้ |
|------|-------|-------------|----------|
| **Gate A** | ตัดสินใจธุรกิจ | **ก่อนเขียนโค้ด** | ไม่ต้องย้อนแก้ trigger / schema |
| **0** | LINE + ฐานข้อมูลผู้รับ | เริ่มที่นี่ | Push ทดสอบได้, มี `line_user_id` |
| **1** | ขาเดินทาง + API เริ่มเดินทาง | หลัง 0 | LINE **กำลังจะไป** + **ลิงก์ติดตาม** |
| **2** | พิกัด + ระยะ | หลัง 1 | LINE **ใกล้จะถึง** + อัปเดตตำแหน่งบนเว็บ |
| **3** | แอปมือถือ | หลัง 1–2 API | ส่งพิกัด **1–2 นาที** — **ไม่มีแผนที่ในแอป** |
| **7a** | แผนที่ tiles บน server | หลังมี API พิกัด (คู่ขนาน 7b ได้) | ลูกค้าโหลดแผนที่จากโดเมนเรา |
| **7b** | หน้าเว็บ `/track/{token}` | หลัง Phase 1 (token) + 7a (tiles) | ลูกค้าเห็นจุดคนขับ + แผนที่ |
| **4a** | ฟอร์มโรงพยาบาล | หลัง migrate Phase 0 | แอดมินผูก/เปิดแจ้ง LINE |
| **4b** | ทดสอบ + PDPA | หลัง 1–3 + 7 | UAT รวมลิงก์ติดตาม |
| **5** | สำเร็จ + ประเมิน | หลัง 0 + ลายเซ็น รพ. | LINE ขั้นที่ 3 |
| **6** | Go-live | หลัง 4b (+ 5 ถ้ารวม release) | เปิด production |

> **Release แนะนำ:** รอบ 1 = Phase 0–3 + 7 + 4b (LINE 2 ขั้น + ติดตามเว็บ) · รอบ 2 = Phase 5 (สำเร็จ+ประเมิน)

---

## Gate A — ตัดสินใจก่อนลงมือ (blocking)

ติ๊กเมื่อตกลงแล้ว — **ถ้ายังว่าง ให้ใช้ค่า default ในวงเล็บ** แล้วบันทึกวันที่ในตารางด้านล่าง

| # | ประเด็น | ทางเลือก | ค่า default (ถ้ายังไม่ตกลง) | ตัดสินแล้ว |
|---|---------|----------|------------------------------|------------|
| A1 | ผู้รับ LINE ต่อ 1 รพ. | คนเดียว / หลายคน | **หลายคน** → ตาราง `tb_hospital_line_recipient` | [ ] |
| A2 | ยิง “สำเร็จ” ตอนไหน | ลายเซ็น รพ. `hos` / จบเที่ยว `fac` | **ลายเซ็น รพ. (`hos`)** | [ ] |
| A3 | แบบประเมิน | 1–5 / NPS / ข้อความ | **1–5 + ข้อความ optional** | [ ] |
| A4 | ไม่มีพิกัด รพ. | ข้าม “ใกล้ถึง” / บังคับกรอก | **ข้าม near + เตือนในแอป** | [ ] |
| A5 | ระยะ “ใกล้ถึง” | global / ต่อราย | **global `LINE_NEAR_DISTANCE_KM=3`** + override ต่อรายได้ | [ ] |
| A6 | วิธีผูก LINE | Webhook / LIFF / มือ | **Webhook + แอดมินมือ (ทดสอบ)** แล้วค่อย LIFF | [ ] |
| A7 | ลิงก์ติดตามใน LINE | ครั้งที่ 1 / ทั้ง 2 / ไม่ใส่ | **ครั้งที่ 1 + 2** (ลิงก์เดิม) → หน้า `/track/{token}` | [ ] |
| A8 | ช่วงส่งพิกัดจากแอป | 30 วินาที / 1–2 นาที | **ทุก 1–2 นาที** ขณะกำลังไปปลายทาง | [ ] |
| A9 | แผนที่ | บนมือถือ / เว็บลูกค้า / ไม่มี | **เว็บลูกค้าเท่านั้น** — tiles โฮสต์ server | [ ] |

**บันทึกการตัดสินใจ (เติมเมื่อ Gate A ผ่าน):**

| รายการ | วันที่ | ผู้ตัดสิน | หมายเหตุ |
|--------|--------|-----------|----------|
| A1–A9 | | | |

---

## Phase 0 — LINE Official + Webhook + DB (ทำก่อนทุกอย่าง)

**เป้าหมาย:** ส่ง Push จาก Laravel ไป `userId` ทดสอบได้ 1 ราย

### 0.1 บัญชี & ค่า config (ไม่ต้องแก้โค้ดก่อน)

- [ ] ยืนยัน LINE OA production + สร้าง Messaging API channel ที่ [developers.line.biz](https://developers.line.biz)
- [x] เพิ่มใน `.env` / `.env.example` (ไม่ใส่ token จริงใน Git):
  ```env
  LINE_CHANNEL_SECRET=
  LINE_CHANNEL_ACCESS_TOKEN=
  LINE_NEAR_DISTANCE_KM=3
  ```
- [x] สร้าง `config/line.php` อ่านค่าจาก env
- [ ] Webhook URL HTTPS (staging: ngrok / Cloudflare Tunnel) → เปิดใน LINE Console

### 0.2 Database

- [x] Migration `tb_hospital`: `line_notify_enabled`, `line_near_distance_km` (nullable)
- [x] Migration `tb_hospital_line_recipient` (ตามสเปกในเอกสารวิเคราะห์)
- [x] Migration `tb_line_message_log` + `tb_line_pending_link`
- [x] Model `HospitalLineRecipient`, `LineMessageLog` + relation จาก `Hospital`

### 0.3 Backend

- [x] `LineMessagingService` — `pushText($userId, $message)`, log ผลลัพธ์
- [x] `LineWebhookController` — verify signature, รับ event → `tb_line_pending_link`
- [x] Route `POST /api/line/webhook` (ไม่ auth)
- [x] คำสั่ง Artisan `php artisan line:push-test {userId}`

### 0.4 ทดสอบ Phase 0

- [ ] ลูกค้าทดสอบ Add Friend OA → Webhook เห็น `userId`
- [ ] แอดมินผูก `userId` กับ `hospital_id` ใน DB (มือหรือ API ชั่วคราว)
- [ ] Push ข้อความทดสอบถึง LINE จริง + มีแถวใน `tb_line_message_log`

**Phase 0 เสร็จเมื่อ:** `[ ]` ทุกข้อใน 0.4 ผ่าน

---

## Phase 1 — ขาเดินทาง + LINE “กำลังจะไป” + ลิงก์ติดตาม

**เป้าหมาย:** พนักงานกด “เริ่มเดินทาง” → บันทึกสถานะ + ส่ง LINE ครั้งที่ 1 พร้อม **ลิงก์ `/track/{token}`** (ไม่ซ้ำต่อขา)

**อ้างอิงโค้ดเดิม:** `app/Http/Controllers/Api/MobileTransactionController.php`, `tb_transaction`

### 1.1 Database

- [x] Migration `tb_transaction` (หรือตาราง `tb_transaction_leg` ถ้าแยก):
  - `departure_started_at`
  - `next_hospital_id` (nullable)
  - `line_departure_sent_at`
  - `line_near_arrival_sent_at`
  - `line_completed_sent_at` (เตรียม Phase 5)
  - `track_token`, `track_expires_at` (Phase 7 — ลิงก์ลูกค้า)
- [ ] สรุป flow จากของเดิม: จบจุด → จุดถัดไป = `hospital_id` ของ transaction ถัดไปหรือฟิลด์เดียวกัน — **บันทึก 1 ย่อหน้าใน commit**

### 1.2 API (Mobile auth)

- [x] `POST /api/mobile/transaction/start-departure` (+ alias `mobiletransaction/...`)
  - ตรวจ: transaction อยู่ในสถานะที่อนุญาต, มีปลายทาง, รพ. เปิด `line_notify_enabled`
  - ตั้ง `departure_started_at`, `next_hospital_id`
  - ถ้า `line_departure_sent_at` ว่าง → ส่ง LINE → ตั้ง timestamp
- [ ] Response บอกว่า LINE ส่งแล้ว / ข้าม (ไม่มีผู้รับ / ปิดแจ้ง)

### 1.3 ทดสอบ Phase 1

- [ ] Postman/mobile เรียก API → ลูกค้าได้ข้อความ “กำลังจะไป”
- [ ] เรียกซ้ำ → **ไม่** ส่ง LINE ซ้ำ

**Phase 1 เสร็จเมื่อ:** `[ ]` ทดสอบผ่าน

---

## Phase 2 — พิกัด + ระยะ + LINE “ใกล้จะถึง”

**เป้าหมาย:** รับพิกัดจากแอป → ระยะ ≤ เกณฑ์ → ส่ง LINE ครั้งเดียวต่อขา

### 2.1 Database / config

- [x] พิกัดล่าสุดบน `tb_transaction` (`driver_last_lat/lng`, `driver_location_at`)
- [x] ใช้ `LINE_NEAR_DISTANCE_KM` + `hospital.line_near_distance_km` override

### 2.2 API

- [x] `POST /api/mobile/transaction/report-location` — `transaction_id`, `latitude`, `longitude`
- [ ] Haversine: ระยะพนักงาน → `next_hospital` lat/lng
- [ ] ถ้า ≤ เกณฑ์ และ `line_near_arrival_sent_at` ว่าง → Push LINE → set timestamp
- [ ] Rate limit (เช่น 1 req / 5 วินาที ต่อ user)

### 2.3 ทดสอบ Phase 2

- [ ] จำลองพิกัดนอกรัศมี → ไม่ส่ง
- [ ] จำลองเข้ารัศมี → ส่ง 1 ครั้ง
- [ ] จำลองวนเข้า-ออกรัศมี → ไม่ส่งซ้ำ
- [ ] รพ. ไม่มี lat/lng → ข้าม + log

**Phase 2 เสร็จเมื่อ:** `[ ]` ทดสอบผ่าน

---

## Phase 3 — แอป Flutter (พนักงาน)

**เป้าหมาย:** UI กระตุ้น Phase 1 + ส่งพิกัด Phase 2

**อ้างอิง:** `mobile_app/lib/` — flow เก็บขน / ลายเซ็น / `MOBILE_API_CONTRACT.md`

### 3.1 UI / flow

- [ ] หลังจบจุดปัจจุบัน: ปุ่ม/ขั้นตอน **“กำลังเดินทางไป [ชื่อ รพ.]”** → เรียก API Phase 1
- [ ] แสดงผลถ้า LINE ไม่ส่ง (ไม่ผูก LINE / ปิดแจ้ง)

### 3.2 พิกัด

- [ ] ขอ permission location (Android/iOS)
- [ ] ส่งพิกัดเป็นระยะเมื่อสถานะ “กำลังไปปลายทาง” — **ทุก 1–2 นาที** (ตาม Gate A8)
- [ ] **ไม่ทำ** UI แผนที่ในแอป (ตาม Gate A9)
- [ ] หยุดส่งเมื่อจบขา / ออกจากสถานะเดินทาง
- [ ] (Android) พิจารณา foreground service ถ้าต้องส่งต่อเมื่อจอปิด

### 3.3 ทดสอบ Phase 3

- [ ] E2E บน emulator/device: กดเริ่มเดินทาง → LINE ขั้น 1
- [ ] เดินจำลอง/ส่งพิกัด → LINE ขั้น 2 (ถ้ามีพิกัด รพ.)

**Phase 3 เสร็จเมื่อ:** `[ ]` E2E ผ่าน

---

## Phase 4a — ฟอร์มโรงพยาบาล (เว็บ)

**ทำคู่ขนานได้หลัง Phase 0 migrate** — ต้องมีก่อน UAT จริง

**อ้างอิง:** `HospitalController`, `resources/views/hospitals/create|edit.blade.php`

- [x] ส่วน “แจ้งเตือน LINE”: checkbox `line_notify_enabled`
- [x] ช่อง `line_near_distance_km` (optional)
- [x] CRUD ผู้รับ LINE (หน้า edit, AJAX): เพิ่ม/ลบ, `display_name`, `line_user_id`
- [ ] ปุ่มคัดลอกลิงก์ Add Friend OA / QR (optional)
- [x] เปิด LINE แต่ไม่มี lat/lng → แสดง warning ในฟอร์ม
- [ ] หน้ารายการ รพ.: badge “LINE เปิด / ปิด / ยังไม่ผูก”

**Phase 4a เสร็จเมื่อ:** `[ ]` แอดมินผูกลูกค้าทดสอบผ่าน UI ได้

---

## Phase 5 — LINE “สำเร็จ + ประเมิน”

**เป้าหมาย:** หลังเก็บเสร็จที่ รพ. (ตาม Gate A2) → LINE + ลิงก์สลิป + แบบประเมิน

### 5.1 Database

- [ ] `tb_collection_satisfaction` (หรือเทียบเท่า): `transaction_id`, `score`, `comment`, `submitted_at`, `line_user_id` optional

### 5.2 Backend

- [x] Hook หลังลายเซ็น `sign_type = hos` → `LineCollectionNotificationService::sendCompletedAfterHospitalSign()` (ลิงก์ประเมิน placeholder)
- [ ] Token ครั้งเดียวสำหรับลิงก์ประเมิน (signed URL)
- [ ] Route สาธารณะ `GET /survey/{token}` + `POST` บันทึกคะแนน
- [ ] (Optional) LIFF app แทนหน้าเว็บสั้น
- [ ] ลิงก์ดูสลิป/เอกสาร — ใช้ URL ที่มีอยู่แล้วในระบบ (ตรวจ route ปัจจุบัน)

### 5.3 ทดสอบ Phase 5

- [ ] ลายเซ็น รพ. → LINE ขั้น 3 ครั้งเดียว
- [ ] เปิดลิงก์ประเมิน → บันทึกคะแนนได้
- [ ] Token หมดอายุ / ใช้ซ้ำ → ปฏิเสธ

**Phase 5 เสร็จเมื่อ:** `[ ]` ทดสอบผ่าน

---

## Phase 4b — ทดสอบรวม, Log, PDPA

**ทำหลัง Phase 1–3 (และ 5 ถ้ารวม release)**

- [ ] หน้าแอดมินดู `tb_line_message_log` (filter ตาม รพ. / transaction / สถานะ failed)
- [ ] เอกสารทีม: วิธีผูก LINE, เปิด/ปิดแจ้ง, ตั้งระยะ กม.
- [ ] นโยบาย PDPA: เก็บพิกัดพนักงาน, opt-in LINE — ไฟล์ใน `docs/` หรือ privacy page
- [ ] ตรวจ log ไม่ leak `LINE_CHANNEL_ACCESS_TOKEN`
- [ ] UAT checklist:
  - [ ] กรณีปิด `line_notify_enabled` → ไม่ส่งทั้ง 3 ขั้น
  - [ ] กรณีไม่มีผู้รับ → log + แจ้งพนักงาน
  - [ ] กรณี LINE API error → log failed, งานขนส่งไม่พัง

**Phase 4b เสร็จเมื่อ:** `[ ]` UAT ผ่าน

---

## Phase 7 — ติดตามลูกค้าบนเว็บ + แผนที่ Server (ไม่ใช่บนมือถือ)

**เป้าหมาย:** ลูกค้าคลิกลิงก์จาก LINE → เห็นแผนที่จาก server + ตำแหน่งคนขับล่าสุด (poll)

### 7.1 Token + ลิงก์ใน LINE (ร่วม Phase 1)

- [ ] สร้าง `track_token` ต่อขา/transaction (สุ่มยาว, หมดอายุเมื่อจบขา)
- [ ] URL ใน LINE ครั้งที่ 1 (และ 2 ถ้าต้องการ): `https://{APP_URL}/track/{token}`
- [ ] บันทึก `track_expires_at` / ปิด token เมื่อจบขา

### 7.2 แผนที่ tiles บน server (Phase 7a)

- [ ] กำหนด bbox พื้นที่ใช้งาน (จังหวัด/เส้นทาง)
- [ ] เตรียมชุด tiles (OSM → raster/MBTiles) วางใต้ `public/tiles/` หรือ nginx
- [ ] Route `GET /tiles/{z}/{x}/{y}.png` + cache headers
- [ ] Attribution OSM ในหน้าเว็บ

### 7.3 หน้าเว็บลูกค้า (Phase 7b)

- [ ] `GET /track/{token}` — Blade + Leaflet (หรือเทียบเท่า)
- [ ] `GET /api/public/track/{token}` — JSON พิกัดล่าสุด + ชื่อ รพ. + `updated_at`
- [ ] JS poll ทุก **15–30 วินาที** อัปเดต marker
- [ ] Marker รพ. ปลายทาง + marker รถ (พิกัดจาก DB)
- [ ] Token หมดอายุ / ขาจบ → หน้าแจ้ง “สิ้นสุดการติดตาม”
- [ ] `noindex`, HTTPS production

### 7.4 ทดสอบ Phase 7

- [ ] LINE ครั้งที่ 1 มีลิงก์ → เปิดบนมือถือลูกค้าเห็นแผนที่
- [ ] ส่งพิกัดจากแอป → จุดขยับหลัง poll (หน่วง ≤ ~2 นาที + poll)
- [ ] ลิงก์ใช้ไม่ได้หลังจบขา / หมดอายุ

**Phase 7 เสร็จเมื่อ:** `[ ]` UAT ลิงก์ติดตามผ่าน

---

## Phase 6 — Go-live

- [ ] แยก channel LINE **staging / production**
- [ ] Webhook production URL + SSL
- [ ] `php artisan migrate` บน production + backup DB
- [ ] ฝึกแอดมินผูก LINE ลูกค้ารายแรก 3–5 รพ.
- [ ] เปิด feature flag หรือเปิดทีละโซน (ถ้ามี)
- [ ] Monitor `tb_line_message_log` สัปดาห์แรก

---

## Checklist สรุปข้ามเฟส (ติ๊กเมื่อปิด phase)

| Phase | เสร็จ |
|-------|------|
| Gate A — ตัดสินใจธุรกิจ | [ ] |
| 0 — LINE + DB + Push ทดสอบ | [x] โค้ดพร้อม — รอใส่ token + ทดสอบจริง |
| 1 — กำลังจะไป | [x] API พร้อม |
| 2 — ใกล้จะถึง | [x] API พร้อม |
| 3 — แอป Flutter (ไม่มีแผนที่) | [ ] |
| 7a — tiles บน server | [ ] |
| 7b — หน้าเว็บ `/track/{token}` | [ ] |
| 4a — ฟอร์ม รพ. | [x] |
| 4b — UAT + PDPA + log | [ ] |
| 5 — สำเร็จ + ประเมิน | [ ] |
| 6 — Go-live | [ ] |

---

## งานที่ทำคู่ขนานได้ (ประหยัดเวลา)

| งาน | คู่กับ |
|-----|--------|
| Phase 4a ฟอร์ม รพ. | Phase 1–2 backend |
| ร่างข้อความ LINE ภาษาไทย (3 แบบ) | Phase 0 |
| LIFF / หน้าประเมิน (ออกแบบ UI) | Phase 1–2 |
| Phase 7a tiles (เตรียม bbox + generate) | Phase 1–2 |
| อัปเดต `MOBILE_API_CONTRACT.md` | Phase 1–2, 7 |

---

## ไฟล์ที่คาดว่าจะเพิ่ม/แก้ (อ้างอิงตอนลงมือ)

| ประเภท | path โดยประมาณ |
|--------|----------------|
| Config | `config/line.php`, `.env.example` |
| Migration | `database/migrations/*_line_*.php` |
| Service | `app/Services/LineMessagingService.php` |
| Controller | `app/Http/Controllers/LineWebhookController.php`, `Api/MobileDepartureController.php` (หรือขยาย `MobileTransactionController`) |
| Routes | `routes/api.php` |
| Views | `resources/views/hospitals/*` |
| Mobile | `mobile_app/lib/...` (ปุ่มเดินทาง + ส่งพิกัด 1–2 นาที — **ไม่มีแผนที่**) |
| Web track | `routes/web.php`, `resources/views/track/`, `public/tiles/` |
| Docs | `PLAN_LINE_REALTIME_DRIVER_TRACKING.md` |

---

## เริ่มวันนี้ได้เลย — 3 ขั้นแรก

1. **Gate A** — ติ๊กตารางด้านบน (หรือยอมรับ default) ใส่วันที่  
2. **Phase 0.1** — สร้าง LINE channel + ใส่ `.env` + Webhook tunnel  
3. **Phase 0.2–0.4** — migrate + `LineMessagingService` + ทดสอบ push 1 ข้อความ  

เมื่อ Phase 0 ผ่าน → ทำ **Phase 1** ทันที (ไม่ต้องรอ Flutter)

---

*อัปเดต: พ.ค. 2026 — เพิ่ม Phase 7 (เว็บติดตาม + tiles server, ไม่มีแผนที่บนมือถือ); ติ๊ก `[x]` เมื่อจบแต่ละข้อ*
