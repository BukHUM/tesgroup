import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_dtl_api.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_bluetooth.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_dialogs.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_duplicate.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';
import 'package:geolocator/geolocator.dart';

/// After QR scan: read scale, validate duplicate, save line.
class ScanQrBinScanFlow {
  ScanQrBinScanFlow({HosptransectionDtlApi? api})
      : _api = api ?? HosptransectionDtlApi();

  final HosptransectionDtlApi _api;

  /// true เมื่อ save API สำเร็จและได้รายการกลับมา (หรือ append newData)
  bool lastSaveSucceeded = false;

  String get lastErrorMessage => _api.lastErrorMessage;

  Future<List<HospTransectionModel>> confirmAndSave({
    required BuildContext context,
    required String qrcode,
    required List<HospTransectionModel> datas,
    required HospitalsModel parameters,
    required dynamic qrcodeCanOver,
    required Position posGPS,
    required BluetoothServices btServices,
    String? capturedWeightKg,
  }) async {
    lastSaveSucceeded = false;
    if (qrcode.isEmpty) {
      return datas;
    }

    var qtyWeight = capturedWeightKg?.trim() ?? '';

    if (qtyWeight.isEmpty) {
      if (MobileAppPolicy.useManualWeightEntry()) {
        qtyWeight = MobileTrainingMocks.defaultManualWeightKg;
      } else if (Services().runOnMobliePhone) {
        final connected = await btServices.ensureConnected(context);
        if (!connected) {
          if (context.mounted) {
            await Services().alertOK(
              context,
              'Blutooth!!!',
              'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!',
            );
          }
          return datas;
        }
        qtyWeight = ScanQrBinBluetooth.readWeight(btServices);
        if (qtyWeight.isEmpty) {
          qtyWeight = '0.00';
        }
      } else {
        qtyWeight = '111.11';
      }
    }

    if (ScanQrBinDuplicate.shouldBlockSave(qrcode, datas, qrcodeCanOver)) {
      if (context.mounted) {
        ScanQrBinDialogs.showDuplicateQr(context);
      }
      return datas;
    }

    var moveTo = 'hos';
    if (parameters.tankcar == 'Y' || qtyWeight == '0.00') {
      moveTo = 'car';
    }

    try {
      final value = await _api.save(
        context: context,
        qrcode: qrcode,
        qtyWeight: qtyWeight,
        moveTo: moveTo,
        isScan: true,
        parameters: parameters,
        gps: posGPS,
      );
      appDebugLog(
        'saveTransectionDTL: ok=${value != null} '
        'dataLen=${value?.jsonData is List ? (value!.jsonData as List).length : -1} '
        'err=${_api.lastErrorMessage}',
      );
      if (value == null) {
        if (context.mounted) {
          final msg = _api.lastErrorMessage.trim().isNotEmpty
              ? _api.lastErrorMessage
              : 'บันทึกน้ำหนักไม่สำเร็จ — ลองใหม่อีกครั้ง';
          await Services().alertOK(context, 'บันทึกไม่สำเร็จ', msg);
        }
        return datas;
      }

      if (value.jsonData is List) {
        final list = HospTransectionModel().toMyLIST(value.jsonData, null);
        if (list.isNotEmpty) {
          lastSaveSucceeded = true;
          return list;
        }
      }

      // Server คืน data ว่างแต่มีแถวใหม่ — ต่อท้าย list เดิม
      final created = value.newData;
      if (created != null &&
          created.id.isNotEmpty &&
          created.id != 'null' &&
          created.id != '0') {
        lastSaveSucceeded = true;
        return [...datas, created];
      }

      if (context.mounted) {
        await Services().alertOK(
          context,
          'บันทึกไม่สำเร็จ',
          'เซิร์ฟเวอร์ตอบสำเร็จแต่ไม่พบรายการน้ำหนัก — ลองโหลดหน้าใหม่',
        );
      }
    } catch (e) {
      appDebugLog('error!!! saveTransectionDTL(): $e');
      if (context.mounted) {
        await Services().alertOK(
          context,
          'บันทึกไม่สำเร็จ',
          'เกิดข้อผิดพลาดขณะบันทึกน้ำหนัก',
        );
      }
    }
    return datas;
  }
}
