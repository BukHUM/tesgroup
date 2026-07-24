import 'package:geocoding/geocoding.dart';

/// สร้างข้อความชื่อสถานที่จาก reverse geocode สำหรับ watermark รูปหลักฐาน
class CollectionPhotoPlaceLabel {
  CollectionPhotoPlaceLabel._();

  static String? fromPlacemark(Placemark? place) {
    if (place == null) return null;

    final street = _firstNonEmpty([
      place.street,
      place.thoroughfare,
      place.name,
    ]);
    final district = _firstNonEmpty([
      place.subLocality,
      place.locality,
      place.subAdministrativeArea,
    ]);
    final province = _firstNonEmpty([place.administrativeArea]);

    final parts = <String>[];
    if (street != null && street != district && street != province) {
      parts.add(street);
    }
    if (district != null) parts.add(district);
    if (province != null && province != district) parts.add(province);

    if (parts.isEmpty) return null;
    return parts.join(' ');
  }

  static String? _firstNonEmpty(List<String?> values) {
    for (final v in values) {
      final t = v?.trim() ?? '';
      if (t.isNotEmpty) return t;
    }
    return null;
  }
}
