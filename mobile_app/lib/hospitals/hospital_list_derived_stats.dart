import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

/// สรุปตัวเลขจากรายการใน list
class HospitalListDerivedStats {
  const HospitalListDerivedStats({
    required this.todayAllCount,
    required this.completed,
    required this.inProgress,
    required this.remaining,
    required this.scheduledDue,
    required this.pendingBacklog,
  });

  /// รายการวันนี้ทั้งหมดใน list (รวมเสร็จสิ้น)
  final int todayAllCount;
  final int completed;
  final int inProgress;
  final int remaining;
  final int scheduledDue;
  final int pendingBacklog;
}

HospitalListDerivedStats deriveHospitalCollectionStats(
  List<HospitalsModel> items,
  String serverToday,
) {
  var todayAllCount = 0;
  var completed = 0;
  var inProgress = 0;
  var remaining = 0;
  var scheduledDue = 0;
  var pendingBacklog = 0;

  // นับผ่าน matchesHospitalStatsFilter ตัวเดียว เพื่อให้ตัวเลขการ์ดกับรายการที่กรอง
  // ออกมาตรงกันเสมอ และไม่ต้องมีนิยามซ้ำสองชุด
  bool hits(HospitalsModel e, HospitalStatsFilter filter) =>
      matchesHospitalStatsFilter(e, serverToday, filter);

  for (final e in items) {
    if (hits(e, HospitalStatsFilter.allToday)) todayAllCount++;
    if (hits(e, HospitalStatsFilter.completed)) completed++;
    if (hits(e, HospitalStatsFilter.inProgress)) inProgress++;
    if (hits(e, HospitalStatsFilter.remaining)) remaining++;
    if (hits(e, HospitalStatsFilter.scheduledDue)) scheduledDue++;
    if (hits(e, HospitalStatsFilter.pendingBacklog)) pendingBacklog++;
  }

  return HospitalListDerivedStats(
    todayAllCount: todayAllCount,
    completed: completed,
    inProgress: inProgress,
    remaining: remaining,
    scheduledDue: scheduledDue,
    pendingBacklog: pendingBacklog,
  );
}

/// สถิติวันนี้ — total = เสร็จสิ้น + กำลังดำเนินการ + คงเหลือ (ให้ตรงกล่องย่อยและรายการ)
({int total, int completed, int inProgress, int remaining, int scheduledDue, int pendingBacklog})
    mergeTodayHubStats({
  required HospitalListDerivedStats fromList,
  required int apiCompletedToday,
}) {
  final completed = apiCompletedToday > fromList.completed
      ? apiCompletedToday
      : fromList.completed;
  final inProgress = fromList.inProgress;
  final remaining = fromList.remaining;
  final fromBuckets = completed + inProgress + remaining;
  final total = fromBuckets > 0 ? fromBuckets : fromList.todayAllCount;

  return (
    total: total,
    completed: completed,
    inProgress: inProgress,
    remaining: remaining,
    scheduledDue: fromList.scheduledDue,
    pendingBacklog: fromList.pendingBacklog,
  );
}
