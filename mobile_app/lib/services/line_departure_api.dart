import 'dart:convert';

import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/token_secure_store.dart';

/// LINE แจ้งลูกค้า + ติดตามตำแหน่ง — เรียก Laravel โดยไม่แสดง ProgressDialog
class LineDepartureApi {
  LineDepartureApi._();

  static const String _startPath = 'api/mobile/transaction/start-departure';
  static const String _locationPath = 'api/mobile/transaction/report-location';
  static const String _checkInPath = 'api/mobile/transaction/check-in';
  static const String _checkOutPath = 'api/mobile/transaction/check-out';

  static Future<Map<String, dynamic>?> startDeparture({
    required String transactionId,
    String? nextHospitalId,
  }) async {
    final body = <String, String>{
      'transaction_id': transactionId,
    };
    if (nextHospitalId != null && nextHospitalId.isNotEmpty) {
      body['next_hospital_id'] = nextHospitalId;
    }
    return _post(_startPath, body);
  }

  static Future<Map<String, dynamic>?> checkIn({
    required String transactionId,
    double? latitude,
    double? longitude,
    String? chkAddress,
  }) async {
    final body = <String, String>{'transaction_id': transactionId};
    if (latitude != null) body['latitude'] = latitude.toString();
    if (longitude != null) body['longitude'] = longitude.toString();
    if (chkAddress != null && chkAddress.isNotEmpty) {
      body['chk_address'] = chkAddress;
    }
    return _post(_checkInPath, body);
  }

  static Future<Map<String, dynamic>?> checkOut({
    required String transactionId,
  }) async {
    return _post(_checkOutPath, {'transaction_id': transactionId});
  }

  static Future<Map<String, dynamic>?> reportLocation({
    required String transactionId,
    required double latitude,
    required double longitude,
  }) async {
    return _post(_locationPath, {
      'transaction_id': transactionId,
      'latitude': latitude.toString(),
      'longitude': longitude.toString(),
    });
  }

  static Future<Map<String, dynamic>?> _post(
    String path,
    Map<String, String> fields,
  ) async {
    final token = await TokenSecureStore.instance.readBearerPlain();
    final headers = <String, String>{
      'Content-Type': 'application/x-www-form-urlencoded; charset=utf-8',
    };
    if (token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }

    try {
      final res = await AppApiClient.instance.post(
        path,
        headers: headers,
        body: fields,
        timeout: const Duration(seconds: 45),
      );
      if (res.statusCode != 200) {
        appDebugLog('LineDepartureApi $path → ${res.statusCode}');
        return null;
      }
      final decoded = json.decode(res.body);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
      return null;
    } catch (e) {
      appDebugLog('LineDepartureApi $path error: $e');
      return null;
    }
  }
}
