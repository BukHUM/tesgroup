import 'package:flutterapp/hospitals/hospital_list_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

/// ฟิลเตอร์จาก stats card หน้าแรก — สอดคล้อง [MobileHomeCollectionStatsService] บนเซิร์ฟเวอร์
enum HospitalStatsFilter {
  allToday,
  completed,
  inProgress,
  remaining,
  overdue,
  scheduledDue,
  pendingBacklog,
}

/// ฟิลเตอร์จากการ์ด「รายการวันนี้」บนหน้าแรก
bool isTodayStatsFilter(HospitalStatsFilter? filter) {
  switch (filter) {
    case HospitalStatsFilter.allToday:
    case HospitalStatsFilter.completed:
    case HospitalStatsFilter.inProgress:
    case HospitalStatsFilter.remaining:
      return true;
    default:
      return false;
  }
}

extension HospitalStatsFilterLabels on HospitalStatsFilter {
  String get listTitle {
    switch (this) {
      case HospitalStatsFilter.allToday:
        return 'รายการวันนี้ — ทั้งหมด';
      case HospitalStatsFilter.completed:
        return 'รายการวันนี้ — เสร็จสิ้น';
      case HospitalStatsFilter.inProgress:
        return 'รายการวันนี้ — กำลังดำเนินการ';
      case HospitalStatsFilter.remaining:
        return 'รายการวันนี้ — คงเหลือ';
      case HospitalStatsFilter.overdue:
        return 'รายการเก็บขนเกินกำหนด';
      case HospitalStatsFilter.scheduledDue:
        return 'ต้องเข้าตามกำหนด';
      case HospitalStatsFilter.pendingBacklog:
        return 'รายการเก็บขนค้าง';
    }
  }
}

String normalizeDocYmd(String raw) {
  final s = raw.trim();
  if (s.length >= 10) {
    return s.substring(0, 10);
  }
  return '';
}

String effectiveServerToday(String serverToday) {
  final t = normalizeDocYmd(serverToday);
  if (t.isNotEmpty) {
    return t;
  }
  return deviceTodayYmd();
}

bool _hasTimeOut(HospitalsModel e) {
  final t = e.timeout.trim();
  return t.isNotEmpty && t != 'null';
}

/// งานเก็บขนที่ยังไม่ปิด (สอดคล้อง time_out / completed_at บน API)
bool isOpenCollectionJob(HospitalsModel e) {
  return !e.isCompleted && !_hasTimeOut(e);
}

bool matchesHospitalStatsFilter(
  HospitalsModel e,
  String serverToday,
  HospitalStatsFilter filter,
) {
  final today = effectiveServerToday(serverToday);
  final doc = normalizeDocYmd(e.docdate);

  switch (filter) {
    case HospitalStatsFilter.allToday:
      return doc == today;
    case HospitalStatsFilter.completed:
      return doc == today && (e.isCompleted || _hasTimeOut(e));
    case HospitalStatsFilter.inProgress:
      return doc == today && e.status == 'in_progress';
    case HospitalStatsFilter.remaining:
      return doc == today &&
          isOpenCollectionJob(e) &&
          !e.hasCheckedIn;
    case HospitalStatsFilter.overdue:
      if (doc.isEmpty || doc.compareTo(today) >= 0) {
        return false;
      }
      return isOpenCollectionJob(e) && !e.hasCheckedIn;
    case HospitalStatsFilter.scheduledDue:
      if (!isOpenCollectionJob(e)) {
        return false;
      }
      return e.isScheduledGroup && doc.isNotEmpty && doc.compareTo(today) < 0;
    case HospitalStatsFilter.pendingBacklog:
      if (!isOpenCollectionJob(e)) {
        return false;
      }
      return doc.isNotEmpty && doc.compareTo(today) < 0;
  }
}

List<HospitalsModel> applyHospitalStatsFilter(
  List<HospitalsModel> items,
  String serverToday,
  HospitalStatsFilter? filter,
) {
  if (filter == null) {
    return items;
  }
  return items
      .where((e) => matchesHospitalStatsFilter(e, serverToday, filter))
      .toList();
}
