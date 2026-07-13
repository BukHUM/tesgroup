import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/reqchangepos/reqchangepos_labels.dart';

void main() {
  test('reqChangePosDestinationLabel formats each destination type', () {
    expect(reqChangePosDestinationLabel('car', 'กข-1234'), 'ทะเบียนรถ: กข-1234');
    expect(reqChangePosDestinationLabel('hos', 'รพ.ตัวอย่าง'), 'รพ: รพ.ตัวอย่าง');
    expect(reqChangePosDestinationLabel('fac', 'ศูนย์ A'), 'ศูนย์: ศูนย์ A');
    expect(reqChangePosDestinationLabel('zon', 'สาย 1'), 'สาย 1');
    expect(reqChangePosDestinationLabel('unknown', 'x'), '');
  });

  test('reqChangePosSavedDestinationName formats persisted labels', () {
    expect(reqChangePosSavedDestinationName('car', 'กข-1234'), 'ทะเบียนรถ กข-1234');
    expect(reqChangePosSavedDestinationName('zon', 'สาย 1'), 'สาย 1');
    expect(reqChangePosSavedDestinationName('hos', 'รพ.ตัวอย่าง'), 'รพ.ตัวอย่าง');
  });

  test('reqChangePosDestinationIcon maps each destination type', () {
    expect(reqChangePosDestinationIcon('hos'), Icons.local_hospital_outlined);
    expect(reqChangePosDestinationIcon('car'), Icons.local_shipping_outlined);
    expect(reqChangePosDestinationIcon('fac'), Icons.factory_rounded);
    expect(reqChangePosDestinationIcon('zon'), Icons.alt_route_rounded);
    expect(reqChangePosDestinationIcon('unknown'), Icons.place_outlined);
  });
}
