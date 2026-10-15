# Verification — CSP inline `<script>` → nonce (2026-10-15)

- Backlog: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Count
```
rg -l "<script" resources/views --glob "*.blade.php"
→ 1 file (resources/views/components/csp-script.blade.php เท่านั้น)
```

เดิม 148 ไฟล์มี bare `<script>` — ย้ายครบเป็น `<x-csp-script>` (รวม CDN src เช่น Flatpickr / SweetAlert2)

## Done
1. `<x-csp-script>` — nonce จาก `Vite::cspNonce()`; slot ใช้ `{!! $slot !!}` (ไม่ escape JS)
2. ย้าย Blade ทุกโมดูล (partials / settings / portal / hospitals / TX / users / equipment …)
3. `SecurityHeaders::cspPolicy()` — ตัด `'unsafe-inline'` จาก `script-src` (เหลือ nonce + `'unsafe-eval'` สำหรับ Alpine ปกติ)
4. ยัง **ไม่** ตั้ง `SECURITY_CSP_MODE=enforce` (default report-only; local skip)

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter SecurityHeadersCspModeTest
→ รวม test_script_src_uses_nonce_without_unsafe_inline — OK
```

## Next (ก่อน enforce บน staging)
- เปิด `SECURITY_CSP_FORCE_LOCAL=true` + report-only แล้วไล่ console CSP violations
- พิจารณา `@alpinejs/csp` แล้วตัด `'unsafe-eval'`
- CDN ที่โหลดผ่าน nonce แล้ว — ถ้าต้องการ harden เพิ่ม host allowlist หรือ self-host
- ตั้ง `SECURITY_CSP_MODE=enforce` หลัง staging สะอาด
