# แผนงาน: Security hardening แบบเฟส (TES Group)

- Requirement: harden ตาม OWASP Top 10:2025 / [`.ai/rules/30-security.md`](../../.ai/rules/30-security.md) / [`docs/security/owasp-checklist.md`](../security/owasp-checklist.md)
- แผนคู่ขนาน (UI): [`2026-10-19-system-security-dashboard.md`](2026-10-19-system-security-dashboard.md)
- วันที่: 19 ต.ค. 2569 · สถานะ: **อนุมัติแล้ว — P0–P1 + UI + P3 MFA ทำแล้ว** (P5 Fail2ban ยังไม่ทำ) · MFA: [`2026-10-19-mfa-totp.md`](2026-10-19-mfa-totp.md)
- ขอบเขต: Laravel เว็บ + ops production — ไม่รวม hardening ของ `mobile_app/` (ดู `docs/security/SECURITY_PERFORMANCE_CHECKLIST.md`)

---

## 1. สรุปความเข้าใจ

เรียงงาน harden จากเสี่ยงต่ำ / กระทบ UX น้อย → บังคับทีหลัง โดยใช้ของที่มีอยู่แล้วใน TES Group (SecurityHeaders, login throttle, audit `login_failed`, `tb_app_settings`) และเติมช่องว่างที่แผน stub เดิมอ้างผิด (TOTP, `/admin/system/…`, ทับ `.env` จาก UI)

**สมมติฐาน**

- ค่าที่แก้จากเว็บเก็บใน `tb_app_settings` ผ่าน `AppSettingService` เท่านั้น — **ไม่เขียน `.env` จาก UI**
- CSP / session cookie flags / `APP_DEBUG` แก้ผ่าน deploy + ops checklist
- MFA (TOTP) ยังไม่มีในโค้ด — เป็นเฟส P3 แยกออกแบบ ไม่สัญญาใน P0–P2

**คำถามที่ปิดแล้วในแผนนี้**

- ที่อยู่ UI ตั้งค่า/สถานะ → `/settings/security` (ดูแผนแดชบอร์ด)
- ไม่สร้างตาราง `system_settings` ใหม่

---

## 2. วิเคราะห์สิ่งที่มีอยู่แล้ว (ห้ามข้าม)

| สิ่งที่พบ | ไฟล์ / ตาราง | ตัดสินใจ | เหตุผล |
|---|---|---|---|
| Security headers + CSP mode | `app/Http/Middleware/SecurityHeaders.php`, `config/security.php` (`SECURITY_CSP_MODE`) | ใช้ซ้ำ / ขยาย ops | Report-only พร้อม; enforce = P4 |
| Login rate limit 5/min | `AppServiceProvider::configurePortalRateLimiting` (`login`, `api-login`, `portal-auth`) | ใช้ซ้ำ | ยังไม่ผูกค่าจาก settings |
| Password defaults | `ProjectServiceProvider` จุดเดียว | ใช้ซ้ำ | stub เดิมบอกว่าซ้ำ 2 providers — **ไม่จริง** |
| Login failed audit | `AuditLogRecorder::recordLoginFailed`, `Actions/RecordLoginFailure`, `tb_audit_logs` | ใช้ซ้ำ / ขยาย | ใช้ทำกราฟ + เตือน; ยังไม่มี `account_locked` |
| App settings store | `AppSettingService`, `tb_app_settings` | ใช้ซ้ำ | เก็บ lockout / session timeout |
| Security form request (stub) | `UpdateSecuritySettingsRequest`, `SettingsController::updateSecurity` | ขยาย / แก้ | ตอนนี้เขียนแค่ `session('settings.security')` — **ไม่ persist และไม่มี UI การ์ด** |
| สิทธิ์ | `config/web_permissions.php` → `settings`, `system_health`, `audit_log` | ใช้ซ้ำ | หน้า security ใช้ `settings` |
| System health dashboard | `/system-health`, `SystemHealthController` | อ้างแบบอย่าง UI | ไม่ย้าย security ไปที่นี่ — คนละหน้าที่ (infra vs security posture) |
| Rules compliance เฟส 0 | `docs/plans/2026-10-14-rules-compliance-backlog.md` | อ้างอิง | CSP enforce ยังค้าง ops |

**สิ่งที่ stub เดิมอ้างแต่ยังไม่มี**

- TOTP / `userRequiresMfaEnrollment` / MFA enrollment
- `SecurityHardeningConfigStore`, ตาราง `system_settings`
- route `/admin/system/security`
- logging channel `security` ใน `config/logging.php`
- `docs/ops/SECURITY_PRODUCTION_CHECKLIST.md`, `docs/ops/FAIL2BAN.md`
- mockup `docs/mockups/system-security/`

**ฟีเจอร์ที่ทับซ้อน**

- การ์ด «ข้อมูลระบบ» ใน settings ชี้ไป `system-health#environment` — หน้า security จะสรุปเฉพาะจุดตรวจความปลอดภัย ไม่ซ้ำกราฟ CPU/disk

---

## 3. การเปลี่ยนแปลงฐานข้อมูล

| ตาราง | คอลัมน์ / คีย์ | Index | เหตุผล |
|---|---|---|---|
| `tb_app_settings` | key-value ใหม่ (ไม่ migrate schema) | PK/`key` ที่มีอยู่ | เก็บนโยบายที่แก้จาก UI |
| `tb_audit_logs` | ใช้ `action` ที่มี + เพิ่ม `account_locked` เมื่อทำ lockout | ตามของเดิม | กราฟ/KPI |

**คีย์ `tb_app_settings` ที่เสนอ (P1)**

| key | ความหมาย | default แนะนำ |
|---|---|---|
| `security.max_login_attempts` | จำนวนครั้งผิดก่อนล็อกบัญชี/ตัวระบุ | `5` |
| `security.lockout_minutes` | ระยะล็อก (นาที) | `15` |
| `security.session_timeout_minutes` | idle / lifetime ที่แอปบังคับได้ (15–480) | `120` |
| `security.login_notifications` | `0`/`1` แจ้งเตือน login (เมื่อมีช่องทาง) | `0` |

ไม่ denormalize — 3NF ตาม key-value settings ที่มีอยู่

---

## 4. ขั้นตอนการทำงาน (เฟส)

| # | งาน | ไฟล์ที่แตะ (หลัก) | วิธี verify |
|---|---|---|---|
| P0 | Ops checklist production | สร้าง `docs/ops/SECURITY_PRODUCTION_CHECKLIST.md` (APP_ENV/DEBUG, HTTPS, SESSION_*, CSP mode, `composer audit`) | รีวิวเอกสาร + รัน checklist บน staging |
| P1a | Persist + ผูก lockout กับ web login | `AppSettingService` keys, `LoginRequest` / login action, `UpdateSecuritySettingsRequest`, เลิกพึ่ง session-only | Unit + Feature: ล็อกหลัง N ครั้ง; ค่าคงหลัง logout |
| P1b | บันทึก `account_locked` + ขยาย security logging ตาม `.ai/rules/30-security.md` | `AuditLogRecorder`, login flow; พิจารณา channel `security` ใน `config/logging.php` | assert audit row; ไม่ log รหัสผ่าน |
| P1c | CI / docs: `composer audit` (+ `npm audit` เมื่อแตะ FE) | CI workflow หรือ `docs/ops` + README | รัน audit ใน pipeline หรือคู่มือ |
| P1d | UI สถานะ + ตั้งค่า (ขนาน) | ตาม [`2026-10-19-system-security-dashboard.md`](2026-10-19-system-security-dashboard.md) | mockup อนุมัติ → Feature route/permission |
| P2 | `Auth::logoutOtherDevices` เมื่อเปลี่ยนรหัสผ่าน; ทบทวน Password::defaults; soft nudge เตรียม MFA | password update path, docs | Feature: session อื่นถูก logout |
| P3 | MFA จริง (ออกแบบ/แผนแยก) — grace → enforce บทบาท admin | แพ็กเกจ/คอลัมน์ user, middleware | แผนย่อย + tests แยก |
| P4 | คู่มือสลับ `SECURITY_CSP_MODE=enforce` หลังไล่ report บน staging | `docs/ops/…`, `.env.example` comments | staging ไม่มี CSP violation ค้าง |
| P5 | Fail2ban / WAF playbook สำหรับ Linux prod (optional) | `docs/ops/FAIL2BAN.md` | รีวิว ops — ไม่บังคับบน Windows/Laragon |

ทุกเฟสที่กระทบ UX: มีค่า default ปลอดภัยและถอยกลับได้ (คืนค่า settings หรือ env) โดยไม่ต้อง rollback schema

---

## 5. ความปลอดภัย (OWASP)

| ข้อ | การจัดการในแผนนี้ |
|---|---|
| A02 Misconfiguration | P0 checklist + แดชบอร์ดอ่านอย่างเดียวสำหรับ env |
| A07 Auth failures | P1 lockout จาก settings; throttle เดิมคงไว้; generic errors คงเดิม |
| A09 Logging | login_failed มีแล้ว; เพิ่ม account_locked; ไม่ log secret |
| A01 Access control | หน้า settings/security เฉพาะสิทธิ์ `settings` |
| A03 Supply chain | P1c composer/npm audit |

ห้าม: โชว์ secret ใน UI · เขียน `.env` จากเว็บ · enforce MFA ก่อนมี enrollment flow

---

## 6. ประสิทธิภาพ

- อ่าน settings ผ่าน `AppSettingService` (cache อยู่แล้ว) — ไม่ query ต่อครั้ง login เกินจำเป็น; warmUp ได้ตอน boot request login
- กราฟ audit 14 วัน: aggregate ตามวัน + index ที่มีบน `tb_audit_logs` (ตรวจ EXPLAIN ตอนทำ P1d)
- ไม่ N+1 บนหน้ารายงานสถานะ — `SecurityStatusReport` รวมเป็น payload เดียว

---

## 7. ความเสี่ยงและแผนถอยกลับ

| ความเสี่ยง | ถอยกลับ |
|---|---|
| Lockout เข้มเกินไป ล็อก user จริง | เพิ่ม `max_login_attempts` / ลดนาที จาก UI หรือ default ในโค้ด |
| CSP enforce พังหน้าเว็บ | ตั้ง `SECURITY_CSP_MODE=report-only` หรือ `off` ชั่วคราว |
| MFA P3 กระทบพนักงานสนาม | soft-launch / grace period; enforce เฉพาะบทบาท admin ก่อน |
| สับสนกับ system-health | ข้อความในเมนูแยก «ความปลอดภัยระบบ» vs «สุขภาพระบบ» |

---

## 8. ความสัมพันธ์กับแผนอื่น

- UI + KPI: [`2026-10-19-system-security-dashboard.md`](2026-10-19-system-security-dashboard.md)
- CSP/rules ที่มีแล้ว: [`2026-10-14-rules-compliance-backlog.md`](2026-10-14-rules-compliance-backlog.md) เฟส 0
- กฎถาวร: [`.ai/rules/30-security.md`](../../.ai/rules/30-security.md)
