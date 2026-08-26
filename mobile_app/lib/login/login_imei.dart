import 'dart:io';

import 'package:android_id/android_id.dart';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutterapp/utils/app_version_info.dart';

/// Device identity sent to `POST api/auth/login-imei`.
class MobileDeviceIdentity {
  const MobileDeviceIdentity({
    required this.deviceId,
    required this.platform,
    this.osVersion,
    this.osSdk,
    this.deviceModel,
    this.deviceBrand,
  });

  final String deviceId;
  final String platform;
  final String? osVersion;
  final int? osSdk;
  final String? deviceModel;
  final String? deviceBrand;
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
  required String buildId,
  required String buildDisplay,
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
      // device_info_plus 13 dropped `serialNumber`; Build.getSerial() needs a
      // privileged permission on Android 10+, so the serial path is unreachable.
      serialNumber: '',
      buildId: info.id,
      buildDisplay: info.display,
    );
    if (candidate == null || candidate.isEmpty) {
      return null;
    }
    return MobileDeviceIdentity(
      deviceId: candidate,
      platform: 'android',
      osVersion: info.version.release,
      osSdk: info.version.sdkInt,
      deviceModel: info.model,
      deviceBrand: info.brand.trim().isEmpty ? info.manufacturer : info.brand,
    );
  }

  if (Platform.isIOS) {
    final info = await DeviceInfoPlugin().iosInfo;
    final vendorId = info.identifierForVendor?.trim() ?? '';
    if (vendorId.isEmpty) {
      return null;
    }
    return MobileDeviceIdentity(
      deviceId: vendorId,
      platform: 'ios',
      osVersion: info.systemVersion,
      deviceModel: info.utsname.machine,
      deviceBrand: 'Apple',
    );
  }

  return null;
}

/// Extra login fields so the server can show Android/OS version on online tokens.
Future<Map<String, String>> loginDeviceMetaParams({
  MobileDeviceIdentity? identity,
}) async {
  final resolved = identity ?? await readMobileDeviceIdentity();
  final params = <String, String>{};

  if (resolved != null) {
    if (resolved.deviceId.trim().isNotEmpty) {
      params['device_id'] = resolved.deviceId.trim();
    }
    params['device_platform'] = resolved.platform;
    if (resolved.osVersion != null && resolved.osVersion!.trim().isNotEmpty) {
      params['os_version'] = resolved.osVersion!.trim();
    }
    if (resolved.osSdk != null) {
      params['os_sdk'] = '${resolved.osSdk}';
    }
    if (resolved.deviceModel != null && resolved.deviceModel!.trim().isNotEmpty) {
      params['device_model'] = resolved.deviceModel!.trim();
    }
    if (resolved.deviceBrand != null && resolved.deviceBrand!.trim().isNotEmpty) {
      params['device_brand'] = resolved.deviceBrand!.trim();
    }
  }

  try {
    final app = await AppVersionInfo.load();
    final label = app.displayLabel.trim();
    if (label.isNotEmpty && label != '—') {
      params['app_version'] = label;
    }
    if (app.buildNumber.trim().isNotEmpty && app.buildNumber.trim() != '0') {
      params['app_build'] = app.buildNumber.trim();
    }
  } catch (_) {
    // Optional — login must not fail if package info is unavailable.
  }

  return params;
}

String formatDeviceIdForDisplay(String deviceId) {
  final trimmed = deviceId.trim();
  if (trimmed.length <= 8) {
    return trimmed;
  }
  return '${trimmed.substring(0, 4)}…${trimmed.substring(trimmed.length - 4)}';
}
