import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/api/mobile_api_body_codec.dart';
import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/api/mobile_api_retry.dart';

void main() {
  group('MobileApiBodyCodec', () {
    test('encodes map as JSON object', () {
      final body = MobileApiBodyCodec.encodePostBody({
        'qrcode': '01-0001',
        'weight': 12.5,
      });
      expect(body, contains('"qrcode":"01-0001"'));
      expect(body, contains('"weight":12.5'));
    });

    test('empty body becomes {}', () {
      expect(MobileApiBodyCodec.encodePostBody(null), '{}');
      expect(MobileApiBodyCodec.encodePostBody(''), '{}');
    });
  });

  group('MobileApiEnvelope', () {
    test('parses fnsuccess true with message', () {
      final envelope = MobileApiEnvelope.fromTransportResult({
        'statusCode': 200,
        'body':
            '{"fnsuccess":"true","message":"","data":{"id":1},"appver":"1.0"}',
      });
      expect(envelope.ok, isTrue);
      expect(envelope.success, isTrue);
      expect(envelope.data, isA<Map>());
    });

    test('reads msg field when message empty', () {
      final envelope = MobileApiEnvelope.fromTransportResult({
        'statusCode': 200,
        'body': '{"fnsuccess":"false","msg":"ถังซ้ำ"}',
      });
      expect(envelope.success, isFalse);
      expect(envelope.userMessage, 'ถังซ้ำ');
    });

    test('transport timeout maps to Thai network message', () {
      final envelope = MobileApiEnvelope.fromTransportResult({
        'statusCode': 408,
        'body': 'error!!! Request timeout',
      });
      expect(envelope.transportError, isTrue);
      expect(envelope.userMessage, contains('เชื่อมต่อ'));
    });
  });

  group('MobileApiRetry', () {
    test('retries transient failures', () async {
      var calls = 0;
      final result = await MobileApiRetry.run(() async {
        calls++;
        if (calls < 2) {
          throw Exception('network');
        }
        return 'ok';
      }, enabled: true, shouldRetry: (_, __) => true);
      expect(result, 'ok');
      expect(calls, 2);
    });
  });
}
