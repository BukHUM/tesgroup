import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/hosptransection_qr_validation.dart';

void main() {
  const tankhos = [
    {'qr': '01-0000001', 'onsite': 'Z1'},
    {'qr': '01-0000002', 'onsite': 'Z1'},
  ];

  test('QR in list with matching zone passes', () {
    expect(
      validateQrOnSite(
        qrCode: '01-0000001',
        tankhos: tankhos,
        zoneid: 'Z1',
        tankcar: 'N',
      ),
      isNull,
    );
  });

  test('QR in list with wrong zone fails', () {
    expect(
      validateQrOnSite(
        qrCode: '01-0000001',
        tankhos: tankhos,
        zoneid: 'Z2',
        tankcar: 'N',
      ),
      contains('ไม่ตรงสาย'),
    );
  });

  test('unknown QR allowed when tankcar is not Y skips zone check', () {
    expect(
      validateQrOnSite(
        qrCode: '01-9999999',
        tankhos: tankhos,
        zoneid: 'Z1',
        tankcar: 'N',
      ),
      isNull,
    );
  });

  test('unknown QR fails when tankcar is Y', () {
    expect(
      validateQrOnSite(
        qrCode: '01-9999999',
        tankhos: tankhos,
        zoneid: 'Z1',
        tankcar: 'Y',
      ),
      contains('ไม่มีคิวอาร์โค้ด'),
    );
  });

  test('special tank 01-0000000 uses onsite from list context', () {
    expect(
      validateQrOnSite(
        qrCode: '01-0000000',
        tankhos: tankhos,
        zoneid: 'Z1',
        tankcar: 'N',
      ),
      isNull,
    );
  });
}
