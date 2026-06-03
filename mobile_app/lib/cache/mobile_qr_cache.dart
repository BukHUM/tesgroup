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
    final need = <int>[];
    for (final id in ids) {
      if (id > 0 && await isStale(id)) {
        need.add(id);
      }
    }
    return need;
  }
}
