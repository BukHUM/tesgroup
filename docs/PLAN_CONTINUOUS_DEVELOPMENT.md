# แผนพัฒนาต่อเนื่อง — TES Group WTMS

**อัปเดต:** พ.ค. 2026  
**วัตถุประสงค์:** เอกสารกลางสรุป **สถานะปัจจุบัน**, **ช่องว่างที่เหลือ**, และ **ลำดับงานต่อไป** ครอบคลุมรายการเก็บขน · LINE ลูกค้า · แบบประเมิน · ฐานข้อมูล · มือถือ · Go-live

> ใช้เอกสารนี้เป็นจุดเริ่มต้น — รายละเอียดแต่ละหัวข้ออยู่ในลิงก์ย่อยด้านล่าง  
> ติ๊ก `[x]` เมื่อปิดงานแล้ว · เปลี่ยน `[ ]` เป็น `[x]` ในไฟล์นี้เมื่อทีมยืนยันเสร็จ  
> **Checklist ติดตามรายวัน:** [`PLAN_CONTINUOUS_DEVELOPMENT_CHECKLIST.md`](./PLAN_CONTINUOUS_DEVELOPMENT_CHECKLIST.md)

---

## สารบัญ

1. [สรุปผู้บริหาร](#1-สรุปผู้บริหาร)
2. [สถานะปัจจุบัน (ณ การตรวจ พ.ค. 2026)](#2-สถานะปัจจุบัน-ณ-การตรวจ-พค-2026)
3. [ภาพรวมสถาปัตยกรรม](#3-ภาพรวมสถาปัตยกรรม)
4. [แผนงานตาม Track](#4-แผนงานตาม-track)
5. [ลำดับความสำคัญ (Roadmap)](#5-ลำดับความสำคัญ-roadmap)
6. [KPI และการวัดผล](#6-kpi-และการวัดผล)
7. [ความเสี่ยงและข้อควรระวัง](#7-ความเสี่ยงและข้อควรระวัง)
8. [ดัชนีเอกสารอ้างอิง](#8-ดัชนีเอกสารอ้างอิง)
9. [ประวัติการแก้ไข](#9-ประวัติการแก้ไข)

---

## 1. สรุปผู้บริหาร

| ด้าน | สถานะโดยรวม | งานถัดไปที่สำคัญ |
|------|-------------|------------------|
| **รายการเก็บขน (Web + API)** | พร้อมใช้งานหลัก — 4 สถานะ, archive, recurrence | ปรับ UI รายการ + ฟิลเตอร์ประเมิน |
| **LINE แจ้งลูกค้า (3 ขั้น + ติดตาม)** | โค้ดครบ — รอ config/UAT/Go-live | ตั้ง token, E2E, production webhook |
| **แบบประเมินหลังเก็บเสร็จ** | โค้ดครบ (`/survey/{token}`) — **ยังไม่มีหน้าบริหารผล** | หน้ารายงาน + เชื่อม feedback |
| **Migration ฐานข้อมูล** | Phase 0–7 เสร็จใน repo | Deploy production + monitor |
| **แอปมือถือ Flutter** | Flow หลักพร้อม — รอ E2E บนเครื่องจริง | UAT 4 สถานะ + offline (แผนแยก) |

**ข้อสรุปจากการตรวจระบบ (พ.ค. 2026):**

- รายการในหน้ารายการเก็บขนที่สถานะ **「รอการดำเนินการ」** ยัง **ไม่** ถึงขั้นเช็คเอาท์ → ยังไม่ส่ง LINE ประเมิน (ถูกต้องตาม flow)
- มีรายการเช็คเอาท์แล้วและบันทึกส่ง LINE `completed_survey` แล้ว แต่ **ลูกค้ายังไม่เคยส่งแบบประเมิน** (`tb_collection_satisfaction` = 0 แถว)
- **LINE Messaging token** ต้องตั้งค่าใน **ตั้งค่า → การแจ้งเตือน → LINE** หรือ `.env` ก่อนใช้งาน production จริง

---

## 2. สถานะปัจจุบัน (ณ การตรวจ พ.ค. 2026)

### 2.1 Flow การเก็บขน 4 สถานะ

อ้างอิง [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md)

| ลำดับ | สถานะ | Server / DB | LINE ลูกค้า | โค้ด |
|------|--------|-------------|-------------|------|
| 1 | กำลังเดินทาง | `departure_started_at`, `track_token` | แจ้ง + ลิงก์ `/track/{token}` | [x] |
| 2 | ใกล้ถึง | `line_near_arrival_sent_at` | แจ้งครั้งเดียว | [x] |
| 3 | ถึง (เช็คอิน) | `checked_in_at` | ไม่ส่ง | [x] |
| 4 | เสร็จสิ้น (เช็คเอาท์) | `completed_at`, `survey_token` | แจ้ง + ลิงก์ `/survey/{token}` | [x] |

**Trigger ส่ง LINE ประเมิน:** หลัง **เช็คเอาท์** เท่านั้น (ไม่ใช่หลังลายเซ็น รพ.) — ดู `TransactionCollectionStatusService::checkOut()` และ `LineCollectionNotificationService::sendCompletedAfterCheckOut()`

### 2.2 สิ่งที่ implement แล้ว (ไม่ต้องทำซ้ำ)

| หมวด | รายการ | ไฟล์ / ตารางหลัก |
|------|--------|------------------|
| LINE Push | departure, near_arrival, completed_survey | `LineCollectionNotificationService`, `LineMessagingService` |
| Webhook / ผู้รับ | `tb_hospital_line_recipient`, `tb_line_pending_link` | `LineWebhookController`, ฟอร์ม รพ. |
| ติดตามรถ | `/track/{token}`, poll API, tiles | `DriverTrackService`, `docs/TRACK_LOCAL_TILES.md` |
| ประเมิน | token + ฟอร์ม 1–5 + comment | `CollectionSurveyService`, `PublicSurveyController`, `tb_collection_satisfaction` |
| Log | ประวัติข้อความ LINE | `/line-message-log`, `tb_line_message_log` |
| รายละเอียดรายการ | แสดงลิงก์ประเมิน + คะแนน (ถ้ามี) | `show-status-card.blade.php` |
| Migration schema | Phase 0–7 (FK, junction, drop legacy) | [`PLAN_DATABASE_SCHEMA_MIGRATION.md`](./PLAN_DATABASE_SCHEMA_MIGRATION.md) |

### 2.3 ช่องว่างที่ยังไม่ครบ

| # | ช่องว่าง | ผลกระทบ |
|---|---------|----------|
| G1 | LINE token / UAT / Go-live ยังไม่ปิด | ลูกค้าไม่ได้รับข้อความจริง |
| G2 | ไม่มีหน้ารวม **ความพึงพอใจการเก็บขน** | บริหารคะแนนทำได้ทีละรายการเท่านั้น |
| G3 | หน้ารายการเก็บขนไม่มีคอลัมน์/ฟิลเตอร์ “ประเมินแล้ว/ยัง” | ติดตาม response rate ยาก |
| G4 | คะแนนต่ำไม่เชื่อม **feedback ticket** อัตโนมัติ | ความไม่พอใจอาจหลุด |
| G5 | Gate A ธุรกิจใน LINE doc ยังไม่ติ๊กครบ | ความเสี่ยงเปลี่ยน requirement กลางทาง |
| G6 | E2E มือถือ + production migrate ยังไม่ sign-off | ความเสี่ยง deploy |

---

## 3. ภาพรวมสถาปัตยกรรม

```mermaid
flowchart TB
    subgraph Field["ภาคสนาม"]
        APP[แอป Flutter]
    end

    subgraph Server["Laravel WTMS"]
        API[Mobile API]
        WEB[เว็บแอดมิน]
        SVC[Collection + LINE Services]
        DB[(MariaDB)]
    end

    subgraph Customer["ลูกค้า รพ."]
        LINE[LINE OA]
        TRACK["/track/{token}"]
        SURVEY["/survey/{token}"]
    end

    APP --> API --> SVC --> DB
    WEB --> SVC
    SVC -->|Push| LINE
    LINE --> TRACK
    LINE --> SURVEY
    SURVEY -->|POST| SVC
```

**การแยกระบบ feedback:**

| ระบบ | ตาราง | ผู้ใช้ | วัตถุประสงค์ |
|------|--------|--------|--------------|
| Feedback (เดิม) | `tb_feedback_tickets` | พนักงาน / แอดมิน | คำร้อง / ปัญหาภายใน |
| ความพึงพอใจเก็บขน (ใหม่) | `tb_collection_satisfaction` | ลูกค้า รพ. | คะแนนหลังเช็คเอาท์ |

แนะนำ **ไม่รวมตาราง** — แต่ **สร้าง ticket อัตโนมัติ** เมื่อคะแนน ≤ 2 (ดู Track B)

---

## 4. แผนงานตาม Track

### Track A — ปิดงาน LINE + เก็บขนสู่ Production

อ้างอิงหลัก: [`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md) · [`UAT_LINE_COLLECTION.md`](./UAT_LINE_COLLECTION.md) · [`LINE_TEAM_SETUP.md`](./LINE_TEAM_SETUP.md) · [`LINE_PDPA.md`](./LINE_PDPA.md)

#### A.0 Gate A — ตัดสินใจธุรกิจ (blocking)

- [ ] ติ๊ก A1–A9 ใน `LINE_IMPLEMENTATION_TODO.md` หรือยอมรับ default แล้วบันทึกวันที่
- [ ] ยืนยัน A2 สุดท้าย: **LINE ประเมินหลังเช็คเอาท์** (implement แล้ว — ไม่ใช่หลังลายเซ็น `hos`)

#### A.1 ตั้งค่าและทดสอบ LINE

- [ ] ใส่ `LINE_CHANNEL_SECRET` + `LINE_CHANNEL_ACCESS_TOKEN` (`.env` หรือ **ตั้งค่า → LINE** ผ่าน `ChannelSettingsService`)
- [ ] Webhook HTTPS ชี้ `POST /api/line/webhook`
- [ ] ทดสอบ `php artisan line:push-test {userId}`
- [ ] ผูกผู้รับ LINE รพ. ทดสอบ ≥ 3 แห่ง (มี lat/lng + เปิด `line_notify_enabled`)

#### A.2 UAT 4 สถานะ (มือถือ + เว็บ)

ตาม [`UAT_LINE_COLLECTION.md`](./UAT_LINE_COLLECTION.md):

- [ ] กำลังเดินทาง → LINE + `/track/...`
- [ ] ใกล้ถึง → LINE ครั้งเดียว
- [ ] เช็คอิน → `checked_in_at`
- [ ] เช็คเอาท์ → LINE ประเมิน `/survey/...` (ไม่มี track)
- [ ] เปิดลิงก์ประเมิน → ส่งคะแนน 1–5 ครั้งเดียว
- [ ] `/line-message-log` แสดง sent/failed
- [ ] กรณีปิดแจ้ง LINE / ไม่มีผู้รับ → งานไม่พัง + log ชัด

#### A.3 Go-live LINE (Phase 6)

- [ ] Channel staging / production แยกกัน
- [ ] `php artisan migrate` บน production + backup ([`PRODUCTION_MIGRATE.md`](./PRODUCTION_MIGRATE.md))
- [ ] ฝึกแอดมินผูก LINE ลูกค้ารายแรก
- [ ] Monitor `tb_line_message_log` สัปดาห์แรก

#### A.4 ปรับปรุงเล็กน้อย (optional หลัง go-live)

- [ ] ปุ่ม Add Friend OA / QR ในฟอร์ม รพ.
- [ ] Badge รายการ รพ.: LINE เปิด / ปิด / ยังไม่ผูก
- [ ] LIFF แทนหน้าเว็บประเมิน (ถ้าต้องการ UX ใน LINE)
- [ ] ลิงก์ดูสลิปใน LINE ขั้น completed (ถ้าธุรกิจต้องการ)

**Checklist สรุป Track A**

| Phase (LINE doc) | โค้ด | UAT/Go-live |
|------------------|------|-------------|
| 0 LINE + DB | [x] | [ ] |
| 1 กำลังจะไป | [x] | [ ] |
| 2 ใกล้จะถึง | [x] | [ ] |
| 3 แอป Flutter | [x] | [ ] |
| 7 ติดตามเว็บ | [x] | [ ] |
| 4a ฟอร์ม รพ. | [x] | [ ] |
| 5 สำเร็จ+ประเมิน | [x] | [ ] |
| 4b UAT + PDPA | เอกสาร [x] | [ ] |
| 6 Go-live | — | [ ] |

---

### Track B — บริหารความพึงพอใจการเก็บขน (ใหม่)

**เป้าหมาย:** เปลี่ยนข้อมูลใน `tb_collection_satisfaction` เป็นเครื่องมือบริหารคุณภาพบริการ ไม่ใช่แค่เก็บใน DB

#### B.1 ข้อมูลและสิทธิ์

- [ ] สร้าง permission `collection_satisfaction` (ดู / export)
- [ ] ยืนยัน index เพียงพอ: `transaction_id` (unique), `submitted_at`

#### B.2 หน้ารายการเก็บขน (ขยายของเดิม)

- [x] คอลัมน์ **สถานะประเมิน**: `—` / `รอประเมิน` / `X/5`
- [x] ฟิลเตอร์: ประเมินแล้ว · ยังไม่ประเมิน · คะแนน ≤ 2 · ช่วงวันที่
- [x] Badge สี: เขียว ≥4 · เหลือง 3 · แดง ≤2
- [x] Batch load `collectionSatisfaction` ใน list (หลีกเลี่ยง N+1)

**ไฟล์ที่คาดแตะ:** `TransactionController`, `TransactionUnifiedQueryService`, `resources/views/transactions/index*.blade.php`

#### B.3 หน้ารวม “ความพึงพอใจการเก็บขน” ✅ (พ.ค. 2026)

Route: `GET /collection-satisfaction` · Export: `GET /collection-satisfaction/export`

Route แนะนำ: `GET /collection-satisfaction` (หรือแท็บใน Reports)

| ส่วน UI | รายละเอียด |
|---------|------------|
| สรุปการ์ด | จำนวนประเมิน, ค่าเฉลี่ย, % response rate, จำนวนคะแนน ≤2 |
| ตาราง | วันที่, ref_no, รพ., พนักงาน, คะแนน, ความคิดเห็น, ลิงก์รายการ |
| กรอง | รพ., โซน, ช่วงวันที่, คะแนน, พนักงาน |
| Export | CSV/Excel สำหรับประชุมรายเดือน |

**Service แนะนำ:** `CollectionSatisfactionReportService` (query + aggregate)

#### B.4 เชื่อมระบบ Feedback ✅ (พ.ค. 2026)

เมื่อ `CollectionSurveyService::submit()` สำเร็จและ `score <= 2`:

- [x] สร้าง `tb_feedback_tickets` อัตโนมัติ (`CustomerSatisfactionFeedbackService`)
- [x] ผูก `transaction_id` ใน `admin_note`, คัดลอก `comment`, priority สูง
- [x] แจ้งเตือนในเว็บ (`customer_satisfaction_low_score`)

**ไฟล์ที่คาดแตะ:** `CollectionSurveyService`, `FeedbackController` หรือ `FeedbackTicketService` (ใหม่)

#### B.5 แจ้งเตือนและรายงานประจำ

- [ ] Event ทันที: คะแนน ≤ 2 → notification
- [ ] (Optional) รายงานรายสัปดาห์: ค่าเฉลี่ยต่อ รพ., รายการที่ยังไม่ประเมินหลังเช็คเอาท์ 7 วัน
- [ ] (Optional) แจ้งเตือนซ้ำลูกค้า — **ต้องตกลง PDPA ก่อน** (ไม่แนะนำในรอบแรก)

#### B.6 ทดสอบ Track B

- [ ] Unit: filter list, aggregate average
- [ ] Feature: submit score 3 → ไม่สร้าง ticket; score 2 → สร้าง ticket
- [ ] Manual: export เปิดใน Excel ได้

**Checklist สรุป Track B**

| งาน | ลำดับแนะนำ |
|-----|------------|
| B.2 คอลัมน์/ฟิลเตอร์รายการ | 1 (เร็ว, คุ้มค่า) |
| B.3 หน้ารายงานรวม | 2 |
| B.4 Auto feedback ticket | 3 |
| B.5 แจ้งเตือน/รายงาน | 4 |

---

### Track C — Deploy & ติดตาม Migration ฐานข้อมูล

อ้างอิง: [`PLAN_DATABASE_SCHEMA_MIGRATION.md`](./PLAN_DATABASE_SCHEMA_MIGRATION.md)

**สถานะ repo:** Phase 0–7 เสร็จ — รอ **production deploy + verification**

- [ ] Backup ก่อน migrate ([`PRODUCTION_MIGRATE.md`](./PRODUCTION_MIGRATE.md))
- [ ] รัน migration บน staging → UAT Web + Mobile API
- [ ] รัน `php artisan db:schema-audit` เปรียบ baseline ([`DATABASE_SCHEMA_AUDIT_BASELINE.md`](./DATABASE_SCHEMA_AUDIT_BASELINE.md))
- [ ] รัน `php artisan db:explain-baseline` หลัง deploy ([`QUERY_EXPLAIN_BASELINE.md`](./QUERY_EXPLAIN_BASELINE.md))
- [ ] Monitor slow query / cache ตาม [`TRANSACTION_PERFORMANCE_GUIDE.md`](./TRANSACTION_PERFORMANCE_GUIDE.md)
- [ ] แจ้งทีม mobile ถ้า response เปลี่ยน ([`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md))

---

### Track D — มือถือ · ประสิทธิภาพ · งานอื่นที่ค้าง

| งาน | เอกสาร | สถานะ |
|-----|--------|--------|
| E2E แอป 4 สถานะ | `UAT_LINE_COLLECTION.md` | รอทดสอบเครื่องจริง |
| Offline / UX มือถือ | `MOBILE_APP_UX_AND_OFFLINE_PLAN.md` | แผนแยก |
| API migration ที่เหลือ | `MOBILE_MIGRATION_REMAINING_CHECKLIST.md` | ตาม checklist |
| Recurrence แก้ทั้งชุด | `PLAN_TRANSACTION_RECURRENCE_EDIT.md` | ตามแผน |
| Notification settings | `PLAN_NOTIFICATION_SETTINGS.md` | ตามแผน |
| Security / performance audit | `SECURITY_PERFORMANCE_CHECKLIST.md` | ตามรอบ |

---

## 5. ลำดับความสำคัญ (Roadmap)

### รอบที่ 1 — ใช้งาน LINE + ประเมินได้จริง (1–2 สัปดาห์)

เป้าหมาย: ลูกค้าได้รับลิงก์และส่งคะแนนได้อย่างน้อย 1 รายการ end-to-end

| ลำดับ | งาน | Track |
|------|------|-------|
| 1 | ตั้งค่า LINE token + webhook | A.1 |
| 2 | UAT 4 สถานะบน staging | A.2 |
| 3 | Deploy migration production (ถ้ายังไม่ deploy) | C |
| 4 | Go-live LINE จำกัด 3–5 รพ. pilot | A.3 |
| 5 | ตรวจ `tb_line_message_log` + สอนแอดมินผูก LINE | A.3 |

### รอบที่ 2 — บริหารผลประเมิน (2–3 สัปดาห์)

เป้าหมาย: ทีม ops เห็นคะแนนและติดตามได้จากหน้าเว็บ

| ลำดับ | งาน | Track |
|------|------|-------|
| 6 | คอลัมน์ + ฟิลเตอร์ประเมินในหน้ารายการ | B.2 |
| 7 | หน้ารายงานความพึงพอใจ + export | B.3 |
| 8 | Auto ticket คะแนน ≤ 2 | B.4 |

### รอบที่ 3 — เสถียรภาพและขยาย (ต่อเนื่อง)

| ลำดับ | งาน | Track |
|------|------|-------|
| 9 | ขยาย LINE ทุก รพ. ที่เปิดแจ้ง | A.3 |
| 10 | แจ้งเตือน + รายงานรายสัปดาห์ | B.5 |
| 11 | LIFF / สลิปใน LINE (ถ้าต้องการ) | A.4 |
| 12 | Offline mobile, performance tune | D |

```text
สัปดาห์ 1–2   [A: LINE config + UAT + pilot go-live]
สัปดาห์ 3–4   [B: รายการ + รายงานประเมิน]
สัปดาห์ 5+    [B: feedback + D: ขยาย/เสถียร]
คู่ขนาน       [C: monitor DB หลัง production migrate]
```

---

## 6. KPI และการวัดผล

### 6.1 การดำเนินงานเก็บขน

| KPI | สูตร | เป้า (ตัวอย่าง — ปรับกับธุรกิจ) |
|-----|------|--------------------------------|
| อัตราเสร็จตามกำหนด | รายการเสร็จในวัน doc_date ÷ รายการวันนั้น | > 90% |
| ค้างเกินกำหนด | รายการ `doc_date < today` และยังไม่ `completed_at` | ลดลงต่อเนื่อง |

### 6.2 LINE และการประเมิน

| KPI | สูตร | หมายเหตุ |
|-----|------|----------|
| LINE delivery rate | `sent` ÷ (`sent`+`failed`) ใน `tb_line_message_log` | แยก `message_type` |
| Survey response rate | จำนวนแถว `tb_collection_satisfaction` ÷ รายการ `completed_at` | เป้าเริ่มต้น 30–50% |
| คะแนนเฉลี่ย | AVG(`score`) ต่อเดือน / ต่อ รพ. | แจ้งรายงานผู้บริหาร |
| อัตราความเสี่ยง | % ที่ `score <= 2` | ผูกกับ ticket ใน Track B.4 |
| เวลาถึงประเมิน | AVG(`submitted_at` - `completed_at`) | วัด engagement |

### 6.3 เทคนิคหลัง migrate

| KPI | เครื่องมือ |
|-----|----------|
| Orphan FK | `php artisan db:schema-audit` |
| Query ช้า | `db:explain-baseline`, slow log |
| Cache hit | ตาม `TRANSACTION_PERFORMANCE_GUIDE.md` |

---

## 7. ความเสี่ยงและข้อควรระวัง

| ความเสี่ยง | การป้องกัน |
|-----------|------------|
| ส่ง LINE ซ้ำ | ใช้ `line_*_sent_at` — **อย่า** ลบ flag โดยไม่ตั้งใจ |
| Token รั่ว | `survey_token` / `track_token` — ห้าม log ใน client; `noindex` บนหน้าสาธารณะ |
| ไม่มี LINE token | ตรวจ `ChannelSettingsService::isLineConfigured()` ก่อน go-live |
| รพ. ไม่มีพิกัด | ข้าม “ใกล้ถึง” — แจ้งในฟอร์ม รพ. |
| PDPA | เก็บ `line_user_id` ตาม [`LINE_PDPA.md`](./LINE_PDPA.md); ไม่ส่งประเมินซ้ำโดยไม่ยินยอม |
| Deploy migration ผิด | Backup + staging ก่อน — ดู [`TESTING_DATABASE_SAFETY.md`](./TESTING_DATABASE_SAFETY.md) |
| สับสน feedback vs satisfaction | ใช้คำศัพท์แยกใน UI: “คำร้อง/feedback” vs “ความพึงพอใจเก็บขน” |

---

## 8. ดัชนีเอกสารอ้างอิง

### 8.1 รายการเก็บขน · LINE · ประเมิน

| เอกสาร | เนื้อหา |
|--------|---------|
| [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) | สเปก 4 สถานะ |
| [`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md) | To-Do ราย phase LINE |
| [`LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md`](./LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md) | วิเคราะห์ 3 ขั้น LINE |
| [`PLAN_LINE_REALTIME_DRIVER_TRACKING.md`](./PLAN_LINE_REALTIME_DRIVER_TRACKING.md) | ติดตามรถบนเว็บ |
| [`UAT_LINE_COLLECTION.md`](./UAT_LINE_COLLECTION.md) | Checklist UAT |
| [`LINE_TEAM_SETUP.md`](./LINE_TEAM_SETUP.md) | ตั้งค่าทีม |
| [`LINE_PDPA.md`](./LINE_PDPA.md) | PDPA |
| [`TRACK_LOCAL_TILES.md`](./TRACK_LOCAL_TILES.md) | แผนที่ tiles |
| [`ขั้นตอนการเก็บขน.md`](./ขั้นตอนการเก็บขน.md) | Flow ภาษาไทย |

### 8.2 ฐานข้อมูล · API · มือถือ

| เอกสาร | เนื้อหา |
|--------|---------|
| [`PLAN_DATABASE_SCHEMA_MIGRATION.md`](./PLAN_DATABASE_SCHEMA_MIGRATION.md) | Migration 0–7 |
| [`PRODUCTION_MIGRATE.md`](./PRODUCTION_MIGRATE.md) | Deploy production |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา API มือถือ |
| [`TRANSACTION_PERFORMANCE_GUIDE.md`](./TRANSACTION_PERFORMANCE_GUIDE.md) | ประสิทธิภาพ |
| [`NOTIFICATION_SYSTEM.md`](./NOTIFICATION_SYSTEM.md) | แจ้งเตือนในเว็บ |

### 8.3 โค้ดอ้างอิงหลัก (สำหรับ dev)

| หน้าที่ | Path |
|--------|------|
| เช็คอิน/เอาท์ + trigger LINE ประเมิน | `app/Services/TransactionCollectionStatusService.php` |
| LINE 3 ขั้น | `app/Services/LineCollectionNotificationService.php` |
| แบบประเมิน | `app/Services/CollectionSurveyService.php` |
| หน้าประเมินลูกค้า | `app/Http/Controllers/PublicSurveyController.php` |
| ตั้งค่า LINE | `app/Services/ChannelSettingsService.php`, `config/line.php` |
| Model คะแนน | `app/Models/CollectionSatisfaction.php` |

---

## 9. ประวัติการแก้ไข

| วันที่ | รายการ |
|--------|--------|
| พ.ค. 2026 | สร้างเอกสาร — รวมสถานะ LINE/ประเมิน, Track B บริหารความพึงพอใจ, roadmap 3 รอบ, KPI |
| พ.ค. 2026 | อ้างอิงผลตรวจระบบ: flow เช็คเอาท์→LINE ประเมิน implement แล้ว; ยังไม่มีหน้ารวม satisfaction |

---

*เมื่อปิดงานแต่ละ Track ให้อัปเดต checkbox ในไฟล์นี้ และ sync กับ `LINE_IMPLEMENTATION_TODO.md` / `PLAN_DATABASE_SCHEMA_MIGRATION.md` ตามความเกี่ยวข้อง*
