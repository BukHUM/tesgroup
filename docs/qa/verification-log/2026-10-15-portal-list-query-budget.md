# Verification — Portal list AssertsQueries (service path) (2026-10-15)

- Backlog: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. Feature `PortalListQueryBudgetTest` — track `tabCounts` + `paginatedForTab` + `wasteTypesForHospital` (hot path ของ portal list)
2. งบ ≤ 12 queries, ไม่มี duplicate ≥ 3 บน sqlite `:memory:` schema ย่อ

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter PortalListQueryBudgetTest
→ OK (1 test, 3 assertions)
```

## Note
- Full HTTP portal (auth / LINE) และ mobile HOS list (`MobileOpenTransactionListQuery` + MySQL `JSON_EXTRACT`) ยังรอ MySQL integration — ยังไม่ mark checkbox HTTP เต็มใน backlog
