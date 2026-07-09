import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:image_picker/image_picker.dart';

/// เปิดกล้องและอัปโหลดรูปหลักฐานเก็บขน (ไม่ผ่านหน้าเลือก)
class CollectionPhotoCapture {
  CollectionPhotoCapture._();

  static final ImagePicker _picker = ImagePicker();

  /// เปิดกล้อง → อัปโหลด — คืน true ถ้าบันทึกสำเร็จ
  static Future<bool> captureAndUpload(
    BuildContext context, {
    required int transactionId,
    CollectionFlowApi? api,
  }) async {
    final file = await _picker.pickImage(
      source: ImageSource.camera,
      imageQuality: 75,
    );
    if (file == null || !context.mounted) return false;

    final flowApi = api ?? CollectionFlowApi();
    try {
      final bytes = await file.readAsBytes();
      double? lat;
      double? lng;
      try {
        final gps = await GeoLocateServices().getUserLocation();
        lat = gps.latitude;
        lng = gps.longitude;
      } catch (_) {
        // อัปโหลดรูปได้แม้ไม่มี GPS
      }
      final envelope = await flowApi.savePhoto(
        transactionId,
        base64: base64Encode(bytes),
        latitude: lat,
        longitude: lng,
      );
      if (!context.mounted) return false;
      if (!envelope.success) {
        await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
        return false;
      }
      return true;
    } catch (e) {
      if (context.mounted) {
        await Services().alertOK(context, 'ผิดพลาด', e.toString());
      }
      return false;
    }
  }
}
