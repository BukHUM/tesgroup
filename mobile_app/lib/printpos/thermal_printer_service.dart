import 'dart:async';
import 'dart:typed_data';

import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
import 'package:flutterapp/hosptransection/bluetooth_permission.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_print_error.dart';
import 'package:flutterapp/printpos/thermal_printer_device_filter.dart';

/// Result of a one-shot Bluetooth ESC/POS print attempt.
class ThermalPrintResult {
  const ThermalPrintResult._({
    required this.ok,
    required this.userMessage,
    this.errorCode,
    this.detail,
  });

  factory ThermalPrintResult.success([String message = 'พิมพ์สำเร็จ']) =>
      ThermalPrintResult._(ok: true, userMessage: message);

  factory ThermalPrintResult.failure(ThermalPrintError error) =>
      ThermalPrintResult._(
        ok: false,
        userMessage: error.userMessage,
        errorCode: error.code,
        detail: error.detail,
      );

  final bool ok;
  final String userMessage;
  final String? errorCode;
  final String? detail;
}

/// Bluetooth thermal printer — bonded devices + one-shot print.
class ThermalPrinterService {
  Future<List<BluetoothDevice>> listBondedDevices({
    bool slipPrintersOnly = true,
  }) async {
    if (!await BluetoothPermission.ensureGranted()) {
      printFlowWarn('list_bonded', 'permission_denied');
      return [];
    }

    try {
      final bonded = await FlutterBluetoothSerial.instance.getBondedDevices();
      final devices = slipPrintersOnly
          ? ThermalPrinterDeviceFilter.filterByName(bonded, (d) => d.name)
          : bonded;
      printFlowLog(
        'list_bonded',
        'bonded=${bonded.length} shown=${devices.length} filter=$slipPrintersOnly',
      );
      return devices;
    } catch (error) {
      final mapped = ThermalPrintError.from(error);
      printFlowError(
        'list_bonded_failed',
        mapped.detail,
        extra: {'code': mapped.code},
      );
      return [];
    }
  }

  Future<ThermalPrintResult> printBytes(
    String address,
    List<int> bytes, {
    String? deviceName,
    String? docno,
  }) async {
    if (!await BluetoothPermission.ensureGranted()) {
      const mapped = ThermalPrintError(
        userMessage:
            'ไม่ได้รับสิทธิ์ Bluetooth — อนุญาตการเชื่อมอุปกรณ์ใกล้เคียงในการตั้งค่าแอป',
        code: 'permission_denied',
        detail: 'permission_denied',
      );
      printFlowError(
        'print_permission_denied',
        mapped.detail,
        extra: {
          'code': mapped.code,
          'address': address,
          if (deviceName != null) 'device': deviceName,
          if (docno != null) 'docno': docno,
        },
      );
      return ThermalPrintResult.failure(mapped);
    }

    printFlowLog(
      'print_start',
      'bytes=${bytes.length}',
      'I',
      {
        'address': address,
        if (deviceName != null) 'device': deviceName,
        if (docno != null) 'docno': docno,
      },
    );

    Object? lastError;
    for (var attempt = 1; attempt <= 2; attempt++) {
      BluetoothConnection? connection;
      try {
        connection = await BluetoothConnection.toAddress(address)
            .timeout(const Duration(seconds: 12));
        if (!connection.isConnected) {
          lastError = StateError('not_connected');
          continue;
        }

        connection.output.add(Uint8List.fromList(bytes));
        await connection.output.allSent;
        // `allSent` only means the bytes left the phone — the printer still
        // drains its own SPP buffer afterwards. Closing too early leaves the
        // tail (portal QR) in the buffer, which then prints at the TOP of the
        // next receipt as a ghost. Budget ~6 KB/s (slow BT SPP) to be safe.
        final waitMs = (1200 + (bytes.length ~/ 6)).clamp(1200, 15000);
        await Future<void>.delayed(Duration(milliseconds: waitMs));

        printFlowLog(
          'print_ok',
          'attempt=$attempt waitMs=$waitMs',
          'I',
          {
            'address': address,
            if (deviceName != null) 'device': deviceName,
            if (docno != null) 'docno': docno,
          },
        );
        return ThermalPrintResult.success();
      } on TimeoutException catch (error) {
        lastError = error;
      } catch (error) {
        lastError = error;
      } finally {
        try {
          await connection?.finish();
        } catch (_) {}
      }

      if (attempt < 2) {
        printFlowWarn(
          'print_retry',
          'attempt=$attempt',
          extra: {
            'address': address,
            if (deviceName != null) 'device': deviceName,
            if (docno != null) 'docno': docno,
          },
        );
        await Future<void>.delayed(const Duration(milliseconds: 800));
      }
    }

    final mapped = ThermalPrintError.from(lastError ?? 'print_failed');
    printFlowError(
      'print_failed',
      mapped.detail,
      extra: {
        'code': mapped.code,
        'address': address,
        if (deviceName != null) 'device': deviceName,
        if (docno != null) 'docno': docno,
        'bytes': bytes.length,
      },
    );
    return ThermalPrintResult.failure(mapped);
  }
}
