# AGENTS.md — Project rules for AI coding agents

Single source of truth for every AI agent in this repository (Codex, Cursor, Claude Code,
Google Antigravity, and any tool that reads `AGENTS.md`).
Topic rules live in `.ai/rules/` and are synced into each tool's own folder by
`dart run scripts/sync_ai_rules.dart`. Never edit the generated copies directly.

## 0. Project facts (edit this block once per project)

| Key | Value |
|---|---|
| Project name | `{{PROJECT_NAME}}` |
| Dart package name | `{{PACKAGE_NAME}}` (the `name:` in `pubspec.yaml`, used in `package:` imports) |
| Table prefix | `{{TABLE_PREFIX}}` (e.g. `crm_`) — also `Project.tablePrefix` in `lib/core/config/project.dart` |
| Stack | Flutter 3.47+ stable (Dart 3.13+), `material_ui` (standalone Material), Riverpod 3, go_router, drift (SQLite) on device, dio |
| Targets | `{{TARGETS}}` (default: Android, iOS — web/desktop only when listed here) |
| Backend | `{{BACKEND}}` (e.g. Laravel API `/api/v1`, or `none` = on-device only) |
| Locale / timezone | `th` / `Asia/Bangkok` (fixed UTC+07:00, no DST) |
| Date display | Thai short date, Buddhist year: `29 ก.ย. 2569` |
| Default page size | 20 (options: 20, 40, 50, 100) |

## 1. Non-negotiable rules

1. **Plan before code.** Follow the workflow in §2 for every task, including "small" ones.
2. **Mockup before UI code.** No screen is built until its mockup in `docs/mockups/` is approved.
   Mockups use `docs/mockups/_shared/tokens.css`, generated from `design/tokens.json` — the same file
   that generates `lib/ui/theme/app_tokens.g.dart` (`dart run scripts/sync_mockup_tokens.dart`).
3. **Reuse before you write.** Search `lib/` for an existing widget, provider, repository, use case,
   formatter or UI-kit component first. Duplicate logic is a defect.
4. **Never touch Flutter/Dart SDK or package internals.** No edits to the SDK, `~/.pub-cache` or another
   package's `src/`; no copied package code; no `dependency_overrides` without an ADR. Extend via composition,
   theme extensions, interceptors, Riverpod overrides. `flutter upgrade` + `dart fix --apply` must stay safe.
5. **Every app table in the on-device database has the project prefix** (`{{TABLE_PREFIX}}`).
   Engine-owned tables (`sqlite_*`, `android_metadata`) keep their names. Server tables belong to the
   backend kit. Enforced by `test/conventions/table_prefix_test.dart`.
6. **Data quality is a gate:** 3NF local schema, real foreign keys (`PRAGMA foreign_keys = ON`),
   an index for every list/search query (`EXPLAIN QUERY PLAN`), no N+1 queries or N+1 requests,
   no duplicate queries or duplicate network requests per screen load. See `.ai/rules/20-data.md`.
7. **Security standard applies to every change:** OWASP Mobile Top 10 (2024) + MASVS 2.1 for mobile;
   OWASP Top 10:2025 in addition when `web` is a target. See `.ai/rules/30-security.md`.
8. **Fast by default** — frames, startup, size and requests have budgets. See `.ai/rules/60-performance.md`.
9. **Verify after every change** (§3). Never report "done" without the verification output.
10. **UI must look hand-crafted, not AI-generated.** See `.ai/rules/50-ui-ux.md`.
11. **One focus indicator per field:** ring only — the border colour must not change on focus
    (`AppTextField` / `RingFocus`; `focusedBorder` equals `enabledBorder`).
12. **Every list has pagination** — default 20, selector 20/40/50/100, whitelist-validated by `PerPage`.
13. **Dates shown to users are Thai** (`29 ก.ย. 2569`) via `ThaiDate` only; stored and transmitted
    as Gregorian ISO 8601 with `+07:00` via `ApiDate`.
14. **Navigation:** groups collapsed by default, expand on click, the active group opens automatically;
    state saved per user (server-side when a backend exists, otherwise on-device keyed by user id;
    restored after re-login, never shared between users); no visible scrollbar but scrollable;
    ≥ 1024 px the hamburger toggles full ↔ icon rail (icons always visible, tooltips + flyouts);
    < 1024 px a drawer. Details in `.ai/rules/55-layout.md`.
15. **Settings-type screens:** top-level sections = tabs (`?tab=`, whitelisted); sub-sections =
    collapsible panels (collapsed by default, state saved per user); every non-obvious setting has a
    hint (why + official link + steps + values to copy back). Secrets are never re-displayed.
    Details in `.ai/rules/50-ui-ux.md` → Settings & multi-section screens.
16. **Credentials live only in `docs/credentials/` (git-ignored) and the env/CI secret store.**
    Never read, print or copy from that folder; never commit it. Nothing secret is compiled into the
    app — `--dart-define` values are readable from the binary. Details in `.ai/rules/90-docs.md`.
17. **App shell:** content fills the width beside the navigation (no centered `ConstrainedBox(maxWidth)`
    on the screen body), top bar and body share `AppGutter`; account actions (โปรไฟล์, ออกจากระบบ …)
    only in the top-right `UserMenu`, logout last, never in the navigation. Details in `.ai/rules/55-layout.md`.
18. **Standalone design packages:** import `package:material_ui/material_ui.dart` (and `cupertino_ui`
    only when needed). Never import `package:flutter/material.dart` or `package:flutter/cupertino.dart`
    in new code — the in-framework libraries are being deprecated.
19. **Generated code is never hand-edited** (`*.g.dart`, `lib/l10n/app_localizations*.dart`,
    `docs/mockups/_shared/tokens.css`, `.cursor/ .claude/rules/ .agents/`). Regenerate, commit the result,
    and CI fails if regenerating changes anything.

## 2. Workflow for every task

**Step 1 — Understand.** Read the requirement in `docs/requirements/`. Restate it in your own words,
list assumptions and open questions. If something blocks correctness, ask before continuing.

**Step 2 — Analyse what already exists.** Search before designing:
- drift tables/DAOs/migrations already holding this data (no duplicate tables/columns)
- repositories, use cases, providers, DTOs and API endpoints already doing part of it
- widgets in `lib/ui/kit/` / `lib/ui/shell/`; routes and features that overlap
Write down what will be **reused**, **extended** or **newly created**, and why.

**Step 3 — Plan step by step.** Save the plan to `docs/plans/YYYY-MM-DD-<feature>.md`
using `docs/plans/_TEMPLATE.md`: numbered steps, files touched, DB changes (with indexes and
migration steps), API calls, security notes, risks, and how each step will be verified.
Wait for approval on anything larger than a trivial fix.

**Step 4 — Mockup (UI work).** Build/update `docs/mockups/<feature>/` (static HTML using the shared
tokens). Cover phone (360), tablet (768) and desktop/large tablet (1280); empty, loading, error,
validation-error and "many rows" states. Get approval.

**Step 5 — Implement in small steps.** One step of the plan at a time; verify each step (§3)
before moving on. Keep widgets presentational; put logic in notifiers, use cases and repositories.

**Step 6 — Document.** Update ERD / data dictionary, API docs, ADRs, `docs/qa/verification-log/`;
report what was verified.

## 3. Verification (run after every change)

```bash
dart format --output=none --set-exit-if-changed lib test scripts   # code style
flutter analyze --fatal-infos                                      # static analysis (strict mode + lints)
dart run build_runner build --delete-conflicting-outputs && flutter gen-l10n
git diff --exit-code -- '*.g.dart' lib/l10n                        # generated code is up to date
flutter test --coverage                                            # unit + widget + convention tests
dart run scripts/sync_ai_rules.dart --check && dart run scripts/sync_mockup_tokens.dart --check
flutter build apk --debug                                          # app compiles (add `ios --no-codesign` on macOS)
flutter pub get --enforce-lockfile && osv-scanner scan source -L pubspec.lock   # supply chain (after dependency changes)
git check-ignore -q docs/credentials/probe.txt && git ls-files docs/credentials   # credentials never tracked
```

Also, depending on what changed:
- **Data:** `QueryMonitor`/`RequestMonitor` assertions in tests (no duplicates, no N+1); `EXPLAIN QUERY PLAN`
  on new list/search queries — no `SCAN` of a growing table; migration tests from `drift_dev make-migrations` pass.
- **UI:** 360 / 768 / 1280 widths, text scale 2.0, keyboard (tablet/desktop), TalkBack/VoiceOver, ring-only focus.
- **Release-relevant changes:** `flutter build appbundle --release --obfuscate --split-debug-info=build/symbols`
  and the size check in `.ai/rules/60-performance.md`; integration tests on a real device/emulator.
- **Security:** authorization behaviour for each new screen/action (allowed + forbidden case).

If any check fails, fix it first. Never skip, silence (`// ignore:`) or delete a failing test or lint.

## 4. Where things go

```
lib/bootstrap.dart, app.dart  entry, error handlers, MaterialApp.router
lib/core/config/        project.dart (prefix, page sizes), app_config.dart (dart-define, non-secret only)
lib/core/formatting/    ThaiDate, ApiDate, ThaiNumber, Money — the only formatters
lib/core/pagination/    PerPage, PageQuery, PageResult
lib/core/network/       ApiClient (dio), ApiError, interceptors
lib/core/auth/          session (CurrentUser), TokenStore (secure storage)
lib/core/data/          AppDatabase (drift), shared tables
lib/core/preferences/   UserPreferences, PreferenceStore (local + remote)
lib/core/links/         ExternalLinks (official URLs for hints)
lib/core/diagnostics/   QueryMonitor (drift), RequestMonitor (dio) — duplicate/N+1/slow detection
lib/core/logging/       AppLog
lib/navigation/         nav_config.dart (menu, single source), nav_state.dart, user_menu_config.dart, app_router.dart
lib/ui/theme/           app_tokens.g.dart (generated), app_theme.dart
lib/ui/icons/           app_icons.dart — the only file importing the icon package
lib/ui/kit/             shared widgets: text field, button, table, pagination, tabs, panel, hint, copy field, secret field
lib/ui/shell/           AppShell, AppSidebar, UserMenu, AppGutter/AppPage
lib/features/<feature>/ data/ · application/ · presentation/
lib/l10n/               app_th.arb (template), app_en.arb, generated AppLocalizations
design/tokens.json      design tokens — single source for app and mockups
test/                   mirrors lib/; test/conventions/, test/support/ (query/request assertions, fakes)
docs/                   requirements, plans, mockups, design, decisions, ops, qa, security
docs/credentials/       LOCAL ONLY, git-ignored — never read or commit
```

## 5. Topic rules (read the matching file before working in that area)

| File | Read before touching |
|---|---|
| `.ai/rules/10-architecture.md` | any Dart in `lib/`, layering, reuse, upgrades, `pubspec.yaml` |
| `.ai/rules/20-data.md` | drift tables, DAOs, migrations, repositories, caching, request patterns |
| `.ai/rules/30-security.md` | auth, storage, networking config, permissions, deep links, platform folders |
| `.ai/rules/40-networking.md` | `ApiClient`, DTOs, API contract, errors, retries, pagination params |
| `.ai/rules/50-ui-ux.md` | widgets, theme, mockups, forms, tables, settings screens |
| `.ai/rules/55-layout.md` | app shell, sidebar/drawer/rail, navigation config, user menu |
| `.ai/rules/60-performance.md` | lists, images, startup, isolates, build size, release builds |
| `.ai/rules/70-localization.md` | dates, numbers, money, Thai text, ARB files, pagination labels |
| `.ai/rules/80-testing.md` | tests and verification |
| `.ai/rules/90-docs.md` | anything in `docs/`, credentials handling |

## 6. Communication

- Answer the user in Thai unless asked otherwise; code, identifiers and commit messages in English.
- When you are unsure, say so and ask — do not invent tables, routes, packages, APIs or config keys.
- Do not add a new pub package without stating why the SDK or an existing dependency is not enough
  (publisher, pub points, last release, licence, platform support).
