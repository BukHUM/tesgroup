import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/factory/factory_weigh_scope.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

HospitalsModel _item({
  required String id,
  required String carId,
  required String factoryId,
  String carNo = '',
  String factoryName = '',
}) {
  return HospitalsModel(
    id: id,
    carid: carId,
    factoryid: factoryId,
    carno: carNo,
    factoryname: factoryName,
  );
}

void main() {
  test('resolveFactoryWeighScope keeps only matching car+factory', () {
    final scope = resolveFactoryWeighScope(
      preferredCarId: 10,
      items: [
        _item(id: '1', carId: '10', factoryId: '2'),
        _item(id: '2', carId: '10', factoryId: '2'),
        _item(id: '3', carId: '11', factoryId: '3'),
        _item(id: '4', carId: '10', factoryId: '9'),
      ],
    );

    expect(scope, isNotNull);
    expect(scope!.carId, 10);
    expect(scope.factoryId, 2);
    expect(scope.transactionIds, [1, 2]);
  });

  test('resolveFactoryWeighScope honors preferred factory+car', () {
    final scope = resolveFactoryWeighScope(
      preferredCarId: 10,
      preferredFactoryId: 9,
      items: [
        _item(id: '1', carId: '10', factoryId: '2'),
        _item(id: '2', carId: '10', factoryId: '2'),
        _item(id: '4', carId: '10', factoryId: '9'),
      ],
    );

    expect(scope, isNotNull);
    expect(scope!.carId, 10);
    expect(scope.factoryId, 9);
    expect(scope.transactionIds, [4]);
  });

  test('resolveFactoryWeighScope falls back to largest group', () {
    final scope = resolveFactoryWeighScope(
      preferredCarId: 99,
      items: [
        _item(id: '1', carId: '5', factoryId: '1'),
        _item(id: '2', carId: '7', factoryId: '2'),
        _item(id: '3', carId: '7', factoryId: '2'),
      ],
    );

    expect(scope, isNotNull);
    expect(scope!.carId, 7);
    expect(scope.factoryId, 2);
    expect(scope.transactionIds, [2, 3]);
  });

  test('resolveFactoryWeighScope returns null when car/factory missing', () {
    final scope = resolveFactoryWeighScope(
      items: [
        _item(id: '1', carId: '0', factoryId: '2'),
        _item(id: '2', carId: '5', factoryId: ''),
      ],
    );
    expect(scope, isNull);
  });

  test('factoryWeighNeedsScopeChooser detects mixed factories/cars', () {
    final mixed = [
      _item(
        id: '1',
        carId: '10',
        factoryId: '2',
        carNo: 'A',
        factoryName: 'Yala',
      ),
      _item(
        id: '2',
        carId: '11',
        factoryId: '3',
        carNo: 'B',
        factoryName: 'Udon',
      ),
    ];
    expect(factoryWeighNeedsScopeChooser(mixed), isTrue);

    final single = [
      _item(id: '1', carId: '10', factoryId: '2'),
      _item(id: '2', carId: '10', factoryId: '2'),
    ];
    expect(factoryWeighNeedsScopeChooser(single), isFalse);
  });

  test('listFactoryWeighFactoryOptions and car options', () {
    final items = [
      _item(
        id: '1',
        carId: '10',
        factoryId: '2',
        carNo: '1ฒร 1343',
        factoryName: 'ยะลา',
      ),
      _item(
        id: '2',
        carId: '11',
        factoryId: '2',
        carNo: 'กข 999',
        factoryName: 'ยะลา',
      ),
      _item(
        id: '3',
        carId: '12',
        factoryId: '3',
        carNo: 'คค 1',
        factoryName: 'อุดร',
      ),
    ];

    final factories = listFactoryWeighFactoryOptions(items);
    expect(factories.length, 2);
    expect(factories.first.factoryName, 'ยะลา');
    expect(factories.first.carCount, 2);

    final cars = listFactoryWeighCarOptions(items, factoryId: 2);
    expect(cars.length, 2);
    expect(cars.map((c) => c.carNo).toList(), ['1ฒร 1343', 'กข 999']);
  });

  test('isFactoryItemActionsLocked locks whole car+factory group', () {
    final items = [
      _item(id: '1', carId: '10', factoryId: '2')
        ..factoryWeighingComplete = true,
      _item(id: '2', carId: '10', factoryId: '2'),
      _item(id: '3', carId: '11', factoryId: '2'),
    ];

    expect(
      isFactoryItemActionsLocked(item: items[0], allItems: items),
      isTrue,
    );
    expect(
      isFactoryItemActionsLocked(item: items[1], allItems: items),
      isTrue,
    );
    expect(
      isFactoryItemActionsLocked(item: items[2], allItems: items),
      isFalse,
    );
  });
}
