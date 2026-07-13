import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/factory/factory.controller.dart';
import 'package:flutterapp/factory/factory_weigh_scope.dart';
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

    test('resolveDisplayTruckLoadSummary uses scoped sumwg when car differs', () {
      const api = TruckLoadSummary(
        carId: 99,
        carNo: '99-0001',
        binCount: 3,
        tankWeightKg: 10,
        wasteWeightKg: 50,
      );
      final scope = FactoryWeighScope(
        carId: 84,
        factoryId: 4,
        items: [
          HospitalsModel(
            id: '1',
            carid: '84',
            factoryid: '4',
            carno: '84-5893',
            sumwg: '480.00',
            tankcar: 'N',
            transactionQty: '3',
          ),
        ],
      );

      final display = resolveDisplayTruckLoadSummary(
        api: api,
        scope: scope,
        showScopeChooser: true,
      );

      expect(display.carId, 84);
      expect(display.carNo, '84-5893');
      expect(display.binCount, 0);
      expect(display.bagCount, 3);
      expect(display.cargoCount, 3);
      expect(display.cargoLabel, 'ถุงบนรถ');
      expect(display.tankWeightKg, 0);
      expect(display.wasteWeightKg, 480);
    });

    test('resolveDisplayTruckLoadSummary counts bag from weight when qty missing', () {
      const api = TruckLoadSummary(carId: 1);
      final scope = FactoryWeighScope(
        carId: 84,
        factoryId: 4,
        items: [
          HospitalsModel(
            id: '1',
            carid: '84',
            factoryid: '4',
            tankcar: 'N',
            sumwg: '200',
          ),
        ],
      );

      final display = resolveDisplayTruckLoadSummary(
        api: api,
        scope: scope,
        showScopeChooser: true,
      );

      expect(display.bagCount, 1);
      expect(display.cargoUnit, 'ถุง');
      expect(display.wasteWeightKg, 200);
    });

    test('resolveDisplayTruckLoadSummary counts weight-only tankcar as bag cargo', () {
      // FAC list often has tankcar=Y/empty with sum_wg but qty=0 (clinic weigh)
      const api = TruckLoadSummary(
        carId: 84,
        carNo: '84-5893',
        binCount: 0,
        bagCount: 0,
      );
      final scope = FactoryWeighScope(
        carId: 84,
        factoryId: 4,
        items: [
          HospitalsModel(
            id: '1',
            carid: '84',
            factoryid: '4',
            carno: '84-5893',
            tankcar: 'Y',
            sumwg: '480',
            qty: '0',
            transactionQty: '0',
          ),
        ],
      );

      final display = resolveDisplayTruckLoadSummary(
        api: api,
        scope: scope,
        showScopeChooser: true,
      );

      expect(display.binCount, 0);
      expect(display.bagCount, 1);
      expect(display.cargoLabel, 'ถุงบนรถ');
      expect(display.wasteWeightKg, 480);
    });

    test('resolveDisplayTruckLoadSummary keeps API bins when same car', () {
      const api = TruckLoadSummary(
        carId: 84,
        carNo: '84-5893',
        binCount: 2,
        tankWeightKg: 0,
        wasteWeightKg: 0,
      );
      final scope = FactoryWeighScope(
        carId: 84,
        factoryId: 4,
        items: [
          HospitalsModel(
            id: '1',
            carid: '84',
            factoryid: '4',
            carno: '84-5893',
            sumwg: '480',
          ),
        ],
      );

      final display = resolveDisplayTruckLoadSummary(
        api: api,
        scope: scope,
        showScopeChooser: true,
      );

      expect(display.binCount, 2);
      expect(display.wasteWeightKg, 480);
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
