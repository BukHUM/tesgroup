import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/collection/collection_photo_place_label.dart';
import 'package:flutterapp/collection/collection_photo_watermark.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';

/// เปิดกล้องและอัปโหลดรูปหลักฐานเก็บขน (ไม่ผ่านหน้าเลือก)
class CollectionPhotoCapture {
  CollectionPhotoCapture._();

  static final ImagePicker _picker = ImagePicker();

  /// เปิดกล้อง → อัปโหลด — คืน true ถ้าบันทึกสำเร็จ
  ///
  /// [onUploadPhaseStarted] / [onUploadPhaseEnded] เรียกหลังปิดกล้อง
  /// ระหว่าง watermark + อัปโหลด (ให้ UI โชว์ spinner)
  static Future<bool> captureAndUpload(
    BuildContext context, {
    required int transactionId,
    CollectionFlowApi? api,
    Position? cachedGps,
    VoidCallback? onUploadPhaseStarted,
    VoidCallback? onUploadPhaseEnded,
  }) async {
    final gpsBeforeCamera = await _resolveGps(cachedGps);

    final file = await _picker.pickImage(
      source: ImageSource.camera,
      imageQuality: 75,
    );
    if (file == null || !context.mounted) return false;

    onUploadPhaseStarted?.call();
    var uploadDialogOpen = false;
    if (context.mounted) {
      _showUploadDialog(context);
      uploadDialogOpen = true;
    }

    void dismissUploadDialog() {
      if (!uploadDialogOpen) return;
      if (context.mounted) {
        Navigator.of(context, rootNavigator: true).pop();
      }
      uploadDialogOpen = false;
    }

    final flowApi = api ?? CollectionFlowApi();
    try {
      var bytes = await file.readAsBytes();
      final gps = await _resolveGps(gpsBeforeCamera);

      if (gps != null) {
        final placeName = await _resolvePlaceName(gps.latitude, gps.longitude);
        try {
          bytes = await CollectionPhotoWatermark.burn(
            photoBytes: bytes,
            latitude: gps.latitude,
            longitude: gps.longitude,
            placeName: placeName,
          );
        } catch (e) {
          appDebugLog('collection photo watermark failed: $e');
        }
      }

      final envelope = await flowApi.savePhoto(
        transactionId,
        base64: base64Encode(bytes),
        latitude: gps?.latitude,
        longitude: gps?.longitude,
      );
      dismissUploadDialog();
      if (!context.mounted) return false;
      if (!envelope.success) {
        await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
        return false;
      }
      return true;
    } catch (e) {
      dismissUploadDialog();
      if (context.mounted) {
        await Services().alertOK(context, 'ผิดพลาด', e.toString());
      }
      return false;
    } finally {
      dismissUploadDialog();
      onUploadPhaseEnded?.call();
    }
  }

  static void _showUploadDialog(BuildContext context) {
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      useRootNavigator: true,
      builder: (ctx) {
        return PopScope(
          canPop: false,
          child: AlertDialog(
            content: Row(
              children: [
                const SizedBox(
                  width: 28,
                  height: 28,
                  child: CircularProgressIndicator(strokeWidth: 3),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Text(
                    'กำลังอัปโหลดรูป…',
                    style: AppTheme.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.gray800,
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  /// ดึงพิกัดก่อนเปิดกล้อง — ตอนอยู่ใน camera intent แอปถูก pause ทำให้ getCurrentPosition หลังถ่ายมักล้ม
  static Future<Position?> _resolveGps(Position? cached) async {
    if (cached != null) return cached;

    try {
      final quick = await GeoLocateServices().getPositionForCheckIn();
      if (quick.position != null) return quick.position;
    } catch (_) {
      // ลองวิธีถัดไป
    }

    return GpsRequirement.bestEffortPosition();
  }

  static Future<String?> _resolvePlaceName(double lat, double lng) async {
    try {
      final place = await GeoLocateServices()
          .getUserLocationName(lat, lng)
          .timeout(const Duration(seconds: 8));
      return CollectionPhotoPlaceLabel.fromPlacemark(place);
    } catch (e) {
      appDebugLog('collection photo place name failed: $e');
      return null;
    }
  }
}
