---
trigger: model_decision
description: "Testing and verification rules — what to test, query-count and authorization tests, convention tests, and the verification report. Read before writing tests or reporting a task as done."
---

<!-- GENERATED from .ai/rules/ by scripts/sync-ai-rules.php — do not edit. -->

# Testing & verification

## Tooling
- PHPUnit or Pest (pick one per project), Larastan (PHPStan) level ≥ 6, Laravel Pint.
- Tests run on MariaDB (same engine as production) using a separate `_testing` database —
  SQLite hides MariaDB-specific issues (collation, strict mode, FK behaviour).
- `RefreshDatabase` (or `LazilyRefreshDatabase`) in feature tests; factories for all models.

## What every change needs
| Change | Required tests |
|---|---|
| New route/page | renders (200), guest blocked, unauthorized user blocked |
| Write action | happy path, validation failure (422 / errors bag), authorization failure, DB state asserted |
| List page / list API | pagination default 20 + `per_page=100` + invalid `per_page` falls back to 20; query-count assertion |
| Business rule / Action | unit/feature test of each branch, including failure paths |
| Bug fix | a test that fails before the fix |
| Migration | `migrate:fresh` and `migrate:rollback` succeed |

## Convention tests (keep green)
- `tests/Feature/Conventions/TablePrefixTest.php` — all project tables have the prefix.
- `tests/Feature/Support/ThaiDateTest.php`, `PerPageTest.php` — shared helpers behave as specified.
- List pages/APIs use `Tests\Concerns\AssertsQueries`: `assertNoDuplicateQueries()` + `assertQueryCountAtMost(15)`.
- Architecture tests (Pest `arch()` or PHPStan rules): no `dd/dump`, controllers don't use `DB::`,
  models declare `$table` and `$fillable`, no `env()` outside `config/`.

## Verification report (end of every task)
Write it in the reply and in `docs/qa/verification-log/YYYY-MM-DD-<feature>.md`:
```
Commands run: pint --test ✔ | phpstan ✔ | test 142 passed ✔ | build ✔ | migrate:fresh ✔
Queries: /orders → 7 queries, 0 duplicates, EXPLAIN uses crm_orders_customer_id_status_index
UI checked: 360 / 768 / 1280, keyboard, focus ring only
Security: policy tests for view/update/delete (owner ✔, other user 403 ✔, guest 302 ✔)
Not verified / risks: …
```
Never claim something works without having run it. If a check cannot be run, say so explicitly.
