import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/services_models.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('save clears stored session', () {
    setUp(() {
      SharedPreferences.setMockInitialValues(<String, Object>{});
    });

    test('removing the last scan does not come back after restore', () async {
      final controller = CheckInPrepareController()
        ..sessionUserKey = 'id_518'
        ..facID = '1'
        ..datas = <MapDataLocalCheckIN>[
          MapDataLocalCheckIN(
            fullname: 'PAITOON PAIROR',
            checkin: '11:24',
            dataType: 'emp',
            userId: '518',
          ),
        ];

      await CheckInPrepareSessionCache.save(controller);

      final restoredBefore = CheckInPrepareSessionCache.restore(
        CheckInPrepareController()..sessionUserKey = 'id_518',
      );
      expect(await restoredBefore, isTrue);

      controller.datas = <MapDataLocalCheckIN>[];
      await CheckInPrepareSessionCache.save(controller);

      final target = CheckInPrepareController()..sessionUserKey = 'id_518';
      expect(await CheckInPrepareSessionCache.restore(target), isFalse);
      expect(target.datas, isEmpty);
      expect(
        await Services().getGlobalVariable(
          CheckInPrepareSessionCache.sessionKeyForUserAndToday('id_518'),
        ),
        isEmpty,
      );
    });

    test('removing one of two scans keeps the remaining row', () async {
      final controller = CheckInPrepareController()
        ..sessionUserKey = 'id_518'
        ..facID = '1'
        ..carID = '26'
        ..carNo = '51-5030'
        ..datas = <MapDataLocalCheckIN>[
          MapDataLocalCheckIN(
            fullname: 'PAITOON PAIROR',
            checkin: '11:24',
            dataType: 'emp',
            userId: '518',
          ),
          MapDataLocalCheckIN(
            fullname: '51-5030',
            checkin: '11:25',
            dataType: 'car',
            userId: '26',
          ),
        ];
      await CheckInPrepareSessionCache.save(controller);

      controller.datas.removeWhere((row) => row.dataType == 'emp');
      await CheckInPrepareSessionCache.save(controller);

      final target = CheckInPrepareController()..sessionUserKey = 'id_518';
      expect(await CheckInPrepareSessionCache.restore(target), isTrue);
      expect(target.datas.length, 1);
      expect(target.datas.first.dataType, 'car');
    });
  });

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
      isNot(equals(CheckInPrepareSessionCache.facIdStorageKey('PAITOON.P'))),
    );
    expect(
      CheckInPrepareSessionCache.carIdStorageKey('id_518'),
      isNot(equals(CheckInPrepareSessionCache.carIdStorageKey('PAITOON.P'))),
    );
  });
}
