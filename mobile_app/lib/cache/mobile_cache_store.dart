import 'dart:convert';

import 'package:sqflite/sqflite.dart';
import 'package:flutterapp/cache/mobile_cache_db.dart';

/// Generic JSON blob cache with TTL.
class MobileCacheStore {
  MobileCacheStore._();
  static final MobileCacheStore instance = MobileCacheStore._();

  static const Duration hospitalListTtl = Duration(minutes: 3);
  static const Duration homeStatsTtl = Duration(minutes: 2);
  static const Duration factoryListTtl = Duration(minutes: 3);
  static const Duration masterDataTtl = Duration(hours: 24);

  static const String keyHospitalList = 'hos_list_v5';
  static const String legacyHospitalListV4 = 'hos_list_v4';
  static const String legacyHospitalListV1 = 'hos_list_v1';
  static const String legacyHospitalListV2 = 'hos_list_v2';
  static const String legacyHospitalListV3 = 'hos_list_v3';

  /// Per-user hospital list (scoped API rows for that login).
  static String keyHospitalListForUser(String userKey) {
    final k = userKey.trim();
    if (k.isEmpty) {
      return keyHospitalList;
    }
    return '${keyHospitalList}_$k';
  }
  static const String keyFactoryList = 'fac_list_v1';
  /// v4 = สถิติต่อพนักงาน (เฉพาะคนขับ/ลูกทีม — ไม่รวมสายงาน)
  static const String keyHomeStats = 'home_stats_v4';

  /// Per-user home stats (avoid showing another account's cached numbers).
  static String keyHomeStatsForUser(String userKey) {
    final k = userKey.trim();
    if (k.isEmpty) {
      return keyHomeStats;
    }
    return '${keyHomeStats}_$k';
  }

  static const String legacyHomeStatsV1 = 'home_stats_v1';
  static const String legacyHomeStatsV2 = 'home_stats_v2';
  static const String legacyHomeStatsV3 = 'home_stats_v3';

  static const String keyExecutiveOverview = 'home_exec_overview_v1';

  Future<CacheEntry?> read(String cacheKey) async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query(
      'cache_rows',
      where: 'cache_key = ?',
      whereArgs: [cacheKey],
      limit: 1,
    );
    if (rows.isEmpty) {
      return null;
    }
    final row = rows.first;
    final payload = row['payload'] as String?;
    final updatedAtMs = row['updated_at_ms'] as int?;
    if (payload == null || updatedAtMs == null) {
      return null;
    }
    try {
      final decoded = jsonDecode(payload);
      if (decoded is! Map<String, dynamic>) {
        return null;
      }
      return CacheEntry(
        data: decoded,
        updatedAt: DateTime.fromMillisecondsSinceEpoch(updatedAtMs),
      );
    } catch (_) {
      return null;
    }
  }

  Future<void> write(String cacheKey, Map<String, dynamic> data) async {
    final db = await MobileCacheDb.instance.database;
    final now = DateTime.now().millisecondsSinceEpoch;
    await db.insert(
      'cache_rows',
      {
        'cache_key': cacheKey,
        'payload': jsonEncode(data),
        'updated_at_ms': now,
      },
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  Future<void> delete(String cacheKey) async {
    final db = await MobileCacheDb.instance.database;
    await db.delete(
      'cache_rows',
      where: 'cache_key = ?',
      whereArgs: [cacheKey],
    );
  }
}

class CacheEntry {
  CacheEntry({required this.data, required this.updatedAt});

  final Map<String, dynamic> data;
  final DateTime updatedAt;

  bool isStale(Duration ttl) =>
      DateTime.now().difference(updatedAt) > ttl;
}
