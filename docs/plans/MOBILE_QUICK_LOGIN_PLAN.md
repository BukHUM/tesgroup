# แผน Quick Login แอปมือถือ (คนขับ / ภาคสนาม)

เอกสารสรุปแนวทางและคำถามธุรกิจสำหรับ **ลดขั้นตอน login บนมือถือ** โดยยังคงความปลอดภัย — ใช้ตัดสินใจก่อน implement

**อัปเดต:** 2026-06-08  
**สถานะ:** ธุรกิจตัดสินใจแล้ว — **ใช้ IMEI binding เป็นหลัก** (ดู [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md)) — **ยังไม่ implement**

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา endpoint มือถือ |
| [`MOBILE_REMOTE_CONFIG_PLAN.md`](./MOBILE_REMOTE_CONFIG_PLAN.md) | Remote config / feature flag จากหลังบ้าน |
| [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md) | S4.2 re-auth (PIN / biometrics) |
| [`USER_ACCOUNTS.md`](./USER_ACCOUNTS.md) | บัญชี บทบาท `allow_mobile_login` |
| [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md) | Requirement ล็อกแล้ว — login หลักด้วย IMEI |
| [`MOBILE_IMEI_LOGIN_PLAN.md`](./MOBILE_IMEI_LOGIN_PLAN.md) | **แผนพัฒนาเฟส 0–6** — ลำดับ PR และ checklist |
| [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) | แผนรีวิวแอป |

---

## 1. ปัญหาและเป้าหมาย

| หัวข้อ | รายละเอียด |
|--------|------------|
| **ผู้ใช้หลัก** | พนักงานขับรถ / ภาคสนาม |
| **ความต้องการ** | เข้าแอปเร็วที่สุด — อยาก **กรอกแค่รหัสพนักงาน** แล้วใช้งานได้ |
| **ข้อจำกัดด้านความปลอดภัย** | คนอื่นที่ **รู้แค่รหัสพนักงาน** ต้อง **login ไม่ได้** (โดยเฉพาะจากมือถือส่วนตัว) |
| **สถานะโค้ดวันนี้** | Login มาตรฐาน `uname` + password → Sanctum token; มี fast restore session; ยัง **ไม่มี** IMEI login / device binding / PIN / quick login API |

> **การตัดสินใจ 2026-06-08:** ใช้แนว **IMEI binding + ตั้งค่าจากหน้าพนักงาน** แทนแผน device binding แบบ generic ใน §4.2 — รายละเอียดครบใน [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md). แผน PIN (§4.1) และสแกนบัตร (§4.3) ยังเป็นทางเลือกเสริมภายหลัง.

---

## 2. หลักการสำคัญ (อ่านก่อนตัดสินใจ)

> **รหัสพนักงานอย่างเดียว บนมือถือใดก็ได้ = ไม่ปลอดภัย**  
> รหัสมักเห็นบนบัตร / จำได้ / บอกกัน — ถ้า server รับแค่รหัส ใครรู้ก็เป็นเขา

ดังนั้นเป้าหมายจริงคือ **ลด friction ตอนใช้งานจริง** ไม่ใช่ “ตัดรหัสผ่านโดยไม่มีอะไรมาแทน”

สิ่งที่ต้องผูกเพิ่ม (เลือกอย่างน้อยหนึ่งอย่าง):

- เครื่องที่ลงทะเบียนแล้ว (device binding)
- บัตร / QR ที่ถืออยู่ (physical factor)
- PIN สั้นหรือ biometrics บนเครื่องที่ไว้ใจได้
- บริบท (role, เวลา, สถานที่) — ใช้เสริม ไม่พออย่างเดียว

** enforce ต้องอยู่ฝั่ง server** (แนวเดียวกับ GPS / check-in / remote config) — ห้ามตรวจแค่ในแอป

---

## 3. สิ่งที่ระบบมีอยู่แล้ว (ใช้ต่อได้)

| ส่วน | รายละเอียด |
|------|------------|
| Auth | `POST api/auth/login`, Sanctum token, `GET api/auth/getUserLogin` |
| Token storage | `TokenSecureStore` (encrypted) + fast restore หลังเปิดแอป |
| ข้อมูลพนักงาน | `tb_user`: `uname`, `user_code`, `qrcode` |
| สแกน QR | flow มีในแอป (เช็คอินหน้างาน ฯลฯ) |
| สิทธิ์ mobile | `tb_roles.allow_mobile_login`, `User::canLoginMobile()` |
| Remote config | `GET /api/mobile/config` — เปิด/ปิด feature ต่อระบบได้ |
| Security roadmap | S4.2 re-auth PIN/biometrics — ยังไม่ implement |

---

## 4. แนวทางที่พิจารณาแล้ว

### 4.1 Session ยาว + ปลดล็อกเร็ว (PIN / ลายนิ้ว)

| รายการ | รายละเอียด |
|--------|------------|
| Flow | Login เต็มครั้งแรก (รหัส + รหัสผ่าน) → กลางวันเปิดแอปเข้า Home / ใส่ PIN 4–6 หลัก หรือ biometric |
| ข้อดี | ได้ผลเร็ว ใช้ token + secure storage ที่มี; ความเสี่ยงต่ำ |
| ข้อจำกัด | ยังต้อง login เต็มเป็นระยะ; มือถือหลุดต้องมี timeout / revoke |
| เหมาะเมื่อ | มือถือประจำตัว / ประจำรถ; อยากเร็วโดยไม่เปลี่ยน model มาก |

### 4.2 Device binding + กรอกแค่รหัสพนักงาน ⭐ แนะนำถ้าต้องการ “รหัสอย่างเดียว”

| รายการ | รายละเอียด |
|--------|------------|
| Flow | ครั้งแรก: รหัส + รหัสผ่าน → ลงทะเบียน `device_id` กับ user → ครั้งถัดไป: รหัสพนักงาน + เช็ค device ตรง |
| ข้อดี | เร็วใกล้ความต้องการ; รู้รหัสอย่างเดียวบนเครื่องอื่น login ไม่ได้; audit ได้ |
| ข้อจำกัด | ต้องมีนโยบายมือถือ; หน้า admin ถอดการผูกเครื่อง |
| เหมาะเมื่อ | เครื่องบริษัท / 1 คน 1 เครื่อง (หรือมีกติกาสลับกะชัด) |

### 4.3 สแกนบัตรพนักงาน (QR) แทนพิมพ์รหัส

| รายการ | รายละเอียด |
|--------|------------|
| Flow | เปิดแอป → สแกน QR บนบัตร → server ตรวจ `qrcode` (+ optional device binding) |
| ข้อดี | เร็วกว่าพิมพ์; รู้เลขรหัสอย่างเดียว login ไม่ได้; สอดคล้องงานสแกนในภาคสนาม |
| ข้อจำกัด | ต้องถือบัตร; QR ต้องออกแบบให้ revoke/rotate ได้ |
| เหมาะเมื่อ | มีบัตร QR มาตรฐานอยู่แล้ว |

### 4.4 Quick login เฉพาะ role + จำกัดบริบท (เสริม ไม่พออย่างเดียว)

- เปิดจาก remote config เฉพาะ role คนขับ
- จำกัดช่วงเวลา / rate limit / audit log
- **ต้องคู่กับ 4.2 หรือ 4.3** — ไม่ควร standalone

---

## 5. สิ่งที่ไม่ควรทำ

- รับแค่รหัสพนักงานจาก **มือถือใดก็ได้** โดยไม่ผูกเครื่อง / บัตร / PIN
- เก็บรหัสผ่านในแอป หรือ auto-fill แบบ plain text
- QR ค่าคงที่เดาได้ (เช่น แค่ `user_code`) โดยไม่ verify + revoke ฝั่ง server
- ตรวจสอบความปลอดภัยแค่ใน Flutter — ต้อง enforce ที่ API เสมอ

---

## 6. แผนเฟสที่แนะนำ (เมื่อตัดสินใจ implement)

| เฟส | ขอบเขต | ผลที่ได้ | ความพยายามโดยประมาณ |
|-----|--------|----------|---------------------|
| **1** | Session ยาว + PIN หรือ biometric ปลดล็อกหลัง login เต็ม | ลด login ซ้ำมากภายในวัน/กะ | ต่ำ–กลาง |
| **2** | Device binding + quick login (รหัส หรือสแกนบัตร) + API + admin ถอดเครื่อง | ตรง requirement “เร็ว + คนอื่นเอารหัสไปใช้ไม่ได้” | กลาง |
| **3** | Remote config เปิด quick login ต่อ role + audit + revoke จากหลังบ้าน | ควบคุม rollout / ปิดฉุกเฉิน | ต่ำ (ต่อจาก remote config ที่มี) |

**ถ้าเลือกได้ชุดเดียว:** เฟส **2 (device binding)** + **สแกนบัตรหรือ PIN บนเครื่องที่ผูกแล้ว**

---

## 7. คำถามธุรกิม (ต้องตอบก่อน implement)

ใช้ตารางด้านล่างบันทึกคำตอบเมื่อประชุมตัดสินใจ

| # | คำถาม | คำตอบ (ว่างไว้) | หมายเหตุ |
|---|--------|-----------------|----------|
| Q1 | มือถือที่ใช้งานเป็น **เครื่องบริษัทติดรถ** หรือ **เครื์องส่วนตัว** หรือผสม? | | กำหนดได้ว่าต้อง device binding หรือไม่ |
| Q2 | **1 คน 1 เครื่อง** หรือ **หลายคนใช้เครื่องเดียว** (สลับกะ)? | | สลับกะ → binding แบบ “เครื่อง+PIN ต่อคน” หรือ logout บังคับทุกกะ |
| Q3 | บัตรพนักงานมี **QR มาตรฐาน** อยู่แล้วหรือยัง? ใช้ field `qrcode` ในระบบได้เลยไหม? | | ถ้ามี → เน้นแนวสแกนบัตร |
| Q4 | ยอมรับ **PIN 4–6 หลัก** หลังกรอกรหัส / สแกนได้ไหม (เร็วกว่ารหัสผ่าน)? | | คู่กับ S4.2 ใน security checklist |
| Q5 | ถ้ามือถือหาย — ต้อง **revoke session / ถอดเครื่อง** จากหลังบ้านภายในกี่นาที? | | กำหนด SLA + ใครมีสิทธิ revoke |
| Q6 | Role ไหนบ้างที่อนุญาต **quick login** (เช่น เฉพาะคนขับ)? | | map กับ `allow_mobile_login` / role ใหม่ |
| Q7 | ยังต้อง **รหัสผ่านเต็ม** เป็นระยะไหม (เช่น ทุก 7 วัน / ทุกครั้งที่ admin reset)? | | ลดความเสี่ยง session/PIN รั่วระยะยาว |
| Q8 | ต้องการ **บันทึก audit** (เวลา, รหัส, device, IP) ระดับไหน? | | compliance / สอบสวนเมื่อมีปัญหา |

---

## 8. งานเทคนิคคร่าวๆ (เมื่ออนุมัติเฟส — ยังไม่ทำ)

### 8.1 Backend (ตัวอย่าง scope)

- ตาราง `mobile_device_registrations` (user_id, device_fingerprint, ลงทะเบียนเมื่อ, revoked_at)
- `POST api/auth/login` แบบ quick (รหัส + device proof) หรือ endpoint แยก
- `POST api/auth/register-device` หลัง login เต็มครั้งแรก
- Admin: ถอดการผูกเครื่อง / revoke token ทั้งหมดของ user
- Remote config: `mobile_quick_login_enabled`, `mobile_quick_login_roles`, ฯลฯ
- Audit log การ login แบบ quick

### 8.2 Flutter (ตัวอย่าง scope)

- สร้าง/เก็บ device id ใน secure storage
- หน้า login โหมด “เร็ว” vs “เต็ม” ตาม config + สถานะ binding
- PIN / local_auth (optional เฟส 1)
- ไม่เก็บ password; logout ล้าง binding ตามนโยบาย

### 8.3 Web admin

- รายการเครื่องที่ผูกต่อ user; ปุ่ม revoke
- (Optional) เปิด quick login ใน `/settings/mobile` แท็บใหม่หรือแท็บ demo/field

---

## 9. เกณฑ์ตัดสินใจ (Decision checklist)

- [ ] ตอบคำถาม Q1–Q8 ครบ
- [ ] เลือกเฟสเริ่ม (แนะนำ: 1 แล้วค่อย 2 หรือข้ามไป 2 ถ้า device binding ชัด)
- [ ] ยืนยันว่า **ไม่** เปิด “รหัสอย่างเดียวบนมือถือใดก็ได้”
- [ ] อัปเดต [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md) S4.2 เมื่อมี PIN/biometric
- [ ] อัปเดต [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) เมื่อมี endpoint ใหม่
- [ ] UAT กับคนขับจริง 1–2 สายงานก่อน rollout ทั้งองค์กร

---

## 10. บันทึกการตัดสินใจ (เติมภายหลัง)

| วันที่ | ผู้ตัดสินใจ | สรุปที่เลือก | หมายเหตุ |
|--------|-------------|--------------|----------|
| 2026-06-08 | ลูกค้า / ทีม | **Login หลักด้วย IMEI** + admin ตั้ง IMEI/โหมด login จาก **ผู้ใช้และสิทธิ์** + ปุ่มสลับ username บนแอป | Spec: [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md) |

---

## 11. ประวัติเอกสาร

| วันที่ | รายการ |
|--------|--------|
| 2026-06-04 | ร่างแรก — สรุปจากการวิเคราะห์ quick login สำหรับคนขับ (ยังไม่ implement) |
| 2026-06-08 | อ้างอิง requirement IMEI login ที่ล็อกแล้ว — แทน device binding แบบ generic |
