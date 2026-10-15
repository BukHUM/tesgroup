---
description: Fast and secure API consumption with dio — base URL, versioning, auth header, JSON contract (data/meta/links, error shape), typed DTOs, pagination params, retries, idempotency, cancellation, caching and tests. Read before ApiClient, repositories, DTOs or anything that calls the network.
globs: lib/core/network/**/*.dart, lib/features/**/data/**/*.dart, lib/core/auth/**/*.dart, lib/core/preferences/**/*.dart, test/**/*_repository_test.dart
alwaysApply: false
---

# Networking — fast and secure API consumption

## Structure
- One `Dio` instance built by `createDio()` in `lib/core/network/api_client.dart`, wrapped by `ApiClient`.
  Repositories receive `ApiClient` through `apiClientProvider`; no other code creates `Dio` or imports `package:dio`
  outside `lib/core/network/`, `lib/core/diagnostics/` and `features/*/data/` (convention test).
- Base URL: `AppConfig.apiBaseUri()` (origin only, https) + `api/v1/`. Request paths are relative without a
  leading slash: `client.get('orders')`, `client.post('orders/$publicId/approve')`.
- Resource-style endpoints with plural nouns; actions as sub-resources. Identifiers are `public_id` ULIDs.
- Default headers: `Accept: application/json`, `Accept-Language: th`. Bearer token added by `AuthInterceptor`.

## Contract (aligned with the backend kits)
- Success: `{ "data": … }`; lists add `meta` and `links`:
  `meta.current_page`, `meta.per_page`, `meta.total`, `meta.last_page` (offset pagination) or
  `meta.next_cursor` / `meta.prev_cursor` (cursor pagination). Parsed by `PageResult.fromJson`.
- Errors: `{ "message": "...", "errors": { "field": ["..."] } }` with status 400, 401, 403, 404, 409, 422, 429, 500.
  `ApiError.fromDio` maps them to a sealed type: `ValidationFailed` (422, field errors), `Unauthenticated` (401),
  `Forbidden` (403), `NotFound` (404), `Conflict` (409), `RateLimited` (429 + `Retry-After`), `ServerFailure` (5xx),
  `NetworkFailure` (timeout/offline), `RequestCancelled`, `UnexpectedResponse` (other statuses). UI switches on the type; never on status codes.
- Dates: ISO 8601 with offset (`2026-09-29T14:30:00+07:00`) parsed with `ApiDate.parse`, sent with `ApiDate.format`;
  date-only fields as `2026-09-29` (`ApiDate.parseDate` / `ApiDate.formatDate`). Thai formatting happens only in widgets.
- Money: decimal strings (`"1250.00"`) ↔ `int` satang via `Money.parseMinor` / `Money.formatDecimal`. Never `double`.

## DTOs
- Hand-written `fromJson` using Dart 3 pattern matching; throw `FormatException` on shape mismatch:
  ```dart
  factory OrderDto.fromJson(Map<String, Object?> json) => switch (json) {
        {'public_id': final String id, 'status': final String status, 'total': final String total} =>
          OrderDto(publicId: id, status: OrderStatus.fromJson(status), totalSatang: Money.parseMinor(total)),
        _ => throw FormatException('Invalid order: ${json.keys}'),
      };
  ```
- DTOs are immutable; repositories map DTO → domain model. Widgets never see raw JSON maps.
- Parse large payloads (> 100 KB) off the UI isolate with `Isolate.run`.

## Pagination params
- `page`, `per_page` from `PageQuery` (`PerPage.resolve` → 20/40/50/100, invalid → 20); `cursor` for cursor lists.
- Infinite scroll on phones loads the next page with the same `per_page`; it never loads all pages up front.

## Reliability
- Timeouts: connect 5 s, send 10 s, receive 10 s (`createDio`). Longer only per request with a reason.
- `RetryInterceptor` retries only idempotent requests (GET/HEAD, or a request carrying `Idempotency-Key`) on
  timeouts, connection errors, 502/503/504 — max 2 retries, 200 ms × attempt backoff. Never retry 4xx.
- Create/payment endpoints that a client may resend carry `Idempotency-Key: <ULID>` (generated once per user action
  and reused on retry).
- 429: respect `Retry-After`; show "ลองใหม่อีกครั้งในอีกสักครู่" — no automatic hammering.
- Cancellation: search and filter requests pass a `CancelToken`; a new query cancels the previous one;
  screens cancel in-flight requests on dispose (`ref.onDispose(token.cancel)`). Debounce text search 300 ms.
- Offline: detect `NetworkFailure`, show cached data with a "ข้อมูลล่าสุดเมื่อ …" note (ThaiDate) and a retry action.

## Speed
- Ask only for fields the screen uses (`fields=`/`include=` if the API supports it) — agree it in the API doc.
- One provider per resource+params; `ApiClient.get` shares identical in-flight GETs; no request in `build`.
- Cache read-heavy, rarely-changing data (lookups, settings) locally with a TTL; send `If-None-Match` when the API
  returns `ETag`, and handle `304`.
- Heavy work (exports, reports): the API returns `202` + status URL; poll with backoff or wait for a push.
- Budget: ≤ 5 requests per screen load, zero duplicates; show cached content within 300 ms when available.

## Auth
- `AuthInterceptor` adds `Authorization: Bearer <token>` from `TokenStore` (cached in memory after first read).
- On 401: clear the session once (`onUnauthenticated`) and let the router redirect to login. No refresh-token
  loop unless the backend offers refresh tokens (ADR: single-flight refresh, then retry once).
- Never log headers, tokens or request/response bodies containing personal data. `RequestMonitor` logs method,
  path and timing only.

## Tests (every repository method)
- Use a fake `HttpClientAdapter` (`test/support/fake_http_adapter.dart`) — no real network in tests.
- Cover: 200/201 happy path (DTO mapped), 401 → `Unauthenticated`, 403 → `Forbidden`, 422 → field errors,
  timeout → `NetworkFailure`, malformed JSON → `FormatException`.
- List loads assert request count and no duplicate requests (`RequestMonitor`).

## Documentation
- Every consumed endpoint is listed in `docs/design/api/api-v1.md` (method, path, params, response fields used,
  error cases) in the same change. If the backend kit owns the OpenAPI file, link to it instead of copying.
