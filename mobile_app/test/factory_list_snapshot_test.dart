import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/factory/factory.controller.dart';

void main() {
  group('TruckLoadSummary', () {
    test('fromJson parses API envelope fields', () {
      final summary = TruckLoadSummary.fromJson({
        'car_id': 26,
        'car_no': 'กข-1234',
        'bin_count': 4,
        'tank_weight_kg': 48.5,
        'waste_weight_kg': 120,
      });

      expect(summary.carId, 26);
      expect(summary.carNo, 'กข-1234');
      expect(summary.binCount, 4);
      expect(summary.tankWeightKg, 48.5);
      expect(summary.wasteWeightKg, 120);
      expect(summary.hasData, isTrue);
    });

    test('fromJson returns empty summary for invalid input', () {
      const summary = TruckLoadSummary();
      expect(TruckLoadSummary.fromJson(null), summary);
      expect(TruckLoadSummary.fromJson('bad'), summary);
      expect(TruckLoadSummary.fromJson({}).hasData, isFalse);
    });
  });
}
