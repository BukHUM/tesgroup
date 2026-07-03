import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/login/login_imei.dart';
import 'package:flutterapp/utils/services.dart';

enum MobileDeviceRegistrationStatus {
  unknown,
  unregistered,
  pending,
  registered,
}

class MobileDeviceRegistrationState {
  const MobileDeviceRegistrationState({
    required this.status,
    required this.message,
  });

  final MobileDeviceRegistrationStatus status;
  final String message;

  static const MobileDeviceRegistrationState unknown = MobileDeviceRegistrationState(
    status: MobileDeviceRegistrationStatus.unknown,
    message: '',
  );
}

MobileDeviceRegistrationStatus parseDeviceRegistrationStatus(String? raw) {
  switch (raw?.trim().toLowerCase()) {
    case 'registered':
      return MobileDeviceRegistrationStatus.registered;
    case 'pending':
      return MobileDeviceRegistrationStatus.pending;
    case 'unregistered':
      return MobileDeviceRegistrationStatus.unregistered;
    default:
      return MobileDeviceRegistrationStatus.unknown;
  }
}

Future<MobileDeviceRegistrationState> fetchDeviceRegistrationStatus(
  MobileDeviceIdentity identity,
) async {
  final sv = Services();
  sv.showLoading = false;
  sv.apiUrl = 'api/auth/device-registration-status';
  final res = await sv.postData(<String, String>{
    'device_id': identity.deviceId,
  }, null, null);

  final statusCode = res['statusCode'].toString();
  if (statusCode != '200') {
    return MobileDeviceRegistrationState.unknown;
  }

  try {
    final body = json.decode(res['body'].toString()) as Map<String, dynamic>;
    if (body['fnsuccess'] != true && body['fnsuccess']?.toString() != 'true') {
      return MobileDeviceRegistrationState.unknown;
    }
    return MobileDeviceRegistrationState(
      status: parseDeviceRegistrationStatus(body['status']?.toString()),
      message: body['message']?.toString() ?? '',
    );
  } catch (_) {
    return MobileDeviceRegistrationState.unknown;
  }
}
