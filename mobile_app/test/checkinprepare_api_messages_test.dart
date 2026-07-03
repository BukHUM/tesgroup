import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_api_messages.dart';

void main() {
  test('checkInPrepareApiMessage reads message field', () {
    expect(
      checkInPrepareApiMessage(<String, dynamic>{
        'fnsuccess': 'false',
        'message': 'QR นี้เป็นรถเก็บขน — กดปุ่ม «สแกนรถ»',
      }),
      'QR นี้เป็นรถเก็บขน — กดปุ่ม «สแกนรถ»',
    );
  });

  test('checkInPrepareApiMessage reads Laravel validation errors', () {
    expect(
      checkInPrepareApiMessage(<String, dynamic>{
        'fnsuccess': 'false',
        'errors': <String, dynamic>{
          'qrcode': <String>['ไม่พบรหัส QR ในระบบ'],
        },
      }),
      'ไม่พบรหัส QR ในระบบ',
    );
  });
}
