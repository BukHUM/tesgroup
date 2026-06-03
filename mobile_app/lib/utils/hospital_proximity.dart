import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:geolocator/geolocator.dart';

/// Check-in radius: driver must be within this distance of the hospital.
const double hospitalCheckInMaxKm = 1.0;

class HospitalProximityResult {
  const HospitalProximityResult({
    required this.within,
    this.distanceKm,
    this.errorMessage,
  });

  final bool within;
  final double? distanceKm;
  final String? errorMessage;

  String get userMessage {
    if (errorMessage != null && errorMessage!.isNotEmpty) {
      return errorMessage!;
    }
    if (within) {
      return '';
    }
    if (distanceKm != null) {
      final km = distanceKm! >= 10
          ? distanceKm!.toStringAsFixed(1)
          : distanceKm!.toStringAsFixed(2);
      return 'ต้องอยู่ในระยะไม่เกิน ${hospitalCheckInMaxKm.toStringAsFixed(0)} กม. '
          'จากโรงพยาบาล (ปัจจุบันอยู่ห่างประมาณ $km กม.)';
    }
    return 'ต้องอยู่ในระยะไม่เกิน ${hospitalCheckInMaxKm.toStringAsFixed(0)} กม. จากโรงพยาบาล';
  }
}

class HospitalProximity {
  HospitalProximity._();

  static Future<HospitalProximityResult> checkWithinKm({
    required String hosLat,
    required String hosLng,
    double maxKm = hospitalCheckInMaxKm,
  }) async {
    final targetLat = double.tryParse(hosLat.trim());
    final targetLng = double.tryParse(hosLng.trim());
    if (targetLat == null ||
        targetLng == null ||
        (targetLat == 0 && targetLng == 0)) {
      return const HospitalProximityResult(
        within: false,
        errorMessage: 'ไม่มีพิกัดโรงพยาบาลในระบบ',
      );
    }

    try {
      final pos = await GeoLocateServices().getUserLocation();
      final meters = Geolocator.distanceBetween(
        pos.latitude,
        pos.longitude,
        targetLat,
        targetLng,
      );
      final km = meters / 1000;
      return HospitalProximityResult(
        within: km <= maxKm,
        distanceKm: km,
      );
    } catch (e) {
      return HospitalProximityResult(
        within: false,
        errorMessage: 'ไม่สามารถอ่านตำแหน่ง GPS ได้ — เปิด GPS แล้วลองใหม่',
      );
    }
  }
}
