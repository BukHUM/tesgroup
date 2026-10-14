---
trigger: model_decision
description: "Clean code, reuse (DRY), layering and upgrade-safe Laravel architecture. Read before writing or changing PHP in app/."
---

<!-- GENERATED from .ai/rules/ by scripts/sync-ai-rules.php — do not edit. -->

# Architecture & clean code

## Reuse first (DRY)
- Before creating anything, search for: same model/table, same Action, a query scope,
  a Form Request, a Blade component, an Alpine component, a helper in `app/Support/`.
- If logic appears a second time, extract it (Action, Query class, scope, trait, component)
  in the same change. Do not leave "TODO: refactor".
- Validation rules shared by create/update live in one Form Request (or a shared rules method),
  not copied between two classes.
- UI markup used twice becomes a Blade component in `resources/views/components/ui/`.
- Don't over-abstract: no interface/repository with a single implementation "just in case".
  Eloquent + Query classes are the data layer.

## Layering
| Layer | Responsibility | Must NOT |
|---|---|---|
| Route | URL, middleware, name | contain closures with logic |
| Controller | take Form Request, call Action/Query, return view/resource | query the DB directly for writes, hold business rules |
| Form Request | validate + `authorize()` | perform writes |
| Action (`app/Actions`) | one business operation, wraps multi-write in `DB::transaction` | render views, read `request()` |
| Query (`app/Queries`) | reusable list/report/search read | mutate data |
| Model | relations, casts, scopes, `$fillable`, `$table` | call HTTP, send mail |
| Service (`app/Services`) | talk to external systems (HTTP client with timeout + retry) | contain domain rules unrelated to the integration |
| View / Blade | display only | run queries, call `Model::` statics |

## Code style
- `declare(strict_types=1);` in new PHP files. Typed properties, parameters and return types.
- PSR-12 via Laravel Pint (default preset). Descriptive English names; no abbreviations like `$d`, `$tmp2`.
- Methods do one thing; aim for < 30 lines and ≤ 3 levels of nesting. Early returns over nested `if`.
- Use backed enums (`app/Enums`) instead of magic strings/ints.
- No `dd()`, `dump()`, `var_dump()`, `ray()` or commented-out code in committed files.
- No business logic in `AppServiceProvider::boot()` beyond registering macros, gates, and strict mode.
- Config values via `config()` only; `env()` is used only inside `config/*.php`.

## Upgrade-safe: never touch Laravel core
- Never edit files in `vendor/`, never patch framework classes, never fork a package into `app/`.
- Customise behaviour through documented extension points only: service providers, `bootstrap/app.php`
  (middleware, exceptions, routing), macros, events/listeners, policies, custom casts, custom rules,
  Blade components, published config.
- Publish vendor views/config only when required; record it in `docs/decisions/` (ADR) because
  published files must be re-checked on each upgrade.
- Do not use classes/methods marked `@internal`. Do not rely on undocumented behaviour.
- Keep the Laravel skeleton files (`bootstrap/app.php`, `config/*.php`) close to upstream so the
  official upgrade guide applies cleanly. Project settings go in `config/project.php`.
- Commit `composer.lock`; upgrades follow the official upgrade guide + full verification (§3 of AGENTS.md).

## Strict mode (register in `AppServiceProvider::boot()`)
```php
Model::shouldBeStrict(! app()->isProduction()); // lazy loading, missing attributes, silent discards
DB::prohibitDestructiveCommands(app()->isProduction());
```
