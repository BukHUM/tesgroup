import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

/// สรุปตัวเลขจากรายการเปิดใน list (ไม่รวมรายการที่รับที่โรงกำจัดแล้ว — ถูกตัดออกจาก API)
class HospitalListDerivedStats {
  const HospitalListDerivedStats({
    required this.openTodayCount,
    required this.completedInList,
    required this.inProgress,
    required this.remaining,
    required this.scheduledDue,
    required this.pendingBacklog,
  });

  /// รายการวันนี้ที่ยังอยู่ใน list (ยังไม่ completed_at)
  final int openTodayCount;
  final int completedInList;
  final int inProgress;
  final int remaining;
  final int scheduledDue;
  final int pendingBacklog;
}

HospitalListDerivedStats deriveHospitalCollectionStats(
  List<HospitalsModel> items,
  String serverToday,
) {
  final today = effectiveServerToday(serverToday);
  var openTodayCount = 0;
  var completedInList = 0;
  var inProgress = 0;
  var remaining = 0;
  var scheduledDue = 0;
  var pendingBacklog = 0;

  for (final e in items) {
    final doc = normalizeDocYmd(e.docdate);
    if (doc == today) {
      openTodayCount++;
      if (e.isCompleted) {
        completedInList++;
      }
      if (e.isOperationallyInProgress) {
        inProgress++;
      }
      if (isOpenCollectionJob(e) && !e.hasDeparted) {
        remaining++;
      }
    }
    if (matchesHospitalStatsFilter(e, serverToday, HospitalStatsFilter.scheduledDue)) {
      scheduledDue++;
    }
    if (matchesHospitalStatsFilter(e, serverToday, HospitalStatsFilter.pendingBacklog)) {
      pendingBacklog++;
    }
  }

  return HospitalListDerivedStats(
    openTodayCount: openTodayCount,
    completedInList: completedInList,
    inProgress: inProgress,
    remaining: remaining,
    scheduledDue: scheduledDue,
    pendingBacklog: pendingBacklog,
  );
}

/// รวมกับตัวเลข API — วันนี้ทั้งหมดไม่ลดเมื่อรายการเสร็จที่โรงกำจัด
({int total, int completed, int inProgress, int remaining, int scheduledDue, int pendingBacklog})
    mergeTodayHubStats({
  required HospitalListDerivedStats fromList,
  required int apiTotalToday,
  required int apiCompletedToday,
}) {
  final completed = _maxNonNegative(
    apiCompletedToday,
    fromList.completedInList,
  );
  final totalFromOpen = fromList.openTodayCount + completed;
  final totalFromBuckets = fromList.inProgress + fromList.remaining + completed;
  final total = _maxNonNegative(
    apiTotalToday,
    totalFromOpen,
    totalFromBuckets,
  );

  return (
    total: total,
    completed: completed,
    inProgress: fromList.inProgress,
    remaining: fromList.remaining,
    scheduledDue: fromList.scheduledDue,
    pendingBacklog: fromList.pendingBacklog,
  );
}

int _maxNonNegative(int a, int b, [int c = 0]) {
  var m = a > b ? a : b;
  if (c > m) {
    m = c;
  }
  return m < 0 ? 0 : m;
}
