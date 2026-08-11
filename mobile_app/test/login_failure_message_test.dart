import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/login/login_auth.dart';

void main() {
  test('loginFailureMessage maps TLS handshake errors to Thai guidance', () {
    final msg = loginFailureMessage({
      'statusCode': -1,
      'body':
          'error!!! TLS_HANDSHAKE: HandshakeException: Handshake error in client '
          '(OS Error: SSLV3_ALERT_HANDSHAKE_FAILURE)',
    });

    expect(msg, contains('HTTPS'));
    expect(msg, contains('SSL/TLS'));
    expect(msg, isNot(contains('SSLV3_ALERT')));
  });

  test('loginFailureMessage keeps generic network text for non-TLS failures', () {
    final msg = loginFailureMessage({
      'statusCode': -1,
      'body': 'error!!! Network: Failed host lookup',
    });

    expect(msg, contains('เชื่อมต่อเซิร์ฟเวอร์ไม่ได้'));
    expect(msg, isNot(contains('SSL/TLS')));
  });
}
