import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_qr_kind.dart';

void main() {
  test('guesses tank / equipment / car prefixes', () {
    expect(guessPrepareQrKind('BIN-2607070005'), CheckInPrepareQrKind.tank);
    expect(guessPrepareQrKind('01-0000000'), CheckInPrepareQrKind.tank);
    expect(guessPrepareQrKind('INV-DEMO0001'), CheckInPrepareQrKind.equipment);
    expect(guessPrepareQrKind('SCA-1'), CheckInPrepareQrKind.equipment);
    expect(guessPrepareQrKind('PRT-1'), CheckInPrepareQrKind.equipment);
    expect(guessPrepareQrKind('03-0000019'), CheckInPrepareQrKind.car);
    expect(guessPrepareQrKind('TESM518'), CheckInPrepareQrKind.unknown);
  });

  test('detects not-found messages for fallback to tank', () {
    expect(isPrepareQrNotFoundMessage('ไม่พบรหัส QR ในระบบ'), isTrue);
    expect(isPrepareQrNotFoundMessage('ไม่พบถังในระบบ'), isTrue);
    expect(isPrepareQrNotFoundMessage('ถังนี้อยู่ในรถแล้ว'), isFalse);
  });

  test('maps check-in data_type to prepare kind', () {
    expect(prepareKindFromCheckinDataType('emp'), CheckInPrepareQrKind.employee);
    expect(prepareKindFromCheckinDataType('car'), CheckInPrepareQrKind.car);
    expect(
      prepareKindFromCheckinDataType('printer'),
      CheckInPrepareQrKind.equipment,
    );
    expect(prepareKindFromCheckinDataType('tank'), CheckInPrepareQrKind.tank);
    expect(prepareKindFromCheckinDataType('nope'), isNull);
  });
}
