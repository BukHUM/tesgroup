# Requirement — ล็อกอินแอปมือถือด้วย IMEI (Device Binding)

เอกสาร requirement สำหรับ **ล็อกอินแอปมือถือ (WTMS)** โดยใช้ **IMEI เครื่องเป็นหลัก** พร้อมการตั้งค่าจากหลังบ้าน **ผู้ใช้และสิทธิ์**

**อัปเดต:** 2026-06-08  
**สถานะ:** ✅ Requirement ล็อกแล้ว — **ยังไม่ implement** (รอพัฒนา backend + Flutter + หน้า admin)

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา API login / IMEI (§4.1, §4.6) |
| [`MOBILE_QUICK_LOGIN_PLAN.md`](./MOBILE_QUICK_LOGIN_PLAN.md) | แผน quick login เดิม — อัปเดตให้สอดคล้อง IMEI |
| [`USER_MANAGEMENT_SYSTEM.md`](./USER_MANAGEMENT_SYSTEM.md) | หน้า `/users` ภายใต้เมนู **ผู้ใช้และสิทธิ์** |
| [`USER_ACCOUNTS.md`](./USER_ACCOUNTS.md) | บัญชีทดสอบ + `allow_mobile_login` ต่อ role |
| [`MOBILE_MIGRATION_REMAINING_CHECKLIST.md`](./MOBILE_MIGRATION_REMAINING_CHECKLIST.md) | Checklist implement |
| [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md) | S4.x session / device security |
| [`Requirement14052026.md`](./Requirement14052026.md) | Feature list ระดับโปรเจกต์ §3 |

---

## 1. สรุปความต้องการ (Business)

| # | ความต้องการ | รายละเอียด |
|---|-------------|------------|
| R1 | **ล็อกอินด้วย IMEI เป็นหลัก** | เมื่อเปิดแอปบนมือถือที่ลงทะเบียนแล้ว ผู้ใช้เข้าใช้งานได้โดย **ไม่ต้องพิมพ์ username/password** (ระบบอ่าน IMEI จากเครื่อง → ส่ง server → ตรวจสอบว่า IMEI ผูกกับ user ใด) |
| R2 | **ตั้งค่า IMEI จากหลังบ้าน** | Admin กำหนดได้ว่า **ผู้ใช้คนใดใช้มือถือ IMEI ใด** จากหน้า **ผู้ใช้และสิทธิ์** → **พนักงาน** (`/users` create/edit/show) |
| R3 | **ช่องทางล็อกอินต่อ user** | กำหนดได้ต่อ user ว่าอนุญาต **IMEI เท่านั้น**, **username/password เท่านั้น**, หรือ **ทั้งสองอย่าง** |
| R4 | **หน้า login มือถือมีโหมดสลับ** | หน้า login ต้องมีปุ่ม/ลิงก์ให้ผู้ใช้ **เลือกล็อกอินด้วย username + password** ได้ (เมื่อ user ถูกตั้งค่าให้ใช้ได้) |
| R5 | ** enforce ฝั่ง server** | การตรวจ IMEI, ช่องทาง login, และ `allow_mobile_login` ต้องทำที่ **API** — ห้ามพึ่งแค่ client |

---

## 2. โหมดล็อกอิน (ต่อ user)

ค่าที่ admin ตั้งในหน้าแก้ไขพนักงาน (`mobile_login_mode` — ชื่อ field ร่าง):

| ค่า | ชื่อแสดง (UI) | พฤติกรรม |
|-----|---------------|----------|
| `imei` | IMEI เท่านั้น | แอปเปิดแล้วล็อกอินอัตโนมัติด้วย IMEI (ถ้า IMEI ตรงและ user active); **ไม่แสดง** ฟอร์ม username/password เป็นค่าเริ่มต้น; ไม่รับ `POST /auth/login` แบบ password สำหรับ user นี้ |
| `username` | Username/Password เท่านั้น | หน้า login แสดงฟอร์ม username/password เป็นหลัก; **ไม่รับ** login ด้วย IMEI สำหรับ user นี้ |
| `both` | ทั้ง IMEI และ Username | ค่าเริ่มต้นหน้า login = **โหมด IMEI** (ล็อกอินอัตโนมัติหรือปุ่มเข้าใช้งาน); มีปุ่ม **「ล็อกอินด้วยชื่อผู้ใช้」** สลับไปฟอร์ม username/password |

**ค่าเริ่มต้น (แนะนำ):** `both` สำหรับ user ใหม่ — ให้ admin ปรับเป็น `imei` เมื่อมอบมือถือประจำตัว/ประจำรถ

**ข้อจำกัด:**

- โหมด `imei` หรือ `both` ต้องมี **IMEI ที่ลงทะเบียน** ในฟิลด์ user; ถ้าว่าง → server ปฏิเสธ login ด้วย IMEI พร้อมข้อความให้ติดต่อ admin
- ยังต้องผ่านเงื่อนไขเดิม: user **active**, role มี **`allow_mobile_login`**, ไม่ maintenance (remote config)

---

## 3. หน้า Web — ผู้ใช้และสิทธิ์

เมนู: **ผู้ใช้และสิทธิ์** → **พนักงาน** (`/users`)

### 3.1 ฟิลด์ใหม่ในฟอร์ม create / edit

เพิ่ม section **「มือถือ / ล็อกอินแอป」** (หลัง section บัญชีหรือ QR):

| ฟิลด์ | ประเภท | คำอธิบาย |
|-------|--------|----------|
| **IMEI มือถือ** | text (15 หลัก, validate รูปแบบ) | IMEI ที่อนุญาตให้ user นี้ล็อกอินจากแอป; ว่าง = ยังไม่ผูกเครื่อง |
| **ช่องทางล็อกอินแอป** | radio / select | `imei` \| `username` \| `both` (ดู §2) |
| **หมายเหตุเครื่อง** (optional) | text | เช่น 「Samsung A54 รถสาย 3」 — ช่วย admin จำเครื่อง |

### 3.2 หน้า show (`/users/{id}`)

- แสดง IMEI (mask บางส่วน เช่น `35***********01` ยกเว้น admin ดูเต็ม)
- แสดงช่องทาง login ที่อนุญาต
- ปุ่ม **「ล้างการผูก IMEI」** (revoke) — ใช้เมื่อมือถือหาย/เปลี่ยนเครื่อง

### 3.3 สิทธิ์ admin

- เฉพาะ role ที่จัดการ user ได้ (เช่น admin) แก้ IMEI และช่องทาง login
- บันทึก audit: ใครเปลี่ยน IMEI / mode เมื่อใด (แนะนำ — อยู่ใน scope implement)

### 3.4 ความสัมพันธ์ IMEI

| กฎ | รายละเอียด |
|----|------------|
| **1 IMEI → 1 user** | IMEI หนึ่งค่าผูกได้กับ user เดียวในระบบ (unique index) |
| **1 user → 1 IMEI** | user หนึ่งคนมี IMEI หลักหนึ่งค่า (field บน `tb_user` หรือตารางแยก — ดู §5) |
| **เปลี่ยนเครื่อง** | admin แก้ IMEI ในหน้า user หรือกดล้างแล้วใส่ใหม่ |

---

## 4. แอปมือถือ (Flutter)

### 4.1 Flow หลัก (โหมด IMEI — default เมื่อ `both` หรือ `imei`)

```mermaid
flowchart TD
    A[เปิดแอป] --> B{มี session ที่ restore ได้?}
    B -->|ใช่| H[เข้า Home]
    B -->|ไม่| C[อ่าน IMEI จากเครื่อง]
    C --> D{อ่าน IMEI ได้?}
    D -->|ไม่| E[แสดงข้อความ + ทางเลือก username ถ้า both]
    D -->|ใช่| F[POST login-imei]
    F --> G{สำเร็จ?}
    G -->|ใช่| H
    G -->|ไม่| I[ข้อความ error + ทางเลือก username ถ้า both]
```

### 4.2 UI หน้า Login

| องค์ประกอบ | รายละเอียด |
|-----------|------------|
| **โหมดเริ่มต้น** | IMEI — แสดงสถานะ 「กำลังเข้าสู่ระบบ…」 หรือปุ่ม 「เข้าใช้งาน」 ที่ส่ง IMEI (ไม่แสดง password) |
| **หลัง logout** | **ไม่** auto login ด้วย IMEI — ค้างหน้า login จนกว่าผู้ใช้กด 「เข้าสู่ระบบ」 หรือสลับ username (ป้องกัน logout แล้วเข้าใหม่ทันทีโดยไม่ตั้งใจ) |
| **เปิดแอปครั้งแรก / cold start** | ยัง auto IMEI login ได้ตามเดิม (ถ้าเครื่องลงทะเบียน) |
| **ปุ่มสลับ** | **「ล็อกอินด้วยชื่อผู้ใช้」** — แสดงฟอร์ม `uname` + `password` ที่มีอยู่แล้ว (`login.dart` / `login_form_ui.dart`) |
| **กลับโหมด IMEI** | เมื่ออยู่โหมด username มีลิงก์ **「กลับไปล็อกอินด้วยเครื่อง」** (ถ้า device อ่าน IMEI ได้) |
| **ซ่อนปุ่มสลับ** | ถ้า server บอกว่า user ที่จะ login ไม่ได้ (กรณีทั่วไป: แสดงปุ่มเมื่อยังไม่รู้ user — ใช้ public config หรือแสดงปุ่มเสมอแล้วให้ server ปฏิเสธ username ถ้า mode=imei) |

**หมายเหตุ UX:** ก่อน login แอปยังไม่รู้ `mobile_login_mode` ของ user — **แสดงปุ่มสลับ username เสมอ**; server เป็นคนปฏิเสธถ้า user นั้นตั้งเป็น `imei` only

### 4.3 การอ่าน IMEI

| แพลตฟอร์ม | แนวทาง |
|-----------|--------|
| **Android** | `READ_PHONE_STATE` + IMEI / Android ID fallback ตามนโยบาย Google Play (เอกสาร implement ต้องระบุ package และ fallback ถ้า IMEI ไม่พร้อม) |
| **iOS** | Apple **ไม่เปิด IMEI** ให้ third-party app — ใช้ **identifier ที่เทียบเท่า** (เช่น `identifierForVendor` หรือ device fingerprint ที่ server ลงทะเบียนจาก admin) และบันทึกใน field เดียวกันบน admin ว่า 「รหัสเครื่อง」 |

**Requirement:** บน Android field admin คือ **IMEI จริง**; บน iOS admin ใส่ **รหัสเครื่องที่แอปแสดง** (หน้า debug หรือครั้งแรกที่ bind) — เอกสาร implement ต้องมีขั้นตอน onboarding iOS

### 4.4 Package / ไฟล์ที่เกี่ยวข้อง (ร่าง)

- `mobile_app/lib/login/login.dart` — โหมดสลับ + orchestration
- `mobile_app/lib/login/login_form_ui.dart` — ฟอร์ม username (มีอยู่)
- `mobile_app/lib/login/login_imei.dart` (ใหม่) — อ่าน device id + เรียก API
- `mobile_app/lib/login/login_auth.dart` — ใช้ร่วม parse response หลัง login สำเร็จ

---

## 5. ข้อมูลและ Backend (ร่าง — สำหรับ implement)

### 5.1 Schema (ร่าง)

**ตัวเลือก A — คอลัมน์บน `tb_user`:**

| คอลัมน์ | ชนิด | หมายเหตุ |
|---------|------|----------|
| `mobile_device_id` | `varchar(32)` nullable, **unique** | เก็บ IMEI หรือรหัสเครื่อง iOS |
| `mobile_login_mode` | `enum('imei','username','both')` default `both` | |
| `mobile_device_note` | `varchar(255)` nullable | หมายเหตุเครื่อง |

**ตัวเลือก B:** ตาราง `tb_user_mobile_devices` — ใช้เมื่อต้องการประวัติหลายเครื่อง (ไม่ใช่ requirement รอบแรก)

### 5.2 API (ร่าง — ล็อกใน [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) §4.6)

| Endpoint | Auth | Body | หมายเหตุ |
|----------|------|------|----------|
| `POST /api/auth/login` | ไม่ | `uname`, `password` | เดิม — เพิ่มตรวจ `mobile_login_mode` ≠ `imei` only |
| `POST /api/auth/login-imei` | ไม่ | `device_id` (IMEI/รหัสเครื่อง), `device_platform` (`android`\|`ios`) | ใหม่ — คืน response เดียวกับ login สำเร็จ |
| `GET /api/mobile/config` (public) | ไม่ | — | (optional) `mobile_imei_login_enabled` สำหรับ rollout |

**Response สำเร็จ:** เหมือน `POST /api/auth/login` — `fnsuccess`, `user`, `original_token`, `allpos`, `qr`, `appver`, …

**ข้อความ error ตัวอย่าง:**

| สถานการณ์ | message (ไทย) |
|-----------|----------------|
| IMEI ไม่ตรง user ใด | `เครื่องนี้ยังไม่ได้ลงทะเบียน กรุณาติดต่อผู้ดูแลระบบ` |
| user mode = username only | `บัญชีนี้ต้องเข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่าน` |
| user inactive / no mobile role | ใช้ข้อความเดิมจาก `AuthController` |

### 5.3 Audit

- บันทึก login แยก `method`: `password` | `imei`
- เก็บ `device_id`, `ip`, `user_agent` ใน log / `mobile_app` channel

---

## 6. ความปลอดภัย

| หัวข้อ | แนวทาง |
|--------|--------|
| IMEI ไม่ใช่ secret | ต้อง **ผูกกับ user ที่ admin ตั้ง** + user active + role mobile |
| มือถือหาย | admin **ล้าง IMEI** ทันที + (แนะนำ) revoke Sanctum tokens |
| Spoof IMEI | ลดความเสี่ยงด้วย server-side binding; client ส่งค่าได้แต่ server ตัดสิน; พิจารณา rate limit บน `login-imei` |
| iOS | ไม่ใช้ IMEI — ใช้รหัสที่ admin copy จากแอป |
| สอดคล้อง quick login plan | แทนแนว device binding แบบ generic ใน [`MOBILE_QUICK_LOGIN_PLAN.md`](./MOBILE_QUICK_LOGIN_PLAN.md) §4.2 |

---

## 7. แผน implement (ลำดับแนะนำ)

**แผนละเอียด (เฟส, PR, checklist):** [`MOBILE_IMEI_LOGIN_PLAN.md`](./MOBILE_IMEI_LOGIN_PLAN.md)

| ลำดับ | งาน | ฝั่ง |
|-------|-----|------|
| 0 | Spike อ่าน IMEI / รหัสเครื่องบน Android | Flutter |
| 1 | Migration + model `mobile_device_id`, `mobile_login_mode` | Backend |
| 2 | `POST /api/auth/login-imei` + ตรวจ mode ใน login เดิม + tests | Backend |
| 3 | ฟอร์ม / show user — section มือถือ (ทำคู่ Phase 2 ได้) | Web `/users` |
| 4 | อ่าน device id + UI สลับโหมด login | Flutter |
| 5 | UAT คนขับ 1–2 สาย + ทดสอบเปลี่ยนเครื่อง | QA |
| 6 | (ทางเลือก) remote config rollout + audit | Backend + Web |

Checklist รายละเอียด: [`MOBILE_MIGRATION_REMAINING_CHECKLIST.md`](./MOBILE_MIGRATION_REMAINING_CHECKLIST.md) §B · [`MOBILE_IMEI_LOGIN_PLAN.md`](./MOBILE_IMEI_LOGIN_PLAN.md) §13

---

## 8. เกณฑ์ยอมรับ (Acceptance)

- [ ] Admin ตั้ง IMEI และช่องทาง login ได้จาก `/users/create` และ `/users/{id}/edit`
- [ ] User โหมด `imei` login ด้วย username/password **ไม่ได้** (ข้อความชัด)
- [ ] User โหมด `username` login ด้วย IMEI **ไม่ได้**
- [ ] User โหมด `both` login ได้ทั้งสองทาง
- [ ] หน้า login มือถือมีปุ่ม **ล็อกอินด้วยชื่อผู้ใช้** และกลับโหมด IMEI ได้
- [ ] IMEI ซ้ำระหว่าง user สองคน **บันทึกไม่ได้** (validation)
- [ ] ล้าง IMEI แล้ว login ด้วยเครื่องเดิม **ไม่ได้** จน admin ใส่ IMEI ใหม่
- [ ] ยังเคารพ `allow_mobile_login`, maintenance, inactive เหมือนเดิม

---

## 9. ประวัติเอกสาร

| วันที่ | รายการ |
|--------|--------|
| 2026-06-08 | ร่าง requirement ตามคำขอ: login หลักด้วย IMEI, ตั้งค่าจากผู้ใช้และสิทธิ์, โหมด login ต่อ user, ปุ่มสลับ username บนแอป |
