# API v1

Base URL: `/api/v1` · Auth: Sanctum · Rate limit: `throttle:api`
รูปแบบ error: `{ "message": "...", "errors": { "field": ["..."] } }`
Pagination: `?per_page=20|40|50|100&page=N` → `data`, `links`, `meta`

## <Resource>
| Method | Path | สิทธิ์ | Request | Response | Status |
|---|---|---|---|---|---|
| GET | /customers | customers.viewAny | filter, sort, per_page | CustomerResource[] | 200 |
