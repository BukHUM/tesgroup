# แผนตั้งค่าแอปมือถือจากหลังบ้าน (Remote Mobile Config)

เอกสารอ้างอิงการตั้งค่าแอปมือถือจากหลังบ้าน (Remote Mobile Config)

**อัปเดต:** 2026-06-04  
**สถานะ:** Phase 1–3 implement แล้ว (Phase 4 บางส่วน / TTL sync ยังไม่ทำ)

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา endpoint มือถือ |
| [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) | แผนรีวิวและ refactor แอป |
| [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) | baseline ประสิทธิภาพ |
| [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md) | นโยบาย cache / KPI |
| [`USER_ACCOUNTS.md`](./USER_ACCOUNTS.md) | บัญชีและบทบาท |
| [`MOBILE_QUICK_LOGIN_PLAN.md`](./MOBILE_QUICK_LOGIN_PLAN.md) | แผน quick login — ตัดสินใจใช้ IMEI (ดู [`MOBILE_IMEI_LOGIN_PLAN.md`](./MOBILE_IMEI_LOGIN_PLAN.md)) |
| [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md) | Requirement login ด้วย IMEI |
| [`MOBILE_IMEI_LOGIN_PLAN.md`](./MOBILE_IMEI_LOGIN_PLAN.md) | แผนพัฒนา implement ตามลำดับ |
| [`MOBILE_ROLE_DASHBOARD_PLAN.md`](./MOBILE_ROLE_DASHBOARD_PLAN.md) | แผน Home/Dashboard มือถือตาม role + เมนูต่อ role |

---

## 1. คำถามและคำตอบสรุป

| คำถาม | คำตอบ |
|--------|--------|
| **หลังบ้านเว็บตั้งค่า mobile ได้มั้ย?** | **ได้** — มีรากฐาน `tb_app_settings`, หน้า `/settings`, mobile API อยู่แล้ว |
| **Demo mode กดทดสอบทุกฟังก์ชันได้มั้ย?** | **ได้** — เปิดจาก `/settings/mobile` + โหมดฝึกอบรมรายคน (ไม่ต้องพึ่ง Admin เป็นทางหลัก) |
| **ต้องทำอะไรเพิ่ม?** | Remote config API + หน้าเว็บ + Flutter client + **enforce ฝั่ง server** |

---

## 2. สถานะปัจจุบันใน repo

### 2.1 สิ่งที่มีแล้ว (ใช้ต่อได้)

| ส่วน | รายละเอียด | อ้างอิงโค้ด |
|------|------------|-------------|
| **Key-value settings** | เก็บใน DB + cache 1 ชม. | `AppSettingService`, ตาราง `tb_app_settings` |
| **หน้า Settings บนเว็บ** | สิทธิ์ `settings` | `SettingsController`, `/settings` |
| **เวอร์ชันแอป** | ส่ง `appver` ทุก response หลัก | `AuthController::getAppVersion()`, `tb_appversion` |
| **Super user มือถือ** | Admin bypass GPS / check-in gate / รายการขนส่งทั้งหมด | `mobile_super_user` — proximity & สายงาน ใช้หลังบ้านเท่านั้น |
| **สิทธิ์ login mobile ต่อ role** | เปิด/ปิดตามบทบาท | `tb_roles.allow_mobile_login` |
| **Master sync** | ดึงข้อมูล master หลัง login | `GET /api/mobile/sync/master-data` |
| **Mobile logging** | ส่ง log ไป server | `POST /api/mobile/logs` |

### 2.2 สิ่งที่เคย hardcode — ตอนนี้ดึงจาก remote config แล้ว

| พฤติกรรม | แหล่งค่า | ที่อยู่ |
|----------|----------|---------|
| บังคับ GPS | `mobile_require_gps` + bypass flags | `MobileAppPolicy`, `gps_requirement.dart` |
| รัศมีเช็คอินหน้า รพ. | `mobile_hospital_checkin_radius_km` | `MobileAppPolicy`, `hospital_proximity.dart` |
| ไม่เช็คอิน → ล็อกเมนู | `mobile_checkin_stale_hours` + bypass check-in gate | `MobileAppPolicy`, `home_checkin_gate.dart` |
| Bypass proximity / สายงาน | หลังบ้าน `/settings/mobile` (demo global, training รายคน, bypass toggles) | `MobileAppPolicy`, `GET /api/mobile/config` |
| Mock QR (debug) | `--dart-define=ALLOW_MOCK_QR` | `Services.runOnMobliePhone` |

### 2.3 Demo / bypass วันนี้ทำงานอย่างไร

ตั้งค่าจาก **หลังบ้าน** (`/settings/mobile`) หรือ **โหมดฝึกอบรมรายคน** (หน้าแก้ไขพนักงาน) → แอปดึง `GET /api/mobile/config` → `MobileAppPolicy` ควบคุม:

- บังคับ GPS / ข้าม GPS
- ล็อกเมนูเมื่อไม่สแกนเข้างาน / ข้าม gate
- กรองรายการ รพ. ตามสายงาน / ข้าม scope
- ตรวจระยะ proximity ก่อนเช็คอินหน้างาน (client + server enforce)

**หมายเหตุ:** บัญชี Admin (`mobile_super_user`) ยัง bypass **GPS, check-in gate และ employee transaction scope** ได้ — แต่ **proximity / สายงาน** ต้องเปิดจาก `/settings/mobile` หรือโหมดฝึกอบรมรายคน

---

## 3. แนวทางที่แนะนำ: Remote Mobile Config

### 3.1 ภาพรวม

```
[หน้า Settings บนเว็บ]
        ↓ บันทึก
[tb_app_settings]  key เช่น mobile_*  หรือ mobile_config (JSON)
        ↓ อ่าน
[GET /api/mobile/config]  (+ config_version / updated_at)
        ↓
[Flutter MobileConfig]  cache ใน SharedPreferences / memory
        ↓
[UI + business rules]     และ  [Laravel controllers enforce กฎเดียวกัน]
```

### 3.2 หลักการสำคัญ

1. **อย่า trust client อย่างเดียว** — ค่า demo / bypass ต้อง server รู้และ log
2. **แยก environment** — demo mode บน production ต้องมี guard (whitelist user / ปิด default)
3. **Cache invalidation** — ส่ง `config_version` หรือ `updated_at` ให้แอป refresh หลัง admin เปลี่ยนค่า
4. **อย่าใส่ secret ใน config** — ไม่ส่ง API key, token, password ไปแอป
5. **Demo ≠ Super Admin** — Admin วันนี้เห็นทุกอย่าง; demo ควรจำกัดกว่า (เช่น อ่านได้ทุกที่ แต่บันทึก sandbox)

---

## 4. รายการตั้งค่าที่แนะนำ (Config Catalog)

### 4.1 กลุ่ม A — โหมดทดสอบ / ความปลอดภัย (ลำดับความสำคัญสูง)

| Key (เสนอ) | ประเภท | คำอธิบาย | Default (เสนอ) |
|------------|--------|----------|----------------|
| `mobile_demo_mode_enabled` | bool (global) | เปิดโหมดทดสอบระบบ (staging) | `false` |
| `mobile_demo_bypass_gps` | bool | ข้ามบังคับ GPS | `true` เมื่อเปิด demo |
| `mobile_demo_bypass_proximity` | bool | ข้ามระยะ รพ. และโรงกำจัด | `true` เมื่อเปิด demo |
| `mobile_demo_bypass_checkin_gate` | bool | ข้ามล็อกเมนูเมื่อไม่เช็คอิน | `true` เมื่อเปิด demo |
| `mobile_demo_bypass_backlog_gate` | bool | ข้ามบังคับเคลียร์งานค้าง | `false` |
| `mobile_demo_bypass_scheduled_due_gate` | bool | ข้ามบังคับเคลียร์ตามกำหนด | `false` |
| `mobile_demo_bypass_work_route_scope` | bool | **เลิกใช้** — Demo Mode ไม่ขยายทุกสายงานแล้ว (Super Admin ยังเห็นทั้งหมด) | `false` |
| `mobile_demo_bypass_hardware_scan` | bool | ข้ามกล้อง / mock QR | `true` เมื่อเปิด demo |
| `mobile_demo_bypass_manual_weight` | bool | กรอกน้ำหนักมือ | `true` เมื่อเปิด demo |
| `mobile_demo_bypass_departure_prereqs` | bool | ข้ามเงื่อนไขก่อนเดินทาง | `true` เมื่อเปิด demo |
| `mobile_demo_bypass_tank_qr` | bool | ข้ามตรวจ QR ถังที่ รพ. (demo override) | `true` เมื่อเปิด demo |
| `mobile_demo_force_sign_modes_none` | bool | บังคับ sign modes เป็น none | `false` |
| `mobile_demo_bypass_end_day_equipment` | bool | ข้ามบังคับคืนอุปกรณ์ก่อนจบวัน | `false` |
| `mobile_maintenance_enabled` | bool | ปิด login mobile + ข้อความ | `false` |
| `mobile_maintenance_message` | string | ข้อความแจ้งปิดระบบ | — |
| `mobile_min_app_version` | string | เวอร์ชันขั้นต่ำ (เสริม `appver`) | จาก `tb_appversion` |
| `mobile_force_update_message` | string | ข้อความบังคับอัปเดต | — |
| `mobile_client_logging_enabled` | bool | เปิดส่ง log ไป server | `true` |

**Per-user (เสนอเพิ่มคอลัมน์หรือ flag บน `tb_user`):**

| ฟิลด์ | คำอธิบาย |
|-------|----------|
| `mobile_training_mode` | ผู้ใช้คนนี้อยู่โหมดฝึกอบรม (รวมกับ global demo) |

### 4.2 กลุ่ม B — กฎการทำงานภาคสนาม

| Key (เสนอ) | ประเภท | คำอธิบาย | ค่าปัจจุบันในโค้ด |
|------------|--------|----------|-------------------|
| `mobile_require_gps` | bool | บังคับ GPS | `true` (ยกเว้นเมื่อ bypass จาก config) |
| `mobile_hospital_checkin_radius_km` | float | รัศมีเช็คอิน รพ. | `1.0` |
| `mobile_checkin_stale_hours` | int | ชม. ไม่เช็คอิน → ล็อกเมนู | `15` |
| `mobile_driver_location_interval_sec` | int | ช่วงส่งพิกัดขณะขับรถ | ~`90` |
| `mobile_line_departure_enabled` | bool | เปิดปุ่ม/flow LINE departure | `true` |

### 4.3 กลุ่ม C — ประสบการณ์ / ประสิทธิภาพ

| Key (เสนอ) | ประเภท | คำอธิบาย |
|------------|--------|----------|
| `mobile_master_sync_ttl_hours` | int | TTL ก่อน sync master ใหม่ |
| `mobile_hos_list_per_page` | int | จำนวนรายการต่อหน้า hos/fac |
| `mobile_show_environment_banner` | bool | แสดง banner Staging/Demo |
| `mobile_environment_banner_text` | string | ข้อความ banner |

### 4.4 กลุ่ม D — Feature flags (เมนู / โมดูล)

| Key (เสนอ) | เมนูที่เกี่ยวข้อง |
|------------|------------------|
| `mobile_menu_collection_enabled` | รวมรายการเก็บขนมูลฝอย |
| `mobile_menu_factory_enabled` | รายการส่งมูลฝอยโรงงานเผา |
| `mobile_menu_checkin_prepare_enabled` | สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ |
| `mobile_menu_tank_change_enabled` | ร้องขอเปลี่ยนข้อมูลถัง |
| `mobile_menu_first_weight_enabled` | เก็บน้ำหนักถังครั้งแรก |
| *(role layer)* | ดู [`MOBILE_ROLE_DASHBOARD_PLAN.md`](./MOBILE_ROLE_DASHBOARD_PLAN.md) — เปิด/ปิด **ต่อ role** (AND กับ global) |
| `mobile_doc_a5_enabled` | เอกสาร A5 / แชร์ PNG |
| `mobile_bluetooth_print_enabled` | พิมพ์ Bluetooth (ยังปิดในแอป) |

### 4.5 กลุ่ม E — มีจากเว็บอยู่แล้ว (ไม่ต้องทำซ้ำ)

- สิทธิ์ login mobile ต่อ role → `allow_mobile_login`
- ข้อมูล user / สายงาน / รูปพนักงาน → login profile
- เวอร์ชันแอป → `tb_appversion` (อาจรวม UI ใน mobile settings)

---

## 5. API (`GET /api/mobile/config`)

### 5.1 `GET /api/mobile/config`

| หัวข้อ | การตัดสินใจ (เสนอ) |
|--------|---------------------|
| **Auth** | `auth:sanctum` — คืนค่า global + override ต่อ user (training mode) |
| **เมื่อไหร่เรียก** | หลัง login, เปิดแอบ (ถ้า `config_version` เปลี่ยน), pull-to-refresh หน้า home (optional) |
| **Response (ย่อ)** | ดู §5.2 |

**ทางเลือก:** endpoint สาธารณะเฉพาะ `maintenance` + `min_app_version` ก่อน login — ใช้ตอน maintenance mode

### 5.2 ตัวอย่าง response (ร่าง)

```json
{
  "fnsuccess": true,
  "config_version": 3,
  "updated_at": "2026-06-04T10:00:00+07:00",
  "appver": "1.0.0",
  "flags": {
    "demo_mode_active": false,
    "maintenance_enabled": false,
    "require_gps": true,
    "hospital_checkin_radius_km": 1.0,
    "checkin_stale_hours": 15,
    "show_environment_banner": false
  },
  "features": {
    "menu_collection": true,
    "menu_factory": true,
    "menu_checkin_prepare": true,
    "menu_tank_change": true,
    "menu_first_weight": true,
    "line_departure": true,
    "doc_a5": true,
    "bluetooth_print": false
  },
  "messages": {
    "maintenance": "",
    "environment_banner": "",
    "force_update": ""
  },
  "user_overrides": {
    "training_mode": false,
    "effective_demo": false
  }
}
```

**นิยาม `effective_demo`:** `global demo ON` **หรือ** `user training_mode` **หรือ** `mobile_super_user` (Admin) — ลำดับและ precedence ต้องล็อกใน spec ก่อน implement

### 5.3 Server enforcement (ต้องทำคู่กับ client)

| จุด | การ enforce |
|-----|-------------|
| Login | maintenance, min version, allow_mobile_login |
| รายการ รพ. / transaction scope | work route / driver scope (มี `MobileEmployeeTransactionScope`) |
| Check-in / mutation ใกล้ รพ. | ตรวจระยะฝั่ง server (ยังไม่ครบ — ต้องเพิ่ม) |
| Demo bypass | log + audit ทุก mutation ขณะ demo |

---

## 6. หน้าเว็บ (`/settings/mobile`)

**ตำแหน่ง:** `/settings/mobile` หรือแท็บใน `/settings`  
**สิทธิ์:** `settings` (หรือ permission ใหม่ `mobile_settings`)

### 6.1 ส่วน UI (เสนอ)

1. **โหมดทดสอบ / ฝึกอบรม** — toggle global + คำเตือน staging only  
2. **กฎภาคสนาม** — GPS, รัศมี km, ชั่วโมงเช็คอิน  
3. **Feature flags** — เปิด/ปิดเมนูหลัก  
4. **Maintenance** — ปิดแอปชั่วคราว + ข้อความ  
5. **เวอร์ชันแอบ** — ลิงก์ไป `tb_appversion` หรือตั้ง min version  
6. **Per-user training** — checkbox ในหน้าแก้ไขผู้ใช้ (`users/edit`)

---

## 7. ฝั่ง Flutter (implement แล้ว)

| งาน | รายละเอียด |
|-----|------------|
| `MobileConfig` / `MobileConfigService` | โหลด + cache + `config_version` |
| แทนที่ hardcode | `GpsRequirement`, `HospitalProximity`, `home_checkin_gate` |
| รวม policy ฝั่งแอป | อ่าน `effective_demo` + bypass flags จาก config (ไม่พึ่ง Admin เป็นทางหลัก) | `MobileAppPolicy`, `MobileConfigService` |
| Banner | แสดงเมื่อ demo / staging / maintenance |
| Feature gates | ซ่อนเมนู home ตาม `features.*` |

**จุด inject หลัง login:** `login_auth.dart` / `MyHome.initState` — โหลด config ก่อน GPS gate

---

## 8. แผน implement เป็นขั้น

### Phase 0 — เอกสาร (เสร็จแล้ว)

- [x] วิเคราะห์และสรุปในเอกสารนี้

### Phase 1 — Quick win (1–2 สปรินต์)

- [x] `GET /api/mobile/config` + keys ใน `tb_app_settings`
- [x] หน้าเว็บ toggle หลัก: demo bypass (4 ข้อ), GPS, radius km, stale hours
- [x] Flutter `MobileConfigService` + แทนที่ hardcode 3 จุด
- [x] Banner “โหมดทดสอบ” เมื่อ `effective_demo`

### Phase 2 — ความปลอดภัย

- [x] Server enforce proximity / demo ใน API mutation (`MobileMutationGuard` → check-in)
- [x] Per-user `mobile_training_mode` ในหน้า user
- [x] Audit log เมื่อบันทึกข้อมูลขณะ demo (`mobile_demo_mutation`)

### Phase 3 — Feature flags & UX

- [x] เปิด/ปิดเมนูหลักจากเว็บ (`features.menu_*`)
- [x] Maintenance mode ก่อน login (`GET /api/mobile/config/public` + block login)
- [ ] TTL sync / pagination จาก config

### Phase 4 — ระยะยาว (optional)

- [ ] Sandbox transaction (ข้อมูลทดสอบแยก production)
- [ ] A/B rollout ต่อ feature
- [x] Public config ก่อน login (maintenance only)

---

## 9. ความเสี่ยงและข้อควรระวัง

| ความเสี่ยง | การลดความเสี่ยง |
|-----------|-----------------|
| Demo บน production บันทึกข้อมูลจริง | จำกัด environment + whitelist + banner + audit |
| Client bypass แต่ server reject | enforce สองฝั่งพร้อมกันใน Phase 2 |
| แอปใช้ config เก่า | `config_version` + refresh หลัง login |
| Admin สับสน demo vs super user | เอกสาร + UI ชัดเจน + precedence ล็อก |
| ตั้งค่าเยอะเกินไป | เริ่ม Phase 1 แค่ 8–10 keys |

---

## 10. ความสัมพันธ์กับ `mobile_super_user` (Admin)

| หัวข้อ | Admin วันนี้ | Demo mode / หลังบ้าน |
|--------|--------------|-------------------|
| ที่มา | role Admin / System Admin | global toggle + per-user training |
| Bypass GPS / check-in gate | ใช่ (client + server ตาม policy) | ตั้งได้จาก `/settings/mobile` |
| Bypass proximity / สายงาน | **ไม่** — ใช้หลังบ้านเท่านั้น | demo / training / bypass toggles |
| เห็นรายการขนส่งทุกคน (employee scope) | ใช่ | ไม่เปลี่ยน — ยังเป็น Admin |
| ตั้งจากเว็บ | บางส่วน (proximity/scope ครบแล้ว) | ได้ |
| เหมาะ production | Admin จริง | **ไม่** — ใช้ staging/training |

**แนวทาง:** คง `mobile_super_user` สำหรับ Admin จริง (GPS, gate, รายการทั้งหมด); proximity & สายงาน ควบคุมจาก Settings เท่านั้น

---

## 11. ประวัติการแก้เอกสาร

| วันที่ | สรุป |
|--------|------|
| 2026-06-04 | Phase 1: `GET /api/mobile/config`, `/settings/mobile`, Flutter `MobileConfigService` + `MobileAppPolicy` |
| 2026-06-04 | Phase 2–3: `MobileMutationGuard`, `mobile_training_mode`, maintenance + menu flags, public config API |
| 2026-06-04 | เอกสาร §2.2: bypass proximity/สายงาน ใช้หลังบ้านแทน Admin-only |
| 2026-06-04 | โค้ด: Admin ไม่ auto-bypass proximity/สายงาน — ใช้ remote config + training |
