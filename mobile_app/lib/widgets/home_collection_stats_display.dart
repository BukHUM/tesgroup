import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';
import 'package:flutterapp/hospitals/hospital_list_derived_stats.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

/// Mutable counters shown in [HomeCollectionStatsPanel].
class HomeCollectionStatsDisplay {
  int total = 0;
  int completed = 0;
  int inProgress = 0;
  int remaining = 0;
  int scheduledDue = 0;
  int pendingBacklog = 0;
  int pinnedCompletedToday = 0;

  void absorbApiTodayStats(HubTodayStats? stats) {
    if (stats == null) return;
    if (stats.completed > pinnedCompletedToday) {
      pinnedCompletedToday = stats.completed;
    }
  }

  void applyTodayStatsFromApi(HubTodayStats stats) {
    total = stats.total > 0
        ? stats.total
        : stats.completed + stats.inProgress + stats.remaining;
    completed = stats.completed;
    inProgress = stats.inProgress;
    remaining = stats.remaining;
    scheduledDue = stats.scheduledDue;
    pendingBacklog = stats.pendingBacklog;
    pinnedCompletedToday = stats.completed;
  }

    void applyFromListAndApi({
    required List<HospitalsModel> listItems,
    required String serverToday,
    HubTodayStats? todayStats,
    bool emptyListUsesApi = true,
  }) {
    final api = todayStats;
    if (listItems.isEmpty && api != null && emptyListUsesApi) {
      applyTodayStatsFromApi(api);
      return;
    }
    if (listItems.isEmpty) {
      total = 0;
      completed = 0;
      inProgress = 0;
      remaining = 0;
      scheduledDue = 0;
      pendingBacklog = 0;
      return;
    }

    absorbApiTodayStats(api);
    final derived = deriveHospitalCollectionStats(listItems, serverToday);
    final merged = mergeTodayHubStats(
      fromList: derived,
      apiCompletedToday: pinnedCompletedToday,
    );
    completed = merged.completed;
    inProgress = merged.inProgress;
    remaining = merged.remaining;
    total = merged.total;
    scheduledDue = merged.scheduledDue;
    pendingBacklog = merged.pendingBacklog;
  }

  void applySnapshotThenList({
    required HomeCollectionStatsSnapshot snap,
    required List<HospitalsModel> listItems,
    required String serverToday,
    HubTodayStats? todayStats,
  }) {
    final fromSnap = HubTodayStats(
      total: snap.total,
      completed: snap.completed,
      inProgress: snap.inProgress,
      remaining: snap.remaining,
      scheduledDue: snap.scheduledDue,
      pendingBacklog: snap.pendingBacklog,
    );
    if (snap.completed > pinnedCompletedToday) {
      pinnedCompletedToday = snap.completed;
    }
    // หน้า Home ไม่มี list / today_stats — ต้องใช้ snapshot จาก gethomecollectionstats
    // หน้ารายการเก็บขนส่ง today_stats มาเอง จึงไม่พึ่ง snapshot
    applyFromListAndApi(
      listItems: listItems,
      serverToday: serverToday,
      todayStats: todayStats ?? fromSnap,
    );
  }
}
