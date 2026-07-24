import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/thermal_print_error.dart';

void main() {
  test('maps PlatformException connect_error to Thai UX without stack', () {
    final error = PlatformException(
      code: 'connect_error',
      message: 'read failed, socket might closed or timeout, read ret: -1',
      details:
          'java.io.IOException: read failed, socket might closed or timeout, read ret: -1\n'
          'at android.bluetooth.BluetoothSocket.readAll(BluetoothSocket.java:1520)',
    );

    final mapped = ThermalPrintError.from(error);

    expect(mapped.code, 'connect_error');
    expect(mapped.userMessage, contains('เชื่อมต่อเครื่องพิมพ์ไม่สำเร็จ'));
    expect(mapped.userMessage, isNot(contains('PlatformException')));
    expect(mapped.userMessage, isNot(contains('BluetoothSocket')));
    expect(mapped.detail, contains('connect_error'));
  });

  test('maps TimeoutException', () {
    final mapped = ThermalPrintError.from(
      TimeoutException('connect', const Duration(seconds: 12)),
    );
    expect(mapped.code, 'timeout');
    expect(mapped.userMessage, contains('หมดเวลา'));
  });

  test('maps unknown error to generic message', () {
    final mapped = ThermalPrintError.from(StateError('boom'));
    expect(mapped.code, 'print_failed');
    expect(mapped.userMessage, contains('พิมพ์ไม่สำเร็จ'));
  });
}
