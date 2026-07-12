import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_tankcar_sync.dart';

void main() {
  test('missing tn_tankcar does not change local tankcar', () {
    final p = HospitalsModel(tankcar: 'Y');
    final changed = syncHospitalTankcarFromDtl(p, null);
    expect(changed, isFalse);
    expect(p.tankcar, 'Y');
  });

  test('string null tn_tankcar is ignored', () {
    final p = HospitalsModel(tankcar: 'Y');
    expect(syncHospitalTankcarFromDtl(p, 'null'), isFalse);
    expect(p.tankcar, 'Y');
  });

  test('different tn_tankcar syncs without treating as hard error', () {
    final p = HospitalsModel(tankcar: 'Y');
    expect(syncHospitalTankcarFromDtl(p, 'N'), isTrue);
    expect(p.tankcar, 'N');
  });

  test('matching tn_tankcar is a no-op', () {
    final p = HospitalsModel(tankcar: 'Y');
    expect(syncHospitalTankcarFromDtl(p, 'Y'), isFalse);
    expect(p.tankcar, 'Y');
  });
}
