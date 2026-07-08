import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_api_messages.dart';
import 'package:flutterapp/login/auth_logout.dart';
import 'package:flutterapp/login/login_session.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_dialogs.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_apply_results.dart';
import 'package:flutterapp/collection/equipment_scan_alert.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/services/equipment_operational_status_api.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/widgets/equipment_operational_status_sheet.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/services.dart';

export 'checkinprepare_tank_models.dart';

class CheckInPrepareController {
  List<MapDataLocalCheckIN> datas = <MapDataLocalCheckIN>[];
  TankChangeServiceResultGroupData dataBin = TankChangeServiceResultGroupData();
  List<SelectFactory> dtFac = <SelectFactory>[];
  List<HospitalsModel> tranSection = <HospitalsModel>[];
  String facID = '';
  String carID = '';
  String carNo = '';
  bool isNeedCheckIN = true;
  String newscan = '0';
  String factorySourceLabel = '';
  String factoryLoadError = '';
  bool factoryOptionsLoaded = false;
  String? primaryFactoryId;
  /// Per-user cache scope — set from [userinfo] before restore/save.
  String sessionUserKey = '';

  CheckInPrepareApplyResults get _results => CheckInPrepareApplyResults(this);

  Future<void> persistSession() => CheckInPrepareSessionCache.save(this);

  Future<void> restoreFacIdFromStorage() async {
    final stored =
        await CheckInPrepareSessionCache.readStoredFacId(sessionUserKey);
    if (stored.trim().isNotEmpty) {
      facID = stored.trim();
    }
  }

  /// หลังโหลด factory-options — ถ้า session มี fac ที่ไม่อยู่ในรายการ API ให้เพิ่มเข้า dropdown
  void ensureFactoryInDropdownList() {
    final id = facID.trim();
    if (id.isEmpty) {
      return;
    }
    if (dtFac.any((f) => f.factoryid == id)) {
      return;
    }
    dtFac.insert(
      0,
      SelectFactory(
        factoryid: id,
        factoryname: 'โรงกำจัดที่เลือก (#$id)',
      ),
    );
  }

  Future<void> syncFactorySelectionFromStorage() async {
    if (facID.trim().isEmpty) {
      final stored =
          await CheckInPrepareSessionCache.readStoredFacId(sessionUserKey);
      if (stored.trim().isNotEmpty) {
        facID = stored.trim();
      }
    }
    if (facID.trim().isNotEmpty) {
      await CheckInPrepareSessionCache.saveFacId(facID, sessionUserKey);
    }
  }

  Future<void> restoreLocalSession(
    void Function(void Function()) setState,
  ) async {
    final restored = await CheckInPrepareSessionCache.restore(this);
    if (restored) {
      syncNewscanCount();
      setState(() {});
    }
  }

  /// โหลดรายการ check-in ที่ยังไม่เช็คเอาท์จากเซิร์ฟเวอร์ (sync กับ DB)
  Future<void> syncPendingShiftFromServer(
    dynamic context,
    void Function(void Function()) setState,
  ) async {
    final sv = Services();
    sv.apiUrl = 'api/checkin/pending-shift';
    sv.showLoading = false;
    try {
      final res = await sv.postData(<String, dynamic>{}, context, null);
      if (context is BuildContext &&
          context.mounted &&
          isUnauthorizedHttpStatus(res['statusCode'])) {
        await handleUnauthorizedApiResponse(
          context,
          res['statusCode'],
          cacheUserKey: sessionUserKey,
        );
        return;
      }
      await _results.applyCheckInList(
        res,
        context,
        setState,
        showOutsideFactoryAlert: false,
        replaceAll: false,
      );
      syncCarNoFromDatas();
      await persistSession();
    } catch (e) {
      appDebugLog('syncPendingShiftFromServer: $e');
    }
  }

  /// โหลดรายการ check-in วันนี้จากเซิร์ฟเวอร์ — ไม่เรียกตอนเปิดหน้าเตรียมงาน (ใช้ local session แทน)
  Future<void> restoreTodaySession(
    dynamic context,
    void Function(void Function()) setState,
  ) async {
    if (facID.isEmpty) {
      return;
    }
    final sv = Services();
    sv.apiUrl = 'api/checkin/today-list';
    sv.showLoading = false;
    try {
      final res = await sv.postData(<String, dynamic>{
        'factory_id': facID,
      }, context, null);
      if (context is BuildContext &&
          context.mounted &&
          isUnauthorizedHttpStatus(res['statusCode'])) {
        await handleUnauthorizedApiResponse(
          context,
          res['statusCode'],
          cacheUserKey: sessionUserKey,
        );
        return;
      }
      await _results.applyCheckInList(
        res,
        context,
        setState,
        showOutsideFactoryAlert: false,
        replaceAll: true,
      );
      syncCarNoFromDatas();
      await persistSession();
    } catch (e) {
      appDebugLog('restoreTodaySession: $e');
    }
  }

  /// ทะเบียนรถสำหรับปุ่มสแกนถัง — จาก carNo, รายการ check-in หรือ cache
  void syncCarNoFromDatas() {
    if (carNo.trim().isNotEmpty) {
      return;
    }
    for (final row in datas) {
      if (row.dataType == 'car') {
        final plate = row.fullname.trim();
        if (plate.isNotEmpty) {
          carNo = plate;
          return;
        }
      }
    }
  }

  String carPlateLabel() {
    syncCarNoFromDatas();
    return carNo.trim();
  }

  /// มีรถเช็คอินใน session นี้แล้ว (คนขับใช้รถได้ทีละคัน)
  bool get hasActiveCarInSession {
    syncCarNoFromDatas();
    if (carID.trim().isNotEmpty) {
      return true;
    }
    return datas.any((row) => row.dataType == 'car');
  }

  String activeCarPlateLabel() {
    syncCarNoFromDatas();
    final plate = carNo.trim();
    if (plate.isNotEmpty) {
      return plate;
    }
    for (final row in datas) {
      if (row.dataType == 'car' && row.fullname.trim().isNotEmpty) {
        return row.fullname.trim();
      }
    }
    return '';
  }

  String? blockSecondCarScanMessage() {
    if (!hasActiveCarInSession) {
      return null;
    }
    final plate = activeCarPlateLabel();
    if (plate.isNotEmpty) {
      return 'ทะเบียน $plate — ไม่สามารถสแกนรถคันที่สองได้ (คนขับใช้รถได้ทีละคัน)';
    }
    return 'มีรถในงานนี้แล้ว — ไม่สามารถสแกนรถคันที่สองได้';
  }

  /// ถังที่สแกนขึ้นรถในรอบงานนี้เท่านั้น (ไม่แสดงถังค้างจากรอบก่อน)
  List<TankChangeServiceModel> get tanksScannedOntoCarThisSession {
    return dataBin.group2
        .where((row) => row.newscan != '0' && row.newscan.trim().isNotEmpty)
        .toList();
  }

  void syncNewscanCount() {
    newscan = tanksScannedOntoCarThisSession.length.toString();
  }

  /// โหลดรถที่สแกนไว้จาก session ก่อนหน้า (SharedPreferences) แล้วดึงรายการถังถ้ามีโรงกำจัด
  Future<void> restoreCarFromStorage(dynamic context, void Function(void Function()) setState) async {
    if (sessionUserKey.trim().isEmpty) {
      return;
    }
    final sv = Services();
    final storedCarId = await sv.getGlobalVariable(
      CheckInPrepareSessionCache.carIdStorageKey(sessionUserKey),
    );
    if (storedCarId.trim().isEmpty) {
      return;
    }
    carID = storedCarId.trim();
    final storedCarNo = await sv.getGlobalVariable(
      CheckInPrepareSessionCache.carNoStorageKey(sessionUserKey),
    );
    if (storedCarNo.trim().isNotEmpty) {
      carNo = storedCarNo.trim();
    }
    syncCarNoFromDatas();
    setState(() {});
  }

  Future<void> _scanLog(String message, {String level = 'I'}) async {
    appDebugLog('checkin-prepare: $message', level: level);
    await AppFileLogger.instance.log(
      'checkin-prepare: $message',
      level: level,
      enqueueRemote: false,
    );
  }

  Future<void> _showMessage(dynamic context, String title, String content) async {
    final ctx = refreshCheckInPrepareDialogContext(context);
    if (ctx == null) {
      await showCheckInPrepareAlert(context, title, content);
      return;
    }
    await showCheckInPrepareAlert(ctx, title, content);
  }

  Future<void> getdtFac(context, setState) async {
    List<SelectFactory> dt = <SelectFactory>[];
    var resSucc = false;
    String sourceLabel = '';
    String? autoFactoryId;
    var loadError = '';

    final sv = Services();
    sv.apiUrl = 'api/mobile/start-work/factory-options';
    sv.showLoading = false;
    try {
      final res = await sv.postData(<String, String>{}, context, null);
      final status = res['statusCode']?.toString() ?? '';
      if (status == '200') {
        final body = json.decode(res['body'].toString());
        if (body is Map && checkInPrepareApiSuccess(body)) {
          final rawData = body['data'];
          if (rawData is Map) {
            final data = Map<String, dynamic>.from(rawData);
            sourceLabel = data['source_label']?.toString() ?? '';
            autoFactoryId = data['primary_factory_id']?.toString();
            final factories = data['factories'];
            if (factories is List) {
              for (final item in factories) {
                if (item is! Map) continue;
                final row = Map<String, dynamic>.from(item);
                final d = SelectFactory();
                d.factoryid = row['id']?.toString() ?? '';
                d.factoryname = row['fac_name']?.toString() ?? '';
                d.latitude = row['latitude']?.toString();
                d.longitude = row['longitude']?.toString();
                d.hasCoordinates = row['has_coordinates'] == true;
                if (d.factoryid.isNotEmpty) {
                  dt.add(d);
                }
              }
            }
            resSucc = true;
          } else {
            loadError = 'ไม่พบรายการโรงกำจัดจากเซิร์ฟเวอร์';
          }
        } else {
          loadError = checkInPrepareApiMessage(
            body,
            fallback: 'โหลดโรงกำจัดไม่สำเร็จ',
          );
        }
      } else {
        loadError = 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ (HTTP $status)';
        if (isUnauthorizedHttpStatus(status) &&
            context is BuildContext &&
            context.mounted) {
          await showCheckInPrepareAlert(
            context,
            'เซสชันหมดอายุ',
            'กรุณาเข้าสู่ระบบใหม่',
            showModal: true,
          );
          await handleUnauthorizedApiResponse(
            context,
            status,
            cacheUserKey: sessionUserKey,
          );
          return;
        }
      }
    } catch (onError) {
      loadError = onError.toString();
      appDebugLog(onError.toString());
    }

    if (!resSucc || dt.isEmpty) {
      await _loadLegacyFactories(context, dt);
      if (dt.isNotEmpty) {
        resSucc = true;
        loadError = '';
      }
    }

    _applyDefaultFactorySelection(dt, autoFactoryId);

    if (facID.isNotEmpty && sessionUserKey.trim().isNotEmpty) {
      await CheckInPrepareSessionCache.saveFacId(facID, sessionUserKey);
    }

    setState(() {
      dtFac = dt;
      factorySourceLabel = sourceLabel;
      primaryFactoryId = autoFactoryId;
      factoryOptionsLoaded = true;
      factoryLoadError = dt.isEmpty
          ? (loadError.isNotEmpty
              ? loadError
              : 'ไม่พบโรงกำจัดที่เลือกได้ — ตรวจสอบสายงาน/โรงกำจัดในข้อมูลพนักงาน หรือสร้างรายการเก็บขนวันนี้')
          : '';
    });

    if (resSucc) {
      await getTransection(context);
    }
  }

  void _applyDefaultFactorySelection(
    List<SelectFactory> dt,
    String? primaryId,
  ) {
    if (dt.isEmpty) {
      return;
    }

    if (facID.isNotEmpty && dt.any((f) => f.factoryid == facID)) {
      return;
    }

    final candidates = <String>[
      if (primaryId != null && primaryId.isNotEmpty) primaryId,
    ];

    for (final id in candidates) {
      if (dt.any((f) => f.factoryid == id)) {
        facID = id;
        return;
      }
    }

    if (dt.length == 1) {
      facID = dt.first.factoryid;
    }
  }

  Future<void> _loadLegacyFactories(context, List<SelectFactory> dt) async {
    final sv = Services();
    sv.apiUrl = 'api/mobiletransection/allfacAndCheckin';
    sv.showLoading = false;
    await sv.postData(<String, String>{'id': ''}, context, null).then((res) {
      if (res['statusCode'] != 200) return;
      final body = json.decode(res['body']);
      if (body['fnsuccess'] != 'true') return;
      final data = body['data'];
      if (data is! List) return;
      for (final item in data) {
        if (item is! Map) continue;
        final row = Map<String, dynamic>.from(item);
        final d = SelectFactory();
        d.factoryid = row['id']?.toString() ?? '';
        d.factoryname = row['fac_name']?.toString() ?? '';
        if (d.factoryid.isNotEmpty) dt.add(d);
      }
    }).catchError((_) {});
  }

  Future<void> getTransection(context) async {
    final sv1 = Services();
    List<HospitalsModel> listData = <HospitalsModel>[];
    final params = {'id': ''};
    sv1.showLoading = false;
    sv1.apiUrl = 'api/mobiletransection/hos';
    await sv1.postData(params, context, null).then((res) {
      if (res['statusCode'] == 200) {
        final body = jsonDecode(res['body']);
        if (body['fnsuccess'] == 'true') {
          final x = HospitalsModel();
          listData = x.toMyLIST(body['data'], null, 'hos');
        } else {
          appDebugLog(res['body']);
        }
      } else {
        appDebugLog(res['body']);
      }
    }).catchError((onError) {
      appDebugLog('err->HospitalService.getTransection():  $onError');
    });
    tranSection = listData;
  }

  Future<void> getDTchange(
    void Function(void Function()) setState,
    dynamic context,
    String factoryID,
  ) async {
    if (carID == '') {
      await Services().alertOK(context, 'ทะเบียนรถ!!!', 'โปรดสแกนทะเบียนรถก่อน!!!');
      return;
    }
    facID = factoryID;
    final sv = Services();
    sv.showLoading = false;
    final params = {
      'group1': 'fac',
      'gid1': facID,
      'group2': 'car',
      'gid2': carID,
    };
    sv.apiUrl = 'api/mobiletankforchange';
    try {
      final res = await sv.postData(params, context, null);
      if (res['statusCode'] != 200) {
        appDebugLog(res['body']);
        return;
      }
      final body = jsonDecode(res['body']);
      if (body['fnsuccess'] != 'true') {
        appDebugLog(res['body']);
        return;
      }
      final data = body['data'];
      setState(() {
        // โหลดเฉพาะถังในโรงกำจัด (group1) สำหรับตรวจสอบตอนสแกน — ไม่เติม group2 จากเซิร์ฟเวอร์
        dataBin.group1 = TankChangeServiceModel.toMyLIST(data['group1'], null);
      });
    } catch (onError) {
      appDebugLog('err1->CheckInPrepareController.getDTchange():  $onError');
    }
  }

  Future<void> scanQr(
    dynamic context,
    void Function(void Function()) setState,
    String typeProcess,
  ) async {
    if (context is! BuildContext || !context.mounted) {
      return;
    }
    final ctx = context;

    await _scanLog('scanQr start type=$typeProcess facID=$facID carID=$carID');

    final isCheckinScan = typeProcess.startsWith('checkin_');
    if (isCheckinScan && facID == '') {
      await _showMessage(ctx, 'เลือกโรงกำจัด', 'โปรดเลือกโรงกำจัดก่อนสแกนเช็คอิน');
      return;
    }
    if (typeProcess == 'tanktocar') {
      if (facID == '') {
        await _showMessage(ctx, 'เลือกโรงกำจัด', 'โปรดเลือกโรงกำจัดก่อน');
        return;
      }
      if (carID == '') {
        await _showMessage(
          ctx,
          'ทะเบียนรถ',
          'โปรดสแกนรถที่ปุ่ม «สแกนรถ» ก่อน แล้วค่อยสแกนถังขึ้นรถ',
        );
        return;
      }
      if (dataBin.group1.isEmpty) {
        await getDTchange(setState, ctx, facID);
      }
    }
    if (typeProcess == 'checkin_car') {
      final carBlock = blockSecondCarScanMessage();
      if (carBlock != null) {
        await _showMessage(ctx, 'มีรถในงานแล้ว', carBlock);
        return;
      }
    }

    var qrcode = '';
    try {
      final scanResult = await scanBarcodeOrQr(ctx);
      qrcode = scanResult?.trim() ?? '';
      if (Services().runOnMobliePhone == false && qrcode.isEmpty) {
        switch (typeProcess) {
          case 'checkin_emp':
            qrcode = 'TESM518';
            break;
          case 'checkin_car':
            qrcode = '03-0000019';
            break;
          case 'checkin_equip':
            qrcode = '04-0000001';
            break;
          case 'tanktocar':
            qrcode = 'BIN-SEED0001';
            break;
        }
      }
    } catch (e, st) {
      qrcode = '';
      await _scanLog('scanQr camera error: $e\n$st', level: 'E');
      await _showMessage(ctx, 'สแกนไม่สำเร็จ', '$e');
      return;
    }

    if (qrcode.isEmpty) {
      await _scanLog('scanQr cancelled (empty)');
      await _showMessage(ctx, 'ยกเลิกสแกน', 'ไม่ได้รับคิวอาร์โค้ด — ลองใหม่หรือตรวจสอบสิทธิ์กล้อง');
      return;
    }

    await _scanLog('scanQr got code=$qrcode');

    final activeCtx = resolveCheckInPrepareDialogContext(ctx);
    if (activeCtx == null) {
      await _scanLog('scanQr lost page context after scan', level: 'W');
      await _showMessage(
        ctx,
        'สแกนไม่สำเร็จ',
        'ไม่สามารถแสดงผลหลังสแกนได้ — กรุณาลองใหม่',
      );
      return;
    }

    if (typeProcess == 'tanktocar') {
      if (checkInPrepareBinInCar(this, qrcode)) {
        await _showMessage(activeCtx, 'คิวอาร์โค้ด', 'ถังนี้อยู่ในรถแล้ว');
        return;
      }
    }

    if (typeProcess == 'tanktocar' || typeProcess == 'checkin_equip') {
      final status = await EquipmentOperationalStatusApi().fetch(activeCtx, qrcode);
      final proceed = await confirmEquipmentOperationalStatusIfNeeded(
        activeCtx,
        status,
        title: typeProcess == 'tanktocar' ? 'สถานะถังขยะ' : 'สถานะอุปกรณ์',
      );
      if (!proceed) {
        return;
      }
    }

    await saveDATA(qrcode, activeCtx, setState, typeProcess);
  }

  Future<void> saveDATA(
    String qrcode,
    context,
    setState,
    String typeProcess,
  ) async {
    BuildContext? dialogCtx() => refreshCheckInPrepareDialogContext(context);

    PositionAndAddress pos;
    try {
      pos = await GeoLocateServices().getPositionForCheckIn();
    } catch (e, st) {
      await _scanLog('GPS error: $e\n$st', level: 'E');
      final ctx = dialogCtx();
      if (ctx != null) {
        await _showMessage(
          ctx,
          'GPS',
          'ไม่สามารถอ่านพิกัดได้ — เปิด GPS และอนุญาตตำแหน่งให้แอปแล้วลองใหม่\n($e)',
        );
      }
      return;
    }
    if (pos.position == null) {
      final ctx = dialogCtx();
      if (ctx != null) {
        await _showMessage(
          ctx,
          'GPS',
          'ไม่สามารถระบุพิกัดได้ — เปิด GPS แล้วลองใหม่',
        );
      }
      return;
    }
    final latitude = pos.position!.latitude.toString();
    final longitude = pos.position!.longitude.toString();
    final chkaddress = pos.fullAddress;

    final sv = Services();
    sv.showLoading = false;
    var param = <String, dynamic>{};

    if (typeProcess == 'checkin_car') {
      sv.apiUrl = 'api/checkin';
      param = {
        'qrcode': qrcode,
        'factory_id': facID,
        'latitude': latitude,
        'longitude': longitude,
        'chk_address': chkaddress,
        'checkin_mode': 'car',
      };
    } else if (typeProcess == 'checkin_emp') {
      sv.apiUrl = 'api/checkin';
      param = {
        'qrcode': qrcode,
        'factory_id': facID,
        'latitude': latitude,
        'longitude': longitude,
        'chk_address': chkaddress,
        'checkin_mode': 'emp',
      };
    } else if (typeProcess == 'checkin_equip') {
      sv.apiUrl = 'api/checkin';
      param = {
        'qrcode': qrcode,
        'factory_id': facID,
        'latitude': latitude,
        'longitude': longitude,
        'chk_address': chkaddress,
        'checkin_mode': 'equip',
      };
    }

    if (typeProcess == 'tanktocar') {
      sv.apiUrl = 'api/savetanknoscanqrcode';
      param = {
        'id': '',
        'inactive': '0',
        'qr': qrcode,
        'tn_id': '-1',
        'dt_group': 'car',
        'group_id': carID,
        'lat': latitude,
        'lng': longitude,
        'fac_id': facID,
      };
    }

    try {
      final res = await sv.postData(param, context, null);
      await _scanLog(
        'saveDATA $typeProcess qr=$qrcode status=${res['statusCode']}',
      );
      final ctx = dialogCtx();
      if (ctx == null) {
        await _scanLog('saveDATA lost dialog context after API', level: 'W');
        return;
      }
      if (typeProcess.startsWith('checkin_')) {
        if (res['statusCode'].toString() == '200') {
          final body = jsonDecode(res['body']);
          if (!checkInPrepareApiSuccess(body)) {
            final msg = checkInPrepareApiMessage(
              body,
              fallback: 'เช็คอินไม่สำเร็จ',
            );
            await _scanLog('checkin rejected: $msg', level: 'W');
            if (body is Map &&
                body['checkin'] is List &&
                (body['checkin'] as List).isNotEmpty) {
              await _results.applyCheckInList(
                res,
                ctx,
                setState,
                showOutsideFactoryAlert: false,
                replaceAll: false,
              );
              final title = body['already_checked_in'] == true
                  ? 'สแกนแล้ว'
                  : 'สแกนไม่สำเร็จ';
              if (typeProcess == 'checkin_equip') {
                await showEquipmentScanProblemSheet(
                  ctx,
                  title: title,
                  message: msg,
                );
              } else {
                await _showMessage(ctx, title, msg);
              }
              return;
            }
            if (typeProcess == 'checkin_equip' && body is Map) {
              await EquipmentScanAlert.showFromApiBody(
                ctx,
                Map<String, dynamic>.from(body),
              );
            } else {
              await _showMessage(ctx, 'สแกนไม่สำเร็จ', msg);
            }
            return;
          }
        } else {
          await _showMessage(
            ctx,
            'เช็คอินไม่สำเร็จ',
            'เซิร์ฟเวอร์ตอบ ${res['statusCode']} — ตรวจสอบเน็ตหรือ API',
          );
          return;
        }
        await _results.applyCheckInList(
          res,
          ctx,
          setState,
          showOutsideFactoryAlert: typeProcess == 'checkin_emp',
        );
      }
      if (typeProcess == 'tanktocar') {
        final saved = await _results.applyTankSaveToBin(
          res,
          ctx,
          setState,
          scannedQr: qrcode,
        );
        if (!saved) {
          return;
        }
      }
    } catch (onError, st) {
      await _scanLog('saveDATA error: $onError\n$st', level: 'E');
      final ctx = dialogCtx();
      if (ctx != null) {
        await _showMessage(ctx, 'ผิดพลาด', onError.toString());
      }
    }
  }

  void setResultTodatas(res, context, setState) =>
      _results.applyCheckInList(res, context, setState);

  Future<void> setResultSaveTodataBin(res, context, setState) async =>
      _results.applyTankSaveToBin(res, context, setState);
}
