import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_apply_results.dart';

void main() {
  test('incremental equip scan does not re-lock isNeedCheckIN after emp', () async {
    final controller = CheckInPrepareController()..isNeedCheckIN = false;

    final results = CheckInPrepareApplyResults(controller);
    await results.applyCheckInList(
      <String, dynamic>{
        'statusCode': 200,
        'body': '''
{
  "fnsuccess": "true",
  "checkin": [
    {"full_name": "UPS-01", "checkin": "10:00", "data_type": "equip", "user_id": "4"}
  ],
  "tankcar": []
}
''',
      },
      null,
      (fn) => fn(),
    );

    expect(controller.isNeedCheckIN, isFalse);
    expect(controller.datas.length, 1);
    expect(controller.datas.first.dataType, 'equip');
  });
}
