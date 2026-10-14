---
description: MariaDB schema design, naming, table prefix, indexing, normalization and query rules (no N+1, no duplicate or slow queries). Read before migrations, models or queries.
globs: database/**/*.php, app/Models/**/*.php, app/Queries/**/*.php, app/Actions/**/*.php
alwaysApply: false
---

# Database (MariaDB) — design as a professional DBA would accept

## Server & connection
- MariaDB 11.4 LTS or newer, InnoDB only, `DB_CONNECTION=mariadb` (Laravel's MariaDB driver).
- Charset `utf8mb4`, collation `utf8mb4_unicode_ci` (or `utf8mb4_uca1400_ai_ci` if all environments are ≥ 10.10). Same in every environment.
- Strict SQL mode stays ON (`'strict' => true`).
- Dev/staging: slow query log on (`long_query_time = 0.5`, `log_queries_not_using_indexes = ON`).

## Table prefix
- Every table created by this project: `{prefix}{plural_snake}` → `crm_customers`, `crm_order_items`.
- Laravel default tables keep their names (see AGENTS.md rule 5). Do not add columns to `users`
  for business data — create `{prefix}user_profiles` (1:1) instead.
- Models always declare the table explicitly: `protected $table = 'crm_customers';`
- Pivot tables: `{prefix}{singular_a}_{singular_b}` in alphabetical order, and pass the name to
  `belongsToMany(Tag::class, 'crm_customer_tag')`.
- `tests/Feature/Conventions/TablePrefixTest.php` must stay green.

## Naming
| Item | Rule | Example |
|---|---|---|
| Column | `snake_case`, singular, no table name repeated | `name`, not `customer_name` in `crm_customers` |
| Foreign key | `{singular}_id` | `customer_id` |
| Boolean | `is_` / `has_` | `is_active` |
| Timestamp | `_at` (DATETIME/TIMESTAMP) | `approved_at` |
| Date only | `_date` (DATE) | `birth_date` |
| Money | `DECIMAL(15,2)` — never FLOAT/DOUBLE | `total_amount` |
| Status / type | backed enum → `VARCHAR(30)` or `TINYINT UNSIGNED`; lookup table if users can edit the list | `status` |
| Index | Laravel default names; composite named by purpose if long | `crm_orders_customer_id_status_index` |

## Keys & integrity
- PK: `$table->id()` (BIGINT UNSIGNED). Never expose sequential IDs in public URLs/APIs for
  user-owned resources — add `public_id` ULID (`HasUlids` + `uniqueIds(): ['public_id']`, route key `public_id`).
- Every relation has a real foreign key: `foreignId('customer_id')->constrained('crm_customers')`.
  Choose `->restrictOnDelete()` by default; `->cascadeOnDelete()` only for owned children
  (order → order_items); `->nullOnDelete()` only when the column is nullable by design.
- `NOT NULL` by default; nullable only when "unknown/not applicable" is a real state.
- Unique business keys get a unique index (`code`, `email`, `tax_id`). With soft deletes,
  include `deleted_at` in the unique index or use a generated column — decide in the plan.
- No native `ENUM` columns (costly ALTERs). No comma-separated lists or JSON for relational data.
  JSON columns only for truly schemaless payloads (e.g., raw webhook body).

## Normalization
- Design to **3NF** by default: every non-key column depends on the key, the whole key, nothing but the key.
- Repeated groups → child table. Values reused across rows (province, unit, category) → lookup table.
- Denormalize only for a measured performance reason (counter cache, report snapshot);
  record it in an ADR and keep it consistent in the same Action/transaction or via event.
- Before creating a table, check that no existing table already stores this entity.
- Every table/column is documented in `docs/design/database/data-dictionary.md` and the ERD.

## Indexing
- Index every column used in `WHERE`, `JOIN`, `ORDER BY` on list/search screens.
- Composite order: equality columns → range column → sort column. e.g. `(customer_id, status, created_at)`.
- Don't duplicate indexes (an index on `(a,b)` already covers `(a)`).
- Don't wrap indexed columns in functions: `whereDate('created_at', …)` → use a range
  `whereBetween('created_at', [$start, $end])`.
- `LIKE '%term%'` on large tables is not allowed → FULLTEXT index or a search engine.

## Query rules
- **No N+1:** eager load with `with()`, `withCount()`, `withSum()`, `withExists()`. Strict mode catches lazy loading.
- **No duplicate queries:** the same SQL + bindings must not run twice per request. Load once and pass it
  down; memoize with `once()` for per-request values; cache shared lookups.
- **No queries in Blade, accessors called per row, or inside loops.**
- Select only needed columns on lists: `select(['id','public_id','name','status','created_at'])`.
- `exists()` instead of `count() > 0`; `upsert()`/`insert()` for bulk writes; `chunkById()`/`lazyById()` for batch jobs.
- Deep pagination on big tables/APIs → `cursorPaginate()` (keyset) instead of OFFSET.
- Multi-write operations inside `DB::transaction()`; lock rows (`lockForUpdate()`) when concurrent updates matter.
- Raw SQL only with bindings: `whereRaw('score > ?', [$min])`. Never concatenate user input.
- Sorting/filter column names come from a whitelist, never directly from the request.
- Every new list/search query: run `EXPLAIN` on realistic data — no `type=ALL` on growing tables,
  `rows` examined proportional to rows returned. Note the result in the plan/verification log.
- Target: ≤ 15 queries per page, no single query > 100 ms at expected data volume.

## Migrations
- One concern per migration; always implement `down()`.
- Never edit a migration that has run on a shared environment — create a new one.
- Large-table changes (add index, change column) planned for online DDL (`ALGORITHM=INPLACE, LOCK=NONE`) and noted in `docs/ops/`.
- Seeders: lookup/reference data seeders are idempotent (`upsert`); demo data only in `DemoSeeder`.
- Factories for every model (used by tests).
