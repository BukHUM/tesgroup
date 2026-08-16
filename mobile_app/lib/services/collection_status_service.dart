import 'package:flutter/material.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/services/line_departure_api.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/utils/hospital_proximity.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// เช็คอิน / เช็คเอาท์ ตาม docs/MOBILE_COLLECTION_STATUS.md
class CollectionStatusService {
  CollectionStatusService._();
  static final CollectionStatusService instance = CollectionStatusService._();

  Future<StatusActionResult> checkInAtHospital({
    required BuildContext context,
    required String transactionId,
    required String hospitalName,
    required String hospitalLat,
    required String hospitalLng,
    dynamic userinfo,
  }) async {
    if (MobileAppPolicy.shouldEnforceGps(userinfo)) {
      final gpsOk = await GpsRequirement.ensureEnabled(
        context,
        reuseRecentOk: true,
      );
      if (!gpsOk) {
        return StatusActionResult.failed('ต้องเปิด GPS ก่อนเช็คอิน');
      }
    }

    final fallbackLat = double.tryParse(hospitalLat.trim());
    final fallbackLng = double.tryParse(hospitalLng.trim());
    double? lat;
    double? lng;
    try {
      final pos = (await GeoLocateServices().getPositionForCheckIn()).position;
      if (pos == null) {
        throw StateError('no position');
      }
      lat = pos.latitude;
      lng = pos.longitude;

      if (!MobileAppPolicy.bypassHospitalProximity(userinfo)) {
        final proximity = HospitalProximity.evaluateFromPosition(
          position: pos,
          hosLat: hospitalLat,
          hosLng: hospitalLng,
        );
        if (!proximity.within) {
          return StatusActionResult.failed(proximity.userMessage);
        }
      }
    } catch (_) {
      if (MobileAppPolicy.bypassGps(userinfo) &&
          fallbackLat != null &&
          fallbackLng != null &&
          !(fallbackLat == 0 && fallbackLng == 0)) {
        lat = fallbackLat;
        lng = fallbackLng;
      } else {
        return StatusActionResult.failed('ไม่สามารถอ่านตำแหน่ง GPS ได้');
      }
    }

    final body = await LineDepartureApi.checkIn(
      transactionId: transactionId,
      latitude: lat,
      longitude: lng,
    );

    if (body == null) {
      return StatusActionResult.failed('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์');
    }
    if (body['queued'] == true) {
      return StatusActionResult.ok(
        title: 'รอส่ง',
        message: body['message']?.toString() ??
            'บันทึกชั่วคราวในเครื่อง — จะส่งเมื่อมีอินเทอร์เน็ต',
      );
    }
    if (body['fnsuccess']?.toString() != 'true') {
      return StatusActionResult.failed(
        body['message']?.toString() ?? 'เช็คอินไม่สำเร็จ',
      );
    }

    if (DriverLocationTrackService.instance.isTrackingTransaction(transactionId)) {
      DriverLocationTrackService.instance.stop();
    }

    return StatusActionResult.ok(
      title: 'เช็คอินแล้ว',
      message: body['message']?.toString() ?? 'บันทึกถึง $hospitalName แล้ว',
    );
  }

  Future<StatusActionResult> checkOutFromHospital({
    required BuildContext context,
    required String transactionId,
    required String hospitalName,
  }) async {
    final body = await LineDepartureApi.checkOut(transactionId: transactionId);

    if (body == null) {
      return StatusActionResult.failed('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์');
    }
    if (body['queued'] == true) {
      return StatusActionResult.ok(
        title: 'รอส่ง',
        message: body['message']?.toString() ??
            'บันทึกชั่วคราวในเครื่อง — จะส่งเมื่อมีอินเทอร์เน็ต',
      );
    }
    if (body['fnsuccess']?.toString() != 'true') {
      return StatusActionResult.failed(
        body['message']?.toString() ?? 'เช็คเอาท์ไม่สำเร็จ',
      );
    }

    DriverLocationTrackService.instance.stop();

    final lineSent = body['line_sent'] == true || body['line_sent']?.toString() == 'true';
    var msg = body['message']?.toString() ?? 'จบงานที่ $hospitalName แล้ว';
    if (MobileAppPolicy.showLineCustomerNotices()) {
      if (!lineSent) {
        msg += '\n\n(ลูกค้าอาจยังไม่ได้รับ LINE ประเมิน)';
      } else {
        msg += '\n\nส่ง LINE ประเมินให้ลูกค้าแล้ว';
      }
    }

    return StatusActionResult.ok(title: 'เช็คเอาท์แล้ว', message: msg);
  }
}

class StatusActionResult {
  StatusActionResult._({required this.ok, this.title, this.message, this.errorMessage});

  final bool ok;
  final String? title;
  final String? message;
  final String? errorMessage;

  factory StatusActionResult.ok({required String title, required String message}) {
    return StatusActionResult._(ok: true, title: title, message: message);
  }

  factory StatusActionResult.failed(String message) {
    return StatusActionResult._(ok: false, errorMessage: message);
  }
}
