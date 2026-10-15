# Verification — Transaction update Form Request + Action (2026-10-15)

- Backlog: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. `UpdateTransactionRequest` — authorize `update` + `prepareForValidation` lock `hospital_id` + rules จาก update เดิม
2. Action `UpdateTransaction` — eligibility / Guard asserts / series apply / tank afterSave / message
3. `TransactionController::update` บางลงเหลือ Action → redirect
4. ลบ private helpers ที่ไม่ถูกเรียกแล้ว (`syncHospital…`, `excludeTransactionIds…`)

## Tests
```
php -l app/Actions/UpdateTransaction.php → OK
php -l app/Http/Requests/UpdateTransactionRequest.php → OK
php -l app/Http/Controllers/TransactionController.php → OK

php vendor/phpunit/phpunit/phpunit --filter "/(UpdateTransactionRequestTest|StoreTransactionRequestTest|TransactionWriteGuardTest)/"
→ OK (10 tests, 21 assertions)

./vendor/bin/pint … → dirty files
```
