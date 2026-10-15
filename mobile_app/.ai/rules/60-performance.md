---
description: Performance budgets and techniques for Flutter — frame times, startup, app size, memory, local queries and network requests, isolates, images, lists, release build flags, profiling and monitoring. Read before hot-path widgets, lists, images, data loading, caching or release/build changes.
globs: lib/**/*.dart, pubspec.yaml, android/app/build.gradle*, ios/Runner/**, integration_test/**
alwaysApply: false
---

# Performance — fast UI and fast data

## Budgets (measured in profile/release mode on a mid-range Android device + an older supported iPhone)
| Metric | Budget |
|---|---|
| Frame build + raster (60 Hz) | p90 < 16 ms, no jank on list scroll (120 Hz devices: p90 < 8 ms) |
| Cold start → first useful frame | < 2.0 s (warm < 1.0 s) |
| Screen data visible | < 300 ms from cache; < 1.0 s p95 from network |
| Network requests per screen load | ≤ 5, zero duplicates, zero N+1 |
| Local queries per screen load | ≤ 15, zero duplicates, none > 50 ms |
| Android download size (per ABI, from `--analyze-size`) | < 20 MB; iOS download < 35 MB |
| Memory | no growth after opening/closing a screen 20 times (DevTools memory) |
| Web target only | LCP < 2.5 s, INP < 200 ms, CLS < 0.1 |

A change that breaks a budget needs a fix or an ADR explaining the exception.

## Rendering
- `const` widgets wherever possible; split large `build` methods into widget classes so only the changed part rebuilds.
- `ref.watch(provider.select(...))` when a widget needs one field of a larger state.
- Lists: `ListView.builder`/`separated` (or `AppTable`) with stable keys; `itemExtent`/`prototypeItem` for fixed-height
  rows. Never `shrinkWrap: true` lists inside scroll views for long content, never a `Column` of many rows.
- Avoid `Opacity`/`ClipPath`/`saveLayer` in animations (use `FadeTransition`, pre-clipped assets);
  `RepaintBoundary` only where DevTools shows a benefit.
- No `BackdropFilter`/blur on scrolling content.
- Work longer than ~8 ms (JSON > 100 KB, image processing, crypto, sorting thousands of items) → `Isolate.run`.
- Animations ≤ 200 ms, only for feedback; respect `MediaQuery.disableAnimationsOf`.

## Data
- Follow `.ai/rules/20-data.md` and `.ai/rules/40-networking.md`: indexes, joins instead of N+1, one provider per
  resource, shared in-flight GETs, server-side pagination, cancellation and 300 ms debounce for search.
- drift runs on a background isolate (`driftDatabase`); still keep queries small and indexed.
- Cache lookups/settings with a TTL; show cached data first, refresh in the background.
- Per-session values used many times (current user, preferences) are loaded once into a kept-alive provider.
- Never cache per-user data under a key that another user could read (keys include the user public id; cleared on logout).

## Startup
- `main` does the minimum: bindings, error handlers, `ProviderScope`. Open the database, read the token and load
  preferences lazily/in parallel behind a short, layout-stable splash.
- No network call blocks the first frame. Defer analytics/crash SDK initialisation until after the first frame.
- Avoid large assets at startup; precache only the first screen's images.

## Assets & size
- Fonts bundled once (IBM Plex Sans Thai: only the weights used — Regular, Medium, SemiBold); no `google_fonts` runtime download.
- Images: WebP/AVIF where supported, sized for the largest display they appear on, `cacheWidth`/`cacheHeight` for thumbnails,
  explicit width/height to avoid layout shift.
- Icons through the icon font (`AppIcons`) — tree-shaken in release builds; never `--no-tree-shake-icons`.
- Check size on every release: `flutter build appbundle --release --analyze-size` (and `ipa --analyze-size` on macOS).
- Heavy features (charts, PDF, maps) only in the feature that needs them; prefer the SDK over a new package.

## Release builds
- Android: `flutter build appbundle --release --obfuscate --split-debug-info=build/symbols --dart-define-from-file=env/prod.json`
- iOS: `flutter build ipa --release --obfuscate --split-debug-info=build/symbols --dart-define-from-file=env/prod.json`
- Never ship a debug or profile build. Keep R8 enabled. Upload `build/symbols` privately to the crash tool.

## Monitoring
- Local: Flutter DevTools (Performance, CPU profiler, Memory, Network) in `flutter run --profile`.
- `QueryMonitor` (drift) and `RequestMonitor` (dio) log duplicate, N+1 and slow calls in debug/profile and back the
  test assertions.
- `integration_test/` contains a scroll + navigation flow wrapped in
  `IntegrationTestWidgetsFlutterBinding.ensureInitialized().watchPerformance(...)`; CI stores the summary.
- Production: crash/ANR reporting and performance monitoring through one provider chosen by ADR; alert on crash-free
  sessions < 99.5 % or budget breaches.
