import 'package:flutter/material.dart';
import 'package:flutterapp/documents/imagesdoca5/imagesdoca5.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_list_loader.dart';
import 'package:flutterapp/hosptransection/hosptransection_tank_change_host.dart';
import 'package:flutterapp/hosptransection/hosptransection_session.dart';
import 'package:flutterapp/hosptransection/hosptransectionenterdata.page.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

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

  void openScanQr() {
    if (session.sign > 1) {
      Services().flushBarAlert(
        context,
        'คำเตือน!!!',
        'เนื่องจากลงลายเซ็นต์แล้ว!!! รายการนี้จึงทำรายการ ไม่ได้อีก!!!',
        15,
        true,
      );
      return;
    }
    scanQrBin.btSevices.initState(context);
    Future.delayed(const Duration(milliseconds: 500), () {
      if (!isMounted()) return;
      if (scanQrBin.btSevices.isConnectedBluetooth) {
        scanQrBin.scan(context, session.datas, parameters).then((res) {
          if (!isMounted()) return;
          if (res != '') {
            checkQRcodeOnSite(res);
          }
        });
      } else if (!Services().runOnMobliePhone) {
        session.qrcodeTest = '01-0000000';
        checkQRcodeOnSite(session.qrcodeTest);
      } else {
        Services().flushBarAlert(
          context,
          'Blutooth!!!',
          'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!',
          15,
          true,
        );
      }
    });
  }

  void checkQRcodeOnSite(String qrCode) {
    var found = qrCode == '01-0000000';
    var onsite = '';

    if (!found) {
      for (final row in session.tankhos) {
        final qr = row['qr']?.toString() ?? '';
        if (qrCode == qr) {
          found = true;
          onsite = row['onsite']?.toString() ?? '';
          break;
        }
      }
    }

    if (!found) {
      if (parameters.tankcar == 'Y') {
        Services().alertOK(
          context,
          'คิวอาร์โค้ดผิดพลาด!!!',
          'ไม่มีคิวอาร์โค้ดในโรงพยาบาลนี้!!!',
        );
        return;
      }
      found = true;
    }

    if (!found) return;

    var paramZoneId = parameters.zoneid;
    if (qrCode == '01-0000000') {
      paramZoneId = onsite;
    }
    if (paramZoneId == onsite) {
      subScanQrCode(qrCode);
    } else {
      Services().alertOK(
        context,
        'คิวอาร์โค้ดผิดพลาด!!!',
        'คิวอาร์โค้ดไม่ตรงสาย โปรดตรวจสอบถังเบอร์นี้!!!',
      );
    }
  }

  void subScanQrCode(String qrCode) {
    if (session.posGPS == null) return;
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
      if (res == '<[callagain]>') {
        subScanQrCode(qrCode);
      } else {
        session.applyList(res as List<HospTransectionModel>);
        onChanged();
      }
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
