import 'dart:async';
import 'dart:typed_data';

import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
import 'package:flutterapp/hosptransection/bluetooth_permission.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

/// Bluetooth thermal printer — bonded devices + one-shot print.
class ThermalPrinterService {
  Future<List<BluetoothDevice>> listBondedDevices() async {
    if (!await BluetoothPermission.ensureGranted()) {
      appDebugLog('ThermalPrinter: Bluetooth permission denied.');
      return [];
    }

    try {
      final bonded = await FlutterBluetoothSerial.instance.getBondedDevices();
      return bonded;
    } catch (error) {
      appDebugLog('ThermalPrinter: list bonded failed: $error');
      return [];
    }
  }

  Future<String> printBytes(String address, List<int> bytes) async {
    if (!await BluetoothPermission.ensureGranted()) {
      return 'ไม่ได้รับสิทธิ์ Bluetooth';
    }

    BluetoothConnection? connection;
    try {
      connection = await BluetoothConnection.toAddress(address)
          .timeout(const Duration(seconds: 12));
      if (!connection.isConnected) {
        return 'เชื่อมต่อเครื่องพิมพ์ไม่สำเร็จ';
      }

      connection.output.add(Uint8List.fromList(bytes));
      await connection.output.allSent;
      await Future<void>.delayed(const Duration(milliseconds: 400));
      return 'พิมพ์สำเร็จ';
    } on TimeoutException {
      return 'หมดเวลาเชื่อมต่อเครื่องพิมพ์';
    } catch (error) {
      appDebugLog('ThermalPrinter: print failed: $error');
      return 'พิมพ์ไม่สำเร็จ: $error';
    } finally {
      try {
        await connection?.finish();
      } catch (_) {}
    }
  }
}
