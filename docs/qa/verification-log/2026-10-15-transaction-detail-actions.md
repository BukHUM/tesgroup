# Verification — Transaction detail + edit-flow Actions (2026-10-15)

- Backlog: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. `TransactionDetailFormRules` — store/update weight rules (DRY)
2. Form Requests: `Store` / `Update` / `Delete` TransactionDetail — authorize `update` + detail ต้องอยู่ใต้ transaction เดียวกัน
3. Actions: `AddTransactionDetail` / `UpdateTransactionDetail` / `DeleteTransactionDetail`
4. Edit flow: `Request` / `Approve` / `CompleteTransactionEdit` + Form Requests (complete ล็อก hospital ใน prepareForValidation)
5. Enum `OfflineTransactionSyncStatus` + Support bag delegate (BC)
6. Controller methods บางลงเหลือ Action → JSON/redirect

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(TransactionDetailFormRulesTest|OfflineTransaction|PortalSyncState|DeleteTransactionRequestTest)/"
→ OK (22 tests, 69 assertions)
```
