import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:geolocator/geolocator.dart';

/// Default check-in radius when remote config is not loaded yet.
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
    final maxKm = MobileAppPolicy.hospitalCheckinRadiusKm();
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
      return 'ต้องอยู่ในระยะไม่เกิน ${maxKm.toStringAsFixed(maxKm >= 10 ? 0 : 1)} กม. '
          'จากโรงพยาบาล (ปัจจุบันอยู่ห่างประมาณ $km กม.)';
    }
    return 'ต้องอยู่ในระยะไม่เกิน ${maxKm.toStringAsFixed(maxKm >= 10 ? 0 : 1)} กม. จากโรงพยาบาล';
  }
}

class HospitalProximity {
  HospitalProximity._();

  static HospitalProximityResult evaluateFromPosition({
    required Position position,
    required String hosLat,
    required String hosLng,
    double? maxKm,
  }) {
    final limit = maxKm ?? MobileAppPolicy.hospitalCheckinRadiusKm();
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

    final meters = Geolocator.distanceBetween(
      position.latitude,
      position.longitude,
      targetLat,
      targetLng,
    );
    final km = meters / 1000;
    return HospitalProximityResult(
      within: km <= limit,
      distanceKm: km,
    );
  }

  static Future<HospitalProximityResult> checkWithinKm({
    required String hosLat,
    required String hosLng,
    double? maxKm,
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
      final pos = (await GeoLocateServices().getPositionForCheckIn()).position;
      if (pos == null) {
        return const HospitalProximityResult(
          within: false,
          errorMessage: 'ไม่สามารถอ่านตำแหน่ง GPS ได้ — เปิด GPS แล้วลองใหม่',
        );
      }
      return evaluateFromPosition(
        position: pos,
        hosLat: hosLat,
        hosLng: hosLng,
        maxKm: maxKm,
      );
    } catch (e) {
      return const HospitalProximityResult(
        within: false,
        errorMessage: 'ไม่สามารถอ่านตำแหน่ง GPS ได้ — เปิด GPS แล้วลองใหม่',
      );
    }
  }
}
