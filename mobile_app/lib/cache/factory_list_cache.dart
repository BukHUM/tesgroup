import 'package:flutterapp/cache/mobile_cache_store.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

class FactoryListCachePayload {
  FactoryListCachePayload({
    required this.items,
    required this.updatedAt,
  });

  final List<HospitalsModel> items;
  final DateTime updatedAt;

  bool get isStale =>
      DateTime.now().difference(updatedAt) > MobileCacheStore.factoryListTtl;
}

class FactoryListCache {
  FactoryListCache._();
  static final FactoryListCache instance = FactoryListCache._();

  Future<FactoryListCachePayload?> load() async {
    final entry = await MobileCacheStore.instance.read(
      MobileCacheStore.keyFactoryList,
    );
    if (entry == null) {
      return null;
    }
    final itemsRaw = entry.data['items'];
    if (itemsRaw is! List) {
      return null;
    }
    return FactoryListCachePayload(
      items: HospitalsModel.listFromCachePayload(itemsRaw),
      updatedAt: entry.updatedAt,
    );
  }

  Future<void> save(List<HospitalsModel> items) async {
    await MobileCacheStore.instance.write(
      MobileCacheStore.keyFactoryList,
      {
        'items': items.map((e) => e.toJson()).toList(),
      },
    );
  }
}
