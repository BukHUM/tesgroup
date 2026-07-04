import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/hosptransection_weigh_scan_pair.dart';

void main() {
  test('empty pair is not ready', () {
    const pair = HosptransectionWeighScanPair();
    expect(pair.hasQr, isFalse);
    expect(pair.hasWeight, isFalse);
    expect(pair.readyToSave, isFalse);
  });

  test('only weight is not ready', () {
    const pair = HosptransectionWeighScanPair(weightKg: '12.5');
    expect(pair.hasWeight, isTrue);
    expect(pair.readyToSave, isFalse);
  });

  test('only qr is not ready', () {
    const pair = HosptransectionWeighScanPair(qrCode: '01-0000001');
    expect(pair.hasQr, isTrue);
    expect(pair.readyToSave, isFalse);
  });

  test('both qr and weight are ready', () {
    const pair = HosptransectionWeighScanPair(
      qrCode: '01-0000001',
      weightKg: '45.20',
    );
    expect(pair.readyToSave, isTrue);
    expect(pair.statusLabel('45.20'), 'QR ✓ · ชั่ง ✓ (45.20 กก.)');
  });

  test('zero weight does not count as weighed', () {
    const pair = HosptransectionWeighScanPair(
      qrCode: '01-0000001',
      weightKg: '0.00',
    );
    expect(pair.hasWeight, isFalse);
    expect(pair.readyToSave, isFalse);
  });
}
