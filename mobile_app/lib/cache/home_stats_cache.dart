import 'package:flutterapp/cache/mobile_cache_store.dart';

/// เที่ยวส่งต่อที่ยังไม่ปิดของคนขับ (จาก `active_transfer_shipment` ใน gethomecollectionstats)
class HomeActiveShipment {
  const HomeActiveShipment({
    required this.shipmentId,
    required this.tripLabel,
    required this.status,
    required this.statusLabel,
    this.destination,
    this.headCarNo,
    this.trailerCarNo,
    this.itemsCount = 0,
    this.manifestTotalKg,
  });

  final int shipmentId;
  final String tripLabel;
  final String status;
  final String statusLabel;
  final String? destination;
  final String? headCarNo;
  final String? trailerCarNo;
  final int itemsCount;
  final double? manifestTotalKg;

  static HomeActiveShipment? fromMap(Object? raw) {
    if (raw is! Map) return null;
    final id = int.tryParse(raw['shipment_id']?.toString() ?? '') ?? 0;
    if (id < 1) return null;
    String? text(String key) {
      final v = raw[key]?.toString().trim() ?? '';
      return v.isEmpty ? null : v;
    }

    return HomeActiveShipment(
      shipmentId: id,
      tripLabel: text('trip_label') ?? '#$id',
      status: text('status') ?? '',
      statusLabel: text('status_label') ?? '',
      destination: text('destination'),
      headCarNo: text('head_car_no'),
      trailerCarNo: text('trailer_car_no'),
      itemsCount: int.tryParse(raw['items_count']?.toString() ?? '') ?? 0,
      manifestTotalKg: double.tryParse(raw['manifest_total_kg']?.toString() ?? ''),
    );
  }

  Map<String, dynamic> toMap() => {
        'shipment_id': shipmentId,
        'trip_label': tripLabel,
        'status': status,
        'status_label': statusLabel,
        'destination': destination,
        'head_car_no': headCarNo,
        'trailer_car_no': trailerCarNo,
        'items_count': itemsCount,
        'manifest_total_kg': manifestTotalKg,
      };
}

class HomeCollectionStatsSnapshot {
  HomeCollectionStatsSnapshot({
    required this.statDate,
    required this.total,
    required this.completed,
    required this.inProgress,
    required this.remaining,
    required this.overdue,
    required this.scheduledDue,
    required this.pendingBacklog,
    required this.updatedAt,
    this.userId = 0,
    this.isEmployeeScoped = false,
    this.isMobileSuperUser = false,
    this.pendingFactoryApprovalVisits = 0,
    this.pendingFactoryApprovalTransactions = 0,
    this.factoryApprovedVisitsToday = 0,
    this.pendingCollectionCancelRequests = 0,
    this.hospitalsDue = 0,
    this.activeShipment,
    this.endDayPendingEquipment,
  });

  final String statDate;
  final int total;
  final int completed;
  final int inProgress;
  final int remaining;
  final int overdue;
  final int scheduledDue;
  final int pendingBacklog;
  final DateTime updatedAt;
  final int userId;
  final bool isEmployeeScoped;
  final bool isMobileSuperUser;
  final int pendingFactoryApprovalVisits;
  final int pendingFactoryApprovalTransactions;
  final int factoryApprovedVisitsToday;
  final int pendingCollectionCancelRequests;
  final int hospitalsDue;

  /// null = ไม่มีเที่ยวส่งต่อที่ยังไม่ปิด
  final HomeActiveShipment? activeShipment;

  /// null = เซิร์ฟเวอร์ไม่ได้นับ (งานวันนี้ยังไม่ครบ)
  final int? endDayPendingEquipment;

  bool get isCacheable =>
      isMobileSuperUser || (isEmployeeScoped && userId > 0);

  bool get isStale =>
      DateTime.now().difference(updatedAt) > MobileCacheStore.homeStatsTtl;

  Map<String, dynamic> toMap() => {
        'stat_date': statDate,
        'user_id': userId,
        'scoped': isMobileSuperUser ? false : isEmployeeScoped,
        'mobile_super_user': isMobileSuperUser,
        'total': total,
        'completed': completed,
        'in_progress': inProgress,
        'remaining': remaining,
        'overdue': overdue,
        'scheduled_due': scheduledDue,
        'pending_backlog': pendingBacklog,
        'hospitals_due': hospitalsDue,
        'pending_factory_approval_visits': pendingFactoryApprovalVisits,
        'pending_factory_approval_transactions':
            pendingFactoryApprovalTransactions,
        'factory_approved_visits_today': factoryApprovedVisitsToday,
        'pending_collection_cancel_requests': pendingCollectionCancelRequests,
        'active_transfer_shipment': activeShipment?.toMap(),
        'end_day_pending_equipment': endDayPendingEquipment,
      };

  factory HomeCollectionStatsSnapshot.fromMap(
    Map<String, dynamic> m,
    DateTime updatedAt,
  ) {
    int i(String k) => int.tryParse(m[k]?.toString() ?? '') ?? 0;
    final scoped = m['scoped'] == true || m['scoped']?.toString() == 'true';
    final superUser = m['mobile_super_user'] == true ||
        m['mobile_super_user']?.toString() == '1' ||
        m['mobile_super_user']?.toString() == 'true';
    final userId = i('user_id');

    return HomeCollectionStatsSnapshot(
      statDate: m['stat_date']?.toString() ?? '',
      userId: userId,
      isMobileSuperUser: superUser,
      isEmployeeScoped: superUser ? false : scoped,
      total: i('total'),
      completed: i('completed'),
      inProgress: i('in_progress'),
      remaining: i('remaining'),
      overdue: i('overdue'),
      scheduledDue: i('scheduled_due'),
      pendingBacklog: i('pending_backlog'),
      pendingFactoryApprovalVisits: i('pending_factory_approval_visits'),
      pendingFactoryApprovalTransactions:
          i('pending_factory_approval_transactions'),
      factoryApprovedVisitsToday: i('factory_approved_visits_today'),
      pendingCollectionCancelRequests: i('pending_collection_cancel_requests'),
      hospitalsDue: i('hospitals_due'),
      activeShipment: HomeActiveShipment.fromMap(m['active_transfer_shipment']),
      endDayPendingEquipment:
          int.tryParse(m['end_day_pending_equipment']?.toString() ?? ''),
      updatedAt: updatedAt,
    );
  }
}

class HomeStatsCache {
  HomeStatsCache._();
  static final HomeStatsCache instance = HomeStatsCache._();

  Future<HomeCollectionStatsSnapshot?> load({
    String userKey = '',
    int expectedUserId = 0,
  }) async {
    await _dropLegacyCompanyWideCache(userKey: userKey);
    final entry = await MobileCacheStore.instance.read(
      MobileCacheStore.keyHomeStatsForUser(userKey),
    );
    if (entry == null) {
      return null;
    }
    final snap = HomeCollectionStatsSnapshot.fromMap(entry.data, entry.updatedAt);
    if (!snap.isCacheable) {
      return null;
    }
    if (expectedUserId > 0 &&
        snap.userId > 0 &&
        snap.userId != expectedUserId) {
      await clear(userKey: userKey);
      return null;
    }
    return snap;
  }

  static Future<void> _dropLegacyCompanyWideCache({String userKey = ''}) async {
    final store = MobileCacheStore.instance;
    await store.delete(MobileCacheStore.legacyHomeStatsV1);
    await store.delete(MobileCacheStore.legacyHomeStatsV2);
    await store.delete(MobileCacheStore.legacyHomeStatsV3);
    await store.delete(MobileCacheStore.keyHomeStats);
    final k = userKey.trim();
    if (k.isNotEmpty) {
      await store.delete('${MobileCacheStore.legacyHomeStatsV2}_$k');
      await store.delete('${MobileCacheStore.legacyHomeStatsV3}_$k');
    }
  }

  Future<void> clear({String userKey = ''}) async {
    await MobileCacheStore.instance.delete(
      MobileCacheStore.keyHomeStatsForUser(userKey),
    );
  }

  Future<void> save(HomeCollectionStatsSnapshot snap, {String userKey = ''}) async {
    await MobileCacheStore.instance.write(
      MobileCacheStore.keyHomeStatsForUser(userKey),
      snap.toMap(),
    );
  }
}
