import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';

void main() {
  test('fromJson returns null for empty map from include_stats=0', () {
    expect(HubTodayStats.fromJson(<String, dynamic>{}), isNull);
    expect(HubTodayStats.fromJson(null), isNull);
  });

  test('fromJson parses real stats including all zeros with keys', () {
    final stats = HubTodayStats.fromJson({
      'total': 0,
      'completed': 0,
      'in_progress': 0,
      'remaining': 0,
      'scheduled_due': 0,
      'pending_backlog': 0,
    });
    expect(stats, isNotNull);
    expect(stats!.total, 0);
    expect(stats.pendingBacklog, 0);
  });

  test('fromJson parses pending backlog', () {
    final stats = HubTodayStats.fromJson({
      'total': 10,
      'completed': 2,
      'in_progress': 3,
      'remaining': 5,
      'scheduled_due': 1,
      'pending_backlog': 4,
    });
    expect(stats!.pendingBacklog, 4);
    expect(stats.inProgress, 3);
  });
}
