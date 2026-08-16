import 'package:flutterapp/cache/mobile_cache_store.dart';
import 'package:flutterapp/models/executive_overview.dart';

/// Stale-while-revalidate cache for home executive overview panel.
class ExecutiveOverviewCache {
  ExecutiveOverviewCache._();
  static final ExecutiveOverviewCache instance = ExecutiveOverviewCache._();

  static const Duration ttl = Duration(minutes: 2);

  static String cacheKey({
    required String userKey,
    required String period,
    String? startDate,
    String? endDate,
  }) {
    final u = userKey.trim();
    final p = period.trim().isEmpty ? 'today' : period.trim();
    final s = (startDate ?? '').trim();
    final e = (endDate ?? '').trim();
    final base = MobileCacheStore.keyExecutiveOverview;
    if (u.isEmpty) {
      return '${base}_${p}_${s}_$e';
    }
    return '${base}_${u}_${p}_${s}_$e';
  }

  Future<ExecutiveOverviewSnapshot?> load({
    required String userKey,
    required String period,
    String? startDate,
    String? endDate,
  }) async {
    final entry = await MobileCacheStore.instance.read(
      cacheKey(
        userKey: userKey,
        period: period,
        startDate: startDate,
        endDate: endDate,
      ),
    );
    if (entry == null) return null;
    try {
      return ExecutiveOverviewSnapshot.fromApiRow(entry.data);
    } catch (_) {
      return null;
    }
  }

  Future<void> save(
    Map<String, dynamic> apiRow, {
    required String userKey,
    required String period,
    String? startDate,
    String? endDate,
  }) async {
    await MobileCacheStore.instance.write(
      cacheKey(
        userKey: userKey,
        period: period,
        startDate: startDate,
        endDate: endDate,
      ),
      apiRow,
    );
  }

  bool isStale(DateTime updatedAt) =>
      DateTime.now().difference(updatedAt) > ttl;
}
