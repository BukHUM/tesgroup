---
description: Clean code, reuse (DRY), feature-first layering, Riverpod usage and upgrade-safe Flutter architecture. Read before writing or changing Dart in lib/ or editing pubspec.yaml / platform folders.
globs: lib/**/*.dart, pubspec.yaml, analysis_options.yaml, android/**, ios/**
alwaysApply: false
---

# Architecture & clean code

## Reuse first (DRY)
- Before creating anything, search for: the same drift table/DAO, a repository method, a use case,
  a provider/notifier, a DTO, a formatter in `lib/core/formatting/`, a widget in `lib/ui/kit/`.
- If logic appears a second time, extract it (use case, repository method, extension, widget) in the
  same change. Do not leave "TODO: refactor".
- Validation shared by create/edit lives in one validator class per form (`features/x/application/x_validator.dart`),
  not copied between two screens.
- UI used twice becomes a widget in `lib/ui/kit/` (generic) or `features/x/presentation/widgets/` (feature-only).
  Extract widgets as classes, not as `Widget _buildFoo()` helper methods (classes get `const` and rebuild isolation).
- Don't over-abstract: no interface + single implementation "just in case". An `abstract interface class`
  is justified only when two real implementations exist (e.g. `PreferenceStore`: local + remote) or a test fake needs it.

## Layering (feature-first)
| Layer | Lives in | Responsibility | Must NOT |
|---|---|---|---|
| Route | `lib/navigation/app_router.dart` | path, guard (`redirect`), query params → screen args | contain business logic |
| Screen / widget | `features/x/presentation/` | layout, read providers with `ref.watch`, call notifier methods | call dio/drift, format dates by hand, hold business rules |
| Notifier / controller | `features/x/application/` | screen state (`AsyncValue`), orchestrate use cases | import widgets or `BuildContext` |
| Use case | `features/x/application/` | one business operation (`ApproveLeave`), multi-write in one transaction | render UI, read router state |
| Repository | `features/x/data/` | single entry to data: API + local cache, maps DTO ↔ model | expose `Response`/`DioException` or drift rows to UI |
| DTO / model | `features/x/data/` | typed JSON parsing, immutable models (`@immutable`, `final` fields) | perform I/O |
| DAO / table | `features/x/data/` or `lib/core/data/` | drift tables, indexes, queries | call HTTP |
| Service (platform) | `lib/core/` or `features/x/data/` | talk to device/OS (secure storage, url_launcher) behind a small class | contain domain rules |

Dependencies point inward: presentation → application → data → core. Never the reverse.

## Riverpod 3
- Providers are top-level `final` declarations next to the class they expose; no providers created inside `build`.
- `ref.watch` in `build`, `ref.read` in callbacks; never `ref.read` a provider to "get the value once" in `build`.
- One provider per data need — two widgets needing the same list share one provider (no duplicate requests).
- Screen state uses `AsyncValue` (`when`/switch) with explicit loading, error and data branches.
- Use `.autoDispose` for screen-scoped providers; keep session-wide state (current user, preferences) alive.
- Tests override dependencies with `ProviderScope(overrides: …)` / `ProviderContainer.test(overrides: …)`.
- No global mutable singletons (`static` mutable fields, service locators) for app state.

## Code style
- Effective Dart; `dart format` (tall style); `analysis_options.yaml` of this kit (strict-casts, strict-inference,
  strict-raw-types, `always_use_package_imports`, `avoid_print` as error).
- Explicit types on public APIs; no `dynamic` in public signatures; prefer `final` and `const`.
- Model fixed value sets with enums (`enum OrderStatus { draft, approved }` + `fromJson`) and sealed classes
  with exhaustive `switch`; no magic strings/ints.
- Methods do one thing; aim for < 30 lines, `build` < 60 lines, ≤ 3 levels of nesting. Early returns.
- Descriptive English names; no abbreviations like `d`, `tmp2`. Files `snake_case.dart`, one public widget per file.
- No `print`, `debugPrint`, commented-out code or `// ignore:` without a reason in committed files.
  Log through `AppLog` (`lib/core/logging/app_log.dart`).
- Configuration only through `AppConfig` (`String.fromEnvironment` appears nowhere else).
  Values come from `--dart-define-from-file=env/<flavor>.json` and are never secret.
- Async: `await` or explicitly `unawaited(...)` every Future; check `context.mounted` after an `await`
  before using `BuildContext`.

## Upgrade-safe: never touch the SDK or package internals
- Never edit the Flutter SDK, `~/.pub-cache`, or generated files; never import `package:x/src/...`
  of another package (`implementation_imports` is an error); never fork a package into `lib/`.
- Customise through documented extension points only: `ThemeData`, `ThemeExtension`, widget composition,
  dio `Interceptor`, drift `QueryInterceptor`/`MigrationStrategy`, go_router `redirect`, Riverpod overrides,
  platform channels in your own code, Gradle/Xcode settings documented by Flutter.
- `dependency_overrides` only with an ADR (`docs/decisions/`) and an issue link; remove it on the next upgrade.
- Keep `android/` and `ios/` close to what `flutter create` generates. Every native change (permission,
  Gradle setting, Info.plist key, entitlement) is recorded in an ADR so it can be re-checked on upgrade.
- Commit `pubspec.lock` and `ios/Podfile.lock`. Upgrades: `flutter upgrade` → `dart fix --apply` →
  `flutter pub upgrade --major-versions` (one package family at a time) → full verification (AGENTS.md §3).
- Design system imports: `package:material_ui/material_ui.dart` (rule 18). Widgets/foundation from the
  framework (`package:flutter/widgets.dart`, `foundation.dart`, `services.dart`) are fine.

## Debug-time strictness (register in `lib/bootstrap.dart`)
```dart
FlutterError.onError = AppLog.flutterError;            // never swallow framework errors
PlatformDispatcher.instance.onError = AppLog.uncaught;   // async errors outside Flutter
// debug/profile only: QueryMonitor (drift) + RequestMonitor (dio) log duplicate, N+1 and slow calls
```
