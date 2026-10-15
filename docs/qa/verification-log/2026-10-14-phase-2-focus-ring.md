# Verification — Phase 2 focus-ring + index query budget (2026-10-14)

- Plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md)

## Done
1. Removed all `focus:border-*` from `resources/views/**/*.blade.php` (80 files, 168 tokens). Focus uses ring only per AGENTS.md.
2. Added [`tests/Feature/TransactionIndexQueryBudgetTest.php`](../../tests/Feature/TransactionIndexQueryBudgetTest.php) — hydrates 20 index rows with `AssertsQueries`; budget ≤ 12 queries, no reportable duplicates (count ≥ 3).

## Tests
```
php vendor/phpunit/phpunit/phpunit --filter "/(TransactionIndexQueryBudgetTest|QueryMonitorNoiseFilterTest|BatchCheckoutStatus)/"
→ OK (5 tests, 15 assertions)
```

## Remaining (phase 2)
- Equipment form-content DRY
- Settings tabs/panels + DB prefs
- Shell → `<x-layouts.app>`
