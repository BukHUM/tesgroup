import 'dart:async';
import 'dart:io' show Platform;

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:geolocator/geolocator.dart';
import 'package:google_fonts/google_fonts.dart';

/// Result of a GPS / location-service / permission check.
enum GpsRequirementStatus {
  ok,
  locationServiceOff,
  permissionDenied,
  permissionDeniedForever,
}

/// Ensures device location is usable before staff continue (GPS / location on + app permission).
///
/// Serializes concurrent checks so [showDialog] is never stacked from resume + login.
/// Location is **mandatory** — callers block until granted or [context] unmounts.
class GpsRequirement {
  GpsRequirement._();

  static Future<bool> _chain = Future.value(true);
  static DateTime? _lastOkAt;

  static const Duration _reuseOkTtl = Duration(minutes: 3);
  /// Skip re-probing for a short window after a pass (system Location still on).
  static const Duration _quickTrustTtl = Duration(seconds: 90);

  static const String _mandatoryLine1 =
      'ระบบจัดการขนส่งมูลฝอยติดเชื้อ บังคับใช้งาน GPS เพื่อบันทึกข้อมูลการขนส่ง';

  static const String _mandatoryLine2 =
      'หากไม่เปิดใช้งาน GPS จะไม่สามารถใช้งานแอปต่อได้';

  static const String _mandatoryNotice =
      '$_mandatoryLine1\n$_mandatoryLine2';

  static const String _permissionStepHint =
      'ในขั้นถัดไป โปรดเลือก "While using the app" หรือ "อนุญาตขณะใช้แอป"\n'
      'ไม่เลือก "Don\'t allow" / "ไม่อนุญาต"';

  /// Best-effort position for login payload after the GPS gate passed.
  static Future<Position?> bestEffortPosition({
    Duration maxWait = const Duration(seconds: 3),
  }) async {
    if (kIsWeb) return null;

    final live = await _tryCurrentPosition(
      maxWait,
      LocationAccuracy.lowest,
    );
    if (live != null) return live;

    return _tryUsableLastKnownPosition();
  }

  /// Gate for using the app: **Settings → Location** on + app permission granted.
  ///
  /// Reading a live coordinate is handled separately by [bestEffortPosition] (login
  /// payload, check-in). Emulator often has permission + Location on but returns
  /// no fix until Extended Controls **SET LOCATION** — that must not block login.
  static Future<GpsRequirementStatus> evaluate() async {
    if (kIsWeb) return GpsRequirementStatus.ok;

    final serviceOn = await Geolocator.isLocationServiceEnabled();
    if (!serviceOn) return GpsRequirementStatus.locationServiceOff;

    final permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.deniedForever) {
      return GpsRequirementStatus.permissionDeniedForever;
    }
    if (permission == LocationPermission.denied) {
      return GpsRequirementStatus.permissionDenied;
    }

    return GpsRequirementStatus.ok;
  }

  static void _clearFixCache() {
    _lastOkAt = null;
  }

  static LocationSettings _positionSettings(
    Duration timeLimit,
    LocationAccuracy accuracy,
  ) {
    if (!kIsWeb && Platform.isAndroid) {
      return AndroidSettings(
        accuracy: accuracy,
        timeLimit: timeLimit,
      );
    }
    return LocationSettings(
      accuracy: accuracy,
      timeLimit: timeLimit,
    );
  }

  static Future<Position?> _tryCurrentPosition(
    Duration timeLimit,
    LocationAccuracy accuracy,
  ) async {
    try {
      return await Geolocator.getCurrentPosition(
        locationSettings: _positionSettings(timeLimit, accuracy),
      );
    } on LocationServiceDisabledException {
      return null;
    } on TimeoutException {
      return null;
    } catch (_) {
      return null;
    }
  }

  /// Stored fix with real coordinates (emulator may not return one until SET LOCATION).
  static Future<Position?> _tryUsableLastKnownPosition() async {
    try {
      final last = await Geolocator.getLastKnownPosition();
      if (last == null || !_isUsableCoordinate(last)) return null;
      return last;
    } catch (_) {
      return null;
    }
  }

  static bool _isUsableCoordinate(Position position) {
    return position.latitude >= -90 &&
        position.latitude <= 90 &&
        position.longitude >= -180 &&
        position.longitude <= 180 &&
        (position.latitude.abs() > 0.0001 || position.longitude.abs() > 0.0001);
  }

  /// Blocks with a non-dismissible dialog until location works or [context] is unmounted.
  ///
  /// When [reuseRecentOk] is true and GPS was OK within [_reuseOkTtl], skips dialogs.
  static Future<bool> ensureEnabled(
    BuildContext context, {
    bool reuseRecentOk = false,
  }) {
    final ctx = context;
    _chain = _chain.then((_) async {
      if (!ctx.mounted) return false;
      if (reuseRecentOk && await _isRecentlyOk()) return true;
      final ok = await _ensureBody(ctx);
      if (ok) _lastOkAt = DateTime.now();
      return ok;
    }).catchError((Object? _, StackTrace? __) => false);
    return _chain;
  }

  static Future<bool> _isRecentlyOk() async {
    final at = _lastOkAt;
    if (at == null) return false;
    if (DateTime.now().difference(at) > _reuseOkTtl) return false;
    if (kIsWeb) return true;

    final serviceOn = await Geolocator.isLocationServiceEnabled();
    if (!serviceOn) {
      _clearFixCache();
      return false;
    }
    final permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied ||
        permission == LocationPermission.deniedForever) {
      _clearFixCache();
      return false;
    }

    if (DateTime.now().difference(at) < _quickTrustTtl) {
      return true;
    }

    if ((await evaluate()) == GpsRequirementStatus.ok) return true;
    _clearFixCache();
    return false;
  }

  static Future<bool> _ensureBody(BuildContext context) async {
    var prePermissionNoticeShown = false;

    while (context.mounted) {
      final status = await evaluate();
      if (status == GpsRequirementStatus.ok) {
        _lastOkAt = DateTime.now();
        return true;
      }
      _clearFixCache();
      if (!context.mounted) return false;

      if (status == GpsRequirementStatus.permissionDenied &&
          !prePermissionNoticeShown) {
        prePermissionNoticeShown = true;
        final proceed = await _showPrePermissionNotice(context);
        if (!context.mounted) return false;
        if (proceed) {
          await Geolocator.requestPermission();
        }
        continue;
      }

      final action = await showDialog<_GpsDialogAction?>(
        context: context,
        barrierDismissible: false,
        builder: (ctx) {
          return AlertDialog(
            icon: Icon(
              Icons.location_on_rounded,
              size: 40,
              color: AppTheme.primary600,
            ),
            title: Text(
              'ต้องเปิด GPS / ตำแหน่ง',
              style: GoogleFonts.prompt(fontWeight: FontWeight.w700, fontSize: 18),
            ),
            content: SingleChildScrollView(
              child: Text(
                _messageFor(status),
                style: GoogleFonts.prompt(
                  fontSize: 15,
                  height: 1.45,
                  color: AppTheme.gray700,
                ),
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(ctx).pop(_GpsDialogAction.retry),
                child: Text(
                  'ลองอีกครั้ง',
                  style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
                ),
              ),
              FilledButton(
                onPressed: () =>
                    Navigator.of(ctx).pop(_GpsDialogAction.openSettings),
                style: FilledButton.styleFrom(backgroundColor: AppTheme.primary600),
                child: Text(
                  'เปิดการตั้งค่า',
                  style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
                ),
              ),
            ],
          );
        },
      );

      if (!context.mounted) return false;
      if (action == _GpsDialogAction.openSettings) {
        if (status == GpsRequirementStatus.locationServiceOff) {
          await Geolocator.openLocationSettings();
        } else {
          await Geolocator.openAppSettings();
        }
      }
    }
    return false;
  }

  static Future<bool> _showPrePermissionNotice(BuildContext context) async {
    final result = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) {
        final bodyStyle = GoogleFonts.prompt(
          fontSize: 15,
          height: 1.45,
          color: AppTheme.gray700,
        );
        return AlertDialog(
          icon: Icon(
            Icons.location_on_rounded,
            size: 40,
            color: AppTheme.primary600,
          ),
          title: Text(
            'ต้องอนุญาตตำแหน่ง',
            textAlign: TextAlign.center,
            style: GoogleFonts.prompt(fontWeight: FontWeight.w700, fontSize: 18),
          ),
          content: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.center,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  _mandatoryLine1,
                  textAlign: TextAlign.center,
                  style: bodyStyle,
                ),
                const SizedBox(height: 12),
                Text(
                  _mandatoryLine2,
                  textAlign: TextAlign.center,
                  style: bodyStyle,
                ),
                const SizedBox(height: 14),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: AppTheme.primary50,
                    borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                    border: Border.all(
                      color: AppTheme.primary600.withValues(alpha: 0.45),
                      width: 1.5,
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(
                            Icons.info_outline_rounded,
                            size: 20,
                            color: AppTheme.primary700,
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'ขั้นตอนถัดไป (สำคัญ)',
                              style: GoogleFonts.prompt(
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.primary800,
                                height: 1.3,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(
                        _permissionStepHint,
                        style: GoogleFonts.prompt(
                          fontSize: 14,
                          height: 1.45,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.gray800,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          actionsAlignment: MainAxisAlignment.center,
          actionsPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          actions: [
            FilledButton(
              onPressed: () => Navigator.of(ctx).pop(true),
              style: FilledButton.styleFrom(
                backgroundColor: AppTheme.primary600,
                minimumSize: const Size(200, 44),
              ),
              child: Text(
                'ทำงานต่อ',
                style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
              ),
            ),
          ],
        );
      },
    );
    return result == true;
  }

  static String _messageFor(GpsRequirementStatus status) {
    const cannotContinue = 'ไม่สามารถใช้งานแอปต่อได้จนกว่าจะเปิดตำแหน่ง\n\n';
    switch (status) {
      case GpsRequirementStatus.locationServiceOff:
        return '$cannotContinue'
            '$_mandatoryNotice\n\n'
            'โปรดเปิด GPS / บริการตำแหน่งในเครื่อง แล้วกด "ลองอีกครั้ง" '
            'หรือกด "เปิดการตั้งค่า"';
      case GpsRequirementStatus.permissionDenied:
        return '$cannotContinue'
            'คุณไม่อนุญาตให้แอปเข้าถึงตำแหน่ง\n\n'
            'กด "ลองอีกครั้ง" เพื่อแสดงคำขออนุญาตอีกครั้ง '
            'หรือเปิดสิทธิ์จากการตั้งค่าแอป';
      case GpsRequirementStatus.permissionDeniedForever:
        return '$cannotContinue'
            '$_mandatoryNotice\n\n'
            'การอนุญาตตำแหน่งถูกปิดถาวรสำหรับแอปนี้ '
            'โปรดเปิดสิทธิ์ตำแหน่งใน Settings → TES - WTMS';
      case GpsRequirementStatus.ok:
        return '';
    }
  }
}

enum _GpsDialogAction { retry, openSettings }
