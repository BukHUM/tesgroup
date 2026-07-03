import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/utils/services_models.dart';

void main() {
  test('blockSecondCarScanMessage when car already in session', () {
    final contrl = CheckInPrepareController()
      ..carID = '26'
      ..carNo = '51-5030'
      ..datas = <MapDataLocalCheckIN>[
        MapDataLocalCheckIN(
          fullname: '51-5030',
          checkin: '10:00',
          dataType: 'car',
          userId: '26',
        ),
      ];

    expect(contrl.hasActiveCarInSession, isTrue);
    expect(contrl.activeCarPlateLabel(), '51-5030');
    expect(
      contrl.blockSecondCarScanMessage(),
      contains('ไม่สามารถสแกนรถคันที่สองได้'),
    );
  });

  test('blockSecondCarScanMessage is null when no car in session', () {
    final contrl = CheckInPrepareController();

    expect(contrl.hasActiveCarInSession, isFalse);
    expect(contrl.blockSecondCarScanMessage(), isNull);
  });

  test('tanksScannedOntoCarThisSession ignores stale bins on truck', () {
    final contrl = CheckInPrepareController()
      ..dataBin.group2 = <TankChangeServiceModel>[
        TankChangeServiceModel(qr: 'BIN-OLD', newscan: '0'),
        TankChangeServiceModel(qr: 'BIN-NEW', newscan: '1'),
      ];

    expect(contrl.tanksScannedOntoCarThisSession.length, 1);
    expect(contrl.tanksScannedOntoCarThisSession.first.qr, 'BIN-NEW');
    contrl.syncNewscanCount();
    expect(contrl.newscan, '1');
  });
}
