import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/documents/imagesdoca5/imagesdoca5.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bag_weigh_page.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_list_loader.dart';
import 'package:flutterapp/hosptransection/hosptransection_tank_change_host.dart';
import 'package:flutterapp/hosptransection/hosptransection_session.dart';
import 'package:flutterapp/hosptransection/hosptransection_qr_validation.dart';
import 'package:flutterapp/hosptransection/hosptransection_weigh_dialog.dart';
import 'package:flutterapp/hosptransection/hosptransection_weigh_live_screen.dart';
import 'package:flutterapp/hosptransection/hosptransectionenterdata.page.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/hosptransection/bluetooth_permission.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/hosptransection/weigh_flow_log.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';

/// โหมดอ่านน้ำหนักก่อนเปิดหน้าจอชั่ง real-time
class ScaleWeighSession {
  const ScaleWeighSession({
    required this.useLiveBluetooth,
    this.mockWeightKg,
    this.manualEntry = false,
  });

  final bool useLiveBluetooth;
  final String? mockWeightKg;
  /// Training mode — user types kg instead of Bluetooth scale.
  final bool manualEntry;
}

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

  bool _isTesSigned(HosptransectionSession session) {
    final t = session.resultTransectionEMP.tessign.trim();
    return t.isNotEmpty && t != '-';
  }

  void deleteTransection(HospTransectionModel data) {
    if (session.sign > 1 || _isTesSigned(session)) {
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

    if (session.sign > 1 || _isTesSigned(session)) {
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
      weighFlowLog(
        'openScanQr.gps_fetch',
        'sim=${MobileAppPolicy.useSimulatedGpsLocation()} '
            'bypass=${MobileAppPolicy.bypassGps()}',
      );
      if (MobileAppPolicy.useSimulatedGpsLocation()) {
        session.posGPS = GeoLocateServices.demoBangkokPosition();
      } else {
        await _runBusyOverlay(
          message: 'กำลังหาตำแหน่ง GPS…',
          task: refreshGps,
        );
      }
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
      if (TransactionCollectionMode.isBagOnly(parameters.tankcar)) {
        await _openBagWeighFlow();
      } else {
        await _runWeighTankLoop();
      }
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

  Future<void> _openBagWeighFlow() async {
    weighFlowLog('openBagWeigh.start');
    if (!isMounted() || !context.mounted) return;

    final scaleSession = await _prepareScaleSession();
    if (scaleSession == null || !isMounted() || !context.mounted) {
      weighFlowLog('openBagWeigh.scale_session_aborted');
      return;
    }

    final lines = await Navigator.of(context).push<List<HospTransectionModel>>(
      MaterialPageRoute(
        builder: (_) => BagWeighPage(
          parameters: parameters,
          btServices: scanQrBin.btSevices,
          scaleSession: scaleSession,
          existingLines: session.datas,
        ),
      ),
    );
    if (!isMounted()) return;
    if (lines == null) {
      weighFlowLog('openBagWeigh.cancelled');
      return;
    }
    if (lines.isEmpty) {
      weighFlowLog('openBagWeigh.empty');
      return;
    }

    session.applyList(lines);
    onChanged();
    weighFlowLog('openBagWeigh.saved', '${lines.length} lines');
    if (!context.mounted) return;
    Services().flushBarAlert(
      context,
      'บันทึกแล้ว',
      'ถุงติดเชื้อ ${Services().fnnum(session.totalWasteWeight, 2)} กก.',
      6,
      false,
    );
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
        weighFlowWarn(
          'weigh_loop.qr_rejected',
          qrError,
          extra: _weighQrLogContext(qr: qr, reason: qrError),
        );
        if (!context.mounted) return;
        Services().flushBarAlert(
          context,
          'QR ไม่ผ่าน',
          qrError,
          12,
          true,
        );
        await Services().alertOK(context, 'คิวอาร์โค้ดผิดพลาด!!!', qrError);
        if (!context.mounted) return;
        final retry = await Services().showDialogConfirm(
          context,
          'สแกนใหม่หรือไม่?',
          '$qrError\n\nกด「ตกลง」เพื่อสแกนใหม่ หรือ「ยกเลิก」เพื่อออกจากขั้นชั่งน้ำหนัก',
        );
        if (retry != true) {
          weighFlowLog('weigh_loop.qr_rejected_exit', qr);
          return;
        }
        weighFlowLog('weigh_loop.qr_retry', qr);
        continue;
      }
      weighFlowLog('weigh_loop.qr_ok', qr);
      if (!context.mounted) return;

      ScaleWeighSession? scaleSession;
      while (isMounted()) {
        scaleSession = await _prepareScaleSession();
        if (scaleSession != null) break;
        if (!isMounted() || !context.mounted) return;
        final retry = await Services().showDialogConfirm(
          context,
          'เชื่อมต่อเครื่องชั่งไม่สำเร็จ',
          'ลองเชื่อมต่อ Bluetooth อีกครั้ง (ถัง $qr) หรือยกเลิก?',
        );
        if (retry != true) {
          weighFlowLog('weigh_loop.scale_retry_declined');
          return;
        }
        weighFlowLog('weigh_loop.scale_retry');
      }
      if (!isMounted() || scaleSession == null) return;

      final weight = await showWeighLiveScreen(
        context,
        qrCode: qr,
        btServices: scanQrBin.btSevices,
        useLiveBluetooth: scaleSession.useLiveBluetooth,
        mockWeightKg: scaleSession.mockWeightKg,
        manualEntry: scaleSession.manualEntry,
      );
      if (!isMounted()) return;
      if (weight == null || weight.isEmpty) {
        weighFlowLog('weigh_loop.live_cancelled');
        return;
      }
      if ((double.tryParse(weight) ?? 0) <= 0) {
        if (context.mounted) {
          await Services().alertOK(
            context,
            'น้ำหนักไม่ถูกต้อง',
            'น้ำหนักต้องมากกว่า 0 กก.',
          );
        }
        continue;
      }
      weighFlowLog('weigh_loop.weight_ok', weight);

      final weightLabel = Services().fnnum(weight, 2);
      final saved = await _saveTankWeigh(qr, weight);
      if (!saved || !isMounted()) return;

      weighFlowLog('weigh_loop.saved', qr);
      if (!context.mounted) return;
      // ไม่ใช้ flushBarAlert — จะซ้อน sheet กับ dialog ด้านล่าง / เคยโชว์แดง「ไม่สำเร็จ」ผิด
      final next = await showWeighNextTankDialog(
        context,
        detailLine: 'ถัง $qr · $weightLabel กก.',
      );
      if (!next || !isMounted()) return;
    }
  }

  /// เตรียมเชื่อมต่อเครื่องชั่งก่อนเปิดหน้าจอ real-time
  Future<ScaleWeighSession?> _prepareScaleSession() async {
    if (MobileAppPolicy.useManualWeightEntry()) {
      weighFlowLog('weigh_loop.manual_entry_training');
      return const ScaleWeighSession(
        useLiveBluetooth: false,
        manualEntry: true,
        mockWeightKg: MobileTrainingMocks.defaultManualWeightKg,
      );
    }

    if (!Services().runOnMobliePhone) {
      weighFlowLog('weigh_loop.mock_weight', '111.11');
      return const ScaleWeighSession(
        useLiveBluetooth: false,
        mockWeightKg: '111.11',
      );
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
      message: 'กำลังเชื่อมต่อเครื่องชั่ง…\nวางถังบนเครื่องชั่งเมื่อพร้อม',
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
            'เชื่อมต่อเครื่องชั่งไม่ได้ — ใช้น้ำหนักจำลอง',
            8,
            false,
          );
        }
        return const ScaleWeighSession(
          useLiveBluetooth: false,
          mockWeightKg: '111.11',
        );
      }
      await Services().alertOK(
        context,
        'เชื่อมต่อเครื่องชั่งไม่ได้',
        'ตรวจสอบ Bluetooth (HC-05 / TES-GROUP) แล้วลองใหม่',
      );
      return null;
    }

    weighFlowLog('weigh_loop.bt_connected');
    return const ScaleWeighSession(useLiveBluetooth: true);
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
    if (!scanQrBin.lastSaveSucceeded) {
      weighFlowWarn(
        'weigh_loop.save_failed',
        scanQrBin.lastSaveErrorMessage,
      );
      return false;
    }
    session.applyList(res);
    onChanged();
    return true;
  }

  /// คืนข้อความ error ถ้า QR ไม่ผ่าน — null = ใช้ได้
  String? _validateQrOnSite(String qrCode) {
    if (MobileAppPolicy.bypassHardwareScan() ||
        MobileAppPolicy.skipHospitalTankQrCheck()) {
      weighFlowLog(
        'weigh_loop.qr_skip_check',
        qrCode,
        'I',
        _weighQrLogContext(qr: qrCode),
      );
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

  Map<String, dynamic> _weighQrLogContext({
    required String qr,
    String? reason,
  }) {
    final knownQr = <String>[];
    for (final row in session.tankhos) {
      if (row is! Map) continue;
      final code = row['qr']?.toString() ?? '';
      if (code.isNotEmpty) {
        knownQr.add(code);
      }
    }

    return {
      'qr': qr,
      if (reason != null && reason.isNotEmpty) 'reason': reason,
      'transaction_id': parameters.id,
      'hospital_id': parameters.hospitalid,
      'hospital_name': parameters.hospitalname,
      'tankcar': parameters.tankcar,
      'zone_id': parameters.zoneid,
      'skip_hospital_tank_qr_check':
          MobileAppPolicy.skipHospitalTankQrCheck(),
      'tank_hos_count': session.tankhos.length,
      if (knownQr.isNotEmpty) 'tank_hos_qr_sample': knownQr.take(8).toList(),
    };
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
      await task().timeout(const Duration(seconds: 25));
    } on TimeoutException {
      weighFlowWarn('busy_overlay.timeout', message);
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
      session.posGPS =
          await GeoLocateServices().resolveUserLocation();
    } catch (_) {
      if (MobileAppPolicy.useSimulatedGpsLocation()) {
        session.posGPS = GeoLocateServices.demoBangkokPosition();
        return;
      }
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
