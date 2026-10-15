# Verification — Transaction destroy Form Request + Action (2026-10-15)

- Backlog: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. `DeleteTransactionRequest` — authorize `delete` + `delete_scope` rules
2. Action `DestroyTransaction` — normalize scope / eligibility / series delete / message
3. `TransactionController::destroy` บางลงเหลือ Action → list redirect
4. ลบ `normalizeDeleteScope` จาก controller (ย้ายเข้า Action)

## Behaviour note
- ความผิดพลาด (ล็อก / ไม่มีรายการลบ) ใช้ `ValidationException` เหมือน store/update (JSON 422 + errors) แทน flash `session('error')` แบบเดิม

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(DeleteTransactionRequestTest|UpdateTransactionRequestTest|SecurityHeadersCspModeTest|PortalListQueryBudgetTest)/"
→ OK (11 tests, 26 assertions)
```
