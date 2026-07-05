import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/change/change.controller.dart';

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
}
