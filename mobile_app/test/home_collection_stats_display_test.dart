import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';
import 'package:flutterapp/widgets/home_collection_stats_display.dart';

void main() {
  test('home dashboard applies gethomecollectionstats snapshot when list empty', () {
    final display = HomeCollectionStatsDisplay();
    final snap = HomeCollectionStatsSnapshot(
      statDate: '2026-07-12',
      total: 12,
      completed: 0,
      inProgress: 1,
      remaining: 11,
      overdue: 0,
      scheduledDue: 0,
      pendingBacklog: 229,
      updatedAt: DateTime(2026, 7, 12, 13, 42),
      userId: 1,
      isEmployeeScoped: true,
    );

    display.applySnapshotThenList(
      snap: snap,
      listItems: const [],
      serverToday: '2026-07-12',
      todayStats: null,
    );

    expect(display.total, 12);
    expect(display.inProgress, 1);
    expect(display.remaining, 11);
    expect(display.pendingBacklog, 229);
  });

  test('hub with list items does not inflate from broader API today_stats', () {
    final display = HomeCollectionStatsDisplay();
    final listItems = [
      HospitalsModel(
        id: '1',
        docdate: '2026-08-15',
        status: 'in_progress',
        checkedInAt: '2026-08-15 10:00',
        departureStartedAt: '2026-08-15 09:00',
        sumwg: '0',
        tankhos: '0',
        qty: '0',
        tankcar: '',
      ),
      HospitalsModel(
        id: '2',
        docdate: '2026-08-15',
        status: 'in_progress',
        checkedInAt: '2026-08-15 11:00',
        departureStartedAt: '2026-08-15 10:30',
        sumwg: '0',
        tankhos: '0',
        qty: '0',
        tankcar: '',
      ),
    ];

    display.applyFromListAndApi(
      listItems: listItems,
      serverToday: '2026-08-15',
      todayStats: const HubTodayStats(
        total: 9,
        completed: 2,
        inProgress: 2,
        remaining: 5,
        scheduledDue: 2,
        pendingBacklog: 2,
      ),
    );

    expect(display.inProgress, 2);
    expect(display.total, lessThanOrEqualTo(4));
    expect(display.remaining, 0);
    expect(display.pendingBacklog, 0);
  });

  test('settled hub with an empty list does not keep API card counts', () {
    final display = HomeCollectionStatsDisplay();

    display.applyFromListAndApi(
      listItems: const [],
      serverToday: '2026-11-09',
      todayStats: const HubTodayStats(
        total: 1,
        completed: 0,
        inProgress: 1,
        remaining: 0,
        scheduledDue: 0,
        pendingBacklog: 0,
      ),
      emptyListUsesApi: false,
    );

    expect(display.total, 0);
    expect(display.inProgress, 0);
  });
}
