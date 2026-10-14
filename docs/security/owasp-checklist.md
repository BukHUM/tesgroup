# OWASP Top 10:2025 checklist (ใช้ตอน review ทุกฟีเจอร์)

- [ ] A01 Broken Access Control — Policy ทุก action, โหลดข้อมูลผ่าน owner, ใช้ public_id, มี test 403
- [ ] A02 Security Misconfiguration — APP_DEBUG=false, security headers, cookie secure, CORS จำกัด
- [ ] A03 Software Supply Chain — lock files, `composer audit`, `npm audit`, ไม่มี package ร้าง
- [ ] A04 Cryptographic Failures — Hash, `encrypted` cast, HTTPS, ไม่มี secret ในโค้ด
- [ ] A05 Injection — bindings, whitelist sort/filter, `{{ }}`, ไม่มี `x-html` กับข้อมูลผู้ใช้, upload ปลอดภัย
- [ ] A06 Insecure Design — abuse cases, rate limit, business limits ฝั่ง server
- [ ] A07 Authentication Failures — throttle login, password policy, regenerate session, MFA admin
- [ ] A08 Integrity Failures — CSRF, webhook signature, signed URL, ไม่ unserialize input
- [ ] A09 Logging & Alerting — log security events, audit log, ไม่ log ข้อมูลลับ, มี alert
- [ ] A10 Exceptional Conditions — error generic, fail closed, transaction, timeout HTTP
