import 'package:flutterapp/cache/mobile_cache_store.dart';

class MobileMasterCachePayload {
  MobileMasterCachePayload({
    required this.allposJson,
    required this.qrJson,
    required this.updatedAt,
  });

  final String allposJson;
  final String qrJson;
  final DateTime updatedAt;

  bool get isStale =>
      DateTime.now().difference(updatedAt) > MobileCacheStore.masterDataTtl;
}

class MobileMasterCache {
  MobileMasterCache._();
  static final MobileMasterCache instance = MobileMasterCache._();

  static const String _key = 'master_data_v1';

  Future<MobileMasterCachePayload?> load() async {
    final entry = await MobileCacheStore.instance.read(_key);
    if (entry == null) {
      return null;
    }
    final allpos = entry.data['allpos_json']?.toString() ?? '';
    final qr = entry.data['qr_json']?.toString() ?? '';
    if (allpos.isEmpty && qr.isEmpty) {
      return null;
    }
    return MobileMasterCachePayload(
      allposJson: allpos,
      qrJson: qr,
      updatedAt: entry.updatedAt,
    );
  }

  Future<void> save({
    required String allposJson,
    required String qrJson,
  }) async {
    await MobileCacheStore.instance.write(
      _key,
      {
        'allpos_json': allposJson,
        'qr_json': qrJson,
      },
    );
  }
}
