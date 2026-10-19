# AGENTS.md — Project rules for AI coding agents

This is the single source of truth for every AI agent working in this repository
(Codex, Cursor, Claude Code, Google Antigravity, and any tool that reads `AGENTS.md`).
Topic rules live in `.ai/rules/` and are synced into each tool's own folder by
`php scripts/sync-ai-rules.php`. Never edit the generated copies directly.

## 0. Project facts (edit this block once per project)

| Key | Value |
|---|---|
| Project name | `TES Group — Waste Transportation Management System` |
| Table prefix | `tb_` — `APP_TABLE_PREFIX` in `.env` |
| Stack | Laravel 13.x (PHP 8.3+), MariaDB 11.4 LTS+, Blade + Alpine.js, Tailwind CSS v4, Vite |
| Locale / timezone | `th` / `Asia/Bangkok` |
| Date display | Thai short date, Buddhist year: `29 ก.ย. 2569` |
| Default page size | 20 (options: 20, 40, 50, 100) |

## 1. Non-negotiable rules

1. **Plan before code.** Follow the workflow in §2 for every task, including "small" ones.
2. **Mockup before UI code.** No Blade page is built until its mockup in `docs/mockups/` is approved.
3. **Reuse before you write.** Search the codebase for an existing class, component, scope,
   Form Request, Action or Blade component first. Duplicate logic is a defect.
4. **Never touch Laravel core.** Do not edit `vendor/`, do not copy framework classes into `app/`
   to change them, do not depend on `@internal` APIs. Extend via service providers, macros,
   middleware, events, policies and your own classes. `composer update` must always be safe.
5. **Every business table has the project prefix** (`{{TABLE_PREFIX}}`). Laravel's own tables
   (`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`,
   `failed_jobs`, `migrations`, `personal_access_tokens`) keep their default names.
6. **Database quality is a gate:** 3NF by default, no N+1, no duplicate queries, no query
   without a supporting index on list/search screens. See `.ai/rules/20-database.md`.
7. **OWASP Top 10:2025 applies to every change.** See `.ai/rules/30-security.md`.
8. **Fast by default** — pages and APIs have performance budgets. See `.ai/rules/60-performance.md`.
9. **Verify after every change** (§3). Never report "done" without the verification output.
10. **UI must look hand-crafted, not AI-generated.** See `.ai/rules/50-ui-ux.md`.
11. **One focus indicator per field:** ring only — the border colour must not change on focus.
12. **Every list has pagination** — default 20, selector 20/40/50/100, whitelist-validated.
13. **Dates shown to users are Thai** (`29 ก.ย. 2569`) via `App\Support\ThaiDate` only.
14. **Sidebar:** groups collapsed by default; accordion (only one top-level group open); state saved per user in the DB
 (restored after re-login, never shared between users); no visible scrollbar but scrollable;
 hamburger toggles full ↔ icon rail on desktop (icons always visible, never fully hidden). Details in `.ai/rules/55-layout.md`.
15. **Settings-type pages:** top-level sections = tabs; sub-sections = collapsible panels (collapsed by
    default, state saved per user); every non-obvious setting has a hint (why + official link + steps).
    Details in `.ai/rules/50-ui-ux.md` → Settings & multi-section pages.
16. **Credentials live only in `docs/credentials/` (git-ignored) and `.env`.** Never read, print or copy
    from that folder; never commit it. Details in `.ai/rules/90-docs.md`.
17. **App shell:** content fills the width beside the sidebar (no centered `max-w-*` on `<main>`),
    header and main share `.page-gutter`; account actions (โปรไฟล์, ออกจากระบบ …) only in the top-right
    user menu, never in the sidebar. Details in `.ai/rules/55-layout.md`.
18. **Thai UI copy is native Thai** — menus, tabs, panel titles, hints, buttons, flash and errors must read
    naturally to Thai users (not English word-order translated into Thai). See `.ai/rules/70-localization.md` → Text.

## 2. Workflow for every task

**Step 1 — Understand.** Read the requirement in `docs/requirements/`. Restate it in your own words,
list assumptions and open questions. If something blocks correctness, ask before continuing.

**Step 2 — Analyse what already exists.** Search before designing:
- models, tables and migrations that already hold this data (avoid duplicate tables/columns)
- Actions, Services, Query classes, scopes, Form Requests, Policies that already do part of it
- Blade components in `resources/views/components/ui/` and Alpine components in `resources/js/`
- routes and features that overlap with this requirement
Write down what will be **reused**, **extended** or **newly created**, and why.

**Step 3 — Plan step by step.** Save the plan to `docs/plans/YYYY-MM-DD-<feature>.md`
using `docs/plans/_TEMPLATE.md`: numbered steps, files touched, DB changes (with indexes),
security notes, risks, and how each step will be verified. Wait for approval on anything
larger than a trivial fix.

**Step 4 — Mockup (UI work).** Build/update `docs/mockups/<feature>/` (static HTML + Tailwind,
using the shared tokens). Cover mobile / tablet / desktop, empty, loading and error states.
Get approval.

**Step 5 — Implement in small steps.** One step of the plan at a time; verify each step (§3)
before moving on. Keep controllers thin; put logic in Actions / Query classes.

**Step 6 — Document.** Update ERD / data dictionary, API docs, ADRs, and
`docs/qa/verification-log/`. Report what was verified and the results.

## 3. Verification (run after every change)

```bash
./vendor/bin/pint --test                 # code style
./vendor/bin/phpstan analyse             # static analysis (Larastan, level ≥ 6)
php artisan test --parallel              # unit + feature + convention tests
php artisan migrate:fresh --seed --env=testing   # schema builds from zero and rolls back
npm run build                            # front-end compiles
composer audit && npm audit --omit=dev   # supply-chain check (after dependency changes)
git check-ignore -q docs/credentials/probe.txt && git ls-files docs/credentials   # credentials never tracked
```

Also, depending on what changed:
- **Queries:** check Debugbar/Telescope (local only) for duplicates and N+1; run `EXPLAIN` on new
  list/search queries — no full scans on growing tables.
- **UI:** check 360px, 768px, 1280px widths; keyboard navigation; focus shows ring only.
- **Security:** authorization test for each new route (allowed + forbidden case).

If any check fails, fix it before continuing. Never skip, silence or delete a failing test to pass.

## 4. Where things go

```
app/Actions/            one business operation per class (CreateOrder, ApproveLeave)
app/Enums/              backed enums for fixed value sets
app/Http/Controllers/   thin controllers — Web/ and Api/V1/
app/Http/Requests/      validation + authorize() for every write
app/Http/Resources/     API output shape
app/Models/             Eloquent models (explicit $table with prefix, explicit $fillable)
app/Policies/           authorization for every model exposed to users
app/Queries/            reusable read/list/report queries
app/Services/           integrations with external systems
app/Support/            ThaiDate, PerPage, small shared helpers
app/View/Components/    class-based Blade components when logic is needed
config/project.php      project conventions (prefix, page sizes, date formats)
resources/views/components/ui/   shared UI kit (input, button, table, pagination …)
resources/js/components/         Alpine.data() components
docs/                   requirements, plans, mockups, design, decisions, ops, qa, security
docs/credentials/       LOCAL ONLY, git-ignored — never read or commit
```

## 5. Topic rules (read the matching file before working in that area)

| File | Read before touching |
|---|---|
| `.ai/rules/10-architecture.md` | any PHP in `app/`, clean code, reuse, not touching core |
| `.ai/rules/20-database.md` | migrations, models, queries, seeders |
| `.ai/rules/30-security.md` | routes, controllers, requests, auth, uploads, views |
| `.ai/rules/40-api.md` | `routes/api.php`, API controllers, resources |
| `.ai/rules/50-ui-ux.md` | Blade, CSS, Alpine, mockups, forms, tables, settings pages |
| `.ai/rules/55-layout.md` | app shell, sidebar, navigation config, user menu |
| `.ai/rules/60-performance.md` | anything on a hot path, caching, assets |
| `.ai/rules/70-localization.md` | dates, numbers, Thai UI copy (native tone), pagination |
| `.ai/rules/80-testing.md` | tests and verification |
| `.ai/rules/90-docs.md` | anything in `docs/` |

## 6. Communication

- Answer the user in Thai unless asked otherwise; code, identifiers and commit messages in English.
- When you are unsure, say so and ask — do not invent tables, routes, packages or config keys.
- Do not add a new Composer/NPM package without stating why an existing one is not enough.

> **Monorepo:** everything under `mobile_app/` is a Flutter app and follows `mobile_app/AGENTS.md`
> and `mobile_app/.ai/rules/` instead of the Laravel rules in this file.
