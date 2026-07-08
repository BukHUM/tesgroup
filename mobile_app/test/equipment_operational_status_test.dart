import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/services/equipment_operational_status_api.dart';

void main() {
  group('EquipmentOperationalStatus', () {
    test('available does not need attention', () {
      const status = EquipmentOperationalStatus(
        status: 'available',
        statusLabel: 'พร้อมใช้งาน',
      );

      expect(status.isAvailable, isTrue);
      expect(status.needsAttention, isFalse);
      expect(status.isHardBlock, isFalse);
    });

    test('held by team needs attention', () {
      const status = EquipmentOperationalStatus(
        status: 'held_by_team',
        statusLabel: 'ถูกทีมถืออยู่',
        holderName: 'คนขับ A',
      );

      expect(status.needsAttention, isTrue);
      expect(status.isWarning, isTrue);
      expect(status.isHardBlock, isFalse);
    });

    test('maintenance is hard block', () {
      const status = EquipmentOperationalStatus(
        status: 'maintenance',
        statusLabel: 'ซ่อมบำรุง',
      );

      expect(status.needsAttention, isTrue);
      expect(status.isHardBlock, isTrue);
    });
  });
}
