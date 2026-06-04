import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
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

  void initState(dynamic context) {
    getInputFromBT(context);
  }

  Future<BluetoothDevice?> searchDeviceTES() async {
    BluetoothDevice? bt;
    var bluetoothIsAvailable = false;
    await FlutterBluetoothSerial.instance.isAvailable.then((value) {
      bluetoothIsAvailable = value ?? false;
    });
    if (!bluetoothIsAvailable) {
      return null;
    }
    await FlutterBluetoothSerial.instance.getBondedDevices().then((dvc) {
      for (var i = 0; i < dvc.length; i++) {
        appDebugLog('BluetoothDevice Name:  ${dvc[i].name}');
        final bluetoothName = dvc[i].name;
        if (bluetoothName == null) continue;
        if (bluetoothName == 'HC-05') {
          appDebugLog('found : $bluetoothName');
          bt = dvc[i];
          break;
        }
        final prefix = Services().bluetoothName;
        if (bluetoothName.length >= prefix.length) {
          final bluetoothName0 = bluetoothName.substring(0, prefix.length);
          if (bluetoothName0 == prefix) {
            bt = dvc[i];
            break;
          }
        }
      }
    });
    return bt;
  }

  void getInputFromBT(dynamic context) {
    if (isConnectedBluetooth) return;
    searchDeviceTES().then((server) async {
      if (server == null) return;
      try {
        BluetoothConnection.toAddress(server.address).then((conn) {
          appDebugLog('Connected to the device');
          connection = conn;
          appDebugLog(connection!.isConnected);
          isConnectedBluetooth = true;

          connection!.input!.listen(_onDataReceived).onDone(() {
            isConnectedBluetooth = false;
            appDebugLog('Bluetooth input stream closed.');
          });
        }).catchError((error) {
          isConnectedBluetooth = false;
          appDebugLog(error);
          appDebugLog('listen: Cannot connect, exception occured');
          Services().alertOK(
            context,
            'Blutooth!!!',
            'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!',
          );
        });
      } catch (exception) {
        isConnectedBluetooth = false;
        appDebugLog('SearchDeviceTES: Cannot connect, exception occured');
        appDebugLog(exception.toString());
      }
    });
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
