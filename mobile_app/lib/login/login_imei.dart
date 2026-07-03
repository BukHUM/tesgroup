import 'dart:io';

import 'package:android_id/android_id.dart';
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

/// Picks a stable Android device id for server binding.
///
/// Prefer [Settings.Secure.ANDROID_ID] over hardware serial — on many devices
/// and emulators [serialNumber] is the ROM build id (e.g. `BP2A.250605.031.A3`)
/// which is identical across devices on the same system image.
String? pickAndroidDeviceId({
  required String androidId,
  required String serialNumber,
  String buildId = '',
  String buildDisplay = '',
}) {
  final id = androidId.trim();
  if (_isUsableAndroidId(id)) {
    return id;
  }

  final serial = serialNumber.trim();
  if (_isUsableHardwareSerial(
    serial,
    buildId: buildId.trim(),
    buildDisplay: buildDisplay.trim(),
  )) {
    return serial;
  }

  return null;
}

bool _isUsableAndroidId(String id) {
  final normalized = id.toLowerCase();
  return id.isNotEmpty &&
      normalized != 'unknown' &&
      normalized != 'null' &&
      normalized != '0000000000000000';
}

bool _isUsableHardwareSerial(
  String serial, {
  String buildId = '',
  String buildDisplay = '',
}) {
  final normalized = serial.toLowerCase();
  if (serial.isEmpty ||
      normalized == 'unknown' ||
      normalized == 'android' ||
      normalized == 'null') {
    return false;
  }
  if (buildId.isNotEmpty && serial == buildId) {
    return false;
  }
  if (buildDisplay.isNotEmpty && serial == buildDisplay) {
    return false;
  }
  // Build.ID / DISPLAY pattern shared by all devices on the same ROM image.
  if (RegExp(r'^[A-Z0-9]{3,}\.[A-Z0-9.]+$').hasMatch(serial)) {
    return false;
  }
  return true;
}

/// Reads a stable device id for server-side binding (Android ID or hardware serial).
Future<MobileDeviceIdentity?> readMobileDeviceIdentity() async {
  if (kIsWeb) {
    return null;
  }

  if (Platform.isAndroid) {
    final info = await DeviceInfoPlugin().androidInfo;
    String androidId = '';
    try {
      androidId = (await const AndroidId().getId())?.trim() ?? '';
    } catch (_) {
      // Fall back to serial only when ANDROID_ID is unavailable.
    }

    final candidate = pickAndroidDeviceId(
      androidId: androidId,
      serialNumber: info.serialNumber,
      buildId: info.id,
      buildDisplay: info.display,
    );
    if (candidate == null || candidate.isEmpty) {
      return null;
    }
    return MobileDeviceIdentity(deviceId: candidate, platform: 'android');
  }

  if (Platform.isIOS) {
    final info = await DeviceInfoPlugin().iosInfo;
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
