import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/services_models.dart';

void main() {
  test('MapDataLocalCheckIN.fromCheckinApiRow parses coordinates', () {
    final row = MapDataLocalCheckIN.fromCheckinApiRow(<String, dynamic>{
      'full_name': 'นายทดสอบ',
      'checkin': '10:00',
      'data_type': 'emp',
      'user_id': '518',
      'latitude': '17.413889',
      'longitude': '102.787222',
      'distance_km_from_factory': 12.5,
      'outside_factory': true,
      'maps_url': 'https://www.google.com/maps?q=17.413889,102.787222',
    });

    expect(row.hasCoordinates, isTrue);
    expect(row.outsideFactory, isTrue);
    expect(row.distanceKmFromFactory, 12.5);
    expect(row.locationSummary, contains('12.5 กม.'));
    expect(row.mapsUrl, contains('google.com/maps'));
  });

  test('MapDataLocalCheckIN.fromCheckinApiRow parses position', () {
    final row = MapDataLocalCheckIN.fromCheckinApiRow(<String, dynamic>{
      'full_name': 'นายทดสอบ',
      'position': 'พนักงานเก็บขน',
      'checkin': '10:00',
      'data_type': 'emp',
      'user_id': '518',
    });

    expect(row.position, 'พนักงานเก็บขน');
  });

  test('MapDataLocalCheckIN roundtrip json keeps location fields', () {
    final original = MapDataLocalCheckIN.fromCheckinApiRow(<String, dynamic>{
      'full_name': '51-5030',
      'checkin': '09:15',
      'data_type': 'car',
      'user_id': '26',
      'latitude': '17.40',
      'longitude': '102.78',
      'distance_km_from_factory': 0.3,
      'outside_factory': false,
      'maps_url': 'https://maps.example',
    });

    final restored = MapDataLocalCheckIN.fromJson(original.toJson());
    expect(restored.latitude, '17.40');
    expect(restored.longitude, '102.78');
    expect(restored.outsideFactory, isFalse);
    expect(restored.distanceKmFromFactory, 0.3);
  });
}
