import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

/// สรุปตัวเลขสำหรับ stats card จากรายการที่แสดงจริง (ให้ตรง list)
class HospitalListDerivedStats {
  const HospitalListDerivedStats({
    required this.total,
    required this.completed,
    required this.inProgress,
    required this.remaining,
    required this.scheduledDue,
    required this.pendingBacklog,
  });

  final int total;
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
  final today = effectiveServerToday(serverToday);
  var total = 0;
  var completed = 0;
  var inProgress = 0;
  var remaining = 0;
  var scheduledDue = 0;
  var pendingBacklog = 0;

  for (final e in items) {
    final doc = normalizeDocYmd(e.docdate);
    if (doc == today) {
      total++;
      if (e.isCompleted || _hasTimeOut(e)) {
        completed++;
      }
      if (e.status == 'in_progress') {
        inProgress++;
      }
      if (isOpenCollectionJob(e) && !e.hasCheckedIn) {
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
    total: total,
    completed: completed,
    inProgress: inProgress,
    remaining: remaining,
    scheduledDue: scheduledDue,
    pendingBacklog: pendingBacklog,
  );
}

bool _hasTimeOut(HospitalsModel e) {
  final t = e.timeout.trim();
  return t.isNotEmpty && t != 'null';
}
