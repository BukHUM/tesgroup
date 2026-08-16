import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_apply_results.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';

void main() {
  test('applyTankSaveToBin appends only scanned tank not full server list', () async {
    final controller = CheckInPrepareController()
      ..dataBin.group2 = <TankChangeServiceModel>[
        TankChangeServiceModel(qr: 'BIN-KEPT', newscan: '1'),
      ];

    final results = CheckInPrepareApplyResults(controller);
    final res = <String, dynamic>{
      'statusCode': '200',
      'body': json.encode(<String, dynamic>{
        'fnsuccess': 'true',
        'id': '99',
        'tank_id': '12',
        'tank_weight': '23.40',
        'bin_fac': <dynamic>[],
        'bin_car': <dynamic>[
          <String, dynamic>{
            'id': '88',
            'qr': 'BIN-STALE',
            'tank_weight': '10.00',
            'newscan': '1',
          },
          <String, dynamic>{
            'id': '99',
            'qr': 'BIN-NEW',
            'tank_weight': '23.40',
            'newscan': '1',
          },
        ],
      }),
    };

    var setCalls = 0;
    void fakeSetState(void Function() fn) {
      setCalls++;
      fn();
    }

    final ok = await results.applyTankSaveToBin(
      res,
      null,
      fakeSetState,
      scannedQr: 'BIN-NEW',
    );

    expect(ok, isTrue);
    expect(setCalls, 1);
    expect(controller.dataBin.group2.length, 2);
    expect(
      controller.dataBin.group2.map((t) => t.qr).toList(),
      containsAll(<String>['BIN-KEPT', 'BIN-NEW']),
    );
    expect(controller.tanksScannedOntoCarThisSession.length, 2);
  });

  test('tanksScannedOntoCarThisSession ignores stale newscan zero rows', () {
    final controller = CheckInPrepareController()
      ..dataBin.group2 = <TankChangeServiceModel>[
        TankChangeServiceModel(qr: 'BIN-OLD', newscan: '0'),
        TankChangeServiceModel(qr: 'BIN-NEW', newscan: '1'),
      ];

    expect(controller.tanksScannedOntoCarThisSession.length, 1);
    expect(controller.tanksScannedOntoCarThisSession.first.qr, 'BIN-NEW');
  });

  test('prepareTanksOnCar includes newly scanned tanks without server id', () {
    final controller = CheckInPrepareController()
      ..dataBin.group2 = <TankChangeServiceModel>[
        TankChangeServiceModel(qr: 'BIN-NO-ID', newscan: '1'),
        TankChangeServiceModel(id: '0', qr: 'BIN-ZERO', newscan: '1'),
        TankChangeServiceModel(id: '12', qr: 'BIN-OK', newscan: '0'),
        TankChangeServiceModel(qr: 'BIN-STALE', newscan: '0'),
      ];

    expect(
      controller.prepareTanksOnCar.map((t) => t.qr).toList(),
      containsAll(<String>['BIN-NO-ID', 'BIN-ZERO', 'BIN-OK']),
    );
    expect(
      controller.prepareTanksOnCar.any((t) => t.qr == 'BIN-STALE'),
      isFalse,
    );
  });
}
