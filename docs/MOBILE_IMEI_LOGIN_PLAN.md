# แผนพัฒนา — ล็อกอินแอปมือถือด้วย IMEI

เอกสาร **ลำดับงาน implement** คู่กับ [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md)

**อัปเดต:** 2026-06-08  
**สถานะ:** แผนล็อกแล้ว — ยังไม่เริ่ม code

---

## 1. หลักการจัดลำดับ

| หลักการ | เหตุผล |
|---------|--------|
| **Backend ก่อน Flutter** | enforce อยู่ server — แอปเรียก API ที่ทดสอบได้ด้วย Postman/curl ก่อน |
| **Migration ก่อนทุกชั้น** | ไม่มีคอลัมน์ → ไม่ validate / ไม่ bind IMEI |
| **หน้า `/users` ก่อนหรือคู่ Flutter** | admin ต้องใส่ IMEI ได้ก่อน UAT บนเครื่องจริง |
| **แยก PR ตามเฟส** | review ง่าย rollback ชัด — ไม่รวม migration + UI + แอปใน commit เดียว |
| **UAT ทีละสายงาน** | rollout ผ่าน remote config (ถ้าต้องการ) หลัง core ผ่าน |

---

## 2. ภาพรวมเฟส

```mermaid
flowchart LR
    P0[Phase 0<br/>Spike IMEI] --> P1[Phase 1<br/>DB + Model]
    P1 --> P2[Phase 2<br/>API Auth]
    P1 --> P3[Phase 3<br/>Web Users]
    P2 --> P4[Phase 4<br/>Flutter Login]
    P3 --> P4
    P4 --> P5[Phase 5<br/>QA + UAT]
    P5 --> P6[Phase 6<br/>Rollout optional]
```

| เฟส | ชื่อ | ผลลัพธ์ที่ได้ | ประมาณ |
|-----|------|----------------|--------|
| **0** | Spike อ่าน IMEI | รู้ package / permission / fallback Android | 0.5–1 วัน |
| **1** | Database + Model | คอลัมน์ `tb_user`, enum mode, unique IMEI | 0.5 วัน |
| **2** | API `login-imei` | endpoint + ตรวจ mode ใน login เดิม + PHPUnit | 1–2 วัน |
| **3** | Web ผู้ใช้และสิทธิ์ | ฟอร์ม / show / ล้าง IMEI | 1–1.5 วัน |
| **4** | Flutter login UI | โหมด IMEI + สลับ username + เรียก API | 1.5–2 วัน |
| **5** | ทดสอบ + UAT | checklist acceptance + คนขับจริง 1–2 สาย | 1–2 วัน |
| **6** | Rollout (ทางเลือก) | flag remote config, audit log เต็ม | 0.5–1 วัน |

**รวมโดยประมาณ:** 6–9 วันทำการ (1 dev full-stack) — ไม่รวม iOS onboarding แยกถ้าต้องใช้จริงรอบแรก

---

## 3. Phase 0 — Spike อ่าน Device ID (Flutter + Android)

**เป้า:** ยืนยันว่าอ่าน IMEI / fallback ได้บนเครื่องเป้าหมาย ก่อนล็อก API

| # | งาน | ไฟล์ / หมายเหตุ |
|---|-----|-----------------|
| 0.1 | เลือก package (เช่น `device_info_plus` + สำหรับ IMEI อาจ `flutter_device_imei` หรือ platform channel) | ตรวจ Play policy + min SDK |
| 0.2 | POC อ่านค่าบน Android จริง / emulator | บันทึกค่าที่ได้ vs ที่ admin จะใส่ |
| 0.3 | กำหนด fallback ถ้า IMEI ว่าง (Android 10+, permission ไม่ให้) | ใช้รหัสเครื่องใน field เดียวกับ iOS หรือแจ้ง admin |
| 0.4 | iOS: แสดง「รหัสเครื่อง」บนหน้า login/debug ให้ copy | ไม่ใช้ IMEI จริง — ดู requirement §4.3 |

**Exit criteria:** ได้ `device_id` string นิ่งบนเครื่องทดสอบอย่างน้อย 1 เครื่อง Android

**PR แยก:** optional — อาจรวมใน Phase 4 ถ้า spike สั้น

---

## 4. Phase 1 — Database + Model

**เป้า:** เก็บ IMEI และโหมด login ต่อ user

| # | งาน | รายละเอียด |
|---|-----|------------|
| 1.1 | Migration | เพิ่มบน `tb_user`: `mobile_device_id` (nullable, unique), `mobile_login_mode` (default `both`), `mobile_device_note` (nullable) |
| 1.2 | Model | `MyUser` / `User` — `$fillable`, cast, helper `mobileLoginMode(): string` |
| 1.3 | Constant / enum | ค่า `imei`, `username`, `both` — ใช้ร่วม validation |
| 1.4 | Seeder (dev) | user ทดสอบ driver 1 คน + IMEI จำลอง |

**ไฟล์หลัก:**

- `database/migrations/xxxx_add_mobile_device_fields_to_tb_user.php`
- `app/Models/MyUser.php`, `app/Models/User.php`

**Exit criteria:** `php artisan migrate` ผ่าน; unique index กัน IMEI ซ้ำ

**PR:** `feat(db): mobile device id and login mode on tb_user`

---

## 5. Phase 2 — API Authentication

**เป้า:** server รับ login ด้วย IMEI และบล็อกช่องทางผิดโหมด

### 5.1 Refactor ร่วม (แนะนำก่อน endpoint ใหม่)

| # | งาน |
|---|-----|
| 2.0 | แยก logic สร้าง response login จาก `AuthController::login` เป็น method/service เช่น `buildMobileLoginResponse(User $gateUser, MyUser $userModel)` — ใช้ซ้ำทั้ง password และ IMEI |

**ไฟล์:** `app/Http/Controllers/Api/AuthController.php` หรือ `app/Services/Mobile/MobileAuthService.php`

### 5.2 Endpoint ใหม่

| # | งาน | รายละเอียด |
|---|-----|------------|
| 2.1 | Route | `POST /api/auth/login-imei` ใน `routes/api.php` (public, throttle เช่น 30/min) |
| 2.2 | `loginImei(Request)` | รับ `device_id`, `device_platform`; ค้น user ที่ `mobile_device_id` ตรง |
| 2.3 | ตรวจเงื่อนไข | inactive, maintenance, `canLoginMobile()`, `mobile_login_mode` ∈ {`imei`,`both`}, device_id ไม่ว่าง |
| 2.4 | แก้ `login()` เดิม | หลัง password ถูก — ถ้า `mobile_login_mode === 'imei'` → 401 + ข้อความไทย |
| 2.5 | Log | บันทึก `login_method=imei|password` ใน channel ที่มีอยู่ (อย่างน้อย `Log::info` / mobile log) |

**ข้อความ error:** ตาม requirement §5.2

### 5.3 Tests

| # | งาน |
|---|-----|
| 2.6 | `tests/Feature/Api/MobileImeiLoginTest.php` — ครอบคลุม: success, IMEI ไม่ลงทะเบียน, mode username only, mode imei ห้าม password, inactive, no mobile role |

**Exit criteria:** PHPUnit ผ่าน; ทดสอบ curl/Postman ได้ token เหมือน login ปกติ

**PR:** `feat(api): POST auth/login-imei and enforce mobile_login_mode`

**พึ่งพา:** Phase 1

---

## 6. Phase 3 — Web ผู้ใช้และสิทธิ์

**เป้า:** admin ตั้ง IMEI / โหมด / ล้าง binding จาก `/users`

| # | งาน | รายละเอียด |
|---|-----|------------|
| 3.1 | Validation | `UserController@store` / `@update` — IMEI 15 หลัก (หรือ alphanumeric สำหรับ iOS code), unique ยกเว้น user ปัจจุบัน |
| 3.2 | Create form | section 「มือถือ / ล็อกอินแอป」 — ใช้ partial ร่วม |
| 3.3 | Edit form | `users/partials/edit-form-fields.blade.php` + create |
| 3.4 | Show | แสดง IMEI (mask), mode, หมายเหตุ |
| 3.5 | ล้าง IMEI | route `POST users/{user}/clear-mobile-device` หรือ field ว่าง + (optional) revoke Sanctum tokens |
| 3.6 | Index (optional) | คอลัมน์ไอคอน「ผูกเครื่องแล้ว」ในตาราง |

**ไฟล์หลัก:**

- `app/Http/Controllers/UserController.php`
- `resources/views/users/partials/form-mobile-login.blade.php` (ใหม่)
- `resources/views/users/partials/show-main.blade.php`

**Exit criteria:** บันทึก IMEI ได้; IMEI ซ้ำ error; ล้างแล้ว DB ว่าง

**PR:** `feat(users): mobile IMEI and login mode in staff admin`

**พึ่งพา:** Phase 1 (Phase 2 ไม่ blocking — แต่ควร merge Phase 2 ก่อน UAT end-to-end)

**ทำคู่ Phase 2 ได้:** หลัง Phase 1 — คนละ PR

---

## 7. Phase 4 — Flutter Login

**เป้า:** UX ตาม requirement §4 — IMEI เป็นหลัก + ปุ่มสลับ username

| # | งาน | รายละเอียด |
|---|-----|------------|
| 4.1 | `login_imei.dart` | อ่าน device id, เรียก `api/auth/login-imei` ผ่าน `Services.postData` / `AppApiClient` |
| 4.2 | State โหมด | enum `_LoginMode { imei, username }` ใน `login.dart` |
| 4.3 | UI IMEI | หน้า default: loading / ปุ่ม「เข้าใช้งาน」+ ข้อความ error |
| 4.4 | UI สลับ | ปุ่ม「ล็อกอินด้วยชื่อผู้ใช้」→ ฟอร์มเดิม; ลิงก์กลับโหมด IMEI |
| 4.5 | Flow เปิดแอป | หลัง `checkToken` ไม่สำเร็จ → ลอง auto `login-imei` (ไม่ loop ถ้า user กดสลับ username) |
| 4.6 | Android manifest | `READ_PHONE_STATE` + rationale ถ้าจำเป็น |
| 4.7 | iOS | แสดงรหัสเครื่องให้ copy (login หรือ debug) |
| 4.8 | Tests | `test/login_imei_flow_test.dart` — mock HTTP; widget test ปุ่มสลับ |

**ไฟล์หลัก:**

- `mobile_app/lib/login/login.dart`
- `mobile_app/lib/login/login_imei.dart` (ใหม่)
- `mobile_app/lib/login/login_auth.dart` (ใช้ร่วม parse response)
- `mobile_app/lib/login/login_form_ui.dart` (เพิ่ม widget โหมด IMEI ถ้าแยก)

**Exit criteria:** บน staging — admin ใส่ IMEI → เปิดแอปเข้า Home; สลับ username ได้; mode ผิด server ตอบชัด

**PR:** `feat(mobile): IMEI login with username fallback UI`

**พึ่งพา:** Phase 2 (API) + Phase 3 (มี IMEI ใน DB สำหรับทดสอบ)

---

## 8. Phase 5 — QA, UAT, เอกสาร

| # | งาน | รายละเอียด |
|---|-----|------------|
| 5.1 | Acceptance | ติ๊ก checklist ใน [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md) §8 |
| 5.2 | Regression | login เดิม username ยังได้ (user mode `both` / `username`); restore session; logout |
| 5.3 | Security | rate limit login-imei; ล้าง IMEI แล้ว token เก่า (ถ้า implement revoke) |
| 5.4 | UAT | คนขับ 1–2 สาย — มอบมือถือ → admin ใส่ IMEI → ใช้งานวัน → เปลี่ยนเครื่อง |
| 5.5 | อัปเดต docs | `MOBILE_API_CONTRACT`, checklist §B, `USER_MANAGEMENT_SYSTEM` สถานะ implement แล้ว |

**Exit criteria:** UAT ลงนาม / ไม่มี blocker; checklist §8 ครบ

---

## 9. Phase 6 — Rollout (ทางเลือก หลัง UAT)

เชื่อม [`MOBILE_REMOTE_CONFIG_PLAN.md`](./MOBILE_REMOTE_CONFIG_PLAN.md):

| # | งาน | รายละเอียด |
|---|-----|------------|
| 6.1 | Key `mobile_imei_login_enabled` | default `true` หลัง UAT; ปิดฉุกเฉินได้จาก `/settings/mobile` |
| 6.2 | Public config | ส่ง flag ใน `GET /api/mobile/config` — แอปข้าม auto IMEI ถ้าปิด |
| 6.3 | Audit table (optional) | `tb_user_mobile_device_audit` — ใครเปลี่ยน IMEI เมื่อไหร่ |
| 6.4 | Revoke tokens | เมื่อล้าง IMEI → revoke Sanctum tokens ของ user |

**ไม่ blocking MVP** — ทำหลัง Phase 5 ถ้าต้องการควบคุม rollout

---

## 10. ลำดับ PR / Merge ที่แนะนำ

```
PR-1  Phase 1   migration + model
PR-2  Phase 2   API + Feature tests          ← merge หลัง PR-1
PR-3  Phase 3   Web users admin              ← merge หลัง PR-1 (parallel กับ PR-2 ได้)
PR-4  Phase 4   Flutter                      ← merge หลัง PR-2 + PR-3
PR-5  Phase 5   fixes จาก UAT (ถ้ามี)
PR-6  Phase 6   remote config + audit (optional)
```

**อย่า merge PR-4 ก่อน PR-2** — แอปจะเรียก endpoint ที่ยังไม่มี

---

## 11. สิ่งที่ทำคู่ขนานได้

| งาน A | งาน B | เงื่อนไข |
|-------|-------|---------|
| Phase 2 API | Phase 3 Web | ทั้งคู่ใช้ schema เดียวจาก Phase 1 |
| Phase 0 Spike | Phase 1 Migration | คนละคนหรือคนเดียวทำต่อเนื่อง |
| เขียน Feature test | เขียน Flutter widget test | หลัง API contract ล็อก |

---

## 12. ความเสี่ยงและแผน B

| ความเสี่ยง | ผลกระทบ | แผน B |
|-----------|---------|-------|
| Android อ่าน IMEI ไม่ได้ (permission / รุ่น) | ไม่ auto login | ใช้「รหัสเครื่อง」แบบ iOS; admin copy จากแอป |
| IMEI spoof | คนรู้ IMEI อาจลอง login | rate limit + revoke เร็ว; อนาคต PIN บนเครื่อง (quick login plan §4.1) |
| user เก่า mode default `both` | พฤติกรรมเหมือนเดิม | ไม่กระทบจน admin ตั้ง `imei` + ใส่ IMEI |
| iOS ไม่ใช้รอบแรก | ขับรถใช้ Android อย่างเดียว | Phase 4 ทำ Android ก่อน; iOS แสดงรหัสเครื่องใน Phase 5.5 |

---

## 13. Checklist ติดตาม (copy ไป tick)

### Phase 1
- [ ] Migration `mobile_device_id`, `mobile_login_mode`, `mobile_device_note`
- [ ] Model + unique validation

### Phase 2
- [ ] Refactor shared login response
- [ ] `POST /api/auth/login-imei`
- [ ] Block password login when mode = `imei`
- [ ] Feature tests

### Phase 3
- [ ] Form create/edit section มือถือ
- [ ] Show + mask IMEI
- [ ] ล้าง IMEI

### Phase 4
- [ ] อ่าน device id
- [ ] UI โหมด IMEI + สลับ username
- [ ] Auto login หลังเปิดแอป
- [ ] Flutter tests

### Phase 5
- [ ] Acceptance §8 ครบ
- [ ] UAT คนขับ

### Phase 6 (optional)
- [ ] `mobile_imei_login_enabled` remote config
- [ ] Audit / revoke token

---

## 14. ประวัติเอกสาร

| วันที่ | รายการ |
|--------|--------|
| 2026-06-08 | แผนพัฒนาเฟส 0–6, ลำดับ PR, ความเสี่ยง, checklist |
