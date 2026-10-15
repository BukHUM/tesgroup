# Checklist ความปลอดภัย (OWASP Mobile Top 10 2024 + MASVS 2.1)

ใช้ตอนรีวิวทุกฟีเจอร์และก่อน release — รายละเอียดกฎ: `.ai/rules/30-security.md`

| # | หัวข้อ | MASVS | ตรวจอะไร | ผ่าน |
|---|---|---|---|---|
| M1 | Improper Credential Usage | AUTH, STORAGE | ไม่มี secret ในโค้ด/asset/env; token อยู่ใน `TokenStore` เท่านั้น | ☐ |
| M2 | Inadequate Supply Chain Security | CODE | `pubspec.lock` commit, `--enforce-lockfile`, `osv-scanner` ผ่าน, แพ็กเกจใหม่มีเหตุผล | ☐ |
| M3 | Insecure Authentication/Authorization | AUTH | เซิร์ฟเวอร์ตรวจสิทธิ์; guard ใน router; 401 ออกจากระบบ; re-auth งานเสี่ยง | ☐ |
| M4 | Insufficient Input/Output Validation | CODE, PLATFORM | DTO ตรวจรูปแบบ; deep link whitelist; ไม่มี WebView โดยไม่มี ADR | ☐ |
| M5 | Insecure Communication | NETWORK | https เท่านั้น; ไม่มี cleartext/ATS exception; ไม่มี `badCertificateCallback` | ☐ |
| M6 | Inadequate Privacy Controls | PRIVACY | เก็บข้อมูลน้อยที่สุด; ขอ permission ตอนใช้พร้อมเหตุผลไทย; ไม่มี PII ใน log/analytics; privacy label อัปเดต | ☐ |
| M7 | Insufficient Binary Protections | RESILIENCE | release `--obfuscate --split-debug-info`; R8 เปิด; ไม่มีเมนู debug ใน release | ☐ |
| M8 | Security Misconfiguration | PLATFORM | `allowBackup`/backup rules; `exported` ชัดเจน; permission น้อยที่สุด; flavor prod ชี้ server จริง | ☐ |
| M9 | Insecure Data Storage | STORAGE | ไม่มี secret ใน drift/ไฟล์; ข้อมูลอ่อนไหวเข้ารหัส (ADR); logout ล้างข้อมูล | ☐ |
| M10 | Insufficient Cryptography | CRYPTO | ไม่ทำ crypto เอง; `Random.secure()`; ไม่มี key ฝังในโค้ด | ☐ |
| Web | OWASP Top 10:2025 (ถ้ามีเป้าหมาย web) | — | header ความปลอดภัย, การเก็บ token บน web ตาม ADR | ☐ |
