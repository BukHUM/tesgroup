import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/factory/factory.controller.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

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

  group('HospitalsModel factory weighing lock', () {
    test('fromJsonToList parses factory_weighing_complete', () {
      final row = HospitalsModel.fromJsonToList({
        'id': 1,
        'doc_date': '2026-07-07',
        'ref_no': 'TN-1',
        'hospital_id': 1,
        'hospital_name': 'คลินิก',
        'hospt_lat': '0',
        'host_long': '0',
        'factory_id': 3,
        'factory_name': 'โรงกำจัด',
        'fac_lat': '0',
        'fac_long': '0',
        'waste_type_id': 1,
        'waste_name': 'ติดเชื้อ',
        'tank_ids': '',
        'note': '',
        'sum_wg': '100',
        'fac_address': '',
        'time_in': '',
        'time_out': '',
        'car_id': 26,
        'car_no': '84-5893',
        'tankcar': '',
        'qty': '0',
        'zone_id': '1',
        'tankhos': '0',
        'factory_weighing_complete': true,
      }, 'fac');

      expect(row.factoryWeighingComplete, isTrue);
    });
  });
}
