import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';

import 'package:{{PACKAGE_NAME}}/core/auth/token_store.dart';
import 'package:{{PACKAGE_NAME}}/core/diagnostics/request_monitor.dart';
import 'package:{{PACKAGE_NAME}}/core/network/api_client.dart';
import 'package:{{PACKAGE_NAME}}/core/network/api_error.dart';

import '../support/data_assertions.dart';
import '../support/fake_http_adapter.dart';

class _MockTokenStore extends Mock implements TokenStore {}

void main() {
  late _MockTokenStore tokens;
  late RequestMonitor monitor;
  var expired = 0;

  ApiClient clientWith(FakeHttpAdapter adapter) {
    final dio = createDio(
      baseUri: Uri.parse('https://api.example.test'),
      tokens: tokens,
      onUnauthenticated: () async => expired++,
      extraInterceptors: [monitor],
    )..httpClientAdapter = adapter;
    return ApiClient(dio);
  }

  setUp(() {
    tokens = _MockTokenStore();
    when(() => tokens.read()).thenAnswer((_) async => 'token-1');
    monitor = RequestMonitor(logToConsole: false);
    expired = 0;
  });

  test('sends bearer token, Thai language and the versioned base path', () async {
    final adapter = FakeHttpAdapter({
      'GET orders': [const FakeResponse(200, {'data': []})],
    });
    await clientWith(adapter).get('orders', query: {'page': 1, 'per_page': 20});
    final request = adapter.received.single;
    expect(request.uri.toString(), 'https://api.example.test/api/v1/orders?page=1&per_page=20');
    expect(request.headers['Authorization'], 'Bearer token-1');
    expect(request.headers['Accept-Language'], 'th');
  });

  test('identical in-flight GETs share one request', () async {
    final adapter = FakeHttpAdapter({
      'GET orders': [const FakeResponse(200, {'data': []})],
    }, delay: const Duration(milliseconds: 20));
    final client = clientWith(adapter);
    await Future.wait([
      client.get('orders', query: {'page': 1, 'per_page': 20}),
      client.get('orders', query: {'per_page': 20, 'page': 1}),
    ]);
    expect(adapter.received, hasLength(1));
    monitor
      ..assertNoDuplicateRequests()
      ..assertRequestCountAtMost(5);
  });

  test('retries GET on timeout, never POST without an idempotency key', () async {
    final adapter = FakeHttpAdapter({
      'GET orders': [const FakeResponse.timeout(), const FakeResponse(200, {'data': []})],
      'POST orders': [const FakeResponse.timeout()],
    });
    final client = clientWith(adapter);
    await client.get('orders');
    await expectLater(client.send('POST', 'orders', body: {}), throwsA(isA<NetworkFailure>()));
    expect(adapter.received.where((r) => r.method == 'GET'), hasLength(2));
    expect(adapter.received.where((r) => r.method == 'POST'), hasLength(1));
  });

  test('422 maps to field errors', () async {
    final adapter = FakeHttpAdapter({
      'POST orders': [
        const FakeResponse(422, {
          'message': 'ข้อมูลไม่ถูกต้อง',
          'errors': {
            'email': ['กรุณากรอกอีเมล'],
          },
        }),
      ],
    });
    final error = await clientWith(adapter).send('POST', 'orders', body: {}).then<Object?>((_) => null, onError: (Object e) => e);
    expect(error, isA<ValidationFailed>());
    expect((error! as ValidationFailed).first('email'), 'กรุณากรอกอีเมล');
  });

  test('401 expires the session once; 403 maps to Forbidden', () async {
    final adapter = FakeHttpAdapter({
      'GET me': [const FakeResponse(401, {'message': 'Unauthenticated.'})],
      'GET secret': [const FakeResponse(403, {'message': 'Forbidden.'})],
    });
    final client = clientWith(adapter);
    await expectLater(client.get('me'), throwsA(isA<Unauthenticated>()));
    await expectLater(client.get('secret'), throwsA(isA<Forbidden>()));
    expect(expired, 1);
  });
}
