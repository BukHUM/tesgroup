import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:geolocator/geolocator.dart';

/// Keeps API order when [listGroup] is set; otherwise sorts each group by GPS.
List<HospitalsModel> orderHospitalCollectionList(
  List<HospitalsModel> items, {
  double? userLat,
  double? userLng,
}) {
  if (items.isEmpty) {
    return items;
  }

  final hasGroups = items.any((e) => e.listGroup == 'scheduled' || e.listGroup == 'today');
  if (!hasGroups) {
    return _sortByDistance(items, userLat, userLng);
  }

  final scheduled = items.where((e) => e.listGroup == 'scheduled').toList();
  final today = items.where((e) => e.listGroup == 'today').toList();

  return [
    ..._sortByDistance(scheduled, userLat, userLng),
    ..._sortByDistance(today, userLat, userLng),
  ];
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
    final da = _distanceKm(userLat, userLng, a);
    final db = _distanceKm(userLat, userLng, b);
    final cmp = da.compareTo(db);
    if (cmp != 0) {
      return cmp;
    }
    return a.docdate.compareTo(b.docdate);
  });
  return copy;
}

double _distanceKm(double userLat, double userLng, HospitalsModel item) {
  final lat = double.tryParse(item.hosptlat);
  final lng = double.tryParse(item.hostlong);
  if (lat == null || lng == null || (lat == 0 && lng == 0)) {
    return double.infinity;
  }
  return Geolocator.distanceBetween(userLat, userLng, lat, lng) / 1000;
}
