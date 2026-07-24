import 'dart:async';
import 'dart:io' show Platform;

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/services/line_departure_api.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:geolocator/geolocator.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// ส่งพิกัดไป server ทุก ~90 วินาที ขณะกำลังเดินทางไป รพ.
///
/// Android: ใช้ Geolocator Foreground Service + notification เพื่อส่งต่อได้ตอนล็อกจอ /
/// สลับแอป (ไม่รอด Force stop)
class DriverLocationTrackService {
  DriverLocationTrackService._();
  static final DriverLocationTrackService instance =
      DriverLocationTrackService._();

  static const Duration reportInterval = Duration(seconds: 90);
  static const String _prefTxnId = 'driver_track_transaction_id';
  static const String _prefHospitalId = 'driver_track_hospital_id';

  Timer? _timer;
  StreamSubscription<Position>? _positionSub;
  String? _activeTransactionId;
  String? _activeHospitalId;
  DateTime? _lastReportAt;
  bool _sendInFlight = false;

  String? get activeTransactionId => _activeTransactionId;

  bool get isListening =>
      _positionSub != null || (_timer != null && _timer!.isActive);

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

    await _ensureNotificationPermission();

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
      await _startTracking();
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
    await _startTracking();

    unawaited(_sendLocationOnce());

    final lineSent =
        body['line_sent'] == true || body['line_sent']?.toString() == 'true';
    final message = body['message']?.toString() ?? '';
    final trackUrl = body['track_url']?.toString();

    await AppFileLogger.instance.log(
      '[TRACK] startDeparture txn=$transactionId hos=$hospitalId',
    );

    return DepartureStartResult.ok(
      hospitalName: hospitalName,
      lineSent: lineSent,
      serverMessage: message,
      trackUrl: trackUrl,
    );
  }

  /// กลับมาเปิดแอป / cold start — ส่งพิกัดต่อถ้ายังมีงานที่ติดตามอยู่
  Future<void> resumeIfStored() async {
    if (_activeTransactionId == null) {
      final prefs = await SharedPreferences.getInstance();
      final txnId = prefs.getString(_prefTxnId);
      if (txnId == null || txnId.isEmpty) return;

      _activeTransactionId = txnId;
      _activeHospitalId = prefs.getString(_prefHospitalId);
    }

    if (_activeTransactionId == null || _activeTransactionId!.isEmpty) {
      return;
    }

    if (isListening) {
      return;
    }

    await _ensureNotificationPermission();
    await _startTracking();
    unawaited(_sendLocationOnce());
    await AppFileLogger.instance.log(
      '[TRACK] resumeIfStored txn=$_activeTransactionId',
    );
  }

  void stop() {
    final had = _activeTransactionId;
    _timer?.cancel();
    _timer = null;
    final sub = _positionSub;
    _positionSub = null;
    unawaited(sub?.cancel());
    _activeTransactionId = null;
    _activeHospitalId = null;
    _lastReportAt = null;
    _sendInFlight = false;
    unawaited(_clearPersisted());
    if (had != null && had.isNotEmpty) {
      unawaited(AppFileLogger.instance.log('[TRACK] stop txn=$had'));
    }
  }

  Future<void> _startTracking() async {
    _timer?.cancel();
    _timer = null;
    await _positionSub?.cancel();
    _positionSub = null;

    if (kIsWeb) {
      return;
    }

    if (Platform.isAndroid) {
      try {
        final settings = AndroidSettings(
          accuracy: LocationAccuracy.medium,
          distanceFilter: 25,
          intervalDuration: reportInterval,
          foregroundNotificationConfig: const ForegroundNotificationConfig(
            notificationTitle: 'TES WTMS',
            notificationText: 'กำลังส่งตำแหน่งรถเก็บขน',
            notificationChannelName: 'ติดตามตำแหน่งรถ',
            notificationIcon:
                AndroidResource(name: 'ic_launcher', defType: 'mipmap'),
            enableWakeLock: true,
            setOngoing: true,
          ),
        );

        _positionSub = Geolocator.getPositionStream(locationSettings: settings)
            .listen(
          (Position pos) {
            unawaited(_onPosition(pos));
          },
          onError: (Object e) {
            unawaited(
              AppFileLogger.instance.log(
                '[TRACK] position stream error: $e',
                level: 'W',
              ),
            );
          },
          cancelOnError: false,
        );
        await AppFileLogger.instance.log('[TRACK] Android FGS stream started');
        return;
      } catch (e) {
        await AppFileLogger.instance.log(
          '[TRACK] FGS stream failed, fallback timer: $e',
          level: 'W',
        );
      }
    }

    _timer = Timer.periodic(reportInterval, (_) {
      unawaited(_sendLocationOnce());
    });
  }

  Future<void> _onPosition(Position pos) async {
    final now = DateTime.now();
    if (_lastReportAt != null &&
        now.difference(_lastReportAt!) < reportInterval) {
      return;
    }
    await _reportPosition(pos);
  }

  Future<void> _sendLocationOnce() async {
    final txnId = _activeTransactionId;
    if (txnId == null || txnId.isEmpty) return;

    if (kIsWeb) return;

    final status = await GpsRequirement.evaluate();
    if (status != GpsRequirementStatus.ok) {
      await AppFileLogger.instance.log(
        '[TRACK] GPS not ready ($status)',
        level: 'W',
      );
      return;
    }

    try {
      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.medium,
        ),
      );
      await _reportPosition(pos);
    } catch (e) {
      await AppFileLogger.instance.log(
        '[TRACK] getCurrentPosition error: $e',
        level: 'W',
      );
    }
  }

  Future<void> _reportPosition(Position pos) async {
    final txnId = _activeTransactionId;
    if (txnId == null || txnId.isEmpty) return;
    if (_sendInFlight) return;

    _sendInFlight = true;
    try {
      final body = await LineDepartureApi.reportLocation(
        transactionId: txnId,
        latitude: pos.latitude,
        longitude: pos.longitude,
      );
      _lastReportAt = DateTime.now();
      final ok = body != null && body['fnsuccess']?.toString() == 'true';
      await AppFileLogger.instance.log(
        '[TRACK] report txn=$txnId lat=${pos.latitude.toStringAsFixed(5)} '
        'lng=${pos.longitude.toStringAsFixed(5)} ok=$ok',
      );
    } catch (e) {
      await AppFileLogger.instance.log(
        '[TRACK] reportLocation error: $e',
        level: 'W',
      );
    } finally {
      _sendInFlight = false;
    }
  }

  Future<void> _ensureNotificationPermission() async {
    if (kIsWeb || !Platform.isAndroid) return;
    try {
      final status = await Permission.notification.status;
      if (!status.isGranted) {
        await Permission.notification.request();
      }
    } catch (e) {
      await AppFileLogger.instance.log(
        '[TRACK] notification permission: $e',
        level: 'W',
      );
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
