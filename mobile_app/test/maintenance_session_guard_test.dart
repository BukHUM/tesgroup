import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/login/maintenance_session_guard.dart';
import 'package:flutterapp/models/mobile_public_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';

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

  test('applyMaintenanceHintFromTransport marks public config as maintenance', () async {
    final service = MobileConfigService.instance;
    service.replacePublicConfigForTesting(
      const MobilePublicConfig(
        maintenanceEnabled: false,
        maintenanceMessage: '',
        requireGps: true,
        loginEmergencyEnabled: true,
      ),
    );

    await service.applyMaintenanceHintFromTransport({
      'statusCode': 503,
      'body':
          '{"fnsuccess":"false","code":"maintenance","message":"ปิดชั่วคราว"}',
    });

    expect(service.publicConfig.maintenanceEnabled, isTrue);
    expect(service.publicConfig.maintenanceMessage, 'ปิดชั่วคราว');
  });
}
