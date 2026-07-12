import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

class GeoLocateServices {
  /// พิกัดจำลองกรุงเทพ — Demo / ฝึกอบรม / bypass GPS (emulator มักค้างหา GPS)
  static Position demoBangkokPosition() {
    return Position(
      latitude: 13.7563,
      longitude: 100.5018,
      timestamp: DateTime.now(),
      accuracy: 25,
      altitude: 0,
      altitudeAccuracy: 0,
      heading: 0,
      headingAccuracy: 0,
      speed: 0,
      speedAccuracy: 0,
    );
  }

  /// คืนพิกัดจริง หรือพิกัดจำลองเมื่อ Demo / bypass GPS
  Future<Position> resolveUserLocation({dynamic userinfo}) async {
    if (MobileAppPolicy.useSimulatedGpsLocation(userinfo)) {
      return demoBangkokPosition();
    }
    return getUserLocation();
  }

  Future<Position> getUserLocation() async {
    return Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.high,
        timeLimit: Duration(seconds: 20),
      ),
    );
  }

  Future<Placemark> getUserLocationName(double latitude, double longitude) async {
    try {
      // Reverse geocode ในภาษาไทย (ไม่ใช้ชื่ออังกฤษ เช่น Khet / Krung Thep)
      await setLocaleIdentifier('th_TH');
      final addresses = await placemarkFromCoordinates(latitude, longitude);
      if (addresses.isEmpty) {
        return Placemark();
      }
      return addresses.first;
    } catch (e) {
      appDebugLog('error!!! getUserLocationName(): $e');
      return Placemark();
    }
  }

  Future<double> getDistance(
    double curentLAT,
    double curentLNG,
    double targetLAT,
    double targetLNG,
  ) async {
    final distanceInMeters = Geolocator.distanceBetween(
      curentLAT,
      curentLNG,
      targetLAT,
      targetLNG,
    );
    return distanceInMeters / 1000;
  }

  Future<PositionAndAddress> getPositionAndAddress() async {
    final pos = PositionAndAddress();
    pos.position = await getUserLocation();
    pos.address = await getUserLocationName(
      pos.position!.latitude,
      pos.position!.longitude,
    );
    final a = pos.address!;
    pos.fullAddress =
        '${a.locality ?? ''}, ${a.administrativeArea ?? ''}, ${a.subLocality ?? ''}, ${a.subAdministrativeArea ?? ''}, ${a.street ?? ''}, ${a.name ?? ''}, ${a.thoroughfare ?? ''}, ${a.subThoroughfare ?? ''}';
    return pos;
  }

  /// เร็วกว่า getPositionAndAddress — ใช้ตอนเช็คอิน/สแกนถัง (ไม่รอ reverse geocode)
  Future<PositionAndAddress> getPositionForCheckIn({dynamic userinfo}) async {
    final pos = PositionAndAddress();
    if (MobileAppPolicy.useSimulatedGpsLocation(userinfo)) {
      pos.position = GeoLocateServices.demoBangkokPosition();
      pos.fullAddress = 'โหมด Demo / ฝึกอบรม';
      return pos;
    }
    Position? position = await Geolocator.getLastKnownPosition();
    position ??= await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.medium,
        timeLimit: Duration(seconds: 8),
      ),
    );
    pos.position = position;
    pos.fullAddress =
        '${position.latitude.toStringAsFixed(6)}, ${position.longitude.toStringAsFixed(6)}';
    return pos;
  }
}

class PositionAndAddress {
  Position? position;
  Placemark? address;
  String fullAddress = '';

  PositionAndAddress({this.position, this.address, this.fullAddress = ''});
}
