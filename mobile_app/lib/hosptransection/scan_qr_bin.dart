import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_dtl_api.dart';
import 'package:flutterapp/hosptransection/hosptransection_save_result.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_bluetooth.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_dialogs.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_scan_flow.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:geolocator/geolocator.dart';

export 'hosptransection_save_result.dart';

/// QR scan + Bluetooth scale + save transaction detail line.
class ScanQrBin {
  BluetoothServices btSevices = BluetoothServices();

  final HosptransectionDtlApi _dtlApi = HosptransectionDtlApi();
  final ScanQrBinScanFlow _scanFlow = ScanQrBinScanFlow();

  void initStateBluetooth(BuildContext context) {
    btSevices.initState(context);
  }

  Future<String> scan(
    BuildContext context,
    List<HospTransectionModel> datas,
    HospitalsModel widgetParameter,
  ) async {
    try {
      final result = await scanBarcodeOrQrPreferringMock(
        context,
        mockCode: MobileTrainingMocks.weighBinQr,
        toastLabel: 'ถังขยะ',
        fallbackWhenEmpty: MobileTrainingMocks.weighBinQr,
      );
      return result?.trim() ?? '';
    } catch (e) {
      appDebugLog('Error scan: $e');
      return '';
    }
  }

  String getDataFromBluetooth() {
    return ScanQrBinBluetooth.readWeight(btSevices);
  }

  Future<List<HospTransectionModel>> subScanConfirm(
    dynamic context,
    String qrcode,
    List<HospTransectionModel> datas,
    HospitalsModel widgetParameter,
    dynamic qrcodecanover,
    Position posGPS, {
    String? capturedWeightKg,
  }) {
    return _scanFlow.confirmAndSave(
      context: context as BuildContext,
      qrcode: qrcode,
      datas: datas,
      parameters: widgetParameter,
      qrcodeCanOver: qrcodecanover,
      posGPS: posGPS,
      btServices: btSevices,
      capturedWeightKg: capturedWeightKg,
    );
  }

  bool get lastSaveSucceeded => _scanFlow.lastSaveSucceeded;

  String get lastSaveErrorMessage => _scanFlow.lastErrorMessage;

  void showDialogQrCodeError(dynamic context) {
    ScanQrBinDialogs.showDuplicateQr(context as BuildContext);
  }

  Future<bool> showDialogConfirmEnterDATA(
    dynamic context,
    String title,
    String content,
  ) {
    return ScanQrBinDialogs.confirmSave(context as BuildContext, title, content);
  }

  Future<SaveTransectionDTLModel?> saveTransectionDTL(
    dynamic context,
    String qrcode,
    String qtyWeight,
    String moveTo,
    bool isScan,
    HospitalsModel widgetParameter,
    Position gps,
  ) {
    return _dtlApi.save(
      context: context as BuildContext,
      qrcode: qrcode,
      qtyWeight: qtyWeight,
      moveTo: moveTo,
      isScan: isScan,
      parameters: widgetParameter,
      gps: gps,
    );
  }
}
