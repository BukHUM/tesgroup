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

  test('defaults require gps', () {
    expect(MobilePublicConfig.defaults().requireGps, isTrue);
  });
}
