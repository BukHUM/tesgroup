import 'dart:convert';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/api/app_api_client.dart';

/// Dart's HttpClient turns a redirected POST into a GET, which made Laravel
/// answer "The GET method is not supported for route ...".
class _RealHttpOverrides extends HttpOverrides {}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  /// The test binding stubs every HttpClient with one that returns 400, so the
  /// loopback server below is only reachable through a zone-local override.
  Future<T> withRealHttp<T>(Future<T> Function() body) =>
      HttpOverrides.runWithHttpOverrides(body, _RealHttpOverrides());

  late HttpServer server;
  late List<String> methods;
  late List<String> bodies;

  Uri urlFor(String path) =>
      Uri.parse('http://${server.address.host}:${server.port}$path');

  setUp(() async {
    methods = [];
    bodies = [];
    server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
  });

  tearDown(() async {
    await server.close(force: true);
    AppApiClient.instance.dispose();
  });

  test('replays a redirected POST as POST with the same body', () async {
    server.listen((request) async {
      methods.add(request.method);
      bodies.add(await utf8.decoder.bind(request).join());

      if (request.uri.path == '/old') {
        request.response.statusCode = 302;
        request.response.headers.set('location', urlFor('/new').toString());
      } else {
        request.response.statusCode = 200;
        request.response.headers.contentType = ContentType.json;
        request.response.write('{"success":true}');
      }
      await request.response.close();
    });

    final res = await withRealHttp(
      () => AppApiClient.instance.postUri(
        urlFor('/old'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer t',
        },
        body: '{"ids":[1]}',
      ),
    );

    expect(res.statusCode, 200);
    expect(methods, ['POST', 'POST']);
    expect(bodies, ['{"ids":[1]}', '{"ids":[1]}']);
  });

  test('does not follow a redirect to another host', () async {
    server.listen((request) async {
      methods.add(request.method);
      request.response.statusCode = 302;
      request.response.headers.set('location', 'https://evil.example.com/steal');
      await request.response.close();
    });

    final res = await withRealHttp(
      () => AppApiClient.instance.postUri(
        urlFor('/old'),
        headers: {'Authorization': 'Bearer t'},
        body: '{}',
      ),
    );

    expect(res.statusCode, 302);
    expect(methods, ['POST']);
  });

  test('stops after the redirect limit instead of looping', () async {
    server.listen((request) async {
      methods.add(request.method);
      request.response.statusCode = 307;
      request.response.headers.set('location', urlFor('/loop').toString());
      await request.response.close();
    });

    final res = await withRealHttp(
      () => AppApiClient.instance.postUri(
        urlFor('/loop'),
        body: '{}',
      ),
    );

    expect(res.statusCode, 307);
    expect(methods.length, AppApiClient.maxPostRedirects + 1);
    expect(methods.every((m) => m == 'POST'), isTrue);
  });
}
