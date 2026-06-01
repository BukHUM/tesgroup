# แผนพัฒนา — พอร์ทัลลูกค้า (Public) เข้าสู่ระบบด้วย LINE

เอกสารวิเคราะห์และลำดับงานสำหรับ **หน้าเว็บสาธารณะ** ที่ลูกค้าโรงพยาบาล (ผู้รับแจ้ง LINE) ใช้ดูข้อมูลสัญญา รายการเก็บขน ประวัติ และสถิติ — **ยังไม่ implement** (อัปเดตตามโค้ดเบส มิ.ย. 2026)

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

**แนวทางที่แนะนำ:** สร้างโมดูล **`/portal`** (หรือ `/customer`) แยกจากเว็บแอดมิน ใช้ **LINE Login (LIFF หรือ OAuth)** ยืนยันตัวตน แล้ว map ไปยัง `HospitalLineRecipient` ที่ `is_active = 1` — **ไม่ใช้ session ของ `tb_user` (พนักงาน)**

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

### 2.3 ความเสี่ยง / ประเด็นที่ต้องตัดสินก่อนลงมือ

| # | ประเด็น | ทางเลือก |
|---|---------|----------|
| D1 | **1 LINE = กี่โรงพยาบาล?** | ปัจจุบัน unique `(hospital_id, line_user_id)` — คนเดียวอาจเป็นผู้รับหลาย รพ. → ต้องมี **ตัวเลือกสลับโรงพยาบาล** |
| D2 | **LIFF vs LINE Login (OAuth)** | LIFF ในแอป LINE สะดวก; OAuth เปิดเบราว์เซอร์นอก LINE ได้ |
| D3 | **ข้อมูลสัญญาแสดงระดับไหน** | แค่ `contract_start/end` บน master หรือรายละเอียด `tb_hospital_contract` / น้ำหนัก / ไฟล์ PDF |
| D4 | **รายการที่ “ยังไม่ทำ”** | นิยาม: `doc_date >= วันนี้` และยังไม่ `completed_at`? รวมรายการสร้างล่วงหน้า (recurrence)? |
| D5 | **ข้อมูลภายใน TES ที่ห้ามโชว์** | รหัสพนักงานเต็ม, ต้นทุน, หมายเหตุภายใน, รถคันอื่นในสาย (ถ้าไม่เกี่ยว รพ.) |
| D6 | **ผู้รับที่ยังไม่ถูกผูก รพ.** | มีแค่ `tb_line_pending_link` → แสดงหน้า “รอเจ้าหน้าที่ TES อนุมัติการเชื่อม” |
| D7 | **PDPA** | ยืนยันครั้งแรก + นโยบาย — อ้าง [`LINE_PDPA.md`](./LINE_PDPA.md) |

---

## 3. เป้าหมายฟีเจอร์ (ตามที่ขอ + ขยาย)

### 3.1 ฟีเจอร์หลัก (MVP)

| ฟีเจอร์ | คำอธิบาย | แหล่งข้อมูลหลัก |
|---------|----------|------------------|
| **เข้าสู่ระบบด้วย LINE** | ได้ `line_user_id` ที่ยืนยันแล้ว | LINE Login API |
| **เลือกโรงพยาบาล** | ถ้ามีหลาย `HospitalLineRecipient` | `tb_hospital_line_recipient` |
| **ภาพรวมสัญญา** | วันเริ่ม–สิ้นสุด, สถานะ (ใกล้หมดอายุ / หมดแล้ว) | `tb_hospital` (+ optional `tb_hospital_contract`) |
| **รายการเก็บขน** | แท็บ: รอทำ / กำลังดำเนินการ / เสร็จแล้ว | `tb_transaction` + `TransactionListStatus` |
| **รายละเอียดรายการ** | วันที่, รหัสอ้างอิง, สถานะ, เวลาเข้า–ออก, ประเภทขยะ | transaction + relations |
| **ประวัติย้อนหลัง** | กรองตามช่วงวันที่, สถานะ | เหมือน list + pagination |
| **สถิติพื้นฐาน** | จำนวนครั้งเก็บ / เดือน, อัตราเสร็จตรงเวลา (ถ้านับได้), คะแนนประเมินเฉลี่ย | aggregate บน transaction + satisfaction |

### 3.2 ฟีเจอร์เสริม (หลัง MVP — แนะนำ)

| ฟีเจอร์ | เหตุผล |
|---------|--------|
| **ตารางเก็บขนประจำ** | จาก `collection_schedule` + `collection_schedule_note` บน `tb_hospital` |
| **ดาวน์โหลดเอกสารสัญญา** | ถ้ามี `contract_document_path` และนโยบายอนุญาต |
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
        LIFF[LIFF / LINE Login]
    end

    subgraph Portal["Customer Portal — Laravel"]
        AUTH[CustomerLineAuth]
        SCOPE[HospitalScopeService]
        API["/api/portal/*"]
        WEB["/portal/* Blade หรือ Inertia"]
    end

    subgraph Data["ข้อมูล"]
        HLR[(tb_hospital_line_recipient)]
        HOS[(tb_hospital)]
        TX[(tb_transaction)]
        SAT[(tb_collection_satisfaction)]
    end

    Customer[ลูกค้า รพ.] --> OA
    OA --> LIFF
    LIFF --> AUTH
    AUTH --> HLR
    WEB --> API --> SCOPE
    SCOPE --> HOS
    SCOPE --> TX
    SCOPE --> SAT
```

### 4.1 ชั้น Authentication

1. ลูกค้าเปิด LIFF URL หรือกด Rich Menu → **LINE Login**
2. Backend แลก `id_token` / access token → ได้ `line_user_id`
3. Query `HospitalLineRecipient::active()->where('line_user_id', $id)`
4. ถ้าไม่มี → หน้า **รอการผูก** (แสดงคำแนะนำ Add Friend + ติดต่อ TES)
5. ถ้ามี 1 รพ. → สร้าง session `portal.hospital_id`
6. ถ้ามีหลาย รพ. → หน้าเลือก → เก็บใน session

**Guard แยก:** เช่น `portal` session driver — **ห้าม**ใช้ `Auth::user()` ของพนักงาน

### 4.2 ชั้นข้อมูล (สำคัญด้านความปลอดภัย)

สร้าง service เดียว เช่น `CustomerPortalQueryService`:

- ทุก query บังคับ `where hospital_id = session('portal.hospital_id')`
- ซ่อนฟิลด์ภายใน (`note` ภายใน, ต้นทุน, ข้อมูลพนักงานละเอียด ตาม D5)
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
| 0.1 | ปิด Gate D1–D7 กับทีมธุรกิจ / กฎหมาย | เอกสาร requirement ลงนาม |
| 0.2 | ลงทะเบียน **LINE Login channel** (หรือ LIFF app) คู่กับ OA เดิม | Channel ID, callback URL |
| 0.3 | กำหนด URL production: `https://domain/portal` | ใส่ใน LINE Console |
| 0.4 | ร่าง wireframe มือถือ (หน้า login, หน้าหลัก, list, detail, สถิติ) | Figma / ภาพใน docs |
| 0.5 | นิยามรายการฟิลด์ที่ลูกค้าเห็นได้ / ห้ามเห็น | ตาราง field matrix |

**ไม่ควรเริ่มเขียนโค้ด UI ก่อน Phase 0.4–0.5**

---

### Phase 1 — รากฐานเทคนิค (สัปดาห์ที่ 3–4)

| ลำดับ | งาน | ขึ้นกับ |
|------|-----|--------|
| 1.1 | Config `LINE_LOGIN_*` / LIFF ID ใน `.env.example` | Phase 0.2 |
| 1.2 | `CustomerLineAuthController` — callback, session, logout | 1.1 |
| 1.3 | Middleware `portal.authenticated`, `portal.hospital` | 1.2 |
| 1.4 | `CustomerPortalQueryService` — scope hospital + DTO | 0.5 |
| 1.5 | Feature test: user A ดูไม่เห็นข้อมูล hospital B | 1.4 |
| 1.6 | หน้า “รอการผูก” / “ไม่มีสิทธิ์” | 1.2 |

**Deliverable:** login ได้ + เห็นหน้าว่างที่ยืนยัน hospital แล้ว

---

### Phase 2 — MVP ข้อมูลหลัก (สัปดาห์ที่ 5–7)

| ลำดับ | งาน | ขึ้นกับ |
|------|-----|--------|
| 2.1 | **แดชบอร์ด** — สัญญาเริ่ม/จบ, วันคงเหลือ, badge ใกล้หมดอายุ | 1.4 |
| 2.2 | **รายการเก็บขน** — list แบ่งสถานะ (รอ/กำลัง/เสร็จ) + pagination | 1.4, นิยาม D4 |
| 2.3 | **รายละเอียดรายการ** — สถานะปฏิบัติการ, วันที่, ref, ขยะ | 2.2 |
| 2.4 | ปุ่มไป `/track/{token}` / `/survey/{token}` ถ้ามีและยังไม่หมดอายุ | 2.3 |
| 2.5 | UI มือถือ + เปิดจาก LINE ได้ (ทดสอบ LIFF) | 2.1–2.4 |

**Deliverable:** ลูกค้า login แล้วเห็นสัญญา + รายการครบตาม MVP

---

### Phase 3 — ประวัติและตัวกรอง (สัปดาห์ที่ 8–9)

| ลำดับ | งาน | ขึ้นกับ |
|------|-----|--------|
| 3.1 | กรองช่วงวันที่ (`doc_date`), สถานะ, ประเภทขยะ | Phase 2 |
| 3.2 | ค้นหารหัสรายการ (`ref_no`) | 3.1 |
| 3.3 | สลับโรงพยาบาล (ถ้า D1 = หลาย รพ.) | Phase 1 |
| 3.4 | เก็บ `portal.last_hospital_id` ใน session/cookie | 3.3 |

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
| 5.3 | หน้ายินยอม PDPA ครั้งแรก (`opt_in_at` อาจผูกกับ portal) | Phase 0 |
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
      CustomerLineLoginService.php
      CustomerPortalQueryService.php
      CustomerPortalStatsService.php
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
| **รอดำเนินการ** | ยังไม่เช็คอิน, ยังไม่เสร็จ, `doc_date` วันนี้หรืออนาคต |
| **กำลังดำเนินการ** | กำลังเดินทาง / ใกล้ถึง / ถึงแล้ว / ส่งไปศูนย์กำจัด |
| **เสร็จสิ้น** | มี `completed_at` |
| **เลยกำหนด (ค้าง)** | `doc_date` < วันนี้ และยังไม่เสร็จ (ถ้าธุรกิจต้องการโชว์) |

> **หมายเหตุ:** รายการ “สร้างล่วงหน้า” (recurrence) — ตกลงใน D4 ว่าจะโชว์ล่วงหน้าแค่ไหน (เช่น 30 วัน) เพื่อไม่ให้ list ยาวเกิน

---

## 8. Checklist ก่อน Go-live

- [ ] LINE Login callback ใช้ HTTPS production  
- [ ] ทดสอบ login บน iOS / Android LINE  
- [ ] ทดสอบผู้รับ 1 รพ. และหลาย รพ.  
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

**อย่า** รวม login พอร์ทัลกับ `tb_user` — คนละประเภทผู้ใช้

**ควร** reuse service รายงานที่มี (`CollectionSatisfactionReportService`, `TransactionListStatus`) แทนเขียน logic ซ้ำ

---

## 10. คำถามเปิดสำหรับทีม (ตอบใน Phase 0)

1. ลูกค้าต้องเห็น **น้ำหนัก / ปริมาณ** ต่อครั้งหรือไม่?  
2. แสดง **ชื่อพนักงาน / ทะเบียนรถ** หรือแค่ “ทีมเก็บขนของ TES”?  
3. รายการที่ **ยกเลิก** (`inactive`) แสดงในประวัติหรือซ่อน?  
4. ต้องการให้ **เจ้าหน้าที่ รพ. ผูก LINE เอง** ในอนาคต หรือให้แอดมิน TES ผูกเท่านั้น (แบบปัจจุบัน)?  
5. มี **SLA / KPI** ที่ต้องโชว์บนพอร์ทัลหรือไม่ (เช่น % เก็บตรงเวลา)?  

---

*เมื่อ Phase 0 ปิดแล้ว แนะนำแตก checklist ย่อยลง [`PLAN_CONTINUOUS_DEVELOPMENT_CHECKLIST.md`](./PLAN_CONTINUOUS_DEVELOPMENT_CHECKLIST.md) หรือสร้าง `PLAN_CUSTOMER_PORTAL_LINE_CHECKLIST.md` แยกตาม sprint*
