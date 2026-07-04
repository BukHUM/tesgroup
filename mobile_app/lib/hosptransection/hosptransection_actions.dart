import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/documents/imagesdoca5/imagesdoca5.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_list_loader.dart';
import 'package:flutterapp/hosptransection/hosptransection_tank_change_host.dart';
import 'package:flutterapp/hosptransection/hosptransection_session.dart';
import 'package:flutterapp/hosptransection/hosptransection_qr_validation.dart';
import 'package:flutterapp/hosptransection/hosptransection_weigh_dialog.dart';
import 'package:flutterapp/hosptransection/hosptransectionenterdata.page.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_bluetooth.dart';
import 'package:flutterapp/hosptransection/bluetooth_permission.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/hosptransection/weigh_flow_log.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// Scan, save, delete, and navigation for the weight entry screen.
class HosptransectionActions {
  HosptransectionActions({
    required this.context,
    required this.parameters,
    required this.session,
    required this.scanQrBin,
    required this.onChanged,
    required this.isMounted,
    HosptransectionListLoader? loader,
  }) : loader = loader ?? HosptransectionListLoader();

  final BuildContext context;
  final HospitalsModel parameters;
  final HosptransectionSession session;
  final ScanQrBin scanQrBin;
  final VoidCallback onChanged;
  final bool Function() isMounted;
  final HosptransectionListLoader loader;

  /// Returns `true` if the page should pop (load failed / unauthorized).
  Future<bool> loadList() async {
    try {
      final result = await loader.load(context, parameters);
      if (!isMounted()) return false;
      if (result == null) {
        return true;
      }
      loader.applyToSession(session, result);
      session.isLoading = false;
      onChanged();
      return false;
    } catch (e) {
      appDebugLog('Error!!! loadList(): $e');
      if (isMounted()) {
        session.isLoading = false;
        onChanged();
      }
      return false;
    }
  }

  Future<void> changeTankToCar(HospTransectionModel dt) async {
    final host = HosptransectionTankChangeHost(
      parameters: parameters,
      resultTransectionEMP: session.resultTransectionEMP,
    );
    final value = await HospTransctionCtrl().saveTankChangeToCAR(
      context,
      host,
      dt,
    );
    if (!isMounted()) return;
    if (value != null) {
      session.applyList(value);
    }
    onChanged();
    if (!context.mounted) return;
    Services().flushBarAlert(
      context,
      'เคลื่อนย้ายถัง',
      'เปลี่ยนการเคลื่อนย้ายถัง เรียบร้อยแล้ว',
      5,
      true,
    );
  }

  void deleteTransection(HospTransectionModel data) {
    if (session.sign > 1) {
      Services().flushBarAlert(
        context,
        'ผิดพลาด!!!',
        'เนื่องจากลงลายเซ็นต์แล้ว จึงไม่สามารถลบรายการได้!!!',
        10,
        true,
      );
      return;
    }
    Services()
        .showDialogConfirm(
      context,
      'ลบข้อมูล',
      'ยืนยันลบข้อมูลนี้หรือไม่ !!!\nลบน้ำหนักถัง+ขยะ ${data.tankwasteweight} กก.',
    )
        .then((value) {
      if (value != true || !isMounted()) return;
      HospTransctionCtrl()
          .deleteAndinsertTransectionDTL(
        context,
        data.transectionid,
        data.seq,
        data.qrcode,
      )
          .then((res) {
        if (!isMounted()) return;
        if (res != null) {
          session.applyList(res);
        }
        onChanged();
      });
    });
  }

  Future<void> saveNoData() async {
    if (session.isSavingNoData || session.posGPS == null) return;
    session.isSavingNoData = true;
    onChanged();
    try {
      await scanQrBin.saveTransectionDTL(
        context,
        'no-data-continue-save',
        '0.00',
        '',
        false,
        parameters,
        session.posGPS!,
      );
      if (!isMounted()) return;
      session.isLoading = true;
      onChanged();
      final shouldPop = await loadList();
      if (shouldPop && context.mounted) {
        Navigator.of(context).pop();
      }
    } catch (e) {
      appDebugLog('saveNoData: $e');
    } finally {
      if (isMounted()) {
        session.isSavingNoData = false;
        onChanged();
      }
    }
  }

  void openPrintDocuments() {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => ImagesDocA5Page(
          docno: parameters.id,
          docname: 'doc011,doc012',
        ),
      ),
    );
  }

  Future<void> openScanQr() async {
    weighFlowLog('openScanQr.start', 'sign=${session.sign} gps=${session.posGPS != null}');

    if (session.sign > 1) {
      weighFlowLog('openScanQr.blocked', 'signed');
      Services().flushBarAlert(
        context,
        'คำเตือน!!!',
        'เนื่องจากลงลายเซ็นต์แล้ว!!! รายการนี้จึงทำรายการ ไม่ได้อีก!!!',
        15,
        true,
      );
      return;
    }

    if (session.posGPS == null) {
      weighFlowLog('openScanQr.gps_fetch');
      await _runBusyOverlay(
        message: 'กำลังหาตำแหน่ง GPS…',
        task: refreshGps,
      );
    }
    if (!isMounted()) {
      weighFlowLog('openScanQr.abort', 'unmounted_after_gps');
      return;
    }
    if (session.posGPS == null) {
      weighFlowLog('openScanQr.gps_missing');
      await Services().alertOK(
        context,
        'GPS ไม่พร้อม',
        'ไม่พบตำแหน่ง GPS — เปิดบริการตำแหน่งแล้วลองใหม่',
      );
      return;
    }

    try {
      await _runWeighTankLoop();
    } catch (e, st) {
      weighFlowLog('openScanQr.error', e);
      appDebugLog('openScanQr failed: $e\n$st');
      if (!isMounted()) return;
      await Services().alertOK(
        context,
        'ผิดพลาด',
        'ไม่สามารถเริ่มชั่งน้ำหนักได้ — ลองใหม่อีกครั้ง',
      );
    }
  }

  /// สแกน QR → ชั่ง → ยืนยัน → บันทึก (ทำซ้ำได้ถ้ามีถังถัดไป)
  Future<void> _runWeighTankLoop() async {
    while (isMounted()) {
      weighFlowLog('weigh_loop.scan_start');
      final qr = await scanQrBin.scan(context, session.datas, parameters);
      if (!isMounted()) return;
      if (qr.isEmpty) {
        weighFlowLog('weigh_loop.scan_cancelled');
        return;
      }

      final qrError = _validateQrOnSite(qr);
      if (qrError != null) {
        weighFlowLog('weigh_loop.qr_invalid', qrError);
        if (!context.mounted) return;
        Services().flushBarAlert(
          context,
          'QR ไม่ผ่าน',
          qrError,
          12,
          true,
        );
        await Services().alertOK(context, 'คิวอาร์โค้ดผิดพลาด!!!', qrError);
        continue;
      }
      weighFlowLog('weigh_loop.qr_ok', qr);
      if (!context.mounted) return;
      final qrOkTitle = MobileAppPolicy.skipHospitalTankQrCheck()
          ? 'QR ผ่าน (โหมดทดสอบ)'
          : 'QR ผ่าน';
      Services().flushBarAlert(
        context,
        qrOkTitle,
        'ถัง $qr — วางบนเครื่องชั่งแล้วรอน้ำหนักนิ่ง',
        8,
        false,
      );

      String? weight;
      while (isMounted()) {
        weight = await _readScaleWeightAfterScan();
        if (weight != null) break;
        if (!isMounted() || !context.mounted) return;
        final retry = await Services().showDialogConfirm(
          context,
          'อ่านน้ำหนักไม่สำเร็จ',
          'ลองอ่านน้ำหนักอีกครั้ง (ถังเดิม $qr) หรือยกเลิก?',
        );
        if (retry != true) {
          weighFlowLog('weigh_loop.weight_retry_declined');
          return;
        }
        weighFlowLog('weigh_loop.weight_retry');
      }
      if (!isMounted() || weight == null) return;

      final weightLabel = Services().fnnum(weight, 2);
      final confirmed = await showConfirmWeighDialog(
        context,
        qrCode: qr,
        weightKg: weightLabel,
      );
      if (!confirmed || !isMounted()) {
        weighFlowLog('weigh_loop.confirm_cancelled');
        return;
      }

      final saved = await _saveTankWeigh(qr, weight);
      if (!saved || !isMounted()) return;

      weighFlowLog('weigh_loop.saved', qr);
      if (!context.mounted) return;
      Services().flushBarAlert(
        context,
        'บันทึกแล้ว',
        'ถัง $qr น้ำหนัก $weightLabel กก.',
        6,
        false,
      );
      final next = await showWeighNextTankDialog(context);
      if (!next || !isMounted()) return;
    }
  }

  /// หลังสแกน QR — เชื่อมเครื่องชั่งและรอน้ำหนักนิ่ง
  Future<String?> _readScaleWeightAfterScan() async {
    if (!Services().runOnMobliePhone) {
      weighFlowLog('weigh_loop.mock_weight', '111.11');
      return '111.11';
    }

    if (!await BluetoothPermission.ensureGranted()) {
      weighFlowLog('weigh_loop.bt_permission_denied');
      if (context.mounted) {
        await Services().alertOK(
          context,
          'สิทธิ์ Bluetooth',
          'แอปต้องได้รับอนุญาต Bluetooth (เชื่อมอุปกรณ์ใกล้เคียง) จึงจะอ่านน้ำหนักจากเครื่องชั่งได้',
        );
      }
      return null;
    }

    var connected = false;
    await _runBusyOverlay(
      message: 'วางถังบนเครื่องชั่ง…\nกำลังเชื่อมต่อและอ่านน้ำหนัก',
      task: () async {
        connected = await scanQrBin.btSevices.ensureConnected(context);
      },
    );
    if (!isMounted()) return null;
    if (!connected) {
      if (kDebugMode) {
        weighFlowLog('weigh_loop.mock_weight_debug', 'BT unavailable');
        if (context.mounted) {
          Services().flushBarAlert(
            context,
            'โหมดทดสอบ',
            'เชื่อมต่อเครื่องชั่งไม่ได้ — ใช้น้ำหนักจำลอง 111.11 กก.',
            10,
            false,
          );
        }
        return '111.11';
      }
      await Services().alertOK(
        context,
        'เชื่อมต่อเครื่องชั่งไม่ได้',
        'ตรวจสอบ Bluetooth (HC-05 / TES-GROUP) แล้วลองใหม่',
      );
      return null;
    }

    final weight = await ScanQrBinBluetooth.waitForWeight(
      scanQrBin.btSevices,
      timeout: const Duration(seconds: 8),
    );
    if ((double.tryParse(weight) ?? 0) <= 0) {
      if (!isMounted()) return null;
      await Services().alertOK(
        context,
        'น้ำหนักไม่ถูกต้อง',
        'วางถังบนเครื่องชั่งให้ครบ รอให้น้ำหนักนิ่งแล้วลองใหม่',
      );
      return null;
    }
    weighFlowLog('weigh_loop.weight_ok', weight);
    return weight;
  }

  Future<bool> _saveTankWeigh(String qr, String weightKg) async {
    if (session.posGPS == null) {
      await Services().alertOK(
        context,
        'GPS ไม่พร้อม',
        'ไม่พบตำแหน่ง GPS — ไม่สามารถบันทึกน้ำหนักได้',
      );
      return false;
    }

    final res = await scanQrBin.subScanConfirm(
      context,
      qr,
      session.datas,
      parameters,
      session.qrcodecanover,
      session.posGPS!,
      capturedWeightKg: weightKg,
    );
    if (!isMounted()) return false;
    session.applyList(res);
    onChanged();
    return true;
  }

  /// คืนข้อความ error ถ้า QR ไม่ผ่าน — null = ใช้ได้
  String? _validateQrOnSite(String qrCode) {
    if (MobileAppPolicy.skipHospitalTankQrCheck()) {
      weighFlowLog('weigh_loop.qr_skip_check', qrCode);
      return null;
    }

    final tanks = session.tankhos
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    return validateQrOnSite(
      qrCode: qrCode,
      tankhos: tanks,
      zoneid: parameters.zoneid,
      tankcar: parameters.tankcar,
    );
  }

  Future<void> _runBusyOverlay({
    required String message,
    required Future<void> Function() task,
  }) async {
    if (!isMounted()) {
      await task();
      return;
    }

    showDialog<void>(
      context: context,
      barrierDismissible: false,
      useRootNavigator: true,
      builder: (ctx) => PopScope(
        canPop: false,
        child: Center(
          child: Card(
            margin: const EdgeInsets.all(32),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const CircularProgressIndicator(),
                  const SizedBox(height: 16),
                  Text(
                    message,
                    style: AppTheme.prompt(fontWeight: FontWeight.w600),
                    textAlign: TextAlign.center,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
    await Future<void>.delayed(Duration.zero);

    try {
      await task();
    } finally {
      if (isMounted() && context.mounted) {
        final nav = Navigator.of(context, rootNavigator: true);
        if (nav.canPop()) {
          nav.pop();
        }
      }
    }
  }

  void checkQRcodeOnSite(String qrCode) {
    final error = _validateQrOnSite(qrCode);
    if (error != null) {
      Services().alertOK(
        context,
        'คิวอาร์โค้ดผิดพลาด!!!',
        error,
      );
      return;
    }
    subScanQrCode(qrCode);
  }

  void subScanQrCode(String qrCode) {
    if (session.posGPS == null) {
      unawaited(
        Services().alertOK(
          context,
          'GPS ไม่พร้อม',
          'ไม่พบตำแหน่ง GPS — ไม่สามารถบันทึกน้ำหนักได้',
        ),
      );
      return;
    }
    scanQrBin
        .subScanConfirm(
      context,
      qrCode,
      session.datas,
      parameters,
      session.qrcodecanover,
      session.posGPS!,
    )
        .then((res) {
      if (!isMounted()) return;
      session.applyList(res);
      onChanged();
    });
  }

  void gotoEnterDataPage() {
    if (session.posGPS == null) return;
    Navigator.of(context)
        .push<List<HospTransectionModel>>(
      MaterialPageRoute(
        builder: (_) => HospTransectionEnterData(
          parameters: parameters,
          datas: session.datas,
          qrcodecanover: session.qrcodecanover,
          posGPS: session.posGPS!,
          btSevices: scanQrBin.btSevices,
        ),
      ),
    )
        .then((value) {
      if (!isMounted() || value == null) return;
      session.applyList(value);
      onChanged();
    });
  }

  Future<void> refreshGps() async {
    try {
      session.posGPS = await GeoLocateServices().getUserLocation();
    } catch (_) {
      if (!isMounted()) return;
      Services().flushBarAlert(
        context,
        'GPS error!!!',
        'ไม่สามารถค้นหาตำแหน่งของคุณได้!!!',
        15,
        true,
      );
    }
  }
}
