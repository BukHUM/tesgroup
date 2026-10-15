# Verification — page performance regression (2026-10-14)

- Related plan: [docs/plans/2026-10-14-rules-compliance-backlog.md](../plans/2026-10-14-rules-compliance-backlog.md) (เฟส 1)

## Problem
Authenticated pages felt 1s–9s after rules-compliance work (admin / settings users).

## Root causes confirmed
| Cause | Before | After |
|---|---|---|
| `DeployInfoService::snapshot()` shelled `git` 5× per `layouts.app` render | **~1070–1339 ms** | **~0.5–1 ms** (manifest / config only) |
| `PerformanceLogging` + `DatabaseQueryLogging` opened on `APP_DEBUG=true` | triple `DB::listen` on every local request | gated by `PERF_LOGGING_ENABLED` / `DB_QUERY_LOGGING_ENABLED` (default off) |
| `QueryMonitor` default on outside production | third listener | `QUERY_MONITOR` default **false** |

## Fixes
- [app/Services/DeployInfoService.php](../../app/Services/DeployInfoService.php) — no `readGitHead()` / Process on web; use `deploy.json` then `config('deploy.git')`
- [config/deploy.php](../../config/deploy.php) — git fallback keys
- [config/project.php](../../config/project.php) — `perf_logging` / `db_query_logging` / `query_monitor` explicit flags
- Middleware gating; `.env.example` docs
- Transactions: per-request memo for `filterRouteOptions`; search no longer forces unified view

## Measurements
### DeployInfo
```
manifest_read_ms ≈ 0.4
snapshot_ms before ≈ 1073 (source=git)
snapshot_ms after  ≈ 0.5–0.9 (source=manifest)
```

### Warm page TTFB (user with settings permission, HTTP kernel in-process)
| Path | ms (warm) |
|---|---|
| /dashboard | ~68 |
| /users | ~70–77 |
| /hospitals | ~68–74 |
| /transactions | ~50–58 |
| /settings | ~9–12 |

Cold first hit can still be hundreds of ms (bootstrap / cache); the ~1s git floor is gone.

## Tests run
```
php vendor/phpunit/phpunit/phpunit --filter "/(DeployManifestTest|RequestDiagnosticsGatingTest|QueryMonitorAssertsQueries|BatchCheckoutStatus|LoginThrottle)/"
→ OK
```

## How to re-enable diagnostics (local only)
```
PERF_LOGGING_ENABLED=true
DB_QUERY_LOGGING_ENABLED=true
QUERY_MONITOR=true
```
Do not tie these to `APP_DEBUG`.
