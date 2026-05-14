import 'dart:async';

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
class GpsRequirement {
  GpsRequirement._();

  static Future<bool> _chain = Future.value(true);

  /// Returns [GpsRequirementStatus.ok] when location services are on and permission allows fixes.
  static Future<GpsRequirementStatus> evaluate() async {
    if (kIsWeb) return GpsRequirementStatus.ok;

    final serviceOn = await Geolocator.isLocationServiceEnabled();
    if (!serviceOn) return GpsRequirementStatus.locationServiceOff;

    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }

    if (permission == LocationPermission.deniedForever) {
      return GpsRequirementStatus.permissionDeniedForever;
    }
    if (permission == LocationPermission.denied) {
      return GpsRequirementStatus.permissionDenied;
    }

    return GpsRequirementStatus.ok;
  }

  /// Blocks with a non-dismissible dialog until location works or [context] is unmounted.
  static Future<bool> ensureEnabled(BuildContext context) {
    final ctx = context;
    _chain = _chain.then((_) async {
      if (!ctx.mounted) return false;
      return _ensureBody(ctx);
    }).catchError((Object? _, StackTrace? __) => false);
    return _chain;
  }

  static Future<bool> _ensureBody(BuildContext context) async {
    while (context.mounted) {
      final status = await evaluate();
      if (status == GpsRequirementStatus.ok) return true;
      if (!context.mounted) return false;

      final action = await showDialog<_GpsDialogAction?>(
        context: context,
        barrierDismissible: false,
        builder: (ctx) {
          return AlertDialog(
            title: Text(
              'ต้องเปิด GPS / ตำแหน่ง',
              style: GoogleFonts.prompt(fontWeight: FontWeight.w700, fontSize: 18),
            ),
            content: SingleChildScrollView(
              child: Text(
                _messageFor(status),
                style: GoogleFonts.prompt(fontSize: 15, height: 1.4, color: AppTheme.gray700),
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(ctx).pop(_GpsDialogAction.retry),
                child: Text('ลองอีกครั้ง', style: GoogleFonts.prompt(fontWeight: FontWeight.w600)),
              ),
              FilledButton(
                onPressed: () => Navigator.of(ctx).pop(_GpsDialogAction.openSettings),
                style: FilledButton.styleFrom(backgroundColor: AppTheme.primary600),
                child: Text('เปิดการตั้งค่า', style: GoogleFonts.prompt(fontWeight: FontWeight.w600)),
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

  static String _messageFor(GpsRequirementStatus status) {
    switch (status) {
      case GpsRequirementStatus.locationServiceOff:
        return 'ระบบต้องใช้ตำแหน่งเพื่อทำงาน\n'
            'โปรดเปิด GPS / บริการตำแหน่งในเครื่อง แล้วกด "ลองอีกครั้ง"\n'
            'หรือกด "เปิดการตั้งค่า" เพื่อไปที่เมนูตำแหน่งของระบบ';
      case GpsRequirementStatus.permissionDenied:
        return 'แอปยังไม่ได้รับอนุญาตให้เข้าถึงตำแหน่ง\n'
            'โปรดอนุญาตเมื่อระบบถาม หรือเปิดจากการตั้งค่าแอป';
      case GpsRequirementStatus.permissionDeniedForever:
        return 'การอนุญาตตำแหน่งถูกปิดถาวรสำหรับแอปนี้\n'
            'โปรดเปิดสิทธิ์ตำแหน่งในการตั้งค่าแอป (Settings)';
      case GpsRequirementStatus.ok:
        return '';
    }
  }
}

enum _GpsDialogAction { retry, openSettings }
