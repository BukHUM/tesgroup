import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.component.dart';
import 'package:flutterapp/utils/services_models.dart';

void main() {
  test('carPlateLabel uses license plate not internal id', () {
    final contrl = CheckInPrepareController()
      ..carID = '26'
      ..datas = <MapDataLocalCheckIN>[
        MapDataLocalCheckIN(
          fullname: '51-5030',
          checkin: '10:00',
          dataType: 'car',
          userId: '26',
        ),
      ];

    expect(contrl.carPlateLabel(), '51-5030');
    expect(CheckInPrepareComponent().carLabelForTank(contrl), '51-5030');
  });
}
