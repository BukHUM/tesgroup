import 'package:flutter/material.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';
import 'package:flutterapp/utils/services.dart';

String homeStatsCacheUserKey(dynamic userinfo) {
  if (userinfo is Map) {
    final uname = userinfo['uname']?.toString().trim() ?? '';
    if (uname.isNotEmpty) {
      return uname;
    }
  }
  return '';
}

int homeStatsLoggedInUserId(dynamic userinfo) {
  if (userinfo is! Map) return 0;
  for (final key in ['id', 'user_id', 'uid']) {
    final id = int.tryParse(userinfo[key]?.toString() ?? '');
    if (id != null && id > 0) {
      return id;
    }
  }
  return 0;
}

int? readHomeCollectionStatsInt(Map<dynamic, dynamic> m, String key) {
  return int.tryParse(m[key]?.toString() ?? '');
}

HomeCollectionStatsSnapshot homeCollectionStatsSnapshotFromApiRow(
  Map<dynamic, dynamic> m, {
  required dynamic userinfo,
}) {
  final inProg = readHomeCollectionStatsInt(m, 'in_progress') ?? 0;
  final pending = readHomeCollectionStatsInt(m, 'pending') ?? 0;
  final remain = readHomeCollectionStatsInt(m, 'remaining') ??
      (pending - inProg).clamp(0, pending);
  final apiUserId = readHomeCollectionStatsInt(m, 'user_id') ?? 0;
  final scoped = m['scoped'] == true || m['scoped']?.toString() == 'true';
  final isAdmin = MobileSuperUser.isActive(userinfo);
  final superStats = isAdmin ||
      m['mobile_super_user'] == true ||
      m['mobile_super_user']?.toString() == '1';
  final loginId = homeStatsLoggedInUserId(userinfo);
  return HomeCollectionStatsSnapshot(
    statDate: m['stat_date']?.toString() ?? '',
    userId: apiUserId > 0 ? apiUserId : loginId,
    isMobileSuperUser: superStats,
    isEmployeeScoped: !superStats && (scoped || apiUserId > 0),
    total: readHomeCollectionStatsInt(m, 'total') ?? 0,
    completed: readHomeCollectionStatsInt(m, 'completed') ?? 0,
    inProgress: inProg,
    remaining: remain,
    overdue: readHomeCollectionStatsInt(m, 'overdue') ?? 0,
    scheduledDue: readHomeCollectionStatsInt(m, 'scheduled_due') ?? 0,
    pendingBacklog: readHomeCollectionStatsInt(m, 'pending_backlog') ?? 0,
    pendingFactoryApprovalVisits:
        readHomeCollectionStatsInt(m, 'pending_factory_approval_visits') ?? 0,
    pendingFactoryApprovalTransactions: readHomeCollectionStatsInt(
          m,
          'pending_factory_approval_transactions',
        ) ??
        0,
    factoryApprovedVisitsToday:
        readHomeCollectionStatsInt(m, 'factory_approved_visits_today') ?? 0,
    pendingCollectionCancelRequests: readHomeCollectionStatsInt(
          m,
          'pending_collection_cancel_requests',
        ) ??
        0,
    hospitalsDue: readHomeCollectionStatsInt(m, 'hospitals_due') ?? 0,
    activeShipment: HomeActiveShipment.fromMap(m['active_transfer_shipment']),
    endDayPendingEquipment: readHomeCollectionStatsInt(
      m,
      'end_day_pending_equipment',
    ),
    updatedAt: DateTime.now(),
  );
}

Future<HomeCollectionStatsSnapshot?> loadHomeCollectionStatsCache(
  dynamic userinfo,
) {
  return HomeStatsCache.instance.load(
    userKey: homeStatsCacheUserKey(userinfo),
    expectedUserId: homeStatsLoggedInUserId(userinfo),
  );
}

/// Fetches `api/gethomecollectionstats`. Returns null on failure.
Future<HomeCollectionStatsSnapshot?> fetchHomeCollectionStatsFromServer(
  BuildContext context,
  dynamic userinfo, {
  bool persistCache = true,
  bool forceRefresh = false,
}) async {
  final userKey = homeStatsCacheUserKey(userinfo);
  if (forceRefresh) {
    await HomeStatsCache.instance.clear(userKey: userKey);
  }
  final sv = Services();
  sv.showLoading = false;
  sv.apiUrl = forceRefresh
      ? 'api/gethomecollectionstats?refresh=1'
      : 'api/gethomecollectionstats';
  final value = await sv.getData(null, context, null);
  if (!context.mounted) return null;
  final sc = value['statusCode'];
  final ok = sc == 200 || sc == '200';
  if (!ok) return null;

  final res = MapHTTP.fromJson(value as Map<String, dynamic>);
  if (res.statusCode != '200' || res.body.fnsuccess != 'true') {
    return null;
  }
  final data = res.body.data;
  if (data is! List || data.isEmpty || data.first is! Map) {
    return null;
  }
  final m = Map<dynamic, dynamic>.from(data.first as Map);
  final snap = homeCollectionStatsSnapshotFromApiRow(m, userinfo: userinfo);
  if (persistCache) {
    await HomeStatsCache.instance.save(
      snap,
      userKey: userKey,
    );
  }
  return snap;
}
