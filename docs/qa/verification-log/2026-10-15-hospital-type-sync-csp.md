# Verification — HospitalType Policy/FR + ParentZone sync FR + CSP mode (2026-10-15)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. `HospitalTypePolicy` + authorize CRUD + `StoreHospitalTypeRequest` / `UpdateHospitalTypeRequest`
2. `HospitalTypeFormRules` — Controller trait `ValidatesHospitalTypeName` delegate (ยังใช้ใน Hospital ajax)
3. ParentZone sync Form Requests: staff / hospitals / factories + `AuthorizesParentZoneUpdate`
4. `config/security.php` + `SecurityHeaders` อ่าน `SECURITY_CSP_MODE` (report-only \| enforce \| off)
5. Local `php artisan db:schema-audit` — Phase 1 FK ครบ (orphan 0)

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(SecurityHeadersCspModeTest|HospitalTypeAndSyncFormRequestTest)/"
→ OK (7 tests, 16 assertions)

./vendor/bin/pint … → fixed/passed
php artisan db:schema-audit → OK (FK present ทั้ง 6 + prefs)
```

## Note
- ยังไม่เปิด CSP enforce จริง — ต้องไล่ inline script ก่อน แล้วตั้ง env บน staging
- staging/prod FK ยังต้อง verify บนเซิร์ฟเวอร์นั้นเอง
