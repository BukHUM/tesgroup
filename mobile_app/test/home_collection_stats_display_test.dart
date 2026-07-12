import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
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
}
