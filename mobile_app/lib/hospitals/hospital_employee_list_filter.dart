import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// Client-side safety net when API omits scope flags (legacy deploy).
List<HospitalsModel> filterHospitalListForLoggedInUser(
  List<HospitalsModel> items, {
  required dynamic userinfo,
  bool apiEmployeeScoped = false,
}) {
  if (apiEmployeeScoped ||
      MobileAppPolicy.isProfileSuper(userinfo) ||
      MobileAppPolicy.bypassWorkRouteScope(userinfo)) {
    return items;
  }
  final userId = _userId(userinfo);
  if (userId <= 0) {
    return items;
  }
  final hasDriverIds = items.any((e) => e.driverId.trim().isNotEmpty);
  if (!hasDriverIds) {
    return items;
  }
  return items
      .where(
        (e) =>
            e.driverId.trim().isNotEmpty && e.isAssignedToUser(userId),
      )
      .toList();
}

int _userId(dynamic userinfo) {
  if (userinfo is! Map) {
    return 0;
  }
  for (final key in ['id', 'user_id', 'uid']) {
    final id = int.tryParse(userinfo[key]?.toString() ?? '');
    if (id != null && id > 0) {
      return id;
    }
  }
  return 0;
}
