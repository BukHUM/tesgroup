import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:geolocator/geolocator.dart';

/// Parse hospital lat/lng from API/DB strings (`null`, commas, whitespace).
double? parseHospitalCoordinate(String? raw) {
  if (raw == null) {
    return null;
  }
  var s = raw.trim();
  if (s.isEmpty || s.toLowerCase() == 'null') {
    return null;
  }
  s = s.replaceAll(',', '.');
  return double.tryParse(s);
}

/// กำลังดำเนินการ: เดินทางล่าสุดขึ้นก่อน — เช็คเอาท์แล้วไปท้าย
List<HospitalsModel> orderInProgressHospitalList(List<HospitalsModel> items) {
  if (items.length < 2) {
    return List<HospitalsModel>.from(items);
  }

  final copy = List<HospitalsModel>.from(items);
  copy.sort((a, b) {
    final aOut = a.hasHospitalCheckedOut ? 1 : 0;
    final bOut = b.hasHospitalCheckedOut ? 1 : 0;
    if (aOut != bOut) {
      return aOut.compareTo(bOut);
    }

    final da = departureStartedAtMs(a.departureStartedAt);
    final db = departureStartedAtMs(b.departureStartedAt);
    final byDeparture = db.compareTo(da);
    if (byDeparture != 0) {
      return byDeparture;
    }

    return b.id.compareTo(a.id);
  });
  return copy;
}

/// Parse `departure_started_at` to epoch ms; unknown/empty → 0 (older).
int departureStartedAtMs(String? raw) {
  final s = (raw ?? '').trim();
  if (s.isEmpty || s.toLowerCase() == 'null') {
    return 0;
  }
  final normalized = s.contains('T') ? s : s.replaceFirst(' ', 'T');
  final parsed = DateTime.tryParse(normalized);
  return parsed?.millisecondsSinceEpoch ?? 0;
}

/// Keeps today before scheduled (matches server builder); sorts each group by GPS.
List<HospitalsModel> orderHospitalCollectionList(
  List<HospitalsModel> items, {
  double? userLat,
  double? userLng,
}) {
  if (items.isEmpty) {
    return items;
  }

  final hasGroups =
      items.any((e) => e.listGroup == 'scheduled' || e.listGroup == 'today');
  if (!hasGroups) {
    return _sortByDistance(items, userLat, userLng);
  }

  final today = items.where((e) => e.listGroup == 'today').toList();
  final scheduled = items.where((e) => e.listGroup == 'scheduled').toList();
  final other = items
      .where((e) => e.listGroup != 'today' && e.listGroup != 'scheduled')
      .toList();

  return [
    ..._sortByDistance(today, userLat, userLng),
    ..._sortByDistance(scheduled, userLat, userLng),
    ..._sortByDistance(other, userLat, userLng),
  ];
}

/// Distance in km, or `null` when the hospital has no usable coordinates.
double? hospitalDistanceKm(
  double userLat,
  double userLng,
  HospitalsModel item,
) {
  final lat = parseHospitalCoordinate(item.hosptlat);
  final lng = parseHospitalCoordinate(item.hostlong);
  if (lat == null || lng == null || (lat == 0 && lng == 0)) {
    return null;
  }
  return Geolocator.distanceBetween(userLat, userLng, lat, lng) / 1000;
}

/// Display string for list cards (เช่น `25.3 กม.`).
String formatHospitalDistanceKm(double km) {
  if (km >= 100) {
    return '${km.toStringAsFixed(0)} กม.';
  }
  if (km >= 10) {
    return '${km.toStringAsFixed(1)} กม.';
  }
  return '${km.toStringAsFixed(1)} กม.';
}

/// Keep items within [radiusKm]; unknown coordinates stay visible.
List<HospitalsModel> filterHospitalsByRadiusKm(
  List<HospitalsModel> items, {
  required double userLat,
  required double userLng,
  required double radiusKm,
}) {
  if (radiusKm <= 0 || items.isEmpty) {
    return List<HospitalsModel>.from(items);
  }
  return items.where((item) {
    final km = hospitalDistanceKm(userLat, userLng, item);
    return km == null || km <= radiusKm;
  }).toList();
}

List<HospitalsModel> _sortByDistance(
  List<HospitalsModel> items,
  double? userLat,
  double? userLng,
) {
  if (userLat == null || userLng == null || items.length < 2) {
    return List<HospitalsModel>.from(items);
  }

  final copy = List<HospitalsModel>.from(items);
  copy.sort((a, b) {
    final da = hospitalDistanceKm(userLat, userLng, a) ?? double.infinity;
    final db = hospitalDistanceKm(userLat, userLng, b) ?? double.infinity;
    final cmp = da.compareTo(db);
    if (cmp != 0) {
      return cmp;
    }
    return a.docdate.compareTo(b.docdate);
  });
  return copy;
}
