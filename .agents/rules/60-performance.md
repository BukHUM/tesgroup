---
trigger: model_decision
description: "Performance budgets and techniques for both front-end and back-end (queries, caching, queues, assets, deployment optimisation). Read before hot-path code, caching, assets or deployment changes."
---

<!-- GENERATED from .ai/rules/ by scripts/sync-ai-rules.php — do not edit. -->

# Performance — fast front and back

## Budgets (measured on staging with realistic data)
| Metric | Budget |
|---|---|
| Server response (TTFB) for pages | < 200 ms p95 |
| API read / write | < 300 ms / < 500 ms p95 |
| Queries per page | ≤ 15, zero duplicates, zero N+1 |
| Single query | < 100 ms |
| LCP / INP / CLS | < 2.5 s / < 200 ms / < 0.1 |
| JS per page (gzip) | < 100 KB; CSS < 50 KB |

A change that breaks a budget needs a fix or an ADR explaining the exception.

## Back end
- Follow `.ai/rules/20-database.md` query rules (eager loading, select columns, indexes, EXPLAIN).
- Cache: Redis for cache, session and queue in production. Cache lookups/settings/dashboard
  aggregates with explicit keys `{prefix}:{entity}:{id}` and invalidate on write (model events or the Action).
  `Cache::remember()` / `Cache::flexible()`; never cache per-user data under a shared key.
- Per-request memoization with `once()` for values used many times in one request.
- Queue anything > ~200 ms that the user doesn't need to wait for: mail, notifications,
  exports, image processing, external API calls. Use Horizon or `queue:work` under a supervisor.
- Dashboards: pre-aggregate heavy numbers (scheduled job → summary table) instead of
  aggregating millions of rows per page view.
- Production deploy always runs: `composer install --no-dev --optimize-autoloader`,
  `php artisan optimize` (config/route/view/event cache), `npm ci && npm run build`.
- PHP OPcache on (with `validate_timestamps=0` in production + reload on deploy). Consider Octane
  only after profiling shows boot time matters.

## Front end
- Vite build, code-split per page entry if a page needs heavy JS (charts, editors) — load those libs
  only on that page (`@vite` per page or dynamic `import()`).
- Alpine only; no large UI libraries for things Alpine + Tailwind can do.
- Self-host fonts, subset to Thai + Latin, `font-display: swap`, preload the main weight only.
- Images: explicit width/height, `loading="lazy"`, modern formats, responsive `srcset`.
- Avoid layout shift: skeletons for async blocks, reserved space for images and ads/banners.
- Long lists are paginated server-side — never render thousands of rows and hide them with JS.
- Debounce search inputs (300 ms) and cancel stale requests.
- Static assets served with long `Cache-Control` (Vite hashed filenames) + gzip/brotli.

## Monitoring
- Local: Laravel Debugbar or Telescope (dev dependencies only) — check query count/duplicates.
- `App\Support\QueryMonitor` logs duplicate and slow queries in local/testing.
- Production: slow query log, Pulse or APM, error tracking; alert on budget breaches.
