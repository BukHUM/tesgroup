import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/cache/mobile_master_cache.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';

/// Loads allpos + qr after login (deferred from auth response for speed).
class MobileMasterSyncService {
  MobileMasterSyncService._();
  static final MobileMasterSyncService instance = MobileMasterSyncService._();

  /// Apply login/token body: inline master if present, else SQLite cache → prefs.
  Future<void> applyAuthPayload(Map<String, dynamic> body) async {
    final sv = Services();
    final allpos = body['allpos'];
    final qr = body['qr'];

    if (allpos is List && allpos.isNotEmpty) {
      final allposJson = jsonEncode(allpos);
      final qrJson = jsonEncode(qr is List ? qr : <dynamic>[]);
      await _persist(allposJson, qrJson);
      return;
    }

    final cached = await MobileMasterCache.instance.load();
    if (cached != null) {
      await sv.setGlobalVariable(sv.keyAllPOS, cached.allposJson);
      await sv.setGlobalVariable(sv.keyQRCODE, cached.qrJson);
    }
  }

  Future<void> _persist(String allposJson, String qrJson) async {
    final sv = Services();
    await sv.setGlobalVariable(sv.keyAllPOS, allposJson);
    await sv.setGlobalVariable(sv.keyQRCODE, qrJson);
    await MobileMasterCache.instance.save(
      allposJson: allposJson,
      qrJson: qrJson,
    );
  }

  /// GET api/mobile/sync/master-data when cache missing or stale.
  Future<bool> syncFromServerIfStale(BuildContext? context) async {
    final cached = await MobileMasterCache.instance.load();
    if (cached != null && !cached.isStale) {
      await Services().setGlobalVariable(Services().keyAllPOS, cached.allposJson);
      await Services().setGlobalVariable(Services().keyQRCODE, cached.qrJson);
      return true;
    }

    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/mobile/sync/master-data';

    try {
      final res = await sv.getData(null, context, null);
      final sc = res['statusCode'];
      if (sc != 200 && sc != '200') {
        appDebugLog('MobileMasterSync: HTTP $sc');
        return cached != null;
      }
      final body = jsonDecode(res['body'].toString()) as Map<String, dynamic>;
      if (body['fnsuccess']?.toString() != 'true') {
        return cached != null;
      }
      final allposJson = jsonEncode(body['allpos'] ?? <dynamic>[]);
      if (body['qr_deferred'] == true) {
        await sv.setGlobalVariable(sv.keyAllPOS, allposJson);
        await MobileMasterCache.instance.save(
          allposJson: allposJson,
          qrJson: (await MobileMasterCache.instance.load())?.qrJson ?? '[]',
        );
        return true;
      }
      final qrJson = jsonEncode(body['qr'] ?? <dynamic>[]);
      await _persist(allposJson, qrJson);
      return true;
    } catch (e) {
      appDebugLog('MobileMasterSync: $e');
      return cached != null;
    }
  }
}
