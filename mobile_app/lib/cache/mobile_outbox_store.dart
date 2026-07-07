import 'dart:convert';

import 'package:flutterapp/cache/mobile_cache_db.dart';
import 'package:sqflite/sqflite.dart';

/// Pending mobile mutations (P4 offline outbox).
class MobileOutboxStore {
  MobileOutboxStore._();
  static final MobileOutboxStore instance = MobileOutboxStore._();

  static const String statusPending = 'pending';
  static const String statusDone = 'done';
  static const String statusFailed = 'failed';

  Future<void> enqueue({
    required String apiPath,
    required Map<String, dynamic> body,
    required String idempotencyKey,
  }) async {
    final db = await MobileCacheDb.instance.database;
    await db.insert(
      'mobile_outbox',
      {
        'idempotency_key': idempotencyKey,
        'api_path': apiPath,
        'body_json': jsonEncode(body),
        'status': statusPending,
        'retry_count': 0,
        'created_at_ms': DateTime.now().millisecondsSinceEpoch,
      },
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  Future<List<OutboxRow>> pendingRows({int limit = 20}) async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query(
      'mobile_outbox',
      where: 'status = ?',
      whereArgs: [statusPending],
      orderBy: 'created_at_ms ASC',
      limit: limit,
    );
    return rows.map(OutboxRow.fromMap).toList();
  }

  Future<int> pendingCount() async {
    final db = await MobileCacheDb.instance.database;
    final r = await db.rawQuery(
      "SELECT COUNT(*) AS c FROM mobile_outbox WHERE status = ?",
      [statusPending],
    );
    return (r.first['c'] as int?) ?? 0;
  }

  Future<bool> hasIdempotencyKey(String idempotencyKey) async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query(
      'mobile_outbox',
      columns: ['id'],
      where: 'idempotency_key = ?',
      whereArgs: [idempotencyKey],
      limit: 1,
    );
    return rows.isNotEmpty;
  }

  Future<bool> isKeyDone(String idempotencyKey) async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query(
      'mobile_outbox',
      columns: ['status'],
      where: 'idempotency_key = ?',
      whereArgs: [idempotencyKey],
      limit: 1,
    );
    if (rows.isEmpty) return false;
    return rows.first['status']?.toString() == statusDone;
  }

  Future<void> markDone(int id) async {
    final db = await MobileCacheDb.instance.database;
    await db.update(
      'mobile_outbox',
      {'status': statusDone},
      where: 'id = ?',
      whereArgs: [id],
    );
  }

  Future<void> markFailed(int id, String error) async {
    final db = await MobileCacheDb.instance.database;
    await db.rawUpdate(
      '''
      UPDATE mobile_outbox
      SET status = ?, retry_count = retry_count + 1, last_error = ?
      WHERE id = ?
      ''',
      [statusFailed, error, id],
    );
  }

  Future<void> requeueFailed({int maxRetries = 5}) async {
    final db = await MobileCacheDb.instance.database;
    await db.rawUpdate(
      '''
      UPDATE mobile_outbox
      SET status = ?
      WHERE status = ? AND retry_count < ?
      ''',
      [statusPending, statusFailed, maxRetries],
    );
  }
}

class OutboxRow {
  OutboxRow({
    required this.id,
    required this.apiPath,
    required this.body,
    required this.idempotencyKey,
    required this.retryCount,
  });

  final int id;
  final String apiPath;
  final Map<String, dynamic> body;
  final String idempotencyKey;
  final int retryCount;

  static OutboxRow fromMap(Map<String, Object?> m) {
    final raw = m['body_json']?.toString() ?? '{}';
    final decoded = jsonDecode(raw);
    final body = <String, dynamic>{};
    if (decoded is Map) {
      decoded.forEach((k, v) {
        body[k.toString()] = v;
      });
    }
    return OutboxRow(
      id: m['id'] as int,
      apiPath: m['api_path']?.toString() ?? '',
      body: body,
      idempotencyKey: m['idempotency_key']?.toString() ?? '',
      retryCount: (m['retry_count'] as int?) ?? 0,
    );
  }
}
