import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_public_config.dart';

void main() {
  test('fromJson parses field_rules.require_gps', () {
    final cfg = MobilePublicConfig.fromJson({
      'maintenance': {'enabled': false, 'message': ''},
      'field_rules': {'require_gps': false},
    });

    expect(cfg.requireGps, isFalse);
  });

  test('fromJson parses login.emergency_manual_enabled', () {
    final enabled = MobilePublicConfig.fromJson({
      'maintenance': {'enabled': false, 'message': ''},
      'login': {'emergency_manual_enabled': false},
    });
    final disabled = MobilePublicConfig.fromJson({
      'maintenance': {'enabled': false, 'message': ''},
      'login': {'emergency_manual_enabled': true},
    });

    expect(enabled.loginEmergencyEnabled, isFalse);
    expect(disabled.loginEmergencyEnabled, isTrue);
  });

  test('defaults enable login emergency manual', () {
    expect(MobilePublicConfig.defaults().loginEmergencyEnabled, isTrue);
  });

  test('defaults require gps', () {
    expect(MobilePublicConfig.defaults().requireGps, isTrue);
  });
}
