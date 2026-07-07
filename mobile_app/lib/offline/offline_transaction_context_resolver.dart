import 'dart:convert';

import 'package:flutterapp/utils/services.dart';

/// Resolves driver/factory/car for offline transaction create payloads.
class OfflineTransactionContextResolver {
  OfflineTransactionContextResolver._();

  static Future<ResolvedOfflineContext> resolve(
    Map<String, dynamic> userinfo,
  ) async {
    final driverId = int.tryParse(userinfo['id']?.toString() ?? '') ?? 0;
    final factoryId = await _resolveFactoryId();
    final carId = await _resolveCarId();

    return ResolvedOfflineContext(
      driverId: driverId,
      factoryId: factoryId,
      carId: carId,
    );
  }

  static Future<int> _resolveFactoryId() async {
    final sv = Services();
    final allposRaw = await sv.getGlobalVariable(sv.keyAllPOS);
    if (allposRaw.isEmpty) return 0;
    try {
      final decoded = jsonDecode(allposRaw);
      if (decoded is List) {
        for (final item in decoded) {
          if (item is Map && item['dt_group']?.toString() == 'fac') {
            final id = int.tryParse(item['id']?.toString() ?? '');
            if (id != null && id > 0) return id;
          }
        }
      }
    } catch (_) {
      return 0;
    }
    return 0;
  }

  static Future<int> _resolveCarId() async {
    final sv = Services();
    final allposRaw = await sv.getGlobalVariable(sv.keyAllPOS);
    if (allposRaw.isEmpty) return 0;
    try {
      final decoded = jsonDecode(allposRaw);
      if (decoded is List) {
        for (final item in decoded) {
          if (item is Map && item['dt_group']?.toString() == 'car') {
            final id = int.tryParse(item['id']?.toString() ?? '');
            if (id != null && id > 0) return id;
          }
        }
      }
    } catch (_) {
      return 0;
    }
    return 0;
  }
}

class ResolvedOfflineContext {
  const ResolvedOfflineContext({
    required this.driverId,
    required this.factoryId,
    required this.carId,
  });

  final int driverId;
  final int factoryId;
  final int carId;

  bool get isReadyForCreate => driverId > 0 && factoryId > 0;
}
