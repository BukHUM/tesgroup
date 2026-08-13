import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/change/change.controller.dart';
import 'package:flutterapp/change/change.model.dart';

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
}
