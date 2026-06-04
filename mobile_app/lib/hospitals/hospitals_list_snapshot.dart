import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospital_list_filter.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

/// Snapshot from [HospitalService.loadTransactions] (network-first; cache offline only).
class HospitalListSnapshot {
  HospitalListSnapshot({
    required this.items,
    required this.hosCode,
    required this.updatedAt,
    required this.fromCache,
    required this.isRefreshing,
    this.networkFailed = false,
    this.hasMore = false,
    this.isLoadingMore = false,
    this.serverToday = '',
    this.todayStats,
  });

  final List<HospitalsModel> items;
  final List<dynamic> hosCode;
  final DateTime? updatedAt;
  final bool fromCache;
  final bool isRefreshing;
  final bool networkFailed;
  final bool hasMore;
  final bool isLoadingMore;
  final String serverToday;
  final HubTodayStats? todayStats;
}

/// Parse / validate hospital list API payloads.
class HospitalListParser {
  HospitalListParser._();

  static List<HospitalsModel> parseAndOrder(
    Map<String, dynamic> body,
    double? userLat,
    double? userLng,
  ) {
    final x = HospitalsModel();
    var listData = x.toMyLIST(body['data'], null, 'hos');
    final serverToday = body['server_today']?.toString() ?? '';
    listData = filterHospitalCollectionByServerToday(listData, serverToday);
    return orderHospitalCollectionList(
      listData,
      userLat: userLat,
      userLng: userLng,
    );
  }

  static bool parseHasMore(Map<String, dynamic> body) {
    final p = body['pagination'];
    if (p is Map) {
      return p['has_more'] == true;
    }
    return false;
  }

  static bool looksLikeLegacyUnscopedDump(Map<String, dynamic> body) {
    final today = body['server_today']?.toString() ?? deviceTodayYmd();
    if (today.length < 4) {
      return false;
    }
    final serverYear = int.tryParse(today.substring(0, 4)) ?? 0;
    final data = body['data'];
    if (data is! List) {
      return false;
    }
    for (final row in data) {
      if (row is! Map) {
        continue;
      }
      final doc = row['doc_date']?.toString() ?? '';
      if (doc.length < 4) {
        continue;
      }
      final docYear = int.tryParse(normalizeDocYmd(doc).substring(0, 4)) ?? 0;
      // งานค้างปีที่แล้ว (diff=1) เป็นปกติ — ปฏิเสธเฉพาะ dump เก่าหลายปี
      if (serverYear > 0 && docYear > 0 && serverYear - docYear >= 2) {
        return true;
      }
    }
    return false;
  }

  /// API รุ่นใหม่ส่ง [user_id] / [employee_scoped] — ไม่ใช้ legacy dump heuristic
  static bool hasServerEmployeeScope(Map<String, dynamic> body) {
    final apiUserId = int.tryParse(body['user_id']?.toString() ?? '') ?? 0;
    final scoped = body['employee_scoped'] == true ||
        body['employee_scoped']?.toString() == 'true';
    final superUser = body['mobile_super_user'] == true ||
        body['mobile_super_user']?.toString() == 'true';
    return apiUserId > 0 || scoped || superUser;
  }

  static bool responseTrusted(Map<String, dynamic> body, int expectedUserId) {
    final ok =
        body['fnsuccess'] == true || body['fnsuccess']?.toString() == 'true';
    if (!ok) {
      return false;
    }
    if (hasServerEmployeeScope(body)) {
      return true;
    }
    if (looksLikeLegacyUnscopedDump(body)) {
      appDebugLog(
        'HospitalService: reject — API returned unscoped legacy rows (update server)',
      );
      return false;
    }
    final data = body['data'];
    if (data is List && data.isEmpty) {
      return true;
    }
    if (data is List &&
        data.isNotEmpty &&
        data.first is Map &&
        (data.first as Map).containsKey('driver_id')) {
      return true;
    }
    if (expectedUserId > 0) {
      appDebugLog(
        'HospitalService: reject — missing user_id/employee_scoped on API',
      );
    }
    return expectedUserId <= 0;
  }

  static List<int> hospitalIdsFrom(List<HospitalsModel> items) {
    return items
        .map((e) => int.tryParse(e.hospitalid) ?? 0)
        .where((id) => id > 0)
        .toSet()
        .toList();
  }
}
