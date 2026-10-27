import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/home/home_next_action.dart';

HomeCollectionStatsSnapshot _stats({
  int total = 8,
  int completed = 3,
  int inProgress = 1,
  int remaining = 4,
  int pendingBacklog = 0,
  HomeActiveShipment? shipment,
}) {
  return HomeCollectionStatsSnapshot(
    statDate: '2026-10-27',
    total: total,
    completed: completed,
    inProgress: inProgress,
    remaining: remaining,
    overdue: 0,
    scheduledDue: 0,
    pendingBacklog: pendingBacklog,
    activeShipment: shipment,
    updatedAt: DateTime(2026, 10, 27, 9, 41),
  );
}

const _allMenus = HomeNextActionMenus(
  checkIn: true,
  collection: true,
  transferHaul: true,
  endOfDay: true,
);

const _shipment = HomeActiveShipment(
  shipmentId: 9,
  tripLabel: 'TS-2610270001',
  status: 'draft',
  statusLabel: 'รอออกเดินทาง',
);

void main() {
  HomeNextActionKind? resolve({
    bool needsCheckIn = false,
    HomeNextActionMenus menus = _allMenus,
    HomeCollectionStatsSnapshot? stats,
  }) => resolveHomeNextAction(
    needsCheckIn: needsCheckIn,
    menus: menus,
    stats: stats,
  );

  test('check-in comes first, even before stats load', () {
    expect(resolve(needsCheckIn: true), HomeNextActionKind.checkIn);
    expect(
      resolve(needsCheckIn: true, stats: _stats(pendingBacklog: 2)),
      HomeNextActionKind.checkIn,
    );
  });

  test('check-in card needs the check-in menu', () {
    const noCheckIn = HomeNextActionMenus(
      checkIn: false,
      collection: true,
      transferHaul: false,
      endOfDay: true,
    );
    expect(
      resolve(needsCheckIn: true, menus: noCheckIn, stats: _stats()),
      HomeNextActionKind.collectionProgress,
    );
  });

  test('no stats yet → null (card shows skeleton/error itself)', () {
    expect(resolve(), isNull);
  });

  test('backlog beats transfer and today progress', () {
    expect(
      resolve(stats: _stats(pendingBacklog: 2, shipment: _shipment)),
      HomeNextActionKind.backlog,
    );
  });

  test('active shipment beats today progress', () {
    expect(
      resolve(stats: _stats(shipment: _shipment)),
      HomeNextActionKind.transferShipment,
    );
  });

  test('haul-only role sees its trip, never collection cards', () {
    const haulOnly = HomeNextActionMenus(
      checkIn: true,
      collection: false,
      transferHaul: true,
      endOfDay: true,
    );
    expect(
      resolve(
        menus: haulOnly,
        stats: _stats(pendingBacklog: 3, shipment: _shipment),
      ),
      HomeNextActionKind.transferShipment,
    );
    // ไม่มีเที่ยว + งานเก็บขนยังไม่ครบ → ไม่มีการ์ดที่เกี่ยวกับบทบาทนี้
    expect(resolve(menus: haulOnly, stats: _stats()), isNull);
  });

  test('today in progress → collection progress', () {
    expect(resolve(stats: _stats()), HomeNextActionKind.collectionProgress);
  });

  test('all done today → end of day', () {
    expect(
      resolve(stats: _stats(completed: 8, inProgress: 0, remaining: 0)),
      HomeNextActionKind.endOfDay,
    );
  });

  test('no work today → no-work card', () {
    expect(
      resolve(
        stats: _stats(total: 0, completed: 0, inProgress: 0, remaining: 0),
      ),
      HomeNextActionKind.noWork,
    );
  });
}
