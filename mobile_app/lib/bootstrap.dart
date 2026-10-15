import 'dart:ui' show PlatformDispatcher;

import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:{{PACKAGE_NAME}}/app.dart';
import 'package:{{PACKAGE_NAME}}/core/logging/app_log.dart';

/// Use from `lib/main.dart`:  `void main() => bootstrap();`
///
/// Keep startup minimal (`.ai/rules/60-performance.md`): no network call before the first frame.
/// With a backend, add `preferenceStoreProvider.overrideWith(...)` (see preference_store.dart).
void bootstrap({List<Override> overrides = const []}) {
  WidgetsFlutterBinding.ensureInitialized();
  FlutterError.onError = AppLog.flutterError;
  PlatformDispatcher.instance.onError = AppLog.uncaught;
  runApp(ProviderScope(overrides: overrides, child: const App()));
}
