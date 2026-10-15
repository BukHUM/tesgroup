---
description: On-device SQLite (drift) schema design, table prefix, naming, indexing, normalization and query rules, plus remote-data rules (no N+1 or duplicate requests, caching, offline). Read before tables, DAOs, migrations, repositories or providers that load data.
globs: lib/core/data/**/*.dart, lib/features/**/data/**/*.dart, lib/core/preferences/**/*.dart, build.yaml, drift_schemas/**, test/drift/**
alwaysApply: false
---

# Data — on-device database and remote data, designed as a DBA would accept

## Engine & connection
- drift on SQLite, opened with `driftDatabase(name: 'app')` from `drift_flutter` (runs on a background isolate).
- `PRAGMA foreign_keys = ON` in `MigrationStrategy.beforeOpen` — SQLite ignores FKs without it.
- `build.yaml`: `store_date_time_values_as_text: true` (ISO 8601 text, values written in UTC) and the
  `databases:` entry used by `dart run drift_dev make-migrations`.
- One `AppDatabase` per app (`lib/core/data/app_database.dart`); features add tables/DAOs to it, never a second database file
  unless an ADR says so (e.g. a separately encrypted store).
- The local database is a cache/offline store. When a backend exists, the server is the source of truth.

## Table prefix
- Every table created by this app: `{prefix}{plural_snake}` → `crm_customers`, `crm_order_items`.
- Declare it explicitly on every table class: `@override String get tableName => 'crm_customers';`
  (a string literal — drift reads it at build time).
- Engine-owned tables keep their names: `sqlite_*` (e.g. `sqlite_sequence`), `android_metadata`.
- Per-user data shared with the backend (preferences) uses the same names as the backend kit:
  `{prefix}user_preferences`.
- `test/conventions/table_prefix_test.dart` must stay green.

## Naming
| Item | Rule | Example |
|---|---|---|
| Column | Dart getter `camelCase` → SQL `snake_case` (drift default), singular, no table name repeated | `name`, not `customerName` in `crm_customers` |
| Foreign key | `{singular}Id` → `{singular}_id` | `customerId` → `customer_id` |
| Boolean | `is` / `has` prefix | `isActive` → `is_active` |
| Timestamp | `At` suffix, `DateTimeColumn`, stored UTC | `approvedAt` |
| Date only | `Date` suffix, `DateTimeColumn` holding UTC midnight (`ApiDate.parseDate`) | `birthDate` |
| Money | `IntColumn` in minor units (satang) — never `RealColumn`/`double` | `totalSatang` |
| Status / type | Dart enum via `textEnum<OrderStatus>()` (stable when enum order changes) | `status` |
| Index | `{table}_{columns}_index`, unique `{table}_{columns}_unique` | `crm_orders_customer_id_status_index` |

## Keys & integrity
- Local PK: `IntColumn get id => integer().autoIncrement()();` — never sent to the server.
- Server identity: `TextColumn get publicId => text()();` (ULID from the API) with a unique index.
  URLs, deep links and API calls use `publicId`, never the local `id`.
- Every relation has a real FK: `integer().references(Customers, #id, onDelete: KeyAction.restrict)()`.
  `restrict` by default; `cascade` only for owned children (order → order_items); `setNull` only for nullable-by-design columns.
- Columns are NOT NULL by default; `.nullable()` only when "unknown/not applicable" is a real state.
- Business keys get a unique constraint (`uniqueKeys` or a unique `@TableIndex`).
- No comma-separated lists or JSON text for relational data. JSON text only for truly schemaless payloads
  (e.g. a preference value, a raw push payload).

## Normalization
- **3NF** by default: every non-key column depends on the key, the whole key, nothing but the key.
- Repeated groups → child table. Values reused across rows (province, unit, category) → lookup table
  synced from the API.
- Denormalize only for a measured reason (e.g. a list snapshot for offline display); record it in an ADR
  and refresh it in the same transaction/sync step.
- Before creating a table, check that no existing table already stores this entity.
- Every table/column is documented in `docs/design/database/data-dictionary.md` and the ERD.

## Indexing
- Index every column used in `WHERE`, `JOIN`, `ORDER BY` of list/search queries (`@TableIndex`).
- Composite order: equality columns → range column → sort column, e.g. `(customer_id, status, created_at)`.
- Don't duplicate indexes (`(a, b)` already covers `(a)`). Don't wrap indexed columns in functions —
  compare ranges (`createdAt.isBetweenValues(start, end)`), not `date(created_at) = ?`.
- `LIKE '%term%'` on a growing table is not allowed → FTS5 virtual table (drift supports `.drift` files) or server search.
- Every new list/search query: run `EXPLAIN QUERY PLAN` in a test on realistic row counts — expect
  `SEARCH ... USING INDEX`, never `SCAN <growing table>`. Note the result in the verification log.

## Query rules (local)
- **No N+1:** load related rows with a join (`select(..).join([...])`) or one `isIn(ids)` query, never one query per row.
- **No duplicate queries:** the same SQL + arguments must not run twice per screen load. Load once in one provider
  and share it; `QueryMonitor` reports duplicates in debug and tests assert them.
- **No queries in `build`**, in widget constructors, or per list item. Widgets read providers only.
- Select only needed columns for lists (`selectOnly(..)..addColumns([...])`) when rows are wide.
- Existence: a `LIMIT 1` query, not `get().length > 0`. Bulk writes in `batch((b) => b.insertAll(..))`.
- Multi-write operations inside `transaction(() async { ... })`.
- Raw SQL only through `customSelect`/`customStatement` with `variables:`; never interpolate input.
- Sort/filter column names come from a whitelist (enum → column map), never directly from user input.
- Budgets: ≤ 15 local queries per screen load, none > 50 ms on a mid-range device.

## Remote data (repositories)
- **No duplicate requests:** one provider per resource+params; `ApiClient.get` shares identical in-flight GETs;
  never refetch on every rebuild.
- **No N+1 requests:** never call a detail endpoint per list row — ask the backend for an `include=`/embedded
  field or a batch endpoint (record the contract in `docs/design/api/api-v1.md`).
- Lists are paginated server-side (`page`, `per_page` from `PerPage`); never download "everything" to filter on device.
- Cache policy per repository, written in the plan: network-first, cache-first with TTL, or offline-first sync.
  Lookups (provinces, units) are cache-first with a TTL and refreshed in the background.
- Writes go to the server first; the local cache is updated from the server response (single source of truth).
  Offline writes need a queue table + conflict rule decided in an ADR.
- On logout, delete all user-scoped rows and cached responses (`SessionNotifier.signOut`).
- Budgets: ≤ 5 requests per screen load, zero duplicates.

## Migrations
- `schemaVersion` increases by 1 per release that changes the schema; one concern per step.
- Use `dart run drift_dev make-migrations`: it stores schema snapshots in `drift_schemas/`, generates
  step-by-step migration helpers and migration tests in `test/drift/`. Commit all of them.
- Never edit a migration step that has shipped to users — add a new step.
- Large data rewrites run in a transaction and are tested with a copy of realistic data.
- Seed lookup data idempotently (`insertOnConflictUpdate`); demo data only in a debug-only `DemoSeeder`.
- Test factories for every model live in `test/factories/`.
