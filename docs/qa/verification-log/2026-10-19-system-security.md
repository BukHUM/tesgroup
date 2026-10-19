# Verification — Security hardening P0–P1 + `/settings/security` (2026-10-19)

- Plans: [hardening](../plans/2026-10-19-security-hardening-phased.md) · [dashboard](../plans/2026-10-19-system-security-dashboard.md)

## Done

1. P0 — `docs/ops/SECURITY_PRODUCTION_CHECKLIST.md`, `docs/ops/CSP_ENFORCE.md`
2. P1 — `SecuritySettings` + `LoginLockoutService` ผูก `LoginController`; audit `account_locked`; channel `security`
3. Persist ตั้งค่าผ่าน `tb_app_settings` (`UpdateSecuritySettingsRequest` + `settings.security.update`)
4. UI — `GET /settings/security` แท็บสถานะ/ตั้งค่า + การ์ดใน settings index
5. Mockup — `docs/mockups/system-security/`
6. P2 partial — `Auth::logoutOtherDevices` เมื่อผู้ใช้เปลี่ยนรหัสผ่านของตัวเอง
7. Session lifetime จาก `security.session_timeout_minutes` ใน `AppServiceProvider`

## MFA (P3) — 19 ต.ค. 2569

- Migration `mfa_*` on `tb_user`
- TOTP + recovery, challenge `/mfa/challenge`, setup `/two-factor`
- Enforce mode `admins` + grace days ในตั้งค่าความปลอดภัย
- Plan: `docs/plans/2026-10-19-mfa-totp.md`

## Tests

```
php artisan test --filter="SecurityStatusReportTest|LoginLockoutServiceTest|UpdateSecuritySettingsRequestTest|TotpTest|UserMfaServiceTest"
→ Totp + UserMfa + SecurityStatus + UpdateSecuritySettings: 7 passed (72 assertions)
```
