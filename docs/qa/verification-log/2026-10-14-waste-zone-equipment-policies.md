# Verification — WasteType / ParentZone / equipment Policies (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. Trait `ChecksWebPermission` — map CRUD → `web_permissions` key
2. Policy: `WasteTypePolicy`, `ParentZonePolicy`, `TankQrcodePolicy`, `PrinterPolicy`, `ScalePolicy`, `InverterPolicy`
3. ลงทะเบียน Gate ใน `AppServiceProvider`
4. `authorize()` บน CRUD ของ controller ที่เกี่ยวข้อง (ParentZone รวม regions/routes/sync)

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter ChecksWebPermissionPolicyTest
→ OK (1 test, 42 assertions)

./vendor/bin/pint app/Policies app/Providers/AppServiceProvider.php
→ passed
```
