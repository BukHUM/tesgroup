import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  test('shows dropped count only when no planned qty', () {
    final label = hospitalTankCountLabel(
      HospitalsModel(tankhos: '2', qty: '15', transactionQty: '0'),
    );
    expect(label, '2');
  });

  test('shows fraction when transaction has planned qty', () {
    final label = hospitalTankCountLabel(
      HospitalsModel(tankhos: '1', qty: '3', transactionQty: '3'),
    );
    expect(label, '1/3');
  });

  test('collect allowed without planned qty even if truck qty is higher', () {
    final model = HospitalsModel(tankhos: '2', qty: '15', transactionQty: '0');
    expect(hospitalHasQtyTarget(model), isFalse);
    expect(hospitalUnloadRequirementMet(model), isTrue);
  });

  test('collect blocked when planned qty not met', () {
    final model = HospitalsModel(tankhos: '1', qty: '3', transactionQty: '3');
    expect(hospitalUnloadRequirementMet(model), isFalse);
  });
}
