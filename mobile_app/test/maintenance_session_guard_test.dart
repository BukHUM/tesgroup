import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/login/maintenance_session_guard.dart';

void main() {
  test('detects maintenance shutdown from 503 API body', () {
    final transport = {
      'statusCode': 503,
      'body':
          '{"fnsuccess":"false","code":"maintenance","message":"ปิดชั่วคราว"}',
    };

    expect(
      MaintenanceSessionGuard.transportIndicatesMaintenance(transport),
      isTrue,
    );
  });

  test('ignores non-maintenance 503 responses', () {
    final transport = {
      'statusCode': 503,
      'body': '{"fnsuccess":"false","message":"busy"}',
    };

    expect(
      MaintenanceSessionGuard.transportIndicatesMaintenance(transport),
      isFalse,
    );
  });
}
