---
description: Fast and secure REST API rules — versioning, auth, validation, resources, pagination, rate limits, caching, error format. Read before routes/api.php or API controllers/resources.
globs: routes/api.php, app/Http/Controllers/Api/**/*.php, app/Http/Resources/**/*.php, app/Http/Requests/Api/**/*.php
alwaysApply: false
---

# API — fast and secure

## Structure
- Prefix and version: `/api/v1/...`; controllers in `app/Http/Controllers/Api/V1/`.
- Resource-style routes (`Route::apiResource`) with plural nouns; actions as sub-resources
  (`POST /api/v1/orders/{order}/approve`).
- Input: Form Request (validation + `authorize()`); output: API Resource. Never return a model
  or `toArray()` directly — it leaks columns.
- Identifiers in URLs/responses: `public_id` (ULID).

## Auth & protection
- Sanctum (SPA cookie or token). Tokens have abilities and expiry; revoke on logout.
- `throttle:api` on every group; stricter named limiters for login, search, export.
- Same OWASP rules as web (`.ai/rules/30-security.md`). CORS explicit origins only.
- Idempotency key header for create/payment endpoints that clients may retry.

## Response format
- Success: API Resource / ResourceCollection (`data`, plus `meta` and `links` for pagination).
- Errors: Laravel's default JSON shape `{ "message": "...", "errors": { "field": ["..."] } }`
  with correct status: 400, 401, 403, 404, 409, 422, 429, 500. No stack traces.
- Dates in API: ISO 8601 with offset (`2026-09-29T14:30:00+07:00`). Thai formatting is a UI concern;
  add a separate `*_display` field only if a client really needs it.

## Pagination
- Same rule as UI: `per_page` in `[20, 40, 50, 100]`, default 20, via `App\Support\PerPage`.
- Large or infinite lists: `cursorPaginate()`.

## Speed
- Budget: p95 < 300 ms for reads, < 500 ms for writes at expected load.
- Select only the columns the Resource uses; eager load relations used by the Resource
  (`whenLoaded()` in Resources so nothing lazy-loads).
- Cache read-heavy, rarely-changing data (lookups, settings) in Redis with explicit invalidation
  on write. Use `Cache::flexible()` (stale-while-revalidate) for dashboards.
- `ETag` / `Cache-Control` for cacheable GETs. gzip/brotli at the web server.
- Heavy work (exports, emails, external calls) → queued jobs; return 202 + status endpoint.
- Every endpoint has a feature test covering: 200/201 happy path, 401, 403, 422, and a
  query-count assertion for list endpoints.

## Documentation
- Keep `docs/design/api/` up to date (OpenAPI `openapi.yaml` or `api-v1.md`) in the same change.
