import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_collection_status_visual.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  test('remaining today uses blue pending style', () {
    final v = HospitalCollectionStatusVisual.forModel(
      HospitalsModel(id: '1', docdate: '2026-06-04', status: 'pending'),
    );
    expect(v.phase, 'pending');
    expect(v.showStatusChip, isFalse);
    expect(v.showStepRow, isFalse);
  });

  test('departing shows travel steps', () {
    final d = HospitalsModel(
      id: '1',
      docdate: '2026-06-04',
      status: 'departing',
    );
    final v = HospitalCollectionStatusVisual.forModel(d);
    expect(v.phase, 'departing');
    expect(v.label, 'กำลังเดินทาง');
    expect(v.steps.length, 4);
    expect(v.steps[0].state, HospitalCollectionStepState.current);
  });

  test('in_progress highlights check-in step', () {
    final d = HospitalsModel(
      id: '1',
      docdate: '2026-06-04',
      status: 'in_progress',
      checkedInAt: '2026-06-04 09:00:00',
    );
    final v = HospitalCollectionStatusVisual.forModel(d);
    expect(v.phase, 'in_progress');
    expect(v.steps[1].state, HospitalCollectionStepState.current);
  });

  test('en_route_factory is checkout / to factory', () {
    final d = HospitalsModel(
      id: '1',
      docdate: '2026-06-04',
      status: 'en_route_factory',
      checkedInAt: '2026-06-04 09:00:00',
    );
    final v = HospitalCollectionStatusVisual.forModel(d);
    expect(v.label, 'ไปโรงกำจัด');
    expect(v.steps[2].state, HospitalCollectionStepState.current);
    expect(v.accentColor, HospitalCollectionStatColors.inProgressAccent);
  });

  test('factory weighing complete shows driver completed status', () {
    final d = HospitalsModel(
      id: '1',
      docdate: '2026-06-04',
      status: 'en_route_factory',
      checkedInAt: '2026-06-04 09:00:00',
      factoryWeighingComplete: true,
    );
    final v = HospitalCollectionStatusVisual.forModel(d);
    expect(v.phase, 'completed');
    expect(v.label, 'เสร็จสิ้น (รออนุมัติ)');
    expect(v.accentColor, HospitalCollectionStatColors.completedAccent);
  });

  test('scheduled due pending uses red card style', () {
    final d = HospitalsModel(
      id: '1',
      docdate: '2026-06-01',
      status: 'pending',
      listGroup: 'scheduled',
      scheduledDueStat: true,
    );
    final v = HospitalCollectionStatusVisual.forModel(d);
    expect(v.phase, 'scheduled_due');
    expect(v.label, 'ต้องเข้าตามกำหนด');
  });
}
