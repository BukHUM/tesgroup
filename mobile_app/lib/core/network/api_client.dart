import 'dart:async';
import 'dart:collection';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:{{PACKAGE_NAME}}/core/auth/session.dart';
import 'package:{{PACKAGE_NAME}}/core/auth/token_store.dart';
import 'package:{{PACKAGE_NAME}}/core/config/app_config.dart';
import 'package:{{PACKAGE_NAME}}/core/diagnostics/request_monitor.dart';
import 'package:{{PACKAGE_NAME}}/core/network/api_error.dart';

/// Builds the single Dio instance (`.ai/rules/40-networking.md`).
/// Request paths are relative without a leading slash: `client.get('orders')`.
Dio createDio({
  required Uri baseUri,
  required TokenStore tokens,
  required Future<void> Function() onUnauthenticated,
  List<Interceptor> extraInterceptors = const [],
}) {
  final origin = baseUri.toString().replaceAll(RegExp(r'/+$'), '');
  final dio = Dio(
    BaseOptions(
      baseUrl: '$origin/api/v1/',
      connectTimeout: const Duration(seconds: 5),
      sendTimeout: const Duration(seconds: 10),
      receiveTimeout: const Duration(seconds: 10),
      responseType: ResponseType.json,
      headers: const {'Accept': 'application/json', 'Accept-Language': 'th'},
    ),
  );
  dio.interceptors.addAll([
    AuthInterceptor(tokens, onUnauthenticated),
    RetryInterceptor(dio),
    ...extraInterceptors,
  ]);
  return dio;
}

/// Thin wrapper used by repositories: maps errors to [ApiError] and shares identical
/// in-flight GET requests so two widgets asking for the same data cause one request.
class ApiClient {
  ApiClient(this._dio);

  final Dio _dio;
  final Map<String, Future<Response<Object?>>> _inFlight = {};

  Future<Object?> get(String path, {Map<String, Object?> query = const {}, CancelToken? cancelToken}) async {
    final key = _key(path, query);
    final pending = _inFlight[key] ??= _dio
        .get<Object?>(path, queryParameters: query, cancelToken: cancelToken)
        .whenComplete(() => _inFlight.remove(key));
    try {
      return (await pending).data;
    } on DioException catch (error) {
      throw ApiError.fromDio(error);
    }
  }

  /// POST/PUT/PATCH/DELETE. Pass [idempotencyKey] (a ULID created once per user action) for
  /// create/payment calls that may be retried.
  Future<Object?> send(
    String method,
    String path, {
    Object? body,
    String? idempotencyKey,
    CancelToken? cancelToken,
  }) async {
    try {
      final response = await _dio.request<Object?>(
        path,
        data: body,
        cancelToken: cancelToken,
        options: Options(
          method: method,
          headers: idempotencyKey == null ? null : {'Idempotency-Key': idempotencyKey},
        ),
      );
      return response.data;
    } on DioException catch (error) {
      throw ApiError.fromDio(error);
    }
  }

  static String _key(String path, Map<String, Object?> query) {
    final sorted = SplayTreeMap<String, String>.from(query.map((key, value) => MapEntry(key, '$value')));
    return Uri(path: path, queryParameters: sorted.isEmpty ? null : sorted).toString();
  }
}

/// Adds the bearer token; on 401 clears the session once and lets the router redirect to login.
class AuthInterceptor extends Interceptor {
  AuthInterceptor(this._tokens, this._onUnauthenticated);

  final TokenStore _tokens;
  final Future<void> Function() _onUnauthenticated;

  @override
  Future<void> onRequest(RequestOptions options, RequestInterceptorHandler handler) async {
    final token = await _tokens.read();
    if (token != null) options.headers['Authorization'] = 'Bearer $token';
    handler.next(options);
  }

  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    if (err.response?.statusCode == 401 && await _tokens.read() != null) {
      await _onUnauthenticated();
    }
    handler.next(err);
  }
}

/// Retries idempotent requests (GET/HEAD or carrying `Idempotency-Key`) on transient failures:
/// max [retries] times, [baseDelay] × attempt backoff. Never retries 4xx.
class RetryInterceptor extends Interceptor {
  RetryInterceptor(this._dio, {this.retries = 2, this.baseDelay = const Duration(milliseconds: 200)});

  final Dio _dio;
  final int retries;
  final Duration baseDelay;

  static const String _attemptKey = 'retry_attempt';

  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    final options = err.requestOptions;
    final attempt = options.extra[_attemptKey] is int ? options.extra[_attemptKey]! as int : 0;
    final cancelled = options.cancelToken?.isCancelled ?? false;
    if (attempt >= retries || cancelled || !_isIdempotent(options) || !_isTransient(err)) {
      return handler.next(err);
    }
    await Future<void>.delayed(baseDelay * (attempt + 1));
    options.extra[_attemptKey] = attempt + 1;
    try {
      handler.resolve(await _dio.fetch<Object?>(options));
    } on DioException catch (retryError) {
      handler.next(retryError);
    }
  }

  static bool _isIdempotent(RequestOptions options) {
    final method = options.method.toUpperCase();
    return method == 'GET' || method == 'HEAD' || options.headers.containsKey('Idempotency-Key');
  }

  static bool _isTransient(DioException err) => switch (err.type) {
    DioExceptionType.connectionTimeout ||
    DioExceptionType.sendTimeout ||
    DioExceptionType.receiveTimeout ||
    DioExceptionType.connectionError => true,
    DioExceptionType.badResponse => const {502, 503, 504}.contains(err.response?.statusCode),
    _ => false,
  };
}

/// Debug/profile only: logs duplicate requests and timings (no bodies, no headers).
final requestMonitorProvider = Provider<RequestMonitor>((ref) => RequestMonitor());

final apiClientProvider = Provider<ApiClient>((ref) {
  final tokens = ref.watch(tokenStoreProvider);
  final dio = createDio(
    baseUri: AppConfig.apiBaseUri(),
    tokens: tokens,
    onUnauthenticated: () => ref.read(sessionProvider.notifier).expire(),
    extraInterceptors: [if (!AppConfig.isProduction) ref.watch(requestMonitorProvider)],
  );
  ref.onDispose(dio.close);
  return ApiClient(dio);
});
