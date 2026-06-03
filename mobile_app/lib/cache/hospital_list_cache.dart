import 'package:flutterapp/cache/mobile_cache_store.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

class HospitalListCachePayload {
  HospitalListCachePayload({
    required this.items,
    required this.hosCode,
    required this.updatedAt,
    this.serverToday = '',
  });

  final List<HospitalsModel> items;
  final List<dynamic> hosCode;
  final DateTime updatedAt;
  final String serverToday;

  bool get isStale =>
      DateTime.now().difference(updatedAt) > MobileCacheStore.hospitalListTtl;
}

class HospitalListCache {
  HospitalListCache._();
  static final HospitalListCache instance = HospitalListCache._();

  Future<HospitalListCachePayload?> load() async {
    final entry = await MobileCacheStore.instance.read(
      MobileCacheStore.keyHospitalList,
    );
    if (entry == null) {
      return null;
    }
    final itemsRaw = entry.data['items'];
    if (itemsRaw is! List) {
      return null;
    }
    final hosCode = entry.data['hoscode'] is List
        ? List<dynamic>.from(entry.data['hoscode'] as List)
        : <dynamic>[];
    return HospitalListCachePayload(
      items: HospitalsModel.listFromCachePayload(itemsRaw),
      hosCode: hosCode,
      updatedAt: entry.updatedAt,
      serverToday: entry.data['server_today']?.toString() ?? '',
    );
  }

  Future<void> save({
    required List<HospitalsModel> items,
    required dynamic hosCode,
    String serverToday = '',
  }) async {
    await MobileCacheStore.instance.write(
      MobileCacheStore.keyHospitalList,
      {
        'items': items.map((e) => e.toJson()).toList(),
        'hoscode': hosCode is List ? hosCode : <dynamic>[],
        'server_today': serverToday,
      },
    );
  }

  Future<void> clear() async {
    await MobileCacheStore.instance.delete(MobileCacheStore.keyHospitalList);
  }
}
