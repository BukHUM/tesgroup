import 'package:flutter/material.dart';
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
  /// หัวข้อรายการบนหน้า hub เมื่อกดการ์ดสถิติ
  IconData get hubSectionIcon {
    switch (this) {
      case HospitalStatsFilter.allToday:
        return Icons.near_me_outlined;
      case HospitalStatsFilter.completed:
        return Icons.check_circle_outline;
      case HospitalStatsFilter.inProgress:
        return Icons.play_circle_outline;
      case HospitalStatsFilter.remaining:
        return Icons.pending_outlined;
      case HospitalStatsFilter.overdue:
        return Icons.warning_amber_outlined;
      case HospitalStatsFilter.scheduledDue:
        return Icons.calendar_today_outlined;
      case HospitalStatsFilter.pendingBacklog:
        return Icons.history;
    }
  }

  String get listTitle {
    switch (this) {
      case HospitalStatsFilter.allToday:
        return 'สถานที่เก็บขน';
      case HospitalStatsFilter.completed:
        return 'รายการวันนี้ — เสร็จสิ้น';
      case HospitalStatsFilter.inProgress:
        return 'กำลังดำเนินการ';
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

/// คืน `YYYY-MM-DD` แบบ ค.ศ. สำหรับเทียบกับ [serverToday]
String normalizeDocYmd(String raw) {
  final s = raw.trim();
  if (s.length < 10) {
    return '';
  }
  var ymd = s.substring(0, 10);
  final y = int.tryParse(ymd.substring(0, 4)) ?? 0;
  // บางระบบเก็บปี พ.ศ. ใน doc_date (เช่น 2569-06-04)
  if (y >= 2400) {
    final g = y - 543;
    ymd = '${g.toString().padLeft(4, '0')}${ymd.substring(4)}';
  }
  return ymd;
}

String effectiveServerToday(String serverToday) {
  final t = normalizeDocYmd(serverToday);
  if (t.isNotEmpty) {
    return t;
  }
  return deviceTodayYmd();
}

/// งานเก็บขนที่คนขับยังไม่จบ (ยังไม่ completed_at และยังไม่ชั่งทั้งคัน)
bool isOpenCollectionJob(HospitalsModel e) {
  return !e.isDriverStatsCompleted;
}

/// งานย้อนหลังที่คนขับเริ่มลงมือแล้วแต่ยังไม่จบ — ยกมาเป็นงานที่ทำอยู่วันนี้
/// ต้องตรงกับ TransactionInProgressScope ฝั่งเซิร์ฟเวอร์
bool isCarriedOverInProgress(HospitalsModel e, String today) {
  final doc = normalizeDocYmd(e.docdate);
  return doc.isNotEmpty &&
      doc.compareTo(today) < 0 &&
      e.isOperationallyInProgress;
}

/// อยู่ในชุดงานของวันนี้ — doc_date วันนี้ หรืองานค้างที่ยกมาทำต่อ
bool belongsToTodayWorkSet(HospitalsModel e, String today) {
  return normalizeDocYmd(e.docdate) == today ||
      isCarriedOverInProgress(e, today);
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
      return belongsToTodayWorkSet(e, today);
    case HospitalStatsFilter.completed:
      return doc == today && e.isDriverStatsCompleted;
    case HospitalStatsFilter.inProgress:
      return belongsToTodayWorkSet(e, today) && e.isOperationallyInProgress;
    case HospitalStatsFilter.remaining:
      return doc == today && isOpenCollectionJob(e) && !e.hasDeparted;
    case HospitalStatsFilter.overdue:
      if (doc.isEmpty || doc.compareTo(today) >= 0) {
        return false;
      }
      return isOpenCollectionJob(e) && !e.hasDeparted;
    case HospitalStatsFilter.scheduledDue:
      // อย่าใช้ time_out เป็นเงื่อนไขตัด — เป็นเวลาออกตามแผนจากเว็บ ไม่ใช่สถานะปิดงาน
      // ต้องสอดคล้อง countHospitalScheduledDueForUser / scheduled_due จาก API
      if (!isOpenCollectionJob(e) || e.hasDeparted) {
        return false;
      }
      if (e.scheduledDueStat) {
        return true;
      }
      return e.isScheduledGroup &&
          e.scheduleTimeLabel.trim().isNotEmpty &&
          doc.isNotEmpty &&
          doc.compareTo(today) < 0;
    case HospitalStatsFilter.pendingBacklog:
      // เริ่มลงมือแล้วถือเป็นกำลังดำเนินการ ไม่ใช่งานค้างอีก
      if (!isOpenCollectionJob(e) || e.hasDeparted) {
        return false;
      }
      if (e.pendingBacklogStat) {
        return true;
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
