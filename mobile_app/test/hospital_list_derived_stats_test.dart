import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_list_derived_stats.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  const today = '2026-06-03';

  HospitalsModel row({
    required String id,
    required String docdate,
    String status = 'pending',
    String listGroup = '',
  }) {
    return HospitalsModel(
      id: id,
      docdate: docdate,
      status: status,
      listGroup: listGroup,
    );
  }

  test('derive counts open list only', () {
    final items = [
      row(id: '1', docdate: today, status: 'pending'),
      row(id: '2', docdate: today, status: 'departing'),
      row(id: '2b', docdate: today, status: 'in_progress'),
      row(id: '4', docdate: '2026-06-01', status: 'pending', listGroup: 'scheduled'),
    ];
    final stats = deriveHospitalCollectionStats(items, today);
    expect(stats.openTodayCount, 3);
    expect(stats.completedInList, 0);
    expect(stats.inProgress, 2);
    expect(stats.remaining, 1);
  });

  test('merge keeps total when api undercounts open plus completed', () {
    final fromList = deriveHospitalCollectionStats(
      [
        row(id: '1', docdate: today, status: 'pending'),
        row(id: '2', docdate: today, status: 'departing'),
        row(id: '3', docdate: today, status: 'in_progress'),
        row(id: '4', docdate: today, status: 'pending'),
      ],
      today,
    );
    final merged = mergeTodayHubStats(
      fromList: fromList,
      apiTotalToday: 4,
      apiCompletedToday: 1,
    );
    expect(merged.total, 5);
    expect(merged.completed, 1);
    expect(merged.inProgress, 2);
    expect(merged.remaining, 2);
  });
}
