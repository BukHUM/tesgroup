import 'package:flutterapp/utils/mobile_app_policy.dart';

/// Whether home should show check-in-only menu (from login profile + remote config).
bool homeNeedsCheckIn(dynamic userinfo) {
  if (MobileAppPolicy.bypassCheckinGate(userinfo)) {
    return false;
  }

  final serverFlag = userinfo?['needs_checkin_gate'];
  if (serverFlag != null) {
    return _parseBoolish(serverFlag);
  }

  return _evaluateCheckinGateLocally(userinfo);
}

bool _evaluateCheckinGateLocally(dynamic userinfo) {
  final mode = MobileAppPolicy.checkinGateMode();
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
    return diff > MobileAppPolicy.checkinStaleHours();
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
  if (result is bool) {
    return result;
  }
  return previousNeedCheckIn;
}

/// Profile refresh must not re-lock home after a successful check-in this session.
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
String homeCheckinGateBannerDetail() {
  final mode = MobileAppPolicy.checkinGateMode();
  if (mode == 'first_checkin_today') {
    return 'ยังไม่ได้เช็คอินเข้างานวันนี้ — กดปุ่มด้านล่างเพื่อสแกนบัตร แล้วเมนูอื่นจะแสดงให้ใช้งาน';
  }
  final hours = MobileAppPolicy.checkinStaleHours();
  return 'ไม่มีการเช็คอินบัตรพนักงานเกิน $hours ชั่วโมง — กดปุ่มด้านล่างเพื่อสแกนบัตร แล้วเมนูอื่นจะแสดงให้ใช้งาน';
}

/// Hint under the check-in tile when the home menu is gated.
String homeCheckinGateHint() => homeCheckinGateBannerDetail();
