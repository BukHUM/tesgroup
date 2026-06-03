import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_list_derived_stats.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  const today = '2026-06-03';

  HospitalsModel row({
    required String id,
    required String docdate,
    String status = 'pending',
    String timeout = '',
    String listGroup = '',
    String checkedInAt = '',
  }) {
    return HospitalsModel(
      id: id,
      docdate: docdate,
      status: status,
      timeout: timeout,
      listGroup: listGroup,
      checkedInAt: checkedInAt,
    );
  }

  test('derive counts today rows and backlog', () {
    final items = [
      row(id: '1', docdate: today, status: 'pending'),
      row(id: '2', docdate: today, status: 'in_progress'),
      row(
        id: '3',
        docdate: today,
        status: 'completed',
        timeout: '2026-06-03 10:00:00',
      ),
      row(id: '4', docdate: '2026-06-01', status: 'pending', listGroup: 'scheduled'),
    ];
    final stats = deriveHospitalCollectionStats(items, today);
    expect(stats.total, 3);
    expect(stats.completed, 1);
    expect(stats.inProgress, 1);
    expect(stats.remaining, 1);
    expect(stats.pendingBacklog, greaterThanOrEqualTo(1));
  });
}
