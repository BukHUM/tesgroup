import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('queueTankUntilCar accepts tanks before car is scanned', () {
    final c = CheckInPrepareController();
    expect(c.carID, isEmpty);

    final a = c.queueTankUntilCar('BIN-AAA');
    expect(a.success, isTrue);
    expect(c.pendingTankQrsBeforeCar, ['BIN-AAA']);
    expect(a.message, contains('สแกนรถ'));

    final dup = c.queueTankUntilCar('BIN-AAA');
    expect(dup.success, isFalse);
    expect(c.pendingTankQrsBeforeCar.length, 1);

    final b = c.queueTankUntilCar('BIN-BBB');
    expect(b.success, isTrue);
    expect(c.pendingTankQrsBeforeCar, ['BIN-AAA', 'BIN-BBB']);
  });

  test('queueTankUntilCar rejects tank already on car', () {
    final c = CheckInPrepareController();
    c.dataBin = TankChangeServiceResultGroupData(
      group2: [
        TankChangeServiceModel(qr: 'BIN-ONCAR'),
      ],
    );

    final r = c.queueTankUntilCar('BIN-ONCAR');
    expect(r.success, isFalse);
    expect(r.message, contains('อยู่ในรถแล้ว'));
    expect(c.pendingTankQrsBeforeCar, isEmpty);
  });
}
