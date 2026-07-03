import 'package:flutterapp/utils/mobile_app_policy.dart';

/// Whether home should show check-in-only menu (from login profile).
bool homeNeedsCheckIn(dynamic userinfo) {
  if (MobileAppPolicy.bypassCheckinGate(userinfo)) {
    return false;
  }
  try {
    final raw = userinfo['checkin_diff_hh'];
    if (raw == null) return false;
    final diff = int.parse(raw.toString().replaceAll('null', '999'));
    return diff > MobileAppPolicy.checkinStaleHours();
  } catch (_) {
    return false;
  }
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
