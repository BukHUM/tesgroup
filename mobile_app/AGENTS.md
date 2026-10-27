# AGENTS.md — Project rules for AI coding agents

Single source of truth for every AI agent in this repository (Codex, Cursor, Claude Code,
Google Antigravity, and any tool that reads `AGENTS.md`).
Topic rules live in `.ai/rules/` and are synced into each tool's own folder by
`dart run scripts/sync_ai_rules.dart`. Never edit the generated copies directly.

## 0. Project facts (edit this block once per project)

| Key | Value |
|---|---|
| Project name | `TES WTMS Mobile` |
| Dart package name | `flutterapp` (the `name:` in `pubspec.yaml`, used in `package:` imports) |
| On-device cache | `sqflite` via `lib/cache/` (not drift) — no app-wide table-prefix convention yet |
| Stack (**live**) | Flutter 3.47+ / Dart 3.13+, `package:flutter/material.dart`, `package:http` + `AppApiClient`, `sqflite` cache/outbox, imperative `Navigator`, `AppFileLogger` → Laravel |
| Entry point | `lib/main.dart` → `MyApp` (not kit `bootstrap.dart` / `app.dart`) |
| Targets | Android (primary), iOS |
| Backend | Laravel Sanctum API under `/api/mobile/*` (monorepo root) |
| Locale / timezone | `th` / `Asia/Bangkok` (fixed UTC+07:00, no DST) |
| Date display | Thai short date, Buddhist year: `29 ก.ย. 2569` (live: `lib/utils/thai_date_format.dart`) |
| Default page size | Server-driven lists; common page sizes 20 / 40 / 50 / 100 where paginated |

### Adoption status (read before changing architecture)

- Flutter AI Rules Kit topic files live in `.ai/rules/` (synced to `.cursor/`, `.claude/`, `.agents/`).
- Unused kit **starter Dart** was moved to `tool/kit_starter/` — **do not import it into `lib/`**.
- **Do not migrate** the live app to `material_ui`, Riverpod, go_router, drift, or dio without an
  approved plan in `docs/plans/` and verification of every field-worker menu. See
  `docs/plans/2026-10-15-kit-adoption-minimal.md`.
- Repo mobile rules that still apply: `.cursor/rules/mobile-laravel-logging.mdc`,
  `.cursor/rules/mobile-performance.mdc` (and root `docs/MOBILE_*.md`). Prefer those over kit
  `AppLog` / desktop-shell guidance when they conflict.
- Rules 14–18 and kit §4 layout below describe the **kit target**, not the current phone-first shell
  (`TesShell` + `home_menu.dart`). Do not rewrite the shell to match them in drive-by changes.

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
- cache tables / outbox / existing API helpers that already hold this data
- services, controllers, models, and endpoints already doing part of it
- widgets in `lib/widgets/` / feature folders; home menu routes that overlap
- do **not** reuse `tool/kit_starter/` unless an approved migration plan says so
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

**Live app (required for day-to-day work):**

```bash
dart format --output=none --set-exit-if-changed lib test
flutter analyze
flutter test
# when rules/docs sync scripts change:
dart run scripts/sync_ai_rules.dart --check
# credentials never tracked:
git check-ignore -q docs/credentials/probe.txt && git ls-files docs/credentials
```

Do **not** require kit-only gates until an approved migration lands: `build_runner`, `drift_dev`,
`flutter gen-l10n`, `osv-scanner`, `--fatal-infos`, or tests under `tool/kit_starter/`.

Also, depending on what changed:
- **API / cache:** no duplicate list fetches; respect `mobile-performance` stale-while-revalidate rules.
- **UI:** smoke the touched menu on a phone-sized viewport; do not break login → home → that menu.
- **Logging:** events that matter for field ops still go through `AppFileLogger` (remote enqueue on).
- **Security:** authorization / login failure behaviour for each new screen/action when auth changes.

If any check fails, fix it first. Never skip, silence (`// ignore:`) or delete a failing test or lint
just to go green.

## 4. Where things go (live app)

```
lib/main.dart           entry (MyApp), lifecycle hooks
lib/app_root_navigator.dart
lib/api/                AppApiClient (http), envelopes, retry
lib/cache/              sqflite MobileCacheDb / outbox / QR cache
lib/config/             ApiConfig (--dart-define)
lib/theme/              AppTheme (Material)
lib/home/               home menu, drawer, check-in gate
lib/login/ …            feature folders (*.page / *.controller / *.model)
lib/utils/              shared helpers (incl. AppFileLogger, thai_date_format, token store)
lib/widgets/            shared UI (TesShell, home panels, …)
tool/kit_starter/       unused Flutter AI Rules Kit Dart — reference only, not compiled into the app
design/tokens.json      design tokens (mockups / future UI work)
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
