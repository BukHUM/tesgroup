# แผนงาน: Security status + settings (`/settings/security`)

- Requirement: หน้าสรุปสถานะความปลอดภัยระบบ + ตั้งค่านโยบายที่แก้ได้จากเว็บ (คู่กับ harden)
- Mockup: `docs/mockups/system-security/` (สร้างพร้อม implement — อนุมัติคู่กับแผน 19 ต.ค. 2569)
- แผนคู่ขนาน (harden เฟส): [`2026-10-19-security-hardening-phased.md`](2026-10-19-security-hardening-phased.md)
- วันที่: 19 ต.ค. 2569 · สถานะ: **อนุมัติแล้ว — implement แล้ว** (verify: `docs/qa/verification-log/2026-10-19-system-security.md`)

---

## 1. สรุปความเข้าใจ

มี endpoint `POST settings/security` และ `UpdateSecuritySettingsRequest` อยู่แล้ว แต่**ไม่ persist** (เก็บใน session) และหน้าตั้งค่าระบบ**ไม่มีการ์ด/ฟอร์ม**ความปลอดภัย — ต้องการหน้า `/settings/security` แท็บ «สถานะ» + «ตั้งค่า» ตามแบบ notifications / กฎ settings ใน AGENTS.md

**สมมติฐาน**

- สิทธิ์: `settings` (ดูและแก้)
- ค่าที่แก้ได้ → `tb_app_settings` ผ่าน `AppSettingService`
- ค่าจาก `.env` / config → แสดงสถานะอย่างเดียว ไม่มีฟอร์มบันทึก
- ยังไม่มี MFA ในระบบ → **ไม่มีกราฟ doughnut MFA** ในเฟสนี้

---

## 2. วิเคราะห์สิ่งที่มีอยู่แล้ว (ห้ามข้าม)

| สิ่งที่พบ | ไฟล์ / ตาราง | ตัดสินใจ | เหตุผล |
|---|---|---|---|
| Settings hub (การ์ด) | `resources/views/settings/index.blade.php` | ขยาย | เพิ่มการ์ด «ความปลอดภัยระบบ» |
| Security POST (session-only) | `SettingsController::updateSecurity`, route `settings.security` | ขยาย | เปลี่ยนเป็น GET หน้า + POST persist |
| Form Request | `UpdateSecuritySettingsRequest` | ขยาย | เพิ่มกฎ lockout; เก็บของเดิมที่ยังใช้ |
| App settings | `AppSettingService`, `tb_app_settings` | ใช้ซ้ำ | แหล่งความจริงของค่าที่แก้ได้ |
| Login failed events | `AuditLogRecorder::recordLoginFailed`, `tb_audit_logs.action = login_failed` | ใช้ซ้ำ | เส้นกราฟ 14 วัน + KPI |
| CSP / headers | `config/security.php`, `SecurityHeaders` | อ่านอย่างเดียวในรายงาน | ไม่แก้จาก UI |
| System health | `/system-health` | ไม่รวมเข้าด้วยกัน | คนละโดเมน (infra vs security posture) |
| Settings tabs pattern | `settings/notifications.blade.php`, `TabSelection`, `<x-ui.tabs>`, `<x-ui.panel>` | ใช้ซ้ำ | แท็บ + panel พับได้ + hint |
| Sidebar active routes | `resources/views/layouts/partials/sidebar-nav.blade.php` (มี `settings.security` แล้ว) | ใช้ซ้ำ | ตรวจว่าเมนูชี้ไปหน้าใหม่ |

**ของที่ stub เดิมอ้างผิด — ไม่ใช้ในแผนนี้**

- `/admin/system/security`, `SystemSecurityController` แยก (ใช้ controller ใต้ Settings แทน)
- `system_settings` / `SecurityHardeningConfigStore` ทับ `.env`
- UI lockout «มีแล้ว» / doughnut MFA / Cloudflare token จากฟอร์ม

---

## 3. การเปลี่ยนแปลงฐานข้อมูล

ไม่มี migration schema ใหม่

| ใช้ของเดิม | รายละเอียด |
|---|---|
| `tb_app_settings` | คีย์ตามแผน harden §3 (`security.max_login_attempts`, `security.lockout_minutes`, `security.session_timeout_minutes`, `security.login_notifications`) |
| `tb_audit_logs` | อ่าน `login_failed` (+ `account_locked` หลัง harden P1b) สำหรับกราฟ |

---

## 4. ขั้นตอนการทำงาน

| # | งาน | ไฟล์ที่แตะ | วิธี verify |
|---|---|---|---|
| 1 | Mockup อนุมัติ | `docs/mockups/system-security/` จาก `_shared/settings.html` | อนุมัติใน README mockup |
| 2 | `App\Support\SecurityStatusReport` | อ่าน env/config + settings keys + นับ audit | Unit: keys, overall status, charts payload |
| 3 | Routes + controller | `routes/web.php`: `GET settings/security` (index), `POST settings/security` (update); logic ใน `SettingsController` หรือ `Settings\SecuritySettingsController` บาง ๆ | Feature: guest/forbidden/allowed |
| 4 | Views | `resources/views/settings/security.blade.php` + partials ฟอร์ม/การ์ดสถานะ; การ์ดบน `settings/index` | เปิดหน้า 360/768/1280; focus ring |
| 5 | ผูกบันทึก | `UpdateSecuritySettingsRequest` + `AppSettingService::set` / batch | ค่าคงหลัง refresh; audit `settings_update` |
| 6 | เมนู / navigation | การ์ด index + ตรวจ sidebar / `Navigation` ถ้ามีลิงก์ settings | คลิกเมนูถึงแท็บถูก |
| 7 | Docs verify log | `docs/qa/verification-log/2026-10-19-system-security.md` | บันทึกคำสั่งทดสอบ |

**ลำดับคู่กับ harden:** ทำ mockup + report อ่านอย่างเดียวได้ก่อน; ฟอร์ม lockout ต้องพร้อมกับ harden P1a ที่ login อ่านค่าจริง

### 4.1 Route / permission (คงที่)

| Method | Path | Name | Middleware |
|---|---|---|---|
| GET | `/settings/security` | `settings.security.index` (หรือคง `settings.security` เป็น GET แล้วแยก update) | `auth` + `web.permission.any:settings` |
| POST | `/settings/security` | `settings.security.update` | `auth` + `web.permission.any:settings` |

แนะนำแยกชื่อ `settings.security` (GET) / `settings.security.update` (POST) แล้วอัปเดต `RecordHttpAudit` map ให้ตรง

### 4.2 UI (อนุมัติทิศทาง 19 ต.ค. 2569 — ปรับให้เข้าโปรเจกต์)

**แท็บสถานะ**

- KPI strip: จำนวนจุดตรวจผ่าน / เหลือง / แดง + จำนวน `login_failed` 24 ชม.
- Doughnut: สัดส่วนสถานะการ์ดจุดตรวจ
- Line: `login_failed` (+ `account_locked` เมื่อมี) ย้อน 14 วัน จาก `tb_audit_logs`
- การ์ดรายละเอียดด้านล่าง (คลิก → สลับแท็บตั้งค่า + เปิด panel ที่เกี่ยวข้อง ถ้าจุดนั้นแก้ได้จาก UI; ถ้าเป็น env-only แสดง hint แก้ที่ deploy)

**แท็บตั้งค่า** (panel พับได้ ค่าเริ่มต้นพับตามกฎ settings)

- Lockout: max attempts, นาทีล็อก
- Session timeout (นาที)
- Login notifications (toggle) — เปิดใช้จริงเมื่อมีช่องทางแจ้งเตือนผูกแล้ว; เก็บค่าไว้ก่อนได้
- **ไม่มี** ฟอร์ม CSP / SESSION_ENCRYPT / APP_DEBUG / Cloudflare token

**อ่านอย่างเดียวบนแท็บสถานะ (ตัวอย่างจุดตรวจ)**

| จุดตรวจ | แหล่ง | เขียวเมื่อ |
|---|---|---|
| `APP_ENV=production` | env | production บนเซิร์ฟเวอร์จริง |
| `APP_DEBUG=false` | env | false เมื่อ production |
| CSP mode | `config('security.csp_mode')` | report-only อย่างน้อย; เหลืองถ้า off; เขียวเข้มถ้า enforce หลัง P4 |
| Session encrypt / secure cookie | `config/session.php` | ตรงนโยบาย prod |
| Login throttle ลงทะเบียน | RateLimiter | มี limiter `login` |
| Lockout settings ถูก persist | `tb_app_settings` | มีค่าและ login อ่านใช้แล้ว |
| MFA | — | แสดง «ยังไม่เปิดใช้ในระบบ» (เทา) จนกว่า harden P3 |

### 4.3 คลาส / โครงสร้างที่เสนอ

```
app/Support/SecurityStatusReport.php     — build(): array (checks, kpis, charts)
app/Http/Controllers/SettingsController  — หรือ Settings/SecuritySettingsController
  ::security() / ::updateSecurity()
resources/views/settings/security.blade.php
resources/views/settings/partials/security-status-*.blade.php
resources/views/settings/partials/security-settings-fields.blade.php
docs/mockups/system-security/
```

ไม่สร้าง `SecurityHardeningConfigStore` — ใช้ `AppSettingService` โดยตรง (หรือ helper อ่านคีย์ `security.*` บาง ๆ ถ้าซ้ำหลายจุด)

---

## 5. ความปลอดภัย (OWASP)

- Authorize ด้วยสิทธิ์ `settings` เท่านั้น; ทดสอบ 403 สำหรับ user ไม่มีสิทธิ์
- ไม่แสดงค่า secret / token / `.env` ดิบ — แสดง boolean / โหมดเท่านั้น
- เปลี่ยนค่า security → `AuditLog` / `RecordHttpAudit` (`settings_update`)
- Validation ช่วงตัวเลขใน Form Request (attempts, minutes, timeout 15–480)
- ไม่มี mass-assignment จาก request เข้า env

---

## 6. ประสิทธิภาพ

- `SecurityStatusReport` โหลด settings ด้วย `warmUp` ครั้งเดียว
- กราฟ 14 วัน: query aggregate กลุ่มตามวันที่ + action (จำกัดช่วง) — เป้าหมาย ≤ 2 queries สำหรับ charts
- Cache รายงานสั้น ๆ ได้ (เช่น 60s) ถ้ารอบโหลดหน้าหนัก — ไม่บังคับเฟสแรก

---

## 7. ความเสี่ยงและแผนถอยกลับ

| ความเสี่ยง | ถอยกลับ |
|---|---|
| สับสนกับ system-health | copy ชัดเจน; ลิงก์ข้ามไป health สำหรับ infra |
| กราฟว่างเพราะ audit ปิด | แสดง empty state + ลิงก์ตั้งค่า audit |
| เปลี่ยนชื่อ route ทำลิงก์เก่าพัง | redirect จาก POST เดิม / ชื่อเดิมชั่วคราว |
| Implement UI ก่อน mockup | ห้ามตาม AGENTS.md — บล็อกที่ขั้น mockup |

ถอยค่าผิด: แก้กลับจากแท็บตั้งค่าหรือลบคีย์ใน `tb_app_settings` ให้กลับ default ในโค้ด

---

## 8. Verify

```bash
# หลัง implement
php artisan test --filter=SecurityStatusReport
php artisan test --filter=SecuritySettings
# หรือชื่อเทสจริงที่ตั้งตอนลงมือ
```

- Unit: โครงสร้าง report (checks keys, overall, charts payload โดยไม่พึ่ง MFA series)
- Feature: GET 200 + สิทธิ์; POST บันทึก settings; user ไม่มี `settings` ได้ 403
- UI: แท็บสถานะเห็น KPI/หัวข้อกราฟ; แท็บตั้งค่ามี panel lockout

บันทึกผลใน `docs/qa/verification-log/` เมื่อทำจริง

---

## 9. ความสัมพันธ์กับแผน harden

| Harden | Dashboard |
|---|---|
| P0 ops checklist | จุดตรวจ env สะท้อน checklist |
| P1a–b lockout + account_locked | ฟอร์มตั้งค่า + เส้นกราฟล็อก |
| P1d | งานหลักของเอกสารนี้ |
| P3 MFA | ค่อยเพิ่มการ์ด/กราฟ MFA ภายหลัง — **ไม่อยู่ในขอบเขตเฟสแรกของหน้านี้** |
