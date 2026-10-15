# Verification — WasteType + equipment Form Requests (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. `StoreWasteTypeRequest` / `UpdateWasteTypeRequest` + wire `WasteTypeController`
2. `EquipmentFormRules` (photo + route zones) — controller concerns delegate มาใช้ร่วม
3. `ValidatesEquipmentAssignment` + Store/Update Form Requests: Printer, Scale, Inverter
4. ตัด `$request->validate` / `authorize` ซ้ำใน store·update ของ controller เหล่านั้น

## Follow-up (done same day)
- Tank + ParentZone Form Requests → [2026-10-14-tank-parent-zone-form-requests.md](2026-10-14-tank-parent-zone-form-requests.md)

## Follow-up (2026-10-15)
- Mass-assignment บน Printer/Scale/Inverter update → [2026-10-15-equipment-mass-assignment.md](2026-10-15-equipment-mass-assignment.md)

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(ChecksWebPermissionPolicyTest|WasteTypeFormRequestTest|EquipmentFormRequestTest)/"
→ OK (8 tests, 56 assertions)

./vendor/bin/pint … (Requests + Controllers + Support)
→ fixed/passed
```
