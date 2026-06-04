import 'dart:convert';

import 'package:flutterapp/cache/mobile_cache_db.dart';
import 'package:sqflite/sqflite.dart';

/// Per-hospital tank QR cache (incremental sync).
class MobileQrCache {
  MobileQrCache._();
  static final MobileQrCache instance = MobileQrCache._();

  static const Duration ttl = Duration(hours: 12);

  Future<void> mergeHospitalRows(int hospitalId, List<dynamic> qrRows) async {
    if (hospitalId <= 0) return;
    final db = await MobileCacheDb.instance.database;
    await db.insert(
      'qr_by_hospital',
      {
        'hospital_id': hospitalId,
        'payload': jsonEncode(qrRows),
        'updated_at_ms': DateTime.now().millisecondsSinceEpoch,
      },
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  Future<bool> isStale(int hospitalId) async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query(
      'qr_by_hospital',
      columns: ['updated_at_ms'],
      where: 'hospital_id = ?',
      whereArgs: [hospitalId],
      limit: 1,
    );
    if (rows.isEmpty) return true;
    final ms = rows.first['updated_at_ms'] as int? ?? 0;
    final updated = DateTime.fromMillisecondsSinceEpoch(ms);
    return DateTime.now().difference(updated) > ttl;
  }

  Future<List<dynamic>> allQrRows() async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query('qr_by_hospital');
    final out = <dynamic>[];
    for (final row in rows) {
      final raw = row['payload']?.toString() ?? '[]';
      final decoded = jsonDecode(raw);
      if (decoded is List) {
        out.addAll(decoded);
      }
    }
    return out;
  }

  Future<List<int>> hospitalsNeedingSync(List<int> ids) async {
    final unique = ids.where((id) => id > 0).toSet().toList();
    if (unique.isEmpty) {
      return [];
    }

    final db = await MobileCacheDb.instance.database;
    final cutoff = DateTime.now().subtract(ttl).millisecondsSinceEpoch;
    final placeholders = List.filled(unique.length, '?').join(',');
    final rows = await db.rawQuery(
      '''
      SELECT hospital_id, updated_at_ms
      FROM qr_by_hospital
      WHERE hospital_id IN ($placeholders)
      ''',
      unique,
    );

    final fresh = <int>{};
    for (final row in rows) {
      final id = row['hospital_id'] as int? ?? 0;
      final ms = row['updated_at_ms'] as int? ?? 0;
      if (id > 0 && ms >= cutoff) {
        fresh.add(id);
      }
    }

    return unique.where((id) => !fresh.contains(id)).toList();
  }
}
