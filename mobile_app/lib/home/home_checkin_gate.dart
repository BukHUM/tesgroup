import 'package:flutterapp/checkinprepare/checkinprepare_checklist_logic.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// Whether home should show check-in-only menu (from login profile + remote config).
bool homeNeedsCheckIn(dynamic userinfo) {
  // เมนูสแกนบัตรถูกปิด — ไม่ล็อกหน้า Home (กันค้างเมื่อเป็นฝ่ายปฏิบัติการโรง)
  if (!MobileAppPolicy.isMenuEnabled('checkin_prepare')) {
    return false;
  }

  // ฝ่ายโรง / exempt — ไม่ล็อกด้วยเกตพนักงาน
  if (MobileAppPolicy.isFactoryOpsUser(userinfo) &&
      !MobileAppPolicy.factoryOpsRequireEmployeeCheckin()) {
    return false;
  }

  final tripGate = MobileAppPolicy.requiresTripCheckinGate(userinfo);
  final serverFlag = userinfo?['needs_checkin_gate'];
  if (serverFlag != null) {
    // บังคับล็อกหลังปิดงาน — เฉพาะพนักงานขับรถ/เก็บขน (server + demo bypass ข้ามไม่ได้)
    if (_parseBoolish(serverFlag) && tripGate) {
      return true;
    }
    if (!_parseBoolish(serverFlag)) {
      return false;
    }
    // ตำแหน่งอื่น: server อาจส่ง needs=1 จากประวัติเช็คอิน — ใช้ bypass/โหมดเดิมต่อ
  }

  if (MobileAppPolicy.bypassCheckinGate(userinfo)) {
    return false;
  }

  return _evaluateCheckinGateLocally(userinfo);
}

bool _evaluateCheckinGateLocally(dynamic userinfo) {
  final mode = _resolveCheckinGateMode(userinfo);
  if (mode == 'first_checkin_today') {
    final today = _bangkokTodayDateString();
    final lastDate = userinfo?['last_emp_checkin_date']?.toString().trim() ?? '';
    if (lastDate.isEmpty) {
      return true;
    }
    return lastDate != today;
  }

  try {
    final raw = userinfo?['checkin_diff_hh'];
    if (raw == null) {
      return true;
    }
    final diff = int.parse(raw.toString().replaceAll('null', '999'));
    return diff > _resolveCheckinStaleHours(userinfo);
  } catch (_) {
    return false;
  }
}

String _bangkokTodayDateString() {
  final now = DateTime.now().toUtc().add(const Duration(hours: 7));
  final y = now.year.toString().padLeft(4, '0');
  final m = now.month.toString().padLeft(2, '0');
  final d = now.day.toString().padLeft(2, '0');
  return '$y-$m-$d';
}

bool _parseBoolish(dynamic value) {
  if (value is bool) {
    return value;
  }
  final s = value.toString().trim().toLowerCase();
  return s == '1' || s == 'true' || s == 'yes';
}

/// Result from [CheckInPrepare] navigation pop.
bool resolveCheckInAfterPop(Object? result, bool previousNeedCheckIn) {
  if (result == null) {
    return previousNeedCheckIn;
  }
  if (result == kCheckInPrepareGoCollection) {
    return false;
  }
  if (result is bool) {
    return result;
  }
  return previousNeedCheckIn;
}

/// Profile refresh must not re-lock home after a successful check-in this session.
/// End-of-day clears local clearance via onCheckInResult(true) before refresh.
bool resolveCheckInGateFromProfile(
  bool clearedLocally,
  bool profileNeedsCheckIn,
) {
  if (clearedLocally) {
    return false;
  }
  return profileNeedsCheckIn;
}

/// หัวข้อเตือนบนหน้าแรกเมื่อยังไม่เช็คอิน
String homeCheckinGateBannerTitle() =>
    'กรุณาสแกนบัตรพนักงานเพื่อทำงานต่อ';

/// รายละเอียดใต้หัวข้อเตือน
String homeCheckinGateBannerDetail({dynamic userinfo}) {
  final mode = _resolveCheckinGateMode(userinfo);
  if (mode == 'first_checkin_today') {
    if (MobileAppPolicy.requiresTripCheckinGate(userinfo)) {
      return 'ยังไม่ได้สแกนบัตรเข้างาน — กดปุ่มด้านล่างเพื่อเช็คอิน แล้วเมนูอื่นจะแสดง (หลังปิดงานต้องสแกนใหม่ทุกเที่ยว)';
    }
    return 'ยังไม่ได้สแกนบัตรเข้างาน — กดปุ่มด้านล่างเพื่อเช็คอิน แล้วเมนูอื่นจะแสดง';
  }
  final threshold = _resolveCheckinStaleHours(userinfo);
  final diff = _parseCheckinDiffHours(userinfo);
  if (diff != null) {
    return 'ไม่ได้สแกนบัตรแล้ว $diff ชม. (เกินกำหนด $threshold ชม.) — กดปุ่มด้านล่างเพื่อเช็คอิน แล้วเมนูอื่นจะแสดง';
  }
  return 'ต้องสแกนบัตรและอุปกรณ์เพื่อเริ่มงานใหม่ — กดปุ่มด้านล่างเพื่อเช็คอิน แล้วเมนูอื่นจะแสดง';
}

/// Hint under the check-in tile when the home menu is gated.
String homeCheckinGateHint({dynamic userinfo}) =>
    homeCheckinGateBannerDetail(userinfo: userinfo);

String _resolveCheckinGateMode(dynamic userinfo) {
  final fromProfile = userinfo?['checkin_gate_mode']?.toString().trim() ?? '';
  if (fromProfile == 'first_checkin_today' ||
      fromProfile == 'last_active_hours') {
    return fromProfile;
  }
  return MobileAppPolicy.checkinGateMode();
}

int _resolveCheckinStaleHours(dynamic userinfo) {
  final fromProfile = int.tryParse(
    userinfo?['checkin_stale_hours']?.toString() ?? '',
  );
  if (fromProfile != null && fromProfile > 0) {
    return fromProfile;
  }
  return MobileAppPolicy.checkinStaleHours();
}

int? _parseCheckinDiffHours(dynamic userinfo) {
  final raw = userinfo?['checkin_diff_hh'];
  if (raw == null) {
    return null;
  }
  final parsed = int.tryParse(raw.toString().replaceAll('null', ''));
  if (parsed == null || parsed < 0) {
    return null;
  }
  return parsed;
}
