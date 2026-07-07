import 'dart:convert';

import 'package:flutterapp/cache/mobile_cache_db.dart';
import 'package:flutterapp/offline/offline_transaction_draft.dart';
import 'package:flutterapp/offline/offline_uuid.dart';
import 'package:sqflite/sqflite.dart';

/// SQLite store for offline emergency transaction drafts.
class OfflineTransactionDraftStore {
  OfflineTransactionDraftStore._();
  static final OfflineTransactionDraftStore instance =
      OfflineTransactionDraftStore._();

  Future<OfflineTransactionDraft> getOrCreateForHospital({
    required int hospitalId,
    required String hospitalName,
  }) async {
    final existing = await findByHospitalId(hospitalId);
    if (existing != null) {
      return existing;
    }

    final now = DateTime.now().millisecondsSinceEpoch;
    final draft = OfflineTransactionDraft(
      clientTxnId: generateOfflineClientTxnId(),
      hospitalId: hospitalId,
      hospitalName: hospitalName,
      docDate: _todayDateKey(),
      lines: const [],
      status: OfflineDraftStatus.localDraft,
      createdAtMs: now,
      updatedAtMs: now,
    );
    await _insert(draft);
    return draft;
  }

  Future<OfflineTransactionDraft?> findByHospitalId(int hospitalId) async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query(
      'offline_transaction_draft',
      where: 'hospital_id = ? AND status != ?',
      whereArgs: [hospitalId, OfflineDraftStatus.synced],
      orderBy: 'updated_at_ms DESC',
      limit: 1,
    );
    if (rows.isEmpty) return null;
    return _fromRow(rows.first);
  }

  Future<OfflineTransactionDraft?> findByClientTxnId(String clientTxnId) async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query(
      'offline_transaction_draft',
      where: 'client_txn_id = ?',
      whereArgs: [clientTxnId],
      limit: 1,
    );
    if (rows.isEmpty) return null;
    return _fromRow(rows.first);
  }

  Future<void> saveLines({
    required String clientTxnId,
    required List<OfflineDraftLine> lines,
    String? tankcar,
  }) async {
    final db = await MobileCacheDb.instance.database;
    await db.update(
      'offline_transaction_draft',
      {
        'lines_json': jsonEncode(lines.map((e) => e.toJson()).toList()),
        'tankcar': tankcar ?? _inferTankcar(lines),
        'updated_at_ms': DateTime.now().millisecondsSinceEpoch,
      },
      where: 'client_txn_id = ?',
      whereArgs: [clientTxnId],
    );
  }

  Future<void> updateContext({
    required String clientTxnId,
    int? factoryId,
    int? carId,
    int? driverId,
    int? wasteTypeId,
  }) async {
    final updates = <String, Object?>{
      'updated_at_ms': DateTime.now().millisecondsSinceEpoch,
    };
    if (factoryId != null && factoryId > 0) updates['factory_id'] = factoryId;
    if (carId != null && carId >= 0) updates['car_id'] = carId;
    if (driverId != null && driverId > 0) updates['driver_id'] = driverId;
    if (wasteTypeId != null && wasteTypeId > 0) {
      updates['waste_type_id'] = wasteTypeId;
    }

    final db = await MobileCacheDb.instance.database;
    await db.update(
      'offline_transaction_draft',
      updates,
      where: 'client_txn_id = ?',
      whereArgs: [clientTxnId],
    );
  }

  Future<void> updateStatus({
    required String clientTxnId,
    required String status,
    int? serverTransactionId,
  }) async {
    final updates = <String, Object?>{
      'status': status,
      'updated_at_ms': DateTime.now().millisecondsSinceEpoch,
    };
    if (serverTransactionId != null && serverTransactionId > 0) {
      updates['server_transaction_id'] = serverTransactionId;
    }
    final db = await MobileCacheDb.instance.database;
    await db.update(
      'offline_transaction_draft',
      updates,
      where: 'client_txn_id = ?',
      whereArgs: [clientTxnId],
    );
  }

  Future<List<OfflineTransactionDraft>> listActive() async {
    final db = await MobileCacheDb.instance.database;
    final rows = await db.query(
      'offline_transaction_draft',
      where: 'status IN (?, ?)',
      whereArgs: [OfflineDraftStatus.localDraft, OfflineDraftStatus.outboxPending],
      orderBy: 'updated_at_ms DESC',
    );
    return rows.map(_fromRow).toList();
  }

  Future<int> activeCount() async {
    final db = await MobileCacheDb.instance.database;
    final r = await db.rawQuery(
      '''
      SELECT COUNT(*) AS c FROM offline_transaction_draft
      WHERE status IN (?, ?)
      ''',
      [OfflineDraftStatus.localDraft, OfflineDraftStatus.outboxPending],
    );
    return (r.first['c'] as int?) ?? 0;
  }

  Future<void> insertDraft(OfflineTransactionDraft draft) async {
    await _insert(draft);
  }

  Future<void> _insert(OfflineTransactionDraft draft) async {
    final db = await MobileCacheDb.instance.database;
    await db.insert(
      'offline_transaction_draft',
      _toRow(draft),
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  Map<String, Object?> _toRow(OfflineTransactionDraft draft) {
    return {
      'client_txn_id': draft.clientTxnId,
      'hospital_id': draft.hospitalId,
      'hospital_name': draft.hospitalName,
      'factory_id': draft.factoryId,
      'car_id': draft.carId,
      'driver_id': draft.driverId,
      'waste_type_id': draft.wasteTypeId,
      'tankcar': draft.tankcar,
      'doc_date': draft.docDate,
      'status': draft.status,
      'server_transaction_id': draft.serverTransactionId,
      'lines_json': jsonEncode(draft.lines.map((e) => e.toJson()).toList()),
      'created_at_ms': draft.createdAtMs,
      'updated_at_ms': draft.updatedAtMs,
    };
  }

  OfflineTransactionDraft _fromRow(Map<String, Object?> row) {
    final rawLines = row['lines_json']?.toString() ?? '[]';
    final decoded = jsonDecode(rawLines);
    final lines = <OfflineDraftLine>[];
    if (decoded is List) {
      for (final item in decoded) {
        if (item is Map) {
          lines.add(OfflineDraftLine.fromJson(Map<String, dynamic>.from(item)));
        }
      }
    }

    return OfflineTransactionDraft(
      clientTxnId: row['client_txn_id']?.toString() ?? '',
      hospitalId: (row['hospital_id'] as int?) ?? 0,
      hospitalName: row['hospital_name']?.toString() ?? '',
      factoryId: row['factory_id'] as int?,
      carId: row['car_id'] as int?,
      driverId: row['driver_id'] as int?,
      wasteTypeId: (row['waste_type_id'] as int?) ?? 1,
      tankcar: row['tankcar']?.toString() ?? 'Y',
      docDate: row['doc_date']?.toString() ?? _todayDateKey(),
      status: row['status']?.toString() ?? OfflineDraftStatus.localDraft,
      serverTransactionId: row['server_transaction_id'] as int?,
      lines: lines,
      createdAtMs: (row['created_at_ms'] as int?) ?? 0,
      updatedAtMs: (row['updated_at_ms'] as int?) ?? 0,
    );
  }

  String _inferTankcar(List<OfflineDraftLine> lines) {
    for (final line in lines) {
      if (line.qrcode == '01-0000000' || line.qrId == '0') {
        return 'N';
      }
    }
    return 'Y';
  }

  String _todayDateKey() {
    final now = DateTime.now();
    final m = now.month.toString().padLeft(2, '0');
    final d = now.day.toString().padLeft(2, '0');
    return '${now.year}-$m-$d';
  }
}
