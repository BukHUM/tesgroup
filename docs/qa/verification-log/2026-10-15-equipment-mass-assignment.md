# Verification — Equipment mass-assignment fix (2026-10-15)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)
- Symptom: Printer update 500 — `Add fillable property [_token, return_to, _method] … Printer`

## Cause
`PrinterController` / `ScaleController` / `InverterController` ใช้ `$request->except([...])` แล้วส่งเข้า `Model::create/update` ทำให้คีย์ meta ของฟอร์มหลุดเข้า mass assignment

## Fix
1. `EquipmentFormRules::notes()` + `attributesForModel()` — strip upload/route keys จาก `validated()`
2. Store/Update Form Requests (Printer / Scale / Inverter) รวม `notes` (+ location fields ของ Scale/Inverter)
3. Controllers ใช้ `EquipmentFormRules::attributesForModel($request->validated())` แทน `except`

## Tests
```
./vendor/bin/pint --dirty
→ fixed UpdateInverterRequest EOF

php artisan test --filter=EquipmentFormRequestTest
→ PASS 5 tests, 11 assertions
```
