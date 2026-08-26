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

  test('derive counts today rows', () {
    final items = [
      row(id: '1', docdate: today, status: 'pending'),
      row(id: '2', docdate: today, status: 'departing'),
      row(id: '2b', docdate: today, status: 'in_progress'),
      row(id: '3', docdate: today, status: 'completed'),
    ];
    final stats = deriveHospitalCollectionStats(items, today);
    expect(stats.todayAllCount, 4);
    expect(stats.completed, 1);
    expect(stats.inProgress, 2);
    expect(stats.remaining, 1);
  });

  test('started backlog row moves from pendingBacklog to inProgress', () {
    final checkedOut = row(
      id: '9',
      docdate: '2026-06-01',
      status: 'en_route_factory',
      listGroup: 'scheduled',
    );
    checkedOut.pendingBacklogStat = true;
    checkedOut.scheduledDueStat = true;

    final untouched = row(
      id: '10',
      docdate: '2026-06-01',
      status: 'pending',
      listGroup: 'scheduled',
    );
    untouched.pendingBacklogStat = true;

    final stats = deriveHospitalCollectionStats([
      row(id: '1', docdate: today, status: 'pending'),
      checkedOut,
      untouched,
    ], today);

    expect(stats.inProgress, 1);
    expect(stats.pendingBacklog, 1);
    expect(stats.scheduledDue, 0);
    expect(stats.remaining, 1);
    expect(stats.todayAllCount, 2);
  });

  test('total equals sum of today buckets', () {
    final fromList = deriveHospitalCollectionStats(
      [
        row(id: '1', docdate: today, status: 'pending'),
        row(id: '2', docdate: today, status: 'departing'),
        row(id: '3', docdate: today, status: 'in_progress'),
        row(id: '4', docdate: today, status: 'completed'),
        row(id: '5', docdate: today, status: 'pending'),
      ],
      today,
    );
    final merged = mergeTodayHubStats(
      fromList: fromList,
      apiCompletedToday: 1,
    );
    expect(merged.total, 5);
    expect(merged.completed + merged.inProgress + merged.remaining, 5);
  });
}
