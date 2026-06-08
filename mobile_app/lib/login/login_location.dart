import 'package:flutterapp/utils/geolocate.services.dart';

/// Best-effort GPS at login — server stores on Sanctum token for admin online-users view.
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
