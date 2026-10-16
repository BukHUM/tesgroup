# Verification — Tor Chor PDF MissingAttribute worker_id1 (2026-10-16)

## Symptom
คลิกพิมพ์ ตช. จากรายการเก็บขน → 500  
`The attribute [worker_id1] … Transaction`

## Cause
`TorChorDocumentService::resolveTransaction` eager-load `worker1–5` ที่ FK `worker_id1–5` ถูกลบแล้ว (phase 7) ใต้ `shouldBeStrict`

## Fix
- ใช้ `TransactionPersonnelService` + `tb_transaction_worker`
- อ่านคอลัมน์ legacy (`customer_confirmed_*`, `hospital_id`, …) ผ่าน SchemaCache / attributes
- Eager-load relation เฉพาะเมื่อมี FK column

## Tests
```
php artisan test --filter=TorChorDocumentServiceTest
→ PASS 5 tests, 54 assertions
```
