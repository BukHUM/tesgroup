import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';

/// Canned response for [FakeHttpAdapter].
class FakeResponse {
  const FakeResponse(this.statusCode, [this.body, this.headers = const {}]);

  /// Simulates a network failure instead of a response.
  const FakeResponse.timeout() : statusCode = -1, body = null, headers = const {};

  final int statusCode;
  final Object? body;
  final Map<String, List<String>> headers;
}

/// Dio adapter for tests — no real network. Routes are `'GET orders'` → response(s);
/// a list of responses is consumed in order (useful for retry tests).
class FakeHttpAdapter implements HttpClientAdapter {
  FakeHttpAdapter(this.routes, {this.delay = Duration.zero});

  final Map<String, List<FakeResponse>> routes;
  final Duration delay;
  final List<RequestOptions> received = [];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    received.add(options);
    await Future<void>.delayed(delay);
    final key = '${options.method} ${options.path}';
    final queue = routes[key];
    if (queue == null || queue.isEmpty) {
      return ResponseBody.fromString('{"message":"no fake for $key"}', 404, headers: _json);
    }
    final response = queue.length > 1 ? queue.removeAt(0) : queue.first;
    if (response.statusCode == -1) {
      throw DioException.connectionTimeout(timeout: const Duration(seconds: 5), requestOptions: options);
    }
    return ResponseBody.fromString(
      response.body == null ? '' : jsonEncode(response.body),
      response.statusCode,
      headers: {..._json, ...response.headers},
    );
  }

  static const Map<String, List<String>> _json = {
    Headers.contentTypeHeader: [Headers.jsonContentType],
  };

  @override
  void close({bool force = false}) {}
}
