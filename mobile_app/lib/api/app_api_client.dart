import 'package:flutterapp/config/api_config.dart';
import 'package:http/http.dart' as http;

/// Single entry for Laravel HTTP calls (base URL from [ApiConfig]).
///
/// UI, progress dialogs, and `appver` handling stay in [Services]; this class
/// only performs GET/POST with the resolved base URL.
///
/// POST bodies are JSON strings from [MobileApiBodyCodec] (set in [AppMobileHttp]).
/// Automatic **retry** for POST is intentionally omitted at this layer — use
/// [AppMobileHttp] / [MobileApiRetry] for GET and idempotent POST with
/// `Idempotency-Key`.
///
/// The underlying [http.Client] is lazily created and can be [dispose]d when the
/// app process detaches to release sockets (see [main] lifecycle observer).
class AppApiClient {
  AppApiClient._();
  static final AppApiClient instance = AppApiClient._();

  http.Client? _client;

  http.Client _ensureClient() => _client ??= http.Client();

  /// Close the shared client. The next request will create a new [http.Client].
  void dispose() {
    _client?.close();
    _client = null;
  }

  /// Default for GET (list / small payloads).
  static const Duration defaultGetTimeout = Duration(seconds: 45);

  /// Boot / session refresh — fail fast so login UI is not stuck on logo.
  static const Duration authGetTimeout = Duration(seconds: 12);

  /// Default for POST (uploads / saves may be slower).
  static const Duration defaultPostTimeout = Duration(seconds: 90);

  Uri _uri(String relativePath) {
    final base = ApiConfig.normalizedRoot();
    final p =
        relativePath.startsWith('/') ? relativePath.substring(1) : relativePath;
    return Uri.parse('$base$p');
  }

  Future<http.Response> get(
    String relativePath, {
    Map<String, String>? headers,
    Duration? timeout,
  }) {
    return getUri(
      _uri(relativePath),
      headers: headers,
      timeout: timeout,
    );
  }

  /// GET absolute or relative [uri] (use for signed avatar URLs from API).
  Future<http.Response> getUri(
    Uri uri, {
    Map<String, String>? headers,
    Duration? timeout,
  }) {
    return _ensureClient()
        .get(uri, headers: headers ?? const {})
        .timeout(timeout ?? defaultGetTimeout);
  }

  Future<http.Response> post(
    String relativePath, {
    Map<String, String>? headers,
    Object? body,
    Duration? timeout,
  }) {
    return _ensureClient()
        .post(
          _uri(relativePath),
          headers: headers ?? const {},
          body: body,
        )
        .timeout(timeout ?? defaultPostTimeout);
  }
}
