import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  test('HospitalsModel toJson/fromCacheMap roundtrip', () {
    final original = HospitalsModel(
      id: '42',
      docdate: '2026-06-03',
      hospitalname: 'โรงพยาบาลทดสอบ',
      orderno: '000000042',
      status: 'departing',
      listGroup: 'scheduled',
      scheduleTimeLabel: '08:00–10:00',
      dtgroup: 'hos',
    );
    final restored = HospitalsModel.fromCacheMap(original.toJson());
    expect(restored.id, '42');
    expect(restored.hospitalname, 'โรงพยาบาลทดสอบ');
    expect(restored.status, 'departing');
    expect(restored.listGroup, 'scheduled');
    expect(restored.scheduleTimeLabel, '08:00–10:00');
  });

  test('HomeCollectionStatsSnapshot map roundtrip', () {
    final snap = HomeCollectionStatsSnapshot(
      statDate: '2026-06-03',
      userId: 670411,
      isMobileSuperUser: true,
      total: 12,
      completed: 4,
      inProgress: 1,
      remaining: 7,
      overdue: 0,
      scheduledDue: 3,
      pendingBacklog: 5,
      updatedAt: DateTime(2026, 6, 3, 10, 30),
    );
    final again = HomeCollectionStatsSnapshot.fromMap(
      snap.toMap(),
      snap.updatedAt,
    );
    expect(again.isMobileSuperUser, isTrue);
    expect(again.isCacheable, isTrue);
    expect(again.userId, 670411);
    expect(again.total, 12);
    expect(again.remaining, 7);
    expect(again.scheduledDue, 3);
    expect(again.pendingBacklog, 5);
  });
}
