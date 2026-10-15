import 'package:flutter/foundation.dart';

/// The ONLY place that reads `--dart-define` values (AGENTS.md rule 16).
///
/// Values come from `--dart-define-from-file=env/<flavor>.json` and are compiled into the
/// app — anyone can read them from the binary. Never put secrets here.
abstract final class AppConfig {
  static const String flavor = String.fromEnvironment('FLAVOR', defaultValue: 'dev');
  static const String _apiBaseUrl = String.fromEnvironment('API_BASE_URL');

  static bool get isProduction => flavor == 'prod';

  /// API origin, https only. Plain http is accepted only for local hosts in debug builds.
  static Uri apiBaseUri() {
    final uri = Uri.tryParse(_apiBaseUrl);
    if (uri == null || uri.host.isEmpty) {
      throw StateError('API_BASE_URL is missing — run with --dart-define-from-file=env/<flavor>.json');
    }
    const localHosts = {'localhost', '127.0.0.1', '10.0.2.2'};
    final isLocalDebug = kDebugMode && localHosts.contains(uri.host);
    if (uri.scheme != 'https' && !isLocalDebug) {
      throw StateError('API_BASE_URL must use https');
    }
    return uri;
  }
}
