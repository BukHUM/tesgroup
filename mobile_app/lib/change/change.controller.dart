

import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_dialogs.dart';
import 'package:flutterapp/services/equipment_operational_status_api.dart';
import 'package:flutterapp/utils/app_user_alert.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/widgets/equipment_operational_status_sheet.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/scan/continuous_tank_scan_models.dart';
import 'package:flutterapp/scan/continuous_tank_scan_page.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/app_file_logger.dart';



Future<void> changeFlowLog(String message, {String level = 'I'}) async {
  appDebugLog('change: $message', level: level);
  await AppFileLogger.instance.log(
    'change: $message',
    level: level,
    enqueueRemote: level == 'E' || level == 'W',
  );
}

/// หัวข้อแจ้งเตือนเมื่อบันทึกสแกนถังไม่สำเร็จ (รวมสแกนซ้ำ)
String changeScanFailTitle(String message) {
  final msg = message.trim();
  if (msg.contains('สแกนลงแล้ว') || msg.contains('สแกนซ้ำ')) {
    return 'สแกนถังซ้ำ';
  }
  if (msg.contains('โรงพยาบาล') &&
      (msg.contains('ไม่ตรง') || msg.contains('ไม่ใช่'))) {
    return 'ถังไม่ตรงโรงพยาบาล';
  }
  if (msg.contains('ไม่ได้สแกนขึ้นรถ') ||
      msg.contains('ไม่อยู่บนรถ') ||
      msg.contains('ไม่อยู่ในรถ')) {
    return 'ถังไม่ได้ขึ้นรถ';
  }
  if (msg.contains('สายอื่น') || msg.contains('ไม่ตรงสาย')) {
    return 'ถังของสายอื่น';
  }
  if (msg.contains('ทีมอื่น') || msg.contains('ถูกทีม')) {
    return 'ถังทีมอื่นถืออยู่';
  }
  if (msg.contains('ซ่อม') || msg.contains('หยุดใช้งาน') || msg.contains('ใช้ไม่ได้')) {
    return 'ถังใช้ไม่ได้';
  }
  if (msg.contains('ลูกค้า') || msg.contains('หน้างานแล้ว')) {
    return 'ถังอยู่ที่หน้างานแล้ว';
  }
  if (msg.contains('โรงกำจัด')) {
    return 'ถังอยู่ที่โรงกำจัด';
  }
  return 'สแกนถังไม่สำเร็จ';
}

/// ข้อความบล็อกตอนสแกนถังลง รพ./โรงกำจัด จากสถานะปฏิบัติการ
///
/// คืน `null` เมื่อสถานะโอเคให้บันทึกต่อได้ (เช่น อยู่บนรถ)
String? tankDropOperationalBlockMessage(EquipmentOperationalStatus status) {
  switch (status.status) {
    case 'on_truck':
      // ถังอยู่บนรถ = พร้อมนำไปลงหน้างาน/โรงกำจัด
      return null;
    case 'available':
      return 'ถังนี้ไม่ได้สแกนขึ้นรถ — สแกนขึ้นรถที่หน้าเช็คอินเตรียมงานก่อน';
    case 'at_customer':
      return 'ถังนี้อยู่ที่ลูกค้า/หน้างานแล้ว — ไม่สามารถสแกนลงซ้ำได้';
    case 'at_factory':
      return 'ถังนี้คืนโรงกำจัดแล้ว — ไม่ใช่ถังบนรถเที่ยวนี้';
    case 'held_by_team':
      final who = (status.holderName ?? '').trim();
      return who.isEmpty
          ? 'ถังนี้ถูกทีมอื่นถืออยู่ — ไม่ใช่ถังของเที่ยวนี้'
          : 'ถังนี้ถูกทีมอื่นถืออยู่ ($who)';
    case 'maintenance':
      return 'ถังนี้อยู่ระหว่างซ่อมบำรุง — ใช้ไม่ได้';
    case 'inactive':
      return 'ถังนี้หยุดใช้งาน — ใช้ไม่ได้';
    default:
      if (!status.needsAttention) {
        return null;
      }
      final label = status.statusLabel.trim().isNotEmpty
          ? status.statusLabel.trim()
          : status.status;
      return 'ถังนี้ยังใช้ลงหน้างานไม่ได้ ($label)';
  }
}

/// แจ้งเตือนหลังกล้อง/API — bottom sheet มาตรฐาน
Future<void> showChangeScanAlert(
  dynamic context,
  String title,
  String content,
) async {
  await AppUserAlert.showAlert(context, title, content);
}

class TankChangeService {
  TankChangeService();

  /// รถจากรายการเก็บขนหรือ cache หลังเช็คอินเตรียมงาน (user-scoped key)
  Future<String> resolveCarId({String? transactionCarId}) async {
    final fromTxn = transactionCarId?.trim() ?? '';
    if (fromTxn.isNotEmpty) {
      return fromTxn;
    }

    final sv = Services();
    final profileJson = await sv.getGlobalVariable(sv.keyUserProfile);
    if (profileJson.trim().isNotEmpty) {
      try {
        final profile = jsonDecode(profileJson);
        final userKey = MobileCacheUserKey.fromUserinfo(profile);
        if (userKey.isNotEmpty) {
          final scoped = await sv.getGlobalVariable(
            CheckInPrepareSessionCache.carIdStorageKey(userKey),
          );
          if (scoped.trim().isNotEmpty) {
            return scoped.trim();
          }
        }
      } catch (e) {
        appDebugLog('resolveCarId profile: $e');
      }
    }

    return (await sv.getGlobalVariable(sv.keyCarID)).trim();
  }

  /// ถังบนรถจาก session เช็คอินเตรียมงาน (กรณี API ยังไม่โหลดทัน)
  Future<List<TankChangeModel>> loadSessionTruckBins() async {
    final sv = Services();
    final profileJson = await sv.getGlobalVariable(sv.keyUserProfile);
    if (profileJson.trim().isEmpty) {
      return <TankChangeModel>[];
    }

    try {
      final profile = jsonDecode(profileJson);
      final userKey = MobileCacheUserKey.fromUserinfo(profile);
      if (userKey.isEmpty) {
        return <TankChangeModel>[];
      }

      final sessionKey =
          CheckInPrepareSessionCache.sessionKeyForUserAndToday(userKey);
      if (sessionKey.isEmpty) {
        return <TankChangeModel>[];
      }

      final raw = await sv.getGlobalVariable(sessionKey);
      if (raw.trim().isEmpty) {
        return <TankChangeModel>[];
      }

      final decoded = jsonDecode(raw);
      if (decoded is! Map) {
        return <TankChangeModel>[];
      }

      final binCar = decoded['bin_car'];
      if (binCar is! List) {
        return <TankChangeModel>[];
      }

      return binCar
          .whereType<Map>()
          .map((row) => TankChangeModel.fromJson(row))
          .where((t) => t.qr.trim().isNotEmpty)
          .toList();
    } catch (e) {
      appDebugLog('loadSessionTruckBins: $e');
      return <TankChangeModel>[];
    }
  }

  Future<ResultGroupData> getTankChange(
    String dtgroup,
    String dtgroupID,
    BuildContext context,
    String tnid, {
    String? transactionCarId,
    bool skipTruckBins = false,
  }) async {
    List<TankChangeModel> listDataGroup1 = <TankChangeModel>[];
    List<TankChangeModel> listDataGroup2 = <TankChangeModel>[];
    List<HospitalAssignedTank> assignedTanks = <HospitalAssignedTank>[];
    String qtyscan = '0';

    final carID = await resolveCarId(transactionCarId: transactionCarId);
    if (carID.isNotEmpty && context.mounted) {
      final sv = Services()..showLoading = false;
      final params = {
        'group1': dtgroup,
        'gid1': dtgroupID,
        'group2': 'car',
        'gid2': carID,
        'tnid': tnid,
        if (skipTruckBins) 'skip_group2': '1',
      };
      appDebugLog(params);
      sv.apiUrl = 'api/mobiletankforchange';
      try {
        final res = await sv.postData(params, context, null);
        if (context.mounted && res['statusCode'] == 200) {
          final body = jsonDecode(res['body']);
          if (body['fnsuccess'] == 'true') {
            final x = TankChangeModel();
            final data = body['data'];
            qtyscan = body['qty_scan']?.toString() ?? '0';
            listDataGroup1 = x.toMyLIST(data['group1'], null);
            listDataGroup2 = x.toMyLIST(data['group2'], null);
            final assignedRaw = data['hospital_assigned_tanks'];
            if (assignedRaw is List) {
              assignedTanks = assignedRaw
                  .whereType<Map>()
                  .map((row) => HospitalAssignedTank.fromJson(
                        Map<String, dynamic>.from(row),
                      ))
                  .where((t) => t.qr.trim().isNotEmpty)
                  .toList();
            }
          } else {
            appDebugLog(res['body']);
            await changeFlowLog('getTankChange API fail: ${res['body']}', level: 'W');
          }
        } else {
          appDebugLog(res['body']);
          await changeFlowLog('getTankChange HTTP ${res['statusCode']}', level: 'W');
        }
      } catch (onError) {
        appDebugLog('err1->TankChangeService.getTankChange(): $onError');
        await changeFlowLog('getTankChange error: $onError', level: 'E');
      }
    } else {
      await changeFlowLog('getTankChange no car id txnCar=$transactionCarId', level: 'W');
    }

    if (!skipTruckBins && listDataGroup2.isEmpty) {
      listDataGroup2 = await loadSessionTruckBins();
      if (listDataGroup2.isNotEmpty) {
        await changeFlowLog('getTankChange truck bins from session: ${listDataGroup2.length}');
      }
    }

    await changeFlowLog(
      'getTankChange done car=$carID tn=$tnid hos=${listDataGroup1.length} truck=${listDataGroup2.length} assigned=${assignedTanks.length}',
    );

    return ResultGroupData(
      group1: listDataGroup1,
      group2: listDataGroup2,
      qtyscan: qtyscan,
      hospitalAssignedTanks: assignedTanks,
    );
  }

  Future<TankChangeModel?> scanQr(
    BuildContext context,
    String dtGroup,
    HospitalsModel transection,
    List<TankChangeModel> dataGroup12,
    Position pos, {
    List<TankChangeModel> alreadyDropped = const <TankChangeModel>[],
  }) async {
    await changeFlowLog('scanQr start dt=$dtGroup txn=${transection.id} truckList=${dataGroup12.length}');
    try {
      if (!context.mounted) return null;
      final scanResult = await scanBarcodeOrQrPreferringMock(
        context,
        mockCode: MobileTrainingMocks.nextBinOntoCarQr(),
        toastLabel: 'ถังขยะ',
        fallbackWhenEmpty: '01-0000117',
      );
      var qrcode = scanResult?.trim() ?? '';
      if (qrcode.isEmpty) {
        await changeFlowLog('scanQr cancelled (empty)');
        return null;
      }
      await changeFlowLog('scanQr got qr=$qrcode');

      final item = await saveDropQrSilent(
        context: context,
        qrcode: qrcode,
        dtGroup: dtGroup,
        transection: transection,
        truckBins: dataGroup12,
        alreadyDropped: alreadyDropped,
        pos: pos,
        showAlerts: true,
      );
      if (!item.success) return null;
      return item.payload is TankChangeModel
          ? item.payload as TankChangeModel
          : null;
    } catch (e, st) {
      appDebugLog('err ScanQr(): $e');
      await changeFlowLog('scanQr error: $e\n$st', level: 'E');
      await showChangeScanAlert(
        context,
        'สแกนไม่สำเร็จ',
        'เปิดกล้องหรือบันทึกไม่สำเร็จ — ลองอีกครั้ง',
      );
      return null;
    }
  }

  /// Continuous drop scan (hospital / factory) — camera stays open.
  Future<ContinuousTankScanSessionResult?> scanDropsContinuous({
    required BuildContext context,
    required String dtGroup,
    required HospitalsModel transection,
    required List<TankChangeModel> truckBins,
    required List<TankChangeModel> alreadyDropped,
    required Position pos,
    required void Function(TankChangeModel saved) onSaved,
  }) {
    final isHos = transection.dtgroup == 'hos';
    return openContinuousTankScan(
      context,
      title: isHos ? 'สแกนถังลงโรงพยาบาล' : 'สแกนถังลงโรงกำจัด',
      hint: 'สแกนถังต่อเนื่องได้ — ระบบบันทึกอัตโนมัติ',
      mockQrProvider: () => MobileTrainingMocks.nextBinOntoCarQr(),
      processQr: (qr) async {
        final item = await saveDropQrSilent(
          context: context,
          qrcode: qr,
          dtGroup: dtGroup,
          transection: transection,
          truckBins: truckBins,
          alreadyDropped: alreadyDropped,
          pos: pos,
          showAlerts: false,
        );
        if (item.success && item.payload is TankChangeModel) {
          onSaved(item.payload as TankChangeModel);
        }
        return item;
      },
    );
  }

  /// Save one drop QR without opening the camera.
  Future<ContinuousTankScanItem> saveDropQrSilent({
    required BuildContext context,
    required String qrcode,
    required String dtGroup,
    required HospitalsModel transection,
    required List<TankChangeModel> truckBins,
    required List<TankChangeModel> alreadyDropped,
    required Position pos,
    bool showAlerts = false,
  }) async {
    final qr = qrcode.trim();
    if (qr.isEmpty) {
      return ContinuousTankScanItem.fail(qrcode, 'คิวอาร์ว่าง');
    }

    Future<ContinuousTankScanItem> fail(String message) async {
      if (showAlerts && context.mounted) {
        await showChangeScanAlert(context, changeScanFailTitle(message), message);
      }
      return ContinuousTankScanItem.fail(qr, message);
    }

    if (!MobileAppPolicy.bypassHardwareScan()) {
      try {
        final status = await EquipmentOperationalStatusApi().fetch(context, qr);
        if (status != null) {
          final block = tankDropOperationalBlockMessage(status);
          if (block != null) {
            if (showAlerts && context.mounted) {
              if (status.isHardBlock) {
                await showChangeScanAlert(
                  context,
                  changeScanFailTitle(block),
                  block,
                );
                return ContinuousTankScanItem.fail(qr, block);
              }
              final proceed = await confirmEquipmentOperationalStatusIfNeeded(
                context,
                status,
                title: 'สถานะถังขยะ',
              );
              if (!proceed) {
                return ContinuousTankScanItem.fail(qr, block);
              }
            } else {
              return ContinuousTankScanItem.fail(qr, block);
            }
          }
        }
      } catch (_) {}
    }

    final isHospitalDrop = transection.dtgroup == 'hos';
    if (isHospitalDrop &&
        !MobileAppPolicy.skipHospitalTankQrCheck() &&
        hasQrCode(qr, alreadyDropped)) {
      return fail('ถังนี้สแกนลงโรงพยาบาลแล้วในรายการนี้ — ไม่สามารถสแกนซ้ำได้');
    }
    if (!isHospitalDrop && !hasQrCode(qr, truckBins)) {
      return fail('ถังนี้ไม่ได้สแกนขึ้นรถ — ไม่พบในรายการถังบนรถ');
    }

    if (!isHospitalDrop &&
        transection.dtgroup != 'fac' &&
        !hasQrCodeOnSite(qr, truckBins, transection.zoneid)) {
      return fail('ถังของสายอื่น — ไม่ตรงสายงานของรายการนี้');
    }

    final carId = await resolveCarId(transactionCarId: transection.carid);
    var saveDtGroup = dtGroup;
    String groupid;
    if (saveDtGroup == 'car') {
      if (carId.isEmpty) {
        return fail('โปรดสแกนทะเบียนรถ!!!');
      }
      groupid = carId;
    } else {
      saveDtGroup = transection.dtgroup;
      if (saveDtGroup == 'hos') {
        groupid = transection.hospitalid;
      } else if (saveDtGroup == 'fac') {
        groupid = transection.factoryid;
      } else {
        groupid = '';
      }
    }

    final svSave = Services()..showLoading = false;
    final params = <String, String>{
      'id': '',
      'inactive': '0',
      'qr': qr,
      'tn_id': transection.id,
      'dt_group': saveDtGroup,
      'group_id': groupid,
      'lat': pos.latitude.toString(),
      'lng': pos.longitude.toString(),
    };
    await changeFlowLog('saveDropQrSilent params=$params');
    svSave.apiUrl = 'api/savetanknoscanqrcode';

    final postCtx = refreshCheckInPrepareDialogContext(context);
    final envelope = await svSave.postEnvelope(params, postCtx);
    await changeFlowLog(
      'saveDropQrSilent http=${envelope.httpStatus} ok=${envelope.success} msg=${envelope.message}',
    );

    if (!envelope.ok) {
      final msg = envelope.userMessage.trim().isNotEmpty
          ? envelope.userMessage.trim()
          : 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้';
      return fail(msg);
    }
    if (!envelope.success) {
      final msg = envelope.userMessage.trim().isNotEmpty
          ? envelope.userMessage.trim()
          : 'บันทึกไม่สำเร็จ';
      return fail(msg);
    }

    final body = envelope.raw;
    final tmp = <String, dynamic>{
      'id': body['id']?.toString() ?? '',
      'tank_weight': body['tank_weight']?.toString() ?? '',
      'tank_id': body['tank_id']?.toString() ?? '',
      'tank_code': body['tank_code']?.toString() ?? qr,
      'qr': qr,
      'qty_scan': body['qty_scan']?.toString() ?? '0',
    };
    final model = TankChangeModel.fromJson(tmp);
    return ContinuousTankScanItem.ok(qr, message: 'บันทึกแล้ว', payload: model);
  }

  bool hasQrCode(String qr, List<TankChangeModel> dataGroup12) {
    final needle = qr.trim().toLowerCase();
    if (needle.isEmpty) {
      return false;
    }
    for (final d in dataGroup12) {
      if (d.qr.trim().toLowerCase() == needle) {
        return true;
      }
      if (d.displayCode.trim().toLowerCase() == needle) {
        return true;
      }
    }
    return false;
  }

  Future<bool> removeHospitalDrop({
    required BuildContext context,
    required TankChangeModel tank,
  }) async {
    final id = int.tryParse(tank.id) ?? 0;
    if (id < 1) {
      await showChangeScanAlert(context, 'ลบไม่ได้', 'ไม่พบรหัสรายการถัง');
      return false;
    }
    final sv = Services()..showLoading = true;
    sv.apiUrl = 'api/deltanknoscanqrcode';
    final envelope = await sv.postEnvelope({'id': id}, context);
    if (!envelope.success) {
      final msg = envelope.userMessage.trim().isNotEmpty
          ? envelope.userMessage.trim()
          : 'ลบถังไม่สำเร็จ';
      await showChangeScanAlert(context, 'ลบไม่สำเร็จ', msg);
      return false;
    }
    return true;
  }

  bool hasQrCodeOnSite(
    String qr,
    List<TankChangeModel> dataGroup12,
    String zoneid,
  ) {
    for (final d in dataGroup12) {
      if (d.qr == qr && d.onsite == zoneid) {
        return true;
      }
    }
    return false;
  }
}
