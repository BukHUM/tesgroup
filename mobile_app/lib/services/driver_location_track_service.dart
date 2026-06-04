import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/services/line_departure_api.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:geolocator/geolocator.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// ส่งพิกัดไป server ทุก ~90 วินาที ขณะกำลังเดินทางไป รพ. (ตามแผน 1–2 นาที)
class DriverLocationTrackService {
  DriverLocationTrackService._();
  static final DriverLocationTrackService instance = DriverLocationTrackService._();

  static const Duration reportInterval = Duration(seconds: 90);
  static const String _prefTxnId = 'driver_track_transaction_id';
  static const String _prefHospitalId = 'driver_track_hospital_id';

  Timer? _timer;
  String? _activeTransactionId;
  String? _activeHospitalId;

  String? get activeTransactionId => _activeTransactionId;

  bool isTrackingTransaction(String transactionId) {
    return _activeTransactionId == transactionId;
  }

  /// คืนสถานะหลังเรียก API เริ่มเดินทาง
  Future<DepartureStartResult> startDepartureToHospital({
    required BuildContext context,
    required String transactionId,
    required String hospitalId,
    required String hospitalName,
    dynamic userinfo,
  }) async {
    if (MobileAppPolicy.shouldEnforceGps(userinfo)) {
      final gpsOk = await GpsRequirement.ensureEnabled(context);
      if (!gpsOk) {
        return DepartureStartResult.failed('ต้องเปิด GPS ก่อนแจ้งการเดินทาง');
      }
    }

    stop();

    final body = await LineDepartureApi.startDeparture(
      transactionId: transactionId,
      nextHospitalId: hospitalId,
    );

    if (body == null) {
      return DepartureStartResult.failed('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์');
    }

    final queued = body['queued'] == true;
    if (queued) {
      _activeTransactionId = transactionId;
      _activeHospitalId = hospitalId;
      await _persistActive();
      _startTimer();
      unawaited(_sendLocationOnce());
      return DepartureStartResult.ok(
        hospitalName: hospitalName,
        lineSent: false,
        serverMessage: body['message']?.toString() ??
            'บันทึกชั่วคราวในเครื่อง — จะส่งเมื่อมีอินเทอร์เน็ต',
        trackUrl: null,
      );
    }

    if (body['fnsuccess']?.toString() != 'true') {
      return DepartureStartResult.failed(
        body['message']?.toString() ?? 'เริ่มเดินทางไม่สำเร็จ',
      );
    }

    _activeTransactionId = transactionId;
    _activeHospitalId = hospitalId;
    await _persistActive();
    _startTimer();

    unawaited(_sendLocationOnce());

    final lineSent = body['line_sent'] == true || body['line_sent']?.toString() == 'true';
    final message = body['message']?.toString() ?? '';
    final trackUrl = body['track_url']?.toString();

    return DepartureStartResult.ok(
      hospitalName: hospitalName,
      lineSent: lineSent,
      serverMessage: message,
      trackUrl: trackUrl,
    );
  }

  /// กลับมาเปิดแอป — ส่งพิกัดต่อถ้ายังมีงานที่ติดตามอยู่
  Future<void> resumeIfStored() async {
    if (_activeTransactionId != null) return;

    final prefs = await SharedPreferences.getInstance();
    final txnId = prefs.getString(_prefTxnId);
    if (txnId == null || txnId.isEmpty) return;

    _activeTransactionId = txnId;
    _activeHospitalId = prefs.getString(_prefHospitalId);
    _startTimer();
    unawaited(_sendLocationOnce());
  }

  void stop() {
    _timer?.cancel();
    _timer = null;
    _activeTransactionId = null;
    _activeHospitalId = null;
    unawaited(_clearPersisted());
  }

  void _startTimer() {
    _timer?.cancel();
    _timer = Timer.periodic(reportInterval, (_) {
      unawaited(_sendLocationOnce());
    });
  }

  Future<void> _sendLocationOnce() async {
    final txnId = _activeTransactionId;
    if (txnId == null || txnId.isEmpty) return;

    if (kIsWeb) return;

    final status = await GpsRequirement.evaluate();
    if (status != GpsRequirementStatus.ok) {
      appDebugLog('driver track: GPS not ready ($status)');
      return;
    }

    try {
      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.medium,
        ),
      );
      await LineDepartureApi.reportLocation(
        transactionId: txnId,
        latitude: pos.latitude,
        longitude: pos.longitude,
      );
    } catch (e) {
      appDebugLog('driver track location error: $e');
    }
  }

  Future<void> _persistActive() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_prefTxnId, _activeTransactionId ?? '');
    await prefs.setString(_prefHospitalId, _activeHospitalId ?? '');
  }

  Future<void> _clearPersisted() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_prefTxnId);
    await prefs.remove(_prefHospitalId);
  }
}

class DepartureStartResult {
  DepartureStartResult._({
    required this.ok,
    required this.hospitalName,
    this.lineSent = false,
    this.serverMessage = '',
    this.trackUrl,
    this.errorMessage,
  });

  final bool ok;
  final String hospitalName;
  final bool lineSent;
  final String serverMessage;
  final String? trackUrl;
  final String? errorMessage;

  factory DepartureStartResult.ok({
    required String hospitalName,
    required bool lineSent,
    required String serverMessage,
    String? trackUrl,
  }) {
    return DepartureStartResult._(
      ok: true,
      hospitalName: hospitalName,
      lineSent: lineSent,
      serverMessage: serverMessage,
      trackUrl: trackUrl,
    );
  }

  factory DepartureStartResult.failed(String message) {
    return DepartureStartResult._(
      ok: false,
      hospitalName: '',
      errorMessage: message,
    );
  }
}
