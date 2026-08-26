import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/change/change.controller.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/services/equipment_operational_status_api.dart';

void main() {
  test('changeScanFailTitle detects duplicate scan message', () {
    const msg =
        'ถังนี้สแกนลงแล้วที่โรงพยาบาล กรวินคลินิกเวชกรรม (หนองคาย) (รายการ #75893758, 04/07/2026 11:52) — ไม่สามารถสแกนซ้ำได้';
    expect(changeScanFailTitle(msg), 'สแกนถังซ้ำ');
  });

  test('changeScanFailTitle detects hospital mismatch', () {
    expect(
      changeScanFailTitle('ถังไม่ตรงโรงพยาบาลในรายการนี้'),
      'ถังไม่ตรงโรงพยาบาล',
    );
  });

  test('changeScanFailTitle detects not on truck and wrong route', () {
    expect(
      changeScanFailTitle('ถังนี้ไม่ได้สแกนขึ้นรถ — สแกนขึ้นรถก่อน'),
      'ถังไม่ได้ขึ้นรถ',
    );
    expect(
      changeScanFailTitle('ถังของสายอื่น — ไม่ตรงสายงานของรายการนี้'),
      'ถังของสายอื่น',
    );
  });

  test('changeScanFailTitle defaults to generic failure', () {
    expect(changeScanFailTitle('บันทึกไม่สำเร็จ'), 'สแกนถังไม่สำเร็จ');
  });

  test('hasQrCode detects duplicate tank code case-insensitively', () {
    final service = TankChangeService();
    final dropped = [
      TankChangeModel(id: '11', qr: 'Center68-12-095', tankCode: 'Center68-12-095'),
    ];
    expect(service.hasQrCode('Center68-12-095', dropped), isTrue);
    expect(service.hasQrCode('center68-12-095', dropped), isTrue);
    expect(service.hasQrCode('Center68-12-080', dropped), isFalse);
  });

  group('tankDropOperationalBlockMessage', () {
    test('allows on_truck for hospital/factory drop', () {
      const status = EquipmentOperationalStatus(
        status: 'on_truck',
        statusLabel: 'อยู่บนรถ',
      );
      expect(tankDropOperationalBlockMessage(status), isNull);
    });

    test('explains available as not scanned onto truck', () {
      const status = EquipmentOperationalStatus(
        status: 'available',
        statusLabel: 'พร้อมใช้งาน',
      );
      expect(
        tankDropOperationalBlockMessage(status),
        contains('ไม่ได้สแกนขึ้นรถ'),
      );
    });

    test('explains held_by_team and wrong route-ish states', () {
      const held = EquipmentOperationalStatus(
        status: 'held_by_team',
        statusLabel: 'ถูกทีมถืออยู่',
        holderName: 'คนขับ B',
      );
      expect(tankDropOperationalBlockMessage(held), contains('ทีมอื่น'));
      expect(tankDropOperationalBlockMessage(held), contains('คนขับ B'));

      const atCustomer = EquipmentOperationalStatus(
        status: 'at_customer',
        statusLabel: 'วางที่ลูกค้าแล้ว',
      );
      expect(tankDropOperationalBlockMessage(atCustomer), contains('หน้างาน'));
    });

    test('at_factory is already returned — not for drop', () {
      const status = EquipmentOperationalStatus(
        status: 'at_factory',
        statusLabel: 'คืนโรงกำจัดแล้ว',
      );
      expect(
        tankDropOperationalBlockMessage(status),
        contains('คืนโรงกำจัดแล้ว'),
      );
    });

    test('hard blocks maintenance', () {
      const status = EquipmentOperationalStatus(
        status: 'maintenance',
        statusLabel: 'ซ่อมบำรุง',
      );
      expect(tankDropOperationalBlockMessage(status), contains('ซ่อมบำรุง'));
    });
  });
}
