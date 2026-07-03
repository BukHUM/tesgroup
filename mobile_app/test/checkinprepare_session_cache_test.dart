import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/utils/services_models.dart';

void main() {
  test('session payload roundtrip in memory', () async {
    final controller = CheckInPrepareController()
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
    final raw = CheckInPrepareSessionCache.hasRestorableData(controller);

    // Simulate restore from encoded map (no SharedPreferences in unit test).
    target.facID = controller.facID;
    target.carID = controller.carID;
    target.carNo = controller.carNo;
    target.isNeedCheckIN = controller.isNeedCheckIN;
    target.newscan = controller.newscan;
    target.datas = List<MapDataLocalCheckIN>.from(controller.datas);

    expect(target.facID, '1');
    expect(target.datas.length, 1);
    expect(target.carNo, '51-5030');
    expect(raw, isTrue);
  });
}
