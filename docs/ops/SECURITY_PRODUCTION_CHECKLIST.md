# Production security checklist (TES Group)

ใช้ก่อนเปิด production / หลัง deploy ใหญ่ — คู่กับแผน [`docs/plans/2026-10-19-security-hardening-phased.md`](../plans/2026-10-19-security-hardening-phased.md)  
หน้าสรุปสถานะในระบบ: **ตั้งค่าระบบ → ความปลอดภัยระบบ** (`/settings/security`)

## สภาพแวดล้อม

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_URL` เป็น `https://…`
- [ ] `APP_KEY` ตั้งแล้ว และไม่ใช้ค่าจากเครื่องพัฒนา
- [ ] Telescope / Debugbar ปิดหรือไม่ติดตั้งบน production

## Session / cookie

- [ ] `SESSION_ENCRYPT=true`
- [ ] `SESSION_SECURE_COOKIE=true` (ต้องมี HTTPS)
- [ ] `SESSION_SAME_SITE=lax` (หรือ `strict` ถ้ายอมรับผลกระทบลิงก์ข้ามไซต์)
- [ ] อายุเซสชันสอดคล้องนโยบาย (ค่าเริ่มใน `.env` หรือที่ตั้งในหน้าความปลอดภัยระบบ)

## CSP / headers

- [ ] `SECURITY_CSP_MODE=report-only` บน staging จน console สะอาด แล้วค่อย `enforce`
- [ ] อย่าตั้ง `SECURITY_CSP_FORCE_LOCAL=true` บน production
- [ ] ตรวจว่า middleware `SecurityHeaders` ยังผูกบน web stack

## Auth / lockout

- [ ] Login web มี `throttle:login`
- [ ] ค่า lockout ใน `tb_app_settings` (`security.max_login_attempts`, `security.lockout_minutes`) เหมาะสมกับไซต์
- [ ] ตรวจ audit มี `login_failed` / `account_locked` เมื่อทดสอบรหัสผิดซ้ำ

## Supply chain

```bash
composer audit
npm audit --omit=dev
```

- [ ] ไม่มี CVE วิกฤตค้างโดยไม่มีเหตุผล / mitigation
- [ ] deploy ใช้ `composer install --no-dev` และ `npm ci` ตามคู่มือ deploy

## เว็บเซิร์ฟเวอร์

- [ ] Document root ชี้แค่ `public/`
- [ ] `.env`, `storage/`, `.git` ไม่เปิดจากเว็บ
- [ ] HTTPS + HSTS (ผ่าน load balancer หรือ web server)

## หลังเช็ค

บันทึกวันที่/ผู้ตรวจใน ticket หรือ `docs/qa/verification-log/` เมื่อเป็นส่วนหนึ่งของ release
