import 'dart:async';

import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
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

  /// Redirects are followed manually so the method stays POST. `http` delegates
  /// to `HttpClient`, which turns a redirected POST into a GET and makes the API
  /// answer "method not supported" for a write the app did issue correctly.
  static const int maxPostRedirects = 3;

  Future<http.Response> post(
    String relativePath, {
    Map<String, String>? headers,
    Object? body,
    Duration? timeout,
  }) {
    return postUri(
      _uri(relativePath),
      headers: headers,
      body: body,
      timeout: timeout,
    );
  }

  /// POST to an absolute [uri], replaying same-host redirects as POST.
  Future<http.Response> postUri(
    Uri uri, {
    Map<String, String>? headers,
    Object? body,
    Duration? timeout,
  }) async {
    var target = uri;

    for (var hop = 0;; hop++) {
      final res = await _sendPostOnce(
        target,
        headers: headers,
        body: body,
        timeout: timeout,
      );
      if (!_isRedirect(res.statusCode)) {
        return res;
      }

      final next = _postRedirectTarget(target, res);
      if (next == null || hop >= maxPostRedirects) {
        _log(
          'POST redirect not followed: ${res.statusCode} $target '
          '→ ${res.headers['location'] ?? '(no location)'}',
        );
        return res;
      }

      _log('POST redirect ${res.statusCode}: $target → $next');
      target = next;
    }
  }

  Future<http.Response> _sendPostOnce(
    Uri uri, {
    Map<String, String>? headers,
    Object? body,
    Duration? timeout,
  }) async {
    final request = http.Request('POST', uri)..followRedirects = false;
    if (headers != null) {
      request.headers.addAll(headers);
    }
    if (body != null) {
      _applyBody(request, body);
    }

    final streamed = await _ensureClient()
        .send(request)
        .timeout(timeout ?? defaultPostTimeout);

    return http.Response.fromStream(streamed);
  }

  void _applyBody(http.Request request, Object body) {
    if (body is String) {
      request.body = body;
    } else if (body is List<int>) {
      request.bodyBytes = body;
    } else if (body is Map) {
      request.bodyFields = body.cast<String, String>();
    } else {
      throw ArgumentError('Invalid request body "$body".');
    }
  }

  bool _isRedirect(int statusCode) =>
      statusCode == 301 ||
      statusCode == 302 ||
      statusCode == 303 ||
      statusCode == 307 ||
      statusCode == 308;

  /// Only same-host hops (including an http → https upgrade) are replayed, so a
  /// stray redirect cannot forward the bearer token to another server.
  Uri? _postRedirectTarget(Uri from, http.Response res) {
    final location = res.headers['location']?.trim();
    if (location == null || location.isEmpty) {
      return null;
    }

    final to = from.resolve(location);
    if (to.scheme != 'http' && to.scheme != 'https') {
      return null;
    }
    if (to.host != from.host) {
      return null;
    }
    if (from.scheme == 'https' && to.scheme == 'http') {
      return null;
    }

    return to;
  }

  void _log(String message) {
    unawaited(
      AppFileLogger.instance.log(
        'api-client: $message',
        level: 'W',
        enqueueRemote: false,
      ),
    );
  }
}
