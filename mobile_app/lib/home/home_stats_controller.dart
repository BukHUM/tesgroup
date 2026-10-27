import 'package:flutter/material.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/widgets/home_collection_stats_loader.dart';

/// โหลดสถิติหน้าแรกครั้งเดียว แล้วใช้ร่วมกันทั้งการ์ดงานถัดไปและตัวเลขบนเมนู
/// (cache ในเครื่องก่อน แล้วค่อยดึง `api/gethomecollectionstats`)
class HomeStatsController extends ChangeNotifier {
  HomeStatsController({required this.userinfo});

  dynamic userinfo;

  HomeCollectionStatsSnapshot? stats;
  bool loading = true;
  bool error = false;
  bool _inFlight = false;

  Future<void> load(BuildContext context, {bool forceRefresh = false}) async {
    if (_inFlight) return;
    _inFlight = true;
    try {
      if (stats == null && !forceRefresh) {
        final cached = await loadHomeCollectionStatsCache(userinfo);
        if (cached != null) {
          stats = cached;
          loading = false;
          notifyListeners();
        }
      }
      if (!context.mounted) return;
      final fresh = await fetchHomeCollectionStatsFromServer(
        context,
        userinfo,
        forceRefresh: forceRefresh,
      );
      if (fresh != null) {
        stats = fresh;
        error = false;
      } else {
        // มีข้อมูลเก่าอยู่แล้ว — แสดงต่อ ไม่ขึ้น error
        error = stats == null;
      }
    } catch (e, st) {
      debugPrint('HomeStatsController load: $e\n$st');
      error = stats == null;
    } finally {
      loading = false;
      _inFlight = false;
      notifyListeners();
    }
  }
}
