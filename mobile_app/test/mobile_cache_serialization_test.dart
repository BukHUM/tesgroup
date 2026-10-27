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
      hospitalsDue: 6,
      endDayPendingEquipment: 2,
      activeShipment: const HomeActiveShipment(
        shipmentId: 9,
        tripLabel: 'TS-2610270001',
        status: 'departed',
        statusLabel: 'ออกเดินทางแล้ว',
        destination: 'โรงกำจัดบางปู',
        itemsCount: 3,
        manifestTotalKg: 230.5,
      ),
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
    // ค่าสำหรับการ์ดงานถัดไป
    expect(again.hospitalsDue, 6);
    expect(again.endDayPendingEquipment, 2);
    expect(again.activeShipment?.tripLabel, 'TS-2610270001');
    expect(again.activeShipment?.itemsCount, 3);
    expect(again.activeShipment?.manifestTotalKg, 230.5);
  });

  test('HomeCollectionStatsSnapshot without next-action fields', () {
    final again = HomeCollectionStatsSnapshot.fromMap(
      const {'total': 1},
      DateTime(2026, 6, 3),
    );
    expect(again.activeShipment, isNull);
    expect(again.endDayPendingEquipment, isNull);
  });
}
