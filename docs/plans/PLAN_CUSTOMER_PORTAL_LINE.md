# แผนพัฒนา — พอร์ทัลลูกค้า (Public) เข้าสู่ระบบด้วย LINE

เอกสารวิเคราะห์และลำดับงานสำหรับ **หน้าเว็บสาธารณะ** ที่ลูกค้าโรงพยาบาล (ผู้รับแจ้ง LINE) ใช้ดูข้อมูลสัญญา รายการเก็บขน ประวัติ และสถิติ — **ยังไม่ implement** (อัปเดตตามโค้ดเบส + **การตัดสินใจ D1–D7** มิ.ย. 2026)

**เอกสารที่เกี่ยวข้อง**

| หัวข้อ | ไฟล์ |
|--------|------|
| ผูก LINE กับโรงพยาบาล (มีแล้ว) | [`LINE_TEAM_SETUP.md`](./LINE_TEAM_SETUP.md), [`LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md`](./LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md) |
| แจ้งเตือน + ติดตามรถ + ประเมิน (มีแล้ว) | [`PLAN_CONTINUOUS_DEVELOPMENT.md`](./PLAN_CONTINUOUS_DEVELOPMENT.md) §2, [`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md) |
| ลิงก์ token ชั่วคราว (มีแล้ว) | `/track/{token}`, `/survey/{token}` — [`LINE_PDPA.md`](./LINE_PDPA.md) |
| สถานะรายการเก็บขน | [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md), `App\Support\TransactionListStatus` |
| รายงานความพึงพอใจ (แอดมิน) | `CollectionSatisfactionReportService`, หน้า `/collection-satisfaction` |

---

## 1. สรุปสั้น ๆ

ตอนนี้ระบบ **ผูก `line_user_id` กับโรงพยาบาล** ผ่าน `tb_hospital_line_recipient` แล้ว และส่ง **ลิงก์แยกต่างหาก** ให้ลูกค้า (ติดตามรถ / ประเมิน) โดย **ไม่ต้อง login**

ความต้องการใหม่คือ **พอร์ทัลรวม**: ลูกค้า login ด้วย LINE → เห็นข้อมูลทั้งหมดของโรงพยาบาลที่ตนมีสิทธิ์ — สัญญา, รายการเก็บขน (ทำแล้ว/ยังไม่ทำ), ย้อนหลัง, สถิติ

**แนวทางที่แนะนำ:** สร้างโมดูล **`/portal`** แยกจากเว็บแอดมิน รองรับ **สองช่องทางเข้าสู่ระบบ:**

1. **LINE Login** — LIFF (ในแอป LINE) + **OAuth** (เบราว์เซอร์นอก LINE / กรณี iOS ใช้ LIFF ไม่ได้) → ต้องมี `line_user_id` ที่ผูกกับโรงพยาบาลใน `tb_hospital_line_recipient` (active) จึงเข้าได้  
2. **สิทธิ์ที่ Admin กำหนด** — สำหรับทีมงานที่ไม่ได้ผูก LINE แต่ต้องดูข้อมูลโรงพยาบาล (login แยก เช่น อีเมล+รหัส / magic link / ผูก `tb_user` ที่แอดมินอนุญาต)

หลัง login ต้อง **เลือกโรงพยาบาล** ได้เมื่อ 1 LINE มีหลาย รพ. และแสดงบริบทว่าผู้ใช้เข้าถึงโรงพยาบาลใดบ้าง — **ไม่ใช้ session `auth` ของพนักงาน WTMS โดยตรง** (แม้บาง account อาจอ้างอิง `tb_user` ได้)

---

## 2. สถานะปัจจุบันในโค้ดเบส

### 2.1 มีแล้ว — ใช้ต่อได้

| ส่วน | รายละเอียด |
|------|------------|
| **ผู้รับ LINE ต่อ รพ.** | `tb_hospital_line_recipient` (`line_user_id`, `hospital_id`, `opt_in_at`, `is_active`) — ผูกจากฟอร์มแก้ไขโรงพยาบาล + `LinePendingLink` จาก Webhook |
| **Webhook LINE** | `LineWebhookController` — บันทึก `follow` → `tb_line_pending_link` (ยังไม่ login พอร์ทัล) |
| **ข้อมูลสัญญา (ระดับ รพ.)** | `tb_hospital.contract_start_date`, `contract_end_date`, เอกสารสัญญา (`contract_document_path`) |
| **สัญญาเชิงลึก** | `tb_hospital_contract` (+ tank, worker) — ใช้สร้างรายการ / แผนงาน |
| **รายการเก็บขน** | `tb_transaction` + สถานะจาก `TransactionListStatus` (รอเดินทาง → เสร็จที่ศูนย์กำจัด) |
| **หน้า public แบบ token** | `GET /track/{token}`, `GET /survey/{token}` — ไม่มี login, หมดอายุตาม config |
| **ประเมินหลังเก็บ** | `tb_collection_satisfaction` + `survey_token` |
| **รายงานภายใน** | ความพึงพอใจ, รายงานรายเดือน — ฝั่งแอดมินเท่านั้น |

### 2.2 ยังไม่มี — ต้องสร้างใหม่

| ส่วน | หมายเหตุ |
|------|----------|
| **LINE Login / LIFF สำหรับลูกค้า** | ตอนนี้มีแค่ Messaging API + Webhook |
| **Session ลูกค้า** | แยก guard จาก `auth` พนักงาน |
| **API/หน้าเว็บ scope ตาม `hospital_id`** | กันข้อมูลข้ามโรงพยาบาล |
| **UI พอร์ทัล** | มือถือเป็นหลัก (เปิดจาก LINE in-app browser) |
| **เมนู Rich Menu / ลิงก์จากข้อความ LINE** | ชี้เข้า `/portal` |
| **สิทธิ์พอร์ทัลจาก Admin** | ยังไม่มี — ต้องเพิ่มตาราง/ UI กำหนดสิทธิ์ (ดู D6) |

### 2.3 การตัดสินใจแล้ว (D1–D7) — อัปเดต มิ.ย. 2026

| # | การตัดสินใจ | ผลต่อการออกแบบ |
|---|-------------|----------------|
| **D1** | **1 LINE → หลายโรงพยาบาลได้** และ **1 โรงพยาบาล → หลาย LINE ได้** (มีแล้วใน `tb_hospital_line_recipient`: unique ต่อคู่ `hospital_id` + `line_user_id`) | หลัง login แสดง **รายการโรงพยาบาลที่เข้าถึงได้ทั้งหมด** → เลือก 1 รพ. เป็นบริบุกปัจจุบัน → สลับได้ตลอดจากเมนู/header · แดชบอร์ดสรุปตาม `hospital_id` ที่เลือก |
| **D2** | รองรับ **ทั้ง LIFF และ LINE Login (OAuth)** | หน้า login มีปุ่ม “เข้าผ่าน LINE ในแอป” (LIFF) และ “เข้าผ่านเบราว์เซอร์” (OAuth) — รองรับกรณี **iOS / เปิดนอก LINE** ที่ LIFF ใช้ไม่ได้ |
| **D3** | แสดงสัญญา **เบื้องต้นเท่านั้น** | จาก `tb_hospital`: **`contract_start_date`**, **`contract_end_date`** + badge สถานะ (ปกติ / ใกล้หมดอายุ / หมดแล้ว) — **ไม่** แสดง `tb_hospital_contract` รายละเอียด / PDF ใน MVP |
| **D4** | **รวมรายการสร้างล่วงหน้า** (recurrence / ชุดล่วงหน้า) | ลูกค้าเห็นงาน **อนาคต** ทั้งหมดที่ยังไม่เสร็จ — แดชบอร์ดแสดง **จำนวนที่เหลือ** และ **วันที่จะเข้าเก็บ** (จาก `doc_date`, `time_in`) · รายการในอดีตที่เสร็จแล้วอยู่ในแท็บประวัติ |
| **D5** | แสดงเฉพาะ **ชื่อคนขับ + ชื่อผู้เก็บ** | จาก `driver` + `worker_id1..5` (ชื่อที่แสดง) — **ไม่แสดง** รหัสพนักงาน, เบอร์, ทะเบียนรถ, โรงกำจัดเชิงลึก, หมายเหตุภายใน, ต้นทุน (ดู [§2.4](#24-ฟิลด์ที่ลูกค้าเห็นได้-d5)) |
| **D6** | **ไม่ผูก LINE กับ รพ. = เข้าด้วย LINE ไม่ได้** · **Admin กำหนดสิทธิ์พอร์ทัลได้** | คนที่ไม่มี `HospitalLineRecipient` ต้องได้รับสิทธิจากแอดมิน (ทีมหลังบ้าน รพ. / TES ที่ดูแทน) — login ช่องทาง **ไม่ใช่ LINE** (ดู [§2.5](#25-สิทธิ์เข้าพอร์ทัล-d6)) |
| **D7** | PDPA **ตามความเหมาะสม** | หน้ายินยอมครั้งแรก + ลิงก์นโยบาย — อ้าง [`LINE_PDPA.md`](./LINE_PDPA.md) · ไม่ over-engineer ก่อน MVP |

### 2.4 ฟิลด์ที่ลูกค้าเห็นได้ (D5)

| แสดง | ไม่แสดง (MVP) |
|------|----------------|
| ชื่อคนขับ (`display_name` / `full_name`) | `user_code`, `uname`, เบอร์พนักงาน |
| ชื่อผู้เก็บ (แต่ละ slot ที่มีค่า) | ทะเบียนรถ, รุ่นรถ, สายงานภายใน |
| วันที่เก็บ, รหัสรายการ (`ref_no`), สถานะ, เวลาเข้า–ออกตามแผน | `note` ภายใน, ต้นทุน, แผน/สัญญา TN ภายใน |
| ประเภทขยะ (ชื่อ) | รายละเอียดถัง/น้ำหนักรายตู้ (เว้นแต่ธุรกิจขอเพิ่มภายหลัง) |

### 2.5 สิทธิ์เข้าพอร์ทัล (D6)

**กฎเข้าสู่ระบบ**

```text
เข้าได้ ถ้า (อย่างน้อยหนึ่งข้อ):
  A) line_user_id มีแถวใน tb_hospital_line_recipient WHERE is_active = 1
  B) มีสิทธิ์ใน tb_hospital_portal_access (ชื่อร่าง) ที่แอดมินกำหนด — login ผ่าน Web ไม่บังคับ LINE
```

**ตารางใหม่ที่แนะนำ** (ร่าง schema)

```text
tb_hospital_portal_access
  - id
  - hospital_id          -- รพ. ที่ดูได้ (หนึ่งแถวต่อหนึ่ง รพ. ต่อหนึ่งผู้ใช้)
  - auth_type            -- line | web
  - line_user_id         -- กรณี auth_type=line (ซ้ำกับ recipient ได้ แต่ใช้เมื่อให้สิทธิ์พอร์ทัลโดยไม่รับแจ้ง LINE)
  - user_id              -- nullable, อ้าง tb_user (พนักงาน TES / บัญชีที่สร้างให้ รพ.)
  - email                -- สำหรับ login web
  - password             -- nullable (หรือใช้ magic link แทน)
  - display_name
  - is_active
  - granted_by, granted_at
  - last_login_at
  - UNIQUE (hospital_id, line_user_id) WHERE line_user_id IS NOT NULL
  - UNIQUE (hospital_id, email) WHERE email IS NOT NULL
```

**หน้าแอดมิน (WTMS)** — ในแก้ไขโรงพยาบาล หรือเมนู “สิทธิ์พอร์ทัลลูกค้า”:

- ดูรายการผู้รับ LINE ที่มีอยู่ (`tb_hospital_line_recipient`) — คนเหล่านี้เข้าพอร์ทัลผ่าน LINE ได้อัตโนมัติ  
- **เพิ่ม/ปิด** สิทธิ์ Web ให้ทีมหลังบ้าน (อีเมล + รพ. ที่เข้าถึงได้)  
- ไม่ให้ login LINE สำเร็จถ้าไม่มีทั้ง (A) และไม่มี (B)

**หน้าเมื่อ LINE login แล้วไม่มีสิทธิ์:** ข้อความชัดเจน — “บัญชี LINE นี้ยังไม่ได้รับอนุญาตให้ดูข้อมูลโรงพยาบาล กรุณาติดต่อ TES” (ไม่ใช่แค่ “รอ pending link”)

---

## 3. เป้าหมายฟีเจอร์ (ตามที่ขอ + ขยาย)

### 3.1 ฟีเจอร์หลัก (MVP)

| ฟีเจอร์ | คำอธิบาย | แหล่งข้อมูลหลัก |
|---------|----------|------------------|
| **เข้าสู่ระบบ** | LINE (LIFF + OAuth) หรือ Web (สิทธิ์จาก Admin) | LINE Login API + `tb_hospital_portal_access` |
| **เลือกโรงพยาบาล** | แสดงทุก รพ. ที่มีสิทธิ์ (หลาย รพ. ต่อ 1 LINE ได้) | `tb_hospital_line_recipient` + `tb_hospital_portal_access` |
| **ภาพรวมสัญญา** | วันเริ่ม–สิ้นสุด + badge สถานะ (**D3**) | `tb_hospital.contract_*` เท่านั้น |
| **รายการเก็บขน** | รอทำ / กำลังทำ / เสร็จ + **ล่วงหน้า** (**D4**) | `tb_transaction` + recurrence |
| **สรุปงานล่วงหน้า** | “เหลือ N รายการ” + รายการวันที่จะเข้า | `recurrence_series_id`, `doc_date >= today` |
| **รายละเอียดรายการ** | วันที่, ref, สถานะ, เวลา, ขยะ, **ชื่อคนขับ/ผู้เก็บ** (**D5**) | transaction + personnel ชื่อเท่านั้น |
| **ประวัติย้อนหลัง** | กรองตามช่วงวันที่, สถานะ | เหมือน list + pagination |
| **สถิติพื้นฐาน** | จำนวนครั้งเก็บ / เดือน, อัตราเสร็จตรงเวลา (ถ้านับได้), คะแนนประเมินเฉลี่ย | aggregate บน transaction + satisfaction |

### 3.2 ฟีเจอร์เสริม (หลัง MVP — แนะนำ)

| ฟีเจอร์ | เหตุผล |
|---------|--------|
| **ตารางเก็บขนประจำ** | จาก `collection_schedule` + `collection_schedule_note` บน `tb_hospital` |
| **ดาวน์โหลดเอกสารสัญญา** | หลัง MVP — ไม่รวมใน D3 |
| **ลิงก์ติดตามรถ / ประเมิน** | จากรายการในพอร์ทัล (reuse token ที่มี) แทนให้ลูกค้าหาจากแชท |
| **แจ้งเตือนใน LINE + deep link** | ข้อความ “งานวันนี้” → เปิด `/portal/transactions/{id}` |
| **ส่งออก PDF/Excel ช่วงวันที่** | ลูกค้าบางแห่งต้องการรายงานประจำเดือน |
| **หลายภาษา (TH/EN)** | โรงพยาบาลต่างชาติ |
| **ขอแก้ไขข้อมูลติดต่อ** | ฟอร์มส่งคำขอ → ticket ภายใน (ไม่แก้ DB โดยตรง) |
| **Dashboard กราฟ** | แนวโน้มน้ำหนัก/จำนวนครั้ง (ถ้ามีข้อมูลน้ำหนักใน transaction detail) |

---

## 4. สถาปัตยกรรมที่แนะนำ

```mermaid
flowchart TB
    subgraph LINE["LINE Platform"]
        OA[LINE OA]
        LIFF[LIFF]
        OAUTH[LINE Login OAuth]
    end

    subgraph Portal["Customer Portal — Laravel"]
        AUTH[PortalAuthService]
        PICK[เลือกโรงพยาบาล]
        SCOPE[CustomerPortalQueryService]
        WEB["/portal/*"]
    end

    subgraph Data["ข้อมูล"]
        HLR[(tb_hospital_line_recipient)]
        HPA[(tb_hospital_portal_access)]
        HOS[(tb_hospital)]
        TX[(tb_transaction)]
    end

    subgraph Admin["เว็บแอดมิน WTMS"]
        GRANT[กำหนดสิทธิ์พอร์ทัล]
    end

    Customer[ลูกค้า / ทีม รพ.] --> LIFF
    Customer --> OAUTH
    Customer --> WEBLOGIN[Login Web]
    LIFF --> AUTH
    OAUTH --> AUTH
    WEBLOGIN --> AUTH
    GRANT --> HPA
    AUTH --> HLR
    AUTH --> HPA
    AUTH --> PICK
    PICK --> SCOPE
    SCOPE --> HOS
    SCOPE --> TX
```

### 4.1 ชั้น Authentication (D1, D2, D6)

**ช่องทาง A — LINE (LIFF + OAuth)**

1. หน้า `/portal/login` — ปุ่ม **เข้าผ่าน LINE ในแอป** (LIFF) และ **เข้าผ่านเบราว์เซอร์** (OAuth 2.0 / OpenID)
2. Backend แลก token → ได้ `line_user_id`
3. รวมรายการ รพ. จาก `HospitalLineRecipient::active()` ที่ `line_user_id` ตรงกัน (**D1**)
4. ถ้า **ไม่มีแถวใดเลย** → หน้า **ไม่มีสิทธิ์** (ติดต่อ TES / ขอให้ Admin ผูก LINE ที่โรงพยาบาล) — **ไม่ให้เข้า** (**D6**)

**ช่องทาง B — Web (Admin กำหนดสิทธิ์)**

1. อีเมล + รหัสผ่าน (หรือ magic link) — บัญชีใน `tb_hospital_portal_access` ที่ `auth_type=web`, `is_active=1`
2. รวมรายการ รพ. ที่ user นี้เข้าถึงได้ (หลายแถว = หลาย รพ.)
3. ใช้ session เดียวกับช่องทาง A หลังผ่าน auth

**หลัง auth สำเร็จ (ทั้ง A และ B)**

4. ถ้ามี **หลายโรงพยาบาล** → หน้า **เลือกโรงพยาบาล** (การ์ดรายชื่อ + จำนวนงานค้าง/ล่วงหน้าโดยย่อ) — **D1**
5. ถ้ามี **รพ. เดียว** → ตั้ง `portal.hospital_id` อัตโนมัติ
6. Header มีตัว **สลับโรงพยาบาล** ตลอด session

**Guard แยก:** session `portal.*` — **ห้าม**ใช้ `Auth::guard('web')` ของพนักงานโดยตรง (ยกเว้นออกแบบให้ `user_id` ใน portal_access เป็น alias แยก)

### 4.2 ชั้นข้อมูล (สำคัญด้านความปลอดภัย)

สร้าง service เดียว เช่น `CustomerPortalQueryService`:

- ทุก query บังคับ `where hospital_id = session('portal.hospital_id')`
- ซ่อนฟิลด์ภายในตาม [§2.4](#24-ฟิลด์ที่ลูกค้าเห็นได้-d5) — ส่งเฉพาะชื่อคนขับ/ผู้เก็บ
- รายการล่วงหน้า: `inactive=0`, `completed_at` null, รวม `doc_date` อนาคตทุกรายการในชุด recurrence (**D4**)
- ใช้ `TransactionListStatus` ฝั่ง server — **ไม่ให้ client ส่ง status เอง**
- Rate limit + log การเข้าถึง (IP, line_user_id, hospital_id)

### 4.3 ความสัมพันธ์กับหน้า token เดิม

| แบบ | ใช้เมื่อ | ข้อดี |
|-----|---------|--------|
| **Token** (`/track`, `/survey`) | ลิงก์ใน LINE หลัง event เฉพาะครั้ง | ไม่ต้อง login, แชร์ได้เฉพาะงาน |
| **Portal login** | ดูภาพรวม / ประวัติ | ควบคุมสิทธิ์ตามผู้รับที่ผูกแล้ว |

**แนะนำ:** เก็บ token ต่อไปสำหรับ “งานด่วน” — พอร์ทัลเป็น “ศูนย์กลาง” และจากรายการในพอร์ทัลลิงก์ไป track/survey ได้ถ้ายังไม่หมดอายุ

---

## 5. แผนงานเป็นขั้นตอน (ก่อน–หลัง)

### Phase 0 — ตกลงและเตรียม (1–2 สัปดาห์) — **ต้องทำก่อนทุกอย่าง**

| ลำดับ | งาน | ผลลัพธ์ |
|------|-----|---------|
| 0.1 | ~~ปิด Gate D1–D7~~ — **ตัดสินแล้ว** (ดู §2.3) · ลงนาม field matrix §2.4 | ✅ รอ sign-off กฎหมาย D7 |
| 0.2 | ลงทะเบียน **LINE Login channel** + **LIFF app** คู่กับ OA เดิม (**D2**) | Channel ID, LIFF ID, callback URL |
| 0.3 | กำหนด URL production: `https://domain/portal` | ใส่ใน LINE Console |
| 0.4 | ร่าง wireframe มือถือ (หน้า login, หน้าหลัก, list, detail, สถิติ) | Figma / ภาพใน docs |
| 0.5 | นิยามรายการฟิลด์ที่ลูกค้าเห็นได้ / ห้ามเห็น | ตาราง field matrix |

**ไม่ควรเริ่มเขียนโค้ด UI ก่อน Phase 0.4–0.5**

---

### Phase 1 — รากฐานเทคนิค (สัปดาห์ที่ 3–4)

| ลำดับ | งาน | ขึ้นกับ |
|------|-----|--------|
| 1.1 | Config `LINE_LOGIN_*`, `LINE_LIFF_*` ใน `.env.example` (**D2**) | Phase 0.2 |
| 1.2 | Migration + Model `tb_hospital_portal_access` (**D6**) | 0.1 |
| 1.3 | `PortalAuthService` — LIFF, OAuth callback, Web login, logout | 1.1, 1.2 |
| 1.4 | รวมสิทธิ์ รพ. จาก `line_recipient` + `portal_access` → `PortalHospitalResolver` (**D1, D6**) | 1.3 |
| 1.5 | Middleware `portal.authenticated`, `portal.hospital` | 1.4 |
| 1.6 | หน้า login (2 ปุ่ม LINE + ฟอร์ม Web), เลือก รพ., “ไม่มีสิทธิ์” | 1.3 |
| 1.7 | แอดมิน: UI กำหนดสิทธิ์พอร์ทัลต่อ รพ. (**D6**) | 1.2 |
| 1.8 | `CustomerPortalQueryService` — scope hospital + DTO ตาม §2.4 | 0.5 |
| 1.9 | Feature test: ข้าม รพ. ไม่ได้ · LINE ไม่ผูกเข้าไม่ได้ · Web grant เข้าได้ | 1.8 |

**Deliverable:** login LINE/OAuth/Web ได้ · เลือก/สลับ รพ. · Admin กำหนดสิทธิ์ Web ได้

---

### Phase 2 — MVP ข้อมูลหลัก (สัปดาห์ที่ 5–7)

| ลำดับ | งาน | ขึ้นกับ |
|------|-----|--------|
| 2.1 | **แดชบอร์ด** — สัญญาเริ่ม/จบ (**D3**), วันคงเหลือ, badge สัญญา | 1.8 |
| 2.2 | **การ์ดงานล่วงหน้า** — จำนวนเหลือ + ตารางวันที่จะเข้า (**D4**) | 1.8 |
| 2.3 | **รายการเก็บขน** — แท็บ รอ/กำลัง/เสร็จ/ล่วงหน้า + pagination | 1.8 |
| 2.4 | **รายละเอียด** — สถานะ, ref, ขยะ, **ชื่อคนขับ+ผู้เก็บ** (**D5**) | 2.3 |
| 2.5 | ปุ่ม track/survey ถ้า token ยังใช้ได้ | 2.4 |
| 2.6 | UI มือถือ — ทดสอบ LIFF + OAuth บน iOS/Android (**D2**) | 2.1–2.5 |

**Deliverable:** ลูกค้า login แล้วเห็นสัญญา (ย่อ) + งานล่วงหน้า + รายการครบตาม MVP

---

### Phase 3 — ประวัติและตัวกรอง (สัปดาห์ที่ 8–9)

| ลำดับ | งาน | ขึ้นกับ |
|------|-----|--------|
| 3.1 | กรองช่วงวันที่ (`doc_date`), สถานะ, ประเภทขยะ | Phase 2 |
| 3.2 | ค้นหารหัสรายการ (`ref_no`) | 3.1 |
| 3.3 | ปรับ UX สลับโรงพยาบาล + จำ `portal.last_hospital_id` (**D1**) | Phase 1 |

---

### Phase 4 — สถิติและรายงานลูกค้า (สัปดาห์ที่ 10–11)

| ลำดับ | งาน | ขึ้นกับ |
|------|-----|--------|
| 4.1 | สรุปรายเดือน: จำนวนครั้ง, เสร็จแล้ว, ค้าง | Phase 3 |
| 4.2 | คะแนนประเมินเฉลี่ย + จำนวนที่ประเมินแล้ว (reuse logic จาก `CollectionSatisfactionReportService` แต่ scope รพ.) | 4.1 |
| 4.3 | กราฟง่าย (Chart.js) — แนวโน้ม 6 เดือน | 4.1 |
| 4.4 | (Optional) ส่งออก CSV/PDF ช่วงที่เลือก | 4.1 |

---

### Phase 5 — เชื่อม LINE และ Go-live (สัปดาห์ที่ 12+)

| ลำดับ | งาน | ขึ้นกับ |
|------|-----|--------|
| 5.1 | Rich Menu OA → “เข้าสู่ระบบ / ดูงาน” | Phase 2 |
| 5.2 | ข้อความ template ใน LINE แนบ deep link พอร์ทัล (ไม่แทน track/survey) | 5.1 |
| 5.3 | หน้ายินยอม PDPA ครั้งแรก — ตามความเหมาะสม (**D7**) | Phase 1 |
| 5.4 | UAT กับ รพ. นำร่อง 1–2 แห่ง | Phase 2–4 |
| 5.5 | เอกสารคู่มือลูกค้า + แอดมิน (วิธีผูก LINE) | 5.4 |

---

### Phase 6 — ฟีเจอร์เสริม (หลัง Go-live)

ทำตามลำดับความสำคัญธุรกิจ:

1. ตารางเก็บขนประจำ + แจ้งเตือนงานพรุ่งนี้  
2. เอกสารสัญญา PDF  
3. คำขอแก้ไขข้อมูลติดต่อ  
4. รายงานน้ำหนัก/ปริมาณ (ถ้ามีข้อมูลครบ)  
5. แจ้งเตือนเมื่อสัญญาใกล้หมดอายุ  

---

## 6. โครงสร้างไฟล์ที่แนะนำ (เมื่อลงมือ)

```text
app/
  Http/
    Controllers/
      Portal/
        CustomerAuthController.php
        CustomerDashboardController.php
        CustomerTransactionController.php
        CustomerStatsController.php
    Middleware/
      EnsurePortalAuthenticated.php
      EnsurePortalHospitalSelected.php
  Services/
    Portal/
      PortalAuthService.php
      PortalHospitalResolver.php
      CustomerPortalQueryService.php
      CustomerPortalStatsService.php
      PortalPersonnelPresenter.php   # ชื่อคนขับ/ผู้เก็บเท่านั้น (D5)
config/
  portal.php          # TTL session, fields whitelist
routes/
  portal.php          # prefix portal + middleware
resources/views/portal/
  ...
tests/
  Feature/Portal/
    HospitalScopeTest.php
```

---

## 7. การแมปสถานะรายการ (สำหรับลูกค้า)

ใช้ `TransactionListStatus` — แสดงภาษาง่าย ไม่ใช้ศัพท์ภายใน:

| กลุ่มที่ลูกค้าเห็น | เงื่อนไข (ย่อ) |
|-------------------|----------------|
| **ล่วงหน้า (ยังไม่ถึงวัน)** | `doc_date` > วันนี้, ยังไม่ `completed_at`, `inactive=0` — รวมชุด recurrence (**D4**) |
| **รอดำเนินการ (วันนี้)** | `doc_date` = วันนี้, ยังไม่เช็คอิน / ยังไม่เสร็จ |
| **กำลังดำเนินการ** | กำลังเดินทาง / ใกล้ถึง / ถึงแล้ว / ส่งไปศูนย์กำจัด |
| **เสร็จสิ้น** | มี `completed_at` |
| **เลยกำหนด (ค้าง)** | `doc_date` < วันนี้ และยังไม่เสร็จ — แสดงให้ลูกค้าเห็นเพื่อติดตาม |

**แดชบอร์ด (D4):** แสดงสรุป เช่น “งานล่วงหน้าเหลือ **N** รายการ” และรายการ 5–10 รายการถัดไปตาม `doc_date` ASC

> **ขอบเขต list:** แนะนำโชว์ล่วงหน้าไม่เกิน **12 เดือน** จากวันนี้ (config) — ป้องกัน list ยาวจากชุด recurrence ยาว; แสดงข้อความ “มีเพิ่มอีก X รายการ” ถ้าเกิน

---

## 8. Checklist ก่อน Go-live

- [ ] LINE Login callback ใช้ HTTPS production  
- [ ] ทดสอบ **LIFF + OAuth** บน iOS / Android (**D2**)  
- [ ] ทดสอบ 1 LINE → หลาย รพ. และ 1 รพ. → หลาย LINE (**D1**)  
- [ ] ทดสอบ Web login ที่ Admin grant โดยไม่มี LINE (**D6**)  
- [ ] ทดสอบ LINE ไม่ผูก → เข้าไม่ได้ (**D6**)  
- [ ] Pen test การเข้าถึง `transaction_id` ข้าม รพ. (ต้อง 403)  
- [ ] Rate limit `/api/portal/*`  
- [ ] นโยบาย PDPA ลิงก์ในหน้า login  
- [ ] `robots.txt` / `noindex` สำหรับ `/portal` (ไม่ให้ Google index)  
- [ ] Monitor error + audit log การเข้าถึง  

---

## 9. สรุปลำดับ “ทำอะไรก่อนหลัง”

```text
Phase 0 ตกลง requirement + LINE Login channel + wireframe
    ↓
Phase 1 Auth + session + hospital scope + security tests
    ↓
Phase 2 MVP: สัญญา + รายการ + รายละเอียด
    ↓
Phase 3 กรอง / ค้นหา / สลับ รพ.
    ↓
Phase 4 สถิติ + กราฟ
    ↓
Phase 5 Rich Menu + UAT + Go-live
    ↓
Phase 6 ฟีเจอร์เสริมตามธุรกิจ
```

**อย่า** เริ่มจาก UI สวย ๆ ก่อน Phase 1.5 (scope ข้อมูล) — ความเสี่ยงรั่วไหลข้ามโรงพยาบาลสูง

**อย่า** ใช้ session พนักงาน WTMS เป็นพอร์ทัลโดยตรง — แยก guard; อนุญาตอ้าง `tb_user` ผ่าน `tb_hospital_portal_access` เท่านั้น (**D6**)

**ควร** reuse service รายงานที่มี (`CollectionSatisfactionReportService`, `TransactionListStatus`) แทนเขียน logic ซ้ำ

---

## 10. คำถามที่ยังเปิด (นอก D1–D7)

| # | คำถาม | หมายเหตุ |
|---|--------|----------|
| Q1 | ลูกค้าต้องเห็น **น้ำหนัก / ปริมาณ** ต่อครั้งหรือไม่? | D5 ตัดสินแล้วว่าไม่บังคับใน MVP |
| Q2 | รายการ **ยกเลิก** (`inactive`) แสดงในประวัติหรือซ่อน? | แนะนำซ่อน |
| Q3 | **SLA / KPI** บนพอร์ทัล (เช่น % เก็บตรงเวลา)? | Phase 4+ |
| Q4 | ขอบเขตงานล่วงหน้า **12 เดือน** เพียงพอหรือไม่? | ปรับใน `config/portal.php` |

---

## 11. บันทึกการตัดสินใจ (changelog)

| วันที่ | รายการ |
|--------|--------|
| มิ.ย. 2026 | ปิด D1–D7 ตามที่ทีมระบุ: หลาย รพ./หลาย LINE, LIFF+OAuth, สัญญาย่อ, รวมล่วงหน้า, โชว์แค่ชื่อพนักงาน, สิทธิ์ Admin สำหรับ non-LINE, PDPA ตามเหมาะสม |
| มิ.ย. 2026 | **Phase 1 เริ่มแล้ว:** `/portal` login (LINE OAuth/LIFF/Web), เลือก รพ., แดชบอร์ดย่อ, `tb_hospital_portal_access`, Admin กำหนดสิทธิ์ Web ที่แก้ไข รพ. |
| มิ.ย. 2026 | **Phase 2 เริ่มแล้ว:** `/portal/transactions` แท็บล่วงหน้า/รอ/กำลังทำ/ค้าง/เสร็จ, รายละเอียด+ชื่อคนขับ/ผู้เก็บ, ลิงก์ track/survey |
| มิ.ย. 2026 | **Phase 3–4:** กรอง/ค้นหา, หน้าสถิติ+กราฟ Chart.js |
| มิ.ย. 2026 | **Phase 3.3 + 5 (บางส่วน):** จำ รพ. ล่าสุด (cookie), PDPA consent, rate limit, log `storage/logs/portal.log`, คู่มือ Rich Menu |
| มิ.ย. 2026 | **Phase 4.4 + 6 (โค้ด):** CSV สถิติ, ตารางเก็บขนประจำ, งานพรุ่งนี้, ดาวน์โหลดสัญญา, ฟอร์มขอแก้ไขติดต่อ, `PortalLineMessages`, `robots.txt` Disallow `/portal/` |

---

*เมื่อเริ่ม Sprint 1 แนะนำแตก checklist ลง [`PLAN_CUSTOMER_PORTAL_LINE_CHECKLIST.md`](./PLAN_CUSTOMER_PORTAL_LINE_CHECKLIST.md) (ยังไม่สร้าง)*
