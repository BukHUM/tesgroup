import 'dart:convert';

import 'package:flutterapp/manual/manual.model.dart';
import 'package:flutterapp/offline/offline_transaction_draft.dart';
import 'package:flutterapp/offline/offline_transaction_draft_store.dart';
import 'package:flutterapp/offline/offline_uuid.dart';
import 'package:flutterapp/utils/services.dart';

/// Migrates legacy SharedPreferences manual blob into SQLite drafts.
class OfflineLegacyMigration {
  OfflineLegacyMigration._();

  static bool _migrated = false;

  static Future<void> migrateIfNeeded() async {
    if (_migrated) return;
    _migrated = true;

    final sv = Services();
    final legacyRaw = await sv.getGlobalVariable(sv.keyManualAddQRCODE);
    if (legacyRaw.trim().isEmpty) return;

    final qrRaw = await sv.getGlobalVariable(sv.keyQRCODE);
    final qrLookup = _buildQrLookup(qrRaw);

    try {
      final decoded = jsonDecode(legacyRaw);
      if (decoded is! List) return;

      final grouped = <String, List<ManualDataModel>>{};
      for (final item in decoded) {
        if (item is! Map) continue;
        final row = ManualDataModel.fromJsonToList(item);
        if (row.tp != 'hos') continue;
        grouped.putIfAbsent(row.id, () => []).add(row);
      }

      for (final entry in grouped.entries) {
        final hospitalId = int.tryParse(entry.key) ?? 0;
        if (hospitalId <= 0) continue;

        final existing =
            await OfflineTransactionDraftStore.instance.findByHospitalId(
          hospitalId,
        );
        if (existing != null && existing.hasLines) continue;

        final lines = entry.value.map((row) {
          final qrcode = qrLookup[row.qid] ?? '01-0000000';
          return OfflineDraftLine(
            qrcode: qrcode,
            qrId: row.qid,
            weightKg: row.wg,
            isScan: qrcode == '01-0000000' ? 'N' : 'Y',
          );
        }).toList();

        final now = DateTime.now().millisecondsSinceEpoch;
        final draft = OfflineTransactionDraft(
          clientTxnId: existing?.clientTxnId ?? generateOfflineClientTxnId(),
          hospitalId: hospitalId,
          hospitalName: existing?.hospitalName ?? 'รพ. #$hospitalId',
          docDate: existing?.docDate ?? _todayDateKey(),
          lines: lines,
          status: OfflineDraftStatus.localDraft,
          createdAtMs: existing?.createdAtMs ?? now,
          updatedAtMs: now,
          tankcar: lines.any((l) => l.qrcode == '01-0000000') ? 'N' : 'Y',
        );

        if (existing == null) {
          await OfflineTransactionDraftStore.instance.insertDraft(draft);
        } else {
          await OfflineTransactionDraftStore.instance.saveLines(
            clientTxnId: draft.clientTxnId,
            lines: lines,
            tankcar: draft.tankcar,
          );
        }
      }

      await sv.setGlobalVariable(sv.keyManualAddQRCODE, '');
    } catch (_) {
      // Keep legacy blob if migration fails.
    }
  }

  static Map<String, String> _buildQrLookup(String qrRaw) {
    final lookup = <String, String>{};
    if (qrRaw.trim().isEmpty) return lookup;
    try {
      final decoded = jsonDecode(qrRaw);
      if (decoded is! List) return lookup;
      for (final item in decoded) {
        if (item is! Map) continue;
        final id = item['id']?.toString() ?? '';
        final qrcode = item['qrcode']?.toString() ?? '';
        if (id.isNotEmpty && qrcode.isNotEmpty) {
          lookup[id] = qrcode;
        }
      }
    } catch (_) {}
    return lookup;
  }

  static String _todayDateKey() {
    final now = DateTime.now();
    final m = now.month.toString().padLeft(2, '0');
    final d = now.day.toString().padLeft(2, '0');
    return '${now.year}-$m-$d';
  }
}
