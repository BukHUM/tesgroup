import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/collection/collection_photo_place_label.dart';
import 'package:flutterapp/collection/collection_photo_watermark.dart';
import 'package:geocoding/geocoding.dart';
import 'package:image/image.dart' as img;

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('CollectionPhotoPlaceLabel', () {
    test('builds Thai-style place from placemark parts', () {
      final label = CollectionPhotoPlaceLabel.fromPlacemark(
        Placemark(
          street: 'ถนนประชาอุทิศ',
          subLocality: 'ทุ่งครุ',
          administrativeArea: 'กรุงเทพมหานคร',
        ),
      );
      expect(label, 'ถนนประชาอุทิศ ทุ่งครุ กรุงเทพมหานคร');
    });

    test('returns null when placemark empty', () {
      expect(CollectionPhotoPlaceLabel.fromPlacemark(Placemark()), isNull);
      expect(CollectionPhotoPlaceLabel.fromPlacemark(null), isNull);
    });

    test('skips duplicate district/province', () {
      final label = CollectionPhotoPlaceLabel.fromPlacemark(
        Placemark(
          locality: 'เมืองนนทบุรี',
          administrativeArea: 'เมืองนนทบุรี',
        ),
      );
      expect(label, 'เมืองนนทบุรี');
    });
  });

  group('CollectionPhotoWatermark', () {
    test('burns coords and place onto JPEG', () async {
      final source = img.Image(width: 320, height: 240);
      img.fill(source, color: img.ColorRgb8(40, 120, 200));
      final bytes = Uint8List.fromList(img.encodeJpg(source, quality: 90));

      final out = await CollectionPhotoWatermark.burn(
        photoBytes: bytes,
        latitude: 13.756300,
        longitude: 100.501800,
        placeName: 'ทุ่งครุ กรุงเทพมหานคร',
        takenAt: DateTime(2026, 7, 24, 16, 30, 0),
      );

      expect(out.length, greaterThan(100));
      final decoded = img.decodeImage(out);
      expect(decoded, isNotNull);
      expect(decoded!.width, 320);
      expect(decoded.height, 240);
      // Overlay changes bottom-left pixels vs solid fill
      final px = decoded.getPixel(20, decoded.height - 20);
      expect(px.r.toInt() + px.g.toInt() + px.b.toInt(), lessThan(40 + 120 + 200));
    });

    test('returns original bytes when image undecodable', () async {
      final junk = Uint8List.fromList([1, 2, 3, 4]);
      final out = await CollectionPhotoWatermark.burn(
        photoBytes: junk,
        latitude: 1,
        longitude: 2,
      );
      expect(out, same(junk));
    });
  });
}
