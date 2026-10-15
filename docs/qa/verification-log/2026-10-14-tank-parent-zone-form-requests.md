# Verification — Tank + ParentZone Form Requests (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. `TankFormRules` (color + messages) — ใช้ร่วม Store/UpdateTankRequest + controller lookups
2. `StoreTankRequest` / `UpdateTankRequest` + wire `TankController`
3. `StoreParentZoneRegionRequest` / `StoreParentZoneRouteRequest` / `UpdateParentZoneRequest`
   (รวม `failedValidation` redirect เดิมของ route form)
4. ตัด inline validate/authorize ซ้ำใน store·update ที่เกี่ยวข้อง

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(ChecksWebPermissionPolicyTest|WasteTypeFormRequestTest|EquipmentFormRequestTest|TankAndParentZoneFormRequestTest)/"
→ OK (13 tests, 69 assertions)

./vendor/bin/pint … → fixed/passed
```
