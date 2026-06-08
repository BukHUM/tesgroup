import 'package:flutter/material.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// Blocks with GPS dialogs on the login screen until location is usable (or [context] unmounts).
Future<bool> loginEnsureGpsEnabled(
  BuildContext context, {
  bool reuseRecentOk = false,
}) async {
  if (!context.mounted) return false;
  if (!MobileAppPolicy.shouldEnforceGps(const {'mobile_super_user': 0})) {
    return true;
  }
  return GpsRequirement.ensureEnabled(context, reuseRecentOk: reuseRecentOk);
}

/// GPS at login — server stores on Sanctum token for admin online-users view.
Future<Map<String, String>> loginLocationParams() async {
  try {
    final pos = await GeoLocateServices()
        .getUserLocation()
        .timeout(const Duration(seconds: 8));
    return {
      'latitude': pos.latitude.toString(),
      'longitude': pos.longitude.toString(),
    };
  } catch (_) {
    return {};
  }
}
