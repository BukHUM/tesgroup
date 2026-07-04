import 'dart:io';

import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:permission_handler/permission_handler.dart';

/// Android 12+ needs [Permission.bluetoothConnect] before bonded-device APIs.
class BluetoothPermission {
  BluetoothPermission._();

  static Future<bool> ensureGranted() async {
    if (kIsWeb || !Platform.isAndroid) {
      return true;
    }

    final sdk = (await DeviceInfoPlugin().androidInfo).version.sdkInt;

    if (sdk >= 31) {
      var connect = await Permission.bluetoothConnect.status;
      if (!connect.isGranted) {
        connect = await Permission.bluetoothConnect.request();
      }
      if (!connect.isGranted) {
        return false;
      }

      // Connecting to a paired device may still need scan on some OEM builds.
      var scan = await Permission.bluetoothScan.status;
      if (!scan.isGranted && !scan.isLimited) {
        scan = await Permission.bluetoothScan.request();
      }
      return scan.isGranted || scan.isLimited;
    }

    // flutter_bluetooth_serial checks location before getBondedDevices on older Android.
    var loc = await Permission.locationWhenInUse.status;
    if (!loc.isGranted) {
      loc = await Permission.locationWhenInUse.request();
    }
    return loc.isGranted;
  }
}
