import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/cache/mobile_qr_cache.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';

/// Loads tank QR for specific hospitals (incremental).
class MobileQrSyncService {
  MobileQrSyncService._();
  static final MobileQrSyncService instance = MobileQrSyncService._();

  Future<void> syncForHospitals(
    List<int> hospitalIds, {
    BuildContext? context,
  }) async {
    final ids = hospitalIds.where((id) => id > 0).toSet().toList();
    if (ids.isEmpty) return;

    final need = await MobileQrCache.instance.hospitalsNeedingSync(ids);
    if (need.isEmpty) {
      await _pushMergedToPrefs();
      return;
    }

    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/mobile/sync/qr';

    try {
      final res = await sv.postData(
        <String, String>{
          'hospital_ids': jsonEncode(need),
        },
        context,
        null,
      );
      if (res['statusCode'] != 200) {
        appDebugLog('MobileQrSync: HTTP ${res['statusCode']}');
        return;
      }
      final body = jsonDecode(res['body'].toString()) as Map<String, dynamic>;
      if (body['fnsuccess']?.toString() != 'true') {
        return;
      }
      final qr = body['qr'];
      if (qr is! List) return;

      final byHos = <int, List<dynamic>>{};
      for (final row in qr) {
        if (row is! Map) continue;
        final hid = int.tryParse(row['hospital_id']?.toString() ?? '') ?? 0;
        if (hid <= 0) continue;
        byHos.putIfAbsent(hid, () => []).add(row);
      }
      for (final hid in need) {
        await MobileQrCache.instance.mergeHospitalRows(
          hid,
          byHos[hid] ?? <dynamic>[],
        );
      }
      await _pushMergedToPrefs();
    } catch (e) {
      appDebugLog('MobileQrSync: $e');
    }
  }

  Future<void> _pushMergedToPrefs() async {
    final merged = await MobileQrCache.instance.allQrRows();
    final sv = Services();
    await sv.setGlobalVariable(sv.keyQRCODE, jsonEncode(merged));
  }
}
