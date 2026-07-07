import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/collection/equipment_scan_alert.dart';

void main() {
  group('EquipmentScanAlert', () {
    test('title for other team message', () {
      expect(
        EquipmentScanAlert.debugTitleForMessage(
          'เครื่องชั่ง ถูกสแกนโดยทีมอื่นแล้ว (คนขับ A)',
        ),
        'อุปกรณ์ถูกทีมอื่นใช้แล้ว',
      );
    });

    test('title for duplicate same team', () {
      expect(
        EquipmentScanAlert.debugTitleForMessage('อุปกรณ์นี้สแกนในงานนี้แล้ว'),
        'สแกนอุปกรณ์ซ้ำ',
      );
    });

    test('body includes holder when provided separately', () {
      expect(
        EquipmentScanAlert.debugBodyForMessage(
          'อุปกรณ์ไม่สามารถใช้ได้',
          holderName: 'คนขับ A',
        ),
        contains('ทีมที่ใช้อยู่: คนขับ A'),
      );
    });
  });
}
