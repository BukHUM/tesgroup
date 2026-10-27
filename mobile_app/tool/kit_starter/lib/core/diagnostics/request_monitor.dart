import 'package:dio/dio.dart';

import 'package:{{PACKAGE_NAME}}/core/logging/app_log.dart';

/// Records method + path + query of every request (never headers or bodies).
/// Logs duplicates and slow responses in debug/profile; tests assert on [requests].
class RequestMonitor extends Interceptor {
  RequestMonitor({this.slowThreshold = const Duration(seconds: 1), this.logToConsole = true});

  final Duration slowThreshold;
  final bool logToConsole;
  final List<String> requests = [];

  static const String _startedKey = 'request_monitor_started';

  void reset() => requests.clear();

  List<String> get duplicates {
    final seen = <String>{};
    return [for (final request in requests) if (!seen.add(request)) request];
  }

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    final isRetry = options.extra.containsKey('retry_attempt');
    final key = '${options.method} ${options.uri.path}?${options.uri.query}';
    if (!isRetry) {
      if (logToConsole && requests.contains(key)) AppLog.warning('Duplicate request: $key', name: 'request');
      requests.add(key);
    }
    options.extra[_startedKey] = DateTime.now().microsecondsSinceEpoch;
    handler.next(options);
  }

  @override
  void onResponse(Response<dynamic> response, ResponseInterceptorHandler handler) {
    _reportSlow(response.requestOptions);
    handler.next(response);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    _reportSlow(err.requestOptions);
    handler.next(err);
  }

  void _reportSlow(RequestOptions options) {
    final started = options.extra[_startedKey];
    if (!logToConsole || started is! int) return;
    final elapsed = Duration(microseconds: DateTime.now().microsecondsSinceEpoch - started);
    if (elapsed > slowThreshold) {
      AppLog.warning('Slow request (${elapsed.inMilliseconds} ms): ${options.method} ${options.uri.path}', name: 'request');
    }
  }
}
