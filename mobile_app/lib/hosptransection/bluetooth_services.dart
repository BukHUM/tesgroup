import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/services.dart';
import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
import 'package:flutterapp/hosptransection/bluetooth_permission.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';

/// HC-05 / scale Bluetooth connection and line-delimited weight reads.
class BluetoothServices {
  BluetoothServices();

  BluetoothConnection? connection;
  final List<int> codeBreak = [10, 13];
  String stringData = '';
  bool isConnectedBluetooth = false;

  final List<int> _listData = <int>[];
  Future<bool>? _connectFuture;

  static const Duration defaultConnectTimeout = Duration(seconds: 10);

  void initState(dynamic context) {
    ensureConnected(context);
  }

  /// Wait until the scale link is up (single in-flight connect attempt).
  Future<bool> ensureConnected(
    dynamic context, {
    Duration timeout = defaultConnectTimeout,
  }) {
    if (_isLinkUp) {
      return Future<bool>.value(true);
    }

    _connectFuture ??= _connectOnce(context).whenComplete(() {
      _connectFuture = null;
    });

    return _connectFuture!.timeout(
      timeout,
      onTimeout: () => _isLinkUp,
    );
  }

  bool get _isLinkUp =>
      isConnectedBluetooth &&
      connection != null &&
      connection!.isConnected;

  Future<bool> _connectOnce(dynamic context) async {
    if (_isLinkUp) {
      return true;
    }

    final server = await searchDeviceTES();
    if (server == null) {
      appDebugLog('Bluetooth: no bonded HC-05 / TES-GROUP device found.');
      return false;
    }

    try {
      final conn = await BluetoothConnection.toAddress(server.address);
      if (!conn.isConnected) {
        isConnectedBluetooth = false;
        connection = null;
        appDebugLog('Bluetooth: connection object not connected.');
        return false;
      }

      connection = conn;
      isConnectedBluetooth = true;
      appDebugLog('Connected to the device');

      conn.input!.listen(_onDataReceived).onDone(() {
        isConnectedBluetooth = false;
        connection = null;
        appDebugLog('Bluetooth input stream closed.');
      });

      return true;
    } catch (error) {
      isConnectedBluetooth = false;
      connection = null;
      appDebugLog('Bluetooth connect failed: $error');
      return false;
    }
  }

  Future<BluetoothDevice?> searchDeviceTES() async {
    if (!await BluetoothPermission.ensureGranted()) {
      appDebugLog('Bluetooth: runtime permission denied (CONNECT/SCAN or location).');
      return null;
    }

    BluetoothDevice? bt;
    var bluetoothIsAvailable = false;
    try {
      bluetoothIsAvailable =
          await FlutterBluetoothSerial.instance.isAvailable ?? false;
    } on PlatformException catch (e) {
      appDebugLog('Bluetooth isAvailable failed: ${e.message}');
      return null;
    }
    if (!bluetoothIsAvailable) {
      return null;
    }

    List<BluetoothDevice> bonded;
    try {
      bonded = await FlutterBluetoothSerial.instance.getBondedDevices();
    } on PlatformException catch (e) {
      appDebugLog('Bluetooth getBondedDevices failed: ${e.message}');
      return null;
    }

    for (var i = 0; i < bonded.length; i++) {
      appDebugLog('BluetoothDevice Name:  ${bonded[i].name}');
      final bluetoothName = bonded[i].name;
      if (bluetoothName == null) continue;
      if (bluetoothName == 'HC-05') {
        appDebugLog('found : $bluetoothName');
        bt = bonded[i];
        break;
      }
      final prefix = Services().bluetoothName;
      if (bluetoothName.length >= prefix.length) {
        final bluetoothName0 = bluetoothName.substring(0, prefix.length);
        if (bluetoothName0 == prefix) {
          bt = bonded[i];
          break;
        }
      }
    }
    return bt;
  }

  @Deprecated('Use ensureConnected')
  void getInputFromBT(dynamic context) {
    ensureConnected(context);
  }

  void _onDataReceived(Uint8List data) {
    if (data.toString().trim() == '') return;
    for (var i = 0; i < data.length; i++) {
      final d = data[i];
      if (_isLineBreak(d)) {
        if (_listData.isNotEmpty) {
          stringData = ascii.decode(_listData);
          _listData.clear();
        }
      } else {
        _listData.add(d);
      }
    }
  }

  bool _isLineBreak(int data) {
    for (final code in codeBreak) {
      if (data == code) return true;
    }
    return false;
  }

  void closeBlutooth() {
    FlutterBluetoothSerial.instance.requestDisable();
  }
}
