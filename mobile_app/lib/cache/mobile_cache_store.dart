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

  static const String keyHospitalList = 'hos_list_v1';
  static const String keyFactoryList = 'fac_list_v1';
  /// v3 = สถิติต่อพนักงาน (scoped + user_id จาก API ล่าสุด)
  static const String keyHomeStats = 'home_stats_v3';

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
