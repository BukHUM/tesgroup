import 'package:flutterapp/cache/mobile_cache_store.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

class HospitalListCachePayload {
  HospitalListCachePayload({
    required this.items,
    required this.hosCode,
    required this.updatedAt,
    this.serverToday = '',
    this.userId = 0,
    this.employeeScoped = false,
    this.todayStats,
  });

  final List<HospitalsModel> items;
  final List<dynamic> hosCode;
  final DateTime updatedAt;
  final String serverToday;
  final int userId;
  final bool employeeScoped;
  final HubTodayStats? todayStats;

  bool get isStale =>
      DateTime.now().difference(updatedAt) > MobileCacheStore.hospitalListTtl;
}

class HospitalListCache {
  HospitalListCache._();
  static final HospitalListCache instance = HospitalListCache._();

  Future<HospitalListCachePayload?> load({
    required String userKey,
    int expectedUserId = 0,
    bool requireEmployeeScoped = false,
  }) async {
    await dropLegacySharedCaches(userKey: userKey);

    final key = userKey.trim();
    if (key.isEmpty) {
      return null;
    }

    final entry = await MobileCacheStore.instance.read(
      MobileCacheStore.keyHospitalListForUser(key),
    );
    if (entry == null) {
      return null;
    }

    final cachedUserId =
        int.tryParse(entry.data['user_id']?.toString() ?? '') ?? 0;
    final cachedScoped = entry.data['employee_scoped'] == true ||
        entry.data['employee_scoped']?.toString() == 'true';
    if (expectedUserId > 0 &&
        cachedUserId > 0 &&
        cachedUserId != expectedUserId) {
      await clear(userKey: userKey);
      return null;
    }
    if (requireEmployeeScoped &&
        !cachedScoped &&
        cachedUserId <= 0 &&
        expectedUserId > 0) {
      await clear(userKey: userKey);
      return null;
    }

    final itemsRaw = entry.data['items'];
    if (itemsRaw is! List) {
      return null;
    }
    final hosCode = entry.data['hoscode'] is List
        ? List<dynamic>.from(entry.data['hoscode'] as List)
        : <dynamic>[];
    return HospitalListCachePayload(
      items: HospitalsModel.listFromCachePayload(itemsRaw),
      hosCode: hosCode,
      updatedAt: entry.updatedAt,
      serverToday: entry.data['server_today']?.toString() ?? '',
      userId: cachedUserId,
      employeeScoped: entry.data['employee_scoped'] == true ||
          entry.data['employee_scoped']?.toString() == 'true',
      todayStats: HubTodayStats.fromJson(entry.data['today_stats']),
    );
  }

  Future<void> save({
    required List<HospitalsModel> items,
    required dynamic hosCode,
    required String userKey,
    String serverToday = '',
    int userId = 0,
    bool employeeScoped = false,
    HubTodayStats? todayStats,
  }) async {
    final key = userKey.trim();
    if (key.isEmpty) {
      return;
    }
    await MobileCacheStore.instance.write(
      MobileCacheStore.keyHospitalListForUser(key),
      {
        'items': items.map((e) => e.toJson()).toList(),
        'hoscode': hosCode is List ? hosCode : <dynamic>[],
        'server_today': serverToday,
        'user_id': userId,
        'employee_scoped': employeeScoped,
        if (todayStats != null) 'today_stats': todayStats.toMap(),
      },
    );
  }

  Future<void> clear({String userKey = ''}) async {
    final key = userKey.trim();
    if (key.isNotEmpty) {
      await MobileCacheStore.instance.delete(
        MobileCacheStore.keyHospitalListForUser(key),
      );
    }
    await dropLegacySharedCaches(userKey: userKey);
  }

  /// ลบ cache รายการรวม (v1/v2/v3 ไม่มี suffix) — เคยใช้ร่วมทุกบัญชี
  static Future<void> dropLegacySharedCaches({String userKey = ''}) async {
    final store = MobileCacheStore.instance;
    await store.delete(MobileCacheStore.legacyHospitalListV1);
    await store.delete(MobileCacheStore.legacyHospitalListV2);
    await store.delete(MobileCacheStore.legacyHospitalListV3);
    await store.delete(MobileCacheStore.legacyHospitalListV4);
    await store.delete(MobileCacheStore.keyHospitalList);
    final k = userKey.trim();
    if (k.isNotEmpty) {
      await store.delete(MobileCacheStore.keyHospitalListForUser(k));
    }
  }
}
