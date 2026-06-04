import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_enterdata_qr_cache.dart';
import 'package:flutterapp/hosptransection/hosptransection_enterdata_session.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:geolocator/geolocator.dart';

/// Save, scan, scale, and delete for manual weight entry.
class HosptransectionEnterDataActions {
  HosptransectionEnterDataActions({
    required this.context,
    required this.parameters,
    required this.posGPS,
    required this.qrcodeCanOver,
    required this.session,
    required this.qrCache,
    required this.btServices,
    required this.onChanged,
    required this.isMounted,
    ScanQrBin? scanQrBin,
  }) : _scanQrBin = scanQrBin ?? ScanQrBin();

  final BuildContext context;
  final HospitalsModel parameters;
  final Position posGPS;
  final dynamic qrcodeCanOver;
  final HosptransectionEnterDataSession session;
  final HosptransectionEnterDataQrCache qrCache;
  final BluetoothServices btServices;
  final VoidCallback onChanged;
  final bool Function() isMounted;
  final ScanQrBin _scanQrBin;

  void syncLinesFromParent(List<HospTransectionModel> parentLines) {
    session.datas = parentLines;
    onChanged();
  }

  Future<String> readWeightFromBluetooth() async {
    btServices.initState(context);
    await Future.delayed(const Duration(milliseconds: 500));
    if (!isMounted()) return '';
    if (btServices.isConnectedBluetooth) {
      return btServices.stringData
          .toString()
          .replaceAll('+', '')
          .replaceAll('kg', '')
          .trim();
    }
    if (!context.mounted) return '';
    await Services().alertOK(
      context,
      'Blutooth!!!',
      'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!',
    );
    return '';
  }

  Future<void> applyScaleWeightAndSave() async {
    try {
      final qtyWeight = await readWeightFromBluetooth();
      if (!isMounted() || qtyWeight.isEmpty) return;
      if (session.fieldQrcode.text.trim().isEmpty) {
        session.fieldQrcode.text = '0';
      }
      session.fieldWeight.text = qtyWeight;
      await save();
    } catch (e) {
      if (!context.mounted) return;
      await Services().alertOK(context, 'Blutooth!!!', 'Error!!! $e');
    }
  }

  Future<void> save() async {
    session.fieldMoveTo.text = 'car';
    final q = session.fieldQrcode.text.trim();
    final weight = session.fieldWeight.text.trim();
    final moveTo = session.fieldMoveTo.text.trim();

    if (q.isEmpty || weight.isEmpty || moveTo.isEmpty) {
      Services().flushBarAlert(
        context,
        'ข้อมูลไม่ครบ!!!',
        'โปรดทำรายการให้ครบถ้วนก่อน!!!',
        10,
        true,
      );
      return;
    }

    final canOver = q == '0' || _checkQrcodeCanOver(q);
    if (!canOver) return;

    if (q != '0' && qrCache.qrIdForCode(q).isEmpty) {
      Services().alertOK(
        context,
        'คิวอาร์โค้ด!!!',
        'ไม่พบคิวอาร์โค้ดถังนี้ในระบบ!!!',
      );
      return;
    }

    final confirmed = await ScanQrBin().showDialogConfirmEnterDATA(
      context,
      'ยืนยันบันทึก',
      'ยืนยันบันทึกข้อมูล กดปุ่ม ตกลง',
    );
    if (confirmed != true || !isMounted() || session.isSaving) return;

    session.isSaving = true;
    onChanged();
    try {
      final res = await _scanQrBin.saveTransectionDTL(
        context,
        session.fieldQrcode.text,
        session.fieldWeight.text,
        session.fieldMoveTo.text,
        false,
        parameters,
        posGPS,
      );
      if (!isMounted()) return;
      if (res == null) {
        if (!context.mounted) return;
        Services().flushBarAlert(
          context,
          'ผิดพลาด!!!',
          'โปรดตรวจสอบข้อมูลและลองใหม่อีกครั้ง',
          15,
          true,
        );
      } else {
        session.datas = HospTransectionModel().toMyLIST(res.jsonData, null);
        session.fieldMoveTo.text = '';
        session.fieldWeight.text = '';
        onChanged();
      }
    } catch (e) {
      appDebugLog('save enter data: $e');
    } finally {
      if (isMounted()) {
        session.isSaving = false;
        onChanged();
      }
    }
  }

  bool _checkQrcodeCanOver(String qrcode) {
    var ok = true;
    for (final row in session.datas) {
      if (qrcode == row.qrcode) {
        ok = false;
        break;
      }
    }

    if (!ok && qrcodeCanOver != null) {
      final overrides = qrcodeCanOver as List<dynamic>? ?? <dynamic>[];
      for (final item in overrides) {
        if (item is Map && item['qrcode']?.toString() == qrcode) {
          ok = true;
          break;
        }
      }
    }

    if (!ok) {
      Services().alertOK(
        context,
        'คิวอาร์โค้ดซ้ำ#$qrcode',
        'ไม่สามารถสแกนคิวอาร์โค้ดซ้ำได้!!!',
      );
    }
    return ok;
  }

  Future<void> scanQrIntoField() async {
    var qrcode = '';
    try {
      qrcode = (await scanBarcodeOrQr(context)) ?? '';
    } catch (e) {
      appDebugLog('Error scanQrCODE: $e');
    }
    if (!isMounted()) return;
    if (qrCache.qrIdForCode(qrcode).isEmpty) {
      if (!context.mounted) return;
      Services().alertOK(
        context,
        'คิวอาร์โค้ด!!!',
        'ไม่พบคิวอาร์โค้ดถังนี้ในระบบ!!!',
      );
      return;
    }
    session.fieldQrcode.text = qrcode;
    onChanged();
  }

  void deleteLine(HospTransectionModel data) {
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
          session.datas = res;
          onChanged();
        }
      });
    });
  }
}
