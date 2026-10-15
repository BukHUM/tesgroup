# Verification — FK Phase 1 local + shell notifications migrate (2026-10-14)

- Plan: [docs/plans/2026-10-14-fk-phase-1.md](../plans/2026-10-14-fk-phase-1.md) · [backlog](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. รัน `php artisan db:schema-audit --write=docs/design/database/DATABASE_SCHEMA_AUDIT_BASELINE.md` บน mysql/`tesgroup`
2. Orphan blocking = 0; Phase 1 FK migrations batch 36 = Ran; constraints `fk_tx_*` มีใน information_schema
3. ขยาย `DatabaseSchemaAuditService`: orphan `tb_user_preferences.user_id` + ตรวจ `FK present: fk_tx_*`
4. อัปเดตแผน FK phase 1 ให้สะท้อนสถานะ local
5. ย้าย `settings/notifications.blade.php` → `<x-layouts.app>`

## Tests / commands
```
php artisan db:schema-audit → OK (no blocking)
php artisan view:cache → OK
php vendor/phpunit/phpunit/phpunit --filter "/(DatabaseSchemaAudit|AuthenticatedShellLayoutTest|UpdateMobileSettingsRequestTest)/"
```

## Not verified
- Staging / production: ต้องรัน audit แยกก่อน migrate ถ้า migration ยัง Pending
