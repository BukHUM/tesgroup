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
      expect(status.canLoadOntoTruck, isFalse);
    });

    test('returned to factory can load onto truck for the next trip', () {
      const status = EquipmentOperationalStatus(
        status: 'at_factory',
        statusLabel: 'คืนโรงกำจัดแล้ว',
      );

      expect(status.needsAttention, isTrue);
      expect(status.isHardBlock, isFalse);
      expect(status.canLoadOntoTruck, isTrue);
    });

    test('available can load onto truck', () {
      const status = EquipmentOperationalStatus(
        status: 'available',
        statusLabel: 'พร้อมใช้งาน',
      );

      expect(status.canLoadOntoTruck, isTrue);
    });

    test('at customer cannot load onto truck', () {
      const status = EquipmentOperationalStatus(
        status: 'at_customer',
        statusLabel: 'วางที่ลูกค้าแล้ว',
      );

      expect(status.canLoadOntoTruck, isFalse);
    });
  });
}
