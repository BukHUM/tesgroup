import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  test('uses dropped count as target when qty is zero', () {
    final label = hospitalTankCountLabel(
      HospitalsModel(tankhos: '2', qty: '0'),
    );
    expect(label, '2/2');
  });

  test('shows planned qty when higher than dropped', () {
    final label = hospitalTankCountLabel(
      HospitalsModel(tankhos: '1', qty: '3'),
    );
    expect(label, '1/3');
  });
}
