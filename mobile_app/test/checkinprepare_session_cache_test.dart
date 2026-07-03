import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/utils/services_models.dart';

void main() {
  test('session payload roundtrip in memory', () async {
    final controller = CheckInPrepareController()
      ..sessionUserKey = 'id_518'
      ..facID = '1'
      ..carID = '26'
      ..carNo = '51-5030'
      ..isNeedCheckIN = false
      ..newscan = '2'
      ..datas = <MapDataLocalCheckIN>[
        MapDataLocalCheckIN(
          fullname: 'นายทดสอบ',
          checkin: '10:00',
          dataType: 'emp',
          userId: '518',
        ),
      ];

    expect(CheckInPrepareSessionCache.hasRestorableData(controller), isTrue);

    final target = CheckInPrepareController();
    target.sessionUserKey = controller.sessionUserKey;
    target.facID = controller.facID;
    target.carID = controller.carID;
    target.carNo = controller.carNo;
    target.isNeedCheckIN = controller.isNeedCheckIN;
    target.newscan = controller.newscan;
    target.datas = List<MapDataLocalCheckIN>.from(controller.datas);

    expect(target.facID, '1');
    expect(target.datas.length, 1);
    expect(target.carNo, '51-5030');
  });

  test('session keys are scoped per user', () {
    final driverKey = CheckInPrepareSessionCache.sessionKeyForUserAndToday(
      'id_518',
    );
    final adminKey = CheckInPrepareSessionCache.sessionKeyForUserAndToday(
      'PAITOON.P',
    );

    expect(driverKey, isNot(equals(adminKey)));
    expect(driverKey, contains('id_518'));
    expect(adminKey, contains('PAITOON.P'));
  });

  test('storage keys are scoped per user', () {
    expect(
      CheckInPrepareSessionCache.facIdStorageKey('id_518'),
      isNot(
        equals(CheckInPrepareSessionCache.facIdStorageKey('PAITOON.P')),
      ),
    );
    expect(
      CheckInPrepareSessionCache.carIdStorageKey('id_518'),
      isNot(
        equals(CheckInPrepareSessionCache.carIdStorageKey('PAITOON.P')),
      ),
    );
  });
}
