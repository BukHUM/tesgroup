import 'dart:io';

import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';

/// Device identity sent to `POST api/auth/login-imei`.
class MobileDeviceIdentity {
  const MobileDeviceIdentity({
    required this.deviceId,
    required this.platform,
  });

  final String deviceId;
  final String platform;
}

/// Reads a stable device id for server-side binding (IMEI, serial, or vendor id).
Future<MobileDeviceIdentity?> readMobileDeviceIdentity() async {
  if (kIsWeb) {
    return null;
  }

  final plugin = DeviceInfoPlugin();

  if (Platform.isAndroid) {
    final info = await plugin.androidInfo;
    final serial = info.serialNumber.trim();
    final candidate = (serial.isNotEmpty &&
            serial.toLowerCase() != 'unknown' &&
            serial.toLowerCase() != 'android')
        ? serial
        : info.id.trim();
    if (candidate.isEmpty) {
      return null;
    }
    return MobileDeviceIdentity(deviceId: candidate, platform: 'android');
  }

  if (Platform.isIOS) {
    final info = await plugin.iosInfo;
    final vendorId = info.identifierForVendor?.trim() ?? '';
    if (vendorId.isEmpty) {
      return null;
    }
    return MobileDeviceIdentity(deviceId: vendorId, platform: 'ios');
  }

  return null;
}

String formatDeviceIdForDisplay(String deviceId) {
  final trimmed = deviceId.trim();
  if (trimmed.length <= 8) {
    return trimmed;
  }
  return '${trimmed.substring(0, 4)}…${trimmed.substring(trimmed.length - 4)}';
}
