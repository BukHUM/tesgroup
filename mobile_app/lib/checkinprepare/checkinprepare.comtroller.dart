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
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/scan/continuous_tank_scan_models.dart';
import 'package:flutterapp/scan/continuous_tank_scan_page.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_qr_kind.dart';

export 'checkinprepare_tank_models.dart';

class CheckInPrepareController {
  List<MapDataLocalCheckIN> datas = <MapDataLocalCheckIN>[];
  TankChangeServiceResultGroupData dataBin = TankChangeServiceResultGroupData();
  List<SelectFactory> dtFac = <SelectFactory>[];
  List<HospitalsModel> tranSection = <HospitalsModel>[];
  String facID = '';
  String carID = '';
  String carNo = '';
  /// ถังที่สแกนก่อนมีรถ — ขึ้นรถอัตโนมัติหลังสแกนรถสำเร็จ
  final List<String> pendingTankQrsBeforeCar = <String>[];
  bool isNeedCheckIN = true;
  String newscan = '0';
  String factorySourceLabel = '';
  String factoryLoadError = '';
  bool factoryOptionsLoaded = false;
  String? primaryFactoryId;
  /// Per-user cache scope — set from [userinfo] before restore/save.
  String sessionUserKey = '';
  /// Logged-in user (for training-mode mock employee QR).
  dynamic userinfo;
  /// true เมื่อเริ่มเดินทาง/เช็คอินหน้างานแล้ว — ห้ามลบ/แก้ไขรายการสแกน
  bool collectionLocked = false;

  CheckInPrepareApplyResults get _results => CheckInPrepareApplyResults(this);

  bool get canRemovePrepareScans => !collectionLocked;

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
    void Function(void Function()) setState, {
    bool silentErrors = false,
  }) async {
    final sv = Services();
    sv.apiUrl = 'api/checkin/pending-shift';
    sv.showLoading = false;
    try {
      final res = await sv.postData(<String, dynamic>{}, context, null);
      if (!silentErrors &&
          context is BuildContext &&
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
        silentErrors: silentErrors,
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

  /// มีรถเช็คอินใน session นี้แล้ว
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
      return 'ทะเบียน $plate — ไม่สามารถสแกนรถคันที่สองได้';
    }
    return 'มีรถในงานนี้แล้ว — ไม่สามารถสแกนรถคันที่สองได้';
  }

  /// ถังที่สแกนขึ้นรถในรอบงานนี้เท่านั้น (ไม่แสดงถังค้างจากรอบก่อน)
  List<TankChangeServiceModel> get tanksScannedOntoCarThisSession {
    return dataBin.group2
        .where((row) => row.newscan != '0' && row.newscan.trim().isNotEmpty)
        .toList();
  }

  /// ถังขึ้นรถที่แสดง/ลบได้ (รวมที่โหลดจากเซิร์ฟเวอร์ + ที่เพิ่งสแกนแม้ id ยังว่าง)
  List<TankChangeServiceModel> get prepareTanksOnCar {
    return dataBin.group2.where((row) {
      final id = row.id.trim();
      if (id.isNotEmpty && id != '0') {
        return true;
      }
      final newlyScanned =
          row.newscan != '0' && row.newscan.trim().isNotEmpty;
      return newlyScanned && row.qr.trim().isNotEmpty;
    }).toList();
  }

  /// ถังที่รับไว้ก่อนมีรถ (ยังไม่ขึ้นรถจริง)
  List<String> get pendingTanksForDisplay =>
      List<String>.unmodifiable(pendingTankQrsBeforeCar);

  void syncNewscanCount() {
    newscan = tanksScannedOntoCarThisSession.length.toString();
  }

  /// โหลดรถที่สแกนไว้จาก session ก่อนหน้า (SharedPreferences) แล้วดึงรายการถังถ้ามีโรงกำจัด
  Future<void> restoreCarFromStorage(
    void Function(void Function()) setState,
  ) async {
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

  Future<void> getdtFac(
    context,
    setState, {
    bool silentErrors = false,
  }) async {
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
            !silentErrors &&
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
      return;
    }

    if (facID.trim().isEmpty) {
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
    String factoryID, {
    bool silentErrors = false,
  }) async {
    if (carID == '') {
      if (!silentErrors) {
        await Services().alertOK(context, 'ทะเบียนรถ!!!', 'โปรดสแกนทะเบียนรถก่อน!!!');
      }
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
        dataBin.group1 = TankChangeServiceModel.toMyLIST(data['group1'], null);
        // โหลดถังบนรถจากเซิร์ฟเวอร์ให้ลบได้ (รวมถังค้าง) — คง newscan ของแถวที่เพิ่งสแกนในเครื่อง
        final localNewById = <String, String>{
          for (final t in dataBin.group2)
            if (t.id.trim().isNotEmpty &&
                t.newscan != '0' &&
                t.newscan.trim().isNotEmpty)
              t.id: t.newscan,
        };
        final fromServer =
            TankChangeServiceModel.toMyLIST(data['group2'], null);
        for (final t in fromServer) {
          final local = localNewById[t.id];
          if (local != null) {
            t.newscan = local;
          }
        }
        dataBin.group2 = fromServer;
        syncNewscanCount();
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
      await _scanLog(
        'scanQr aborted type=$typeProcess — page context unavailable',
        level: 'W',
      );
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
      // ไม่บังคับสแกนรถก่อน — สแกนถังก่อนได้ แล้วคิวรอขึ้นรถหลังมีรถ
      if (dataBin.group1.isEmpty && carID.isNotEmpty) {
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
      final mock = MobileTrainingMocks.forCheckinPrepareType(
        typeProcess,
        userinfo: userinfo,
      );
      final scanResult = await scanBarcodeOrQrPreferringMock(
        ctx,
        mockCode: mock,
        toastLabel: MobileTrainingMocks.labelForCheckinPrepareType(typeProcess),
        fallbackWhenEmpty: mock,
        userinfo: userinfo,
      );
      qrcode = scanResult?.trim() ?? '';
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
      if (!MobileAppPolicy.bypassHardwareScan(userinfo)) {
        final status = await EquipmentOperationalStatusApi().fetch(activeCtx, qrcode);
        final skipSheet = typeProcess == 'tanktocar' &&
            (status == null || status.canLoadOntoTruck);
        if (!skipSheet) {
          final proceed = await confirmEquipmentOperationalStatusIfNeeded(
            activeCtx,
            status,
            title: typeProcess == 'tanktocar' ? 'สถานะถังขยะ' : 'สถานะอุปกรณ์',
          );
          if (!proceed) {
            await _scanLog(
              'scanQr stopped at status sheet type=$typeProcess qr=$qrcode '
              'status=${status?.status ?? 'unknown'}',
              level: 'W',
            );
            return;
          }
        }
      }
    }

    await saveDATA(qrcode, activeCtx, setState, typeProcess);
  }

  /// Continuous scan onto truck — camera stays open; saves in background.
  Future<ContinuousTankScanSessionResult?> scanTanksOntoCarContinuous(
    BuildContext context,
    void Function(void Function()) setState,
  ) async {
    if (!context.mounted) return null;
    await _scanLog('scanTanksOntoCarContinuous start facID=$facID carID=$carID');

    if (facID == '') {
      await _showMessage(context, 'เลือกโรงกำจัด', 'โปรดเลือกโรงกำจัดก่อน');
      return null;
    }
    if (dataBin.group1.isEmpty && carID.isNotEmpty) {
      await getDTchange(setState, context, facID);
    }

    String latitude;
    String longitude;
    try {
      final pos = await GeoLocateServices().getPositionForCheckIn();
      latitude = pos.position?.latitude.toString() ?? '13.7563';
      longitude = pos.position?.longitude.toString() ?? '100.5018';
      if (pos.position == null && !MobileAppPolicy.bypassGps(userinfo)) {
        await _showMessage(
          context,
          'GPS',
          'ไม่สามารถระบุพิกัดได้ — เปิด GPS แล้วลองใหม่',
        );
        return null;
      }
    } catch (e, st) {
      await _scanLog('continuous tank GPS error: $e\n$st', level: 'E');
      if (!MobileAppPolicy.bypassGps(userinfo)) {
        await _showMessage(
          context,
          'GPS',
          'ไม่สามารถอ่านพิกัดได้ — เปิด GPS แล้วลองใหม่\n($e)',
        );
        return null;
      }
      latitude = '13.7563';
      longitude = '100.5018';
    }

    if (!context.mounted) return null;
    return openContinuousTankScan(
      context,
      title: carNo.trim().isEmpty
          ? 'สแกนถังขึ้นรถ'
          : 'สแกนถังขึ้นรถ $carNo',
      hint: 'สแกนถังต่อเนื่องได้ — ระบบบันทึกขึ้นรถอัตโนมัติ',
      userinfo: userinfo,
      mockQrProvider: () => MobileTrainingMocks.nextBinOntoCarQr(),
      processQr: (qr) async {
        if (carID.isEmpty) {
          return queueTankUntilCar(qr);
        }
        return saveTankOntoCarSilent(
          qr,
          context,
          setState,
          latitude: latitude,
          longitude: longitude,
        );
      },
    );
  }

  /// Silent single-tank save for continuous mode (no success/fail dialogs).
  Future<ContinuousTankScanItem> saveTankOntoCarSilent(
    String qrcode,
    BuildContext context,
    void Function(void Function()) setState, {
    required String latitude,
    required String longitude,
  }) async {
    final qr = qrcode.trim();
    if (qr.isEmpty) {
      return ContinuousTankScanItem.fail(
        qrcode,
        'คิวอาร์ว่าง',
        kind: CheckInPrepareQrKind.tank,
      );
    }
    if (checkInPrepareBinInCar(this, qr)) {
      return ContinuousTankScanItem.fail(
        qr,
        'ถังนี้อยู่ในรถแล้ว',
        kind: CheckInPrepareQrKind.tank,
      );
    }

    if (!MobileAppPolicy.bypassHardwareScan(userinfo)) {
      try {
        final status =
            await EquipmentOperationalStatusApi().fetch(context, qr);
        if (status != null && !status.canLoadOntoTruck) {
          final label = status.statusLabel.trim().isNotEmpty
              ? status.statusLabel.trim()
              : status.status;
          return ContinuousTankScanItem.fail(
            qr,
            status.isHardBlock
                ? 'ถังใช้ไม่ได้ ($label)'
                : 'ข้าม — สถานะถังต้องตรวจ ($label)',
            kind: CheckInPrepareQrKind.tank,
          );
        }
      } catch (_) {
        // Status check is best-effort; proceed to save.
      }
    }

    final sv = Services()..showLoading = false;
    sv.apiUrl = 'api/savetanknoscanqrcode';
    final param = <String, dynamic>{
      'id': '',
      'inactive': '0',
      'qr': qr,
      'tn_id': '-1',
      'dt_group': 'car',
      'group_id': carID,
      'lat': latitude,
      'lng': longitude,
      'fac_id': facID,
    };

    try {
      final res = await sv.postData(param, context, null);
      await _scanLog(
        'saveTankOntoCarSilent qr=$qr status=${res['statusCode']}',
      );
      if (res['statusCode'].toString() != '200') {
        return ContinuousTankScanItem.fail(
          qr,
          'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ (${res['statusCode']})',
          kind: CheckInPrepareQrKind.tank,
        );
      }
      final body = jsonDecode(res['body']);
      if (!checkInPrepareApiSuccess(body)) {
        return ContinuousTankScanItem.fail(
          qr,
          checkInPrepareApiMessage(
            body,
            fallback: 'ไม่พบถังในระบบ หรือถังไม่อยู่ในโรงกำจัดที่เลือก',
          ),
          kind: CheckInPrepareQrKind.tank,
        );
      }

      final saved = await _results.applyTankSaveToBin(
        res,
        context,
        setState,
        scannedQr: qr,
        silent: true,
      );
      if (!saved) {
        return ContinuousTankScanItem.fail(
          qr,
          'บันทึกไม่สำเร็จ',
          kind: CheckInPrepareQrKind.tank,
        );
      }
      return ContinuousTankScanItem.ok(
        qr,
        message: 'ขึ้นรถแล้ว',
        kind: CheckInPrepareQrKind.tank,
      );
    } catch (e, st) {
      await _scanLog('saveTankOntoCarSilent error: $e\n$st', level: 'E');
      return ContinuousTankScanItem.fail(
        qr,
        e.toString(),
        kind: CheckInPrepareQrKind.tank,
      );
    }
  }

  /// Continuous scan for emp / car / equip / tank — server (or prefix) classifies.
  Future<ContinuousTankScanSessionResult?> scanAllPrepareContinuous(
    BuildContext context,
    void Function(void Function()) setState,
  ) async {
    if (!context.mounted) return null;
    await _scanLog('scanAllPrepareContinuous start facID=$facID carID=$carID');

    if (facID == '') {
      await _showMessage(context, 'เลือกโรงกำจัด', 'โปรดเลือกโรงกำจัดก่อน');
      return null;
    }
    if (!canRemovePrepareScans) {
      await _showMessage(
        context,
        'สแกนไม่ได้',
        'เริ่มเก็บขนแล้ว — ไม่สามารถสแกนเพิ่มได้',
      );
      return null;
    }

    String latitude;
    String longitude;
    try {
      final pos = await GeoLocateServices().getPositionForCheckIn();
      latitude = pos.position?.latitude.toString() ?? '13.7563';
      longitude = pos.position?.longitude.toString() ?? '100.5018';
      if (pos.position == null && !MobileAppPolicy.bypassGps(userinfo)) {
        await _showMessage(
          context,
          'GPS',
          'ไม่สามารถระบุพิกัดได้ — เปิด GPS แล้วลองใหม่',
        );
        return null;
      }
    } catch (e, st) {
      await _scanLog('scanAll GPS error: $e\n$st', level: 'E');
      if (!MobileAppPolicy.bypassGps(userinfo)) {
        await _showMessage(
          context,
          'GPS',
          'ไม่สามารถอ่านพิกัดได้ — เปิด GPS แล้วลองใหม่\n($e)',
        );
        return null;
      }
      latitude = '13.7563';
      longitude = '100.5018';
    }

    if (dataBin.group1.isEmpty && carID.isNotEmpty) {
      await getDTchange(setState, context, facID);
    }

    if (!context.mounted) return null;
    var mockIdx = 0;
    return openContinuousTankScan(
      context,
      title: 'สแกนเตรียมงาน',
      hint: '',
      showPrepareCategoryStats: true,
      doneButtonLabel: 'เสร็จ',
      duplicateDebounce: const Duration(milliseconds: 900),
      userinfo: userinfo,
      mockQrProvider: () {
        mockIdx++;
        switch (mockIdx % 4) {
          case 1:
            return MobileTrainingMocks.forCheckinPrepareType(
              'checkin_emp',
              userinfo: userinfo,
            );
          case 2:
            return MobileTrainingMocks.forCheckinPrepareType('checkin_car');
          case 3:
            return MobileTrainingMocks.nextEquipmentQr();
          default:
            return MobileTrainingMocks.nextBinOntoCarQr();
        }
      },
      processQr: (qr) => processPrepareQrAutoSilent(
        qr,
        context,
        setState,
        latitude: latitude,
        longitude: longitude,
      ),
    );
  }

  /// Auto-route one QR to check-in or tank-on-car (no success dialogs).
  Future<ContinuousTankScanItem> processPrepareQrAutoSilent(
    String qrcode,
    BuildContext context,
    void Function(void Function()) setState, {
    required String latitude,
    required String longitude,
  }) async {
    final qr = qrcode.trim();
    if (qr.isEmpty) {
      return ContinuousTankScanItem.fail(qrcode, 'คิวอาร์ว่าง');
    }

    if (looksLikeTankPrepareQr(qr)) {
      if (carID.isEmpty) {
        return queueTankUntilCar(qr);
      }
      return saveTankOntoCarSilent(
        qr,
        context,
        setState,
        latitude: latitude,
        longitude: longitude,
      );
    }

    final hadCar = carID.isNotEmpty;
    final checkin = await saveCheckinAutoSilent(
      qr,
      context,
      setState,
      latitude: latitude,
      longitude: longitude,
    );
    if (checkin.success) {
      if (!hadCar && carID.isNotEmpty) {
        final flushed = await flushPendingTanksAfterCar(
          context,
          setState,
          latitude: latitude,
          longitude: longitude,
        );
        if (flushed > 0) {
          return ContinuousTankScanItem.ok(
            qr,
            message: '${checkin.message} · ขึ้นรถอัตโนมัติ $flushed ถัง',
            kind: checkin.kind ?? CheckInPrepareQrKind.car,
          );
        }
      }
      return checkin;
    }

    if (isPrepareQrNotFoundMessage(checkin.message)) {
      if (carID.isEmpty) {
        // อาจเป็นถังที่ prefix ไม่ตรง heuristic — คิวรอรถ
        return queueTankUntilCar(qr);
      }
      return saveTankOntoCarSilent(
        qr,
        context,
        setState,
        latitude: latitude,
        longitude: longitude,
      );
    }

    return checkin;
  }

  /// รับถังไว้ก่อนมีรถ — ขึ้นรถอัตโนมัติหลังสแกนรถ
  ContinuousTankScanItem queueTankUntilCar(String qrcode) {
    final qr = qrcode.trim();
    if (qr.isEmpty) {
      return ContinuousTankScanItem.fail(qrcode, 'คิวอาร์ว่าง');
    }
    if (checkInPrepareBinInCar(this, qr)) {
      return ContinuousTankScanItem.fail(
        qr,
        'ถังนี้อยู่ในรถแล้ว',
        kind: CheckInPrepareQrKind.tank,
      );
    }
    if (pendingTankQrsBeforeCar.contains(qr)) {
      return ContinuousTankScanItem.fail(
        qr,
        'ถังนี้รอขึ้นรถอยู่แล้ว',
        kind: CheckInPrepareQrKind.tank,
      );
    }
    pendingTankQrsBeforeCar.add(qr);
    unawaited(_scanLog(
      'queue tank until car qr=$qr pending=${pendingTankQrsBeforeCar.length}',
    ));
    unawaited(persistSession());
    return ContinuousTankScanItem.ok(
      qr,
      message: 'รับไว้แล้ว — สแกนรถแล้วจะขึ้นรถอัตโนมัติ',
      kind: CheckInPrepareQrKind.tank,
    );
  }

  Future<void> _flushPendingTanksIfCarReady(
    BuildContext context,
    void Function(void Function()) setState, {
    required String latitude,
    required String longitude,
    bool announce = true,
  }) async {
    if (carID.isEmpty || pendingTankQrsBeforeCar.isEmpty) {
      return;
    }
    final flushed = await flushPendingTanksAfterCar(
      context,
      setState,
      latitude: latitude,
      longitude: longitude,
    );
    if (announce && flushed > 0 && context.mounted) {
      await _showMessage(
        context,
        'สำเร็จ',
        'บันทึกรถแล้ว · ขึ้นรถอัตโนมัติ $flushed ถังที่รอไว้',
      );
    }
  }

  /// คืนจำนวนถังที่ขึ้นรถสำเร็จจากคิวรอ
  Future<int> flushPendingTanksAfterCar(
    BuildContext context,
    void Function(void Function()) setState, {
    required String latitude,
    required String longitude,
  }) async {
    if (carID.isEmpty || pendingTankQrsBeforeCar.isEmpty) {
      return 0;
    }
    if (dataBin.group1.isEmpty && facID.isNotEmpty) {
      await getDTchange(setState, context, facID);
    }
    final queued = List<String>.from(pendingTankQrsBeforeCar);
    pendingTankQrsBeforeCar.clear();
    var ok = 0;
    final retry = <String>[];
    for (final qr in queued) {
      final item = await saveTankOntoCarSilent(
        qr,
        context,
        setState,
        latitude: latitude,
        longitude: longitude,
      );
      if (item.success) {
        ok++;
      } else if (!checkInPrepareBinInCar(this, qr)) {
        retry.add(qr);
      }
    }
    if (retry.isNotEmpty) {
      pendingTankQrsBeforeCar.addAll(retry);
    }
    await persistSession();
    await _scanLog(
      'flush pending tanks after car ok=$ok retry=${retry.length}',
    );
    return ok;
  }

  Future<ContinuousTankScanItem> saveCheckinAutoSilent(
    String qrcode,
    BuildContext context,
    void Function(void Function()) setState, {
    required String latitude,
    required String longitude,
  }) async {
    final qr = qrcode.trim();
    if (qr.isEmpty) {
      return ContinuousTankScanItem.fail(qrcode, 'คิวอาร์ว่าง');
    }

    final carBlock = blockSecondCarScanMessage();
    // Soft hint only after we know it's a car — still allow server to decide.
    // Client still blocks obvious second-car when already have car and QR looks like car.
    if (carBlock != null &&
        guessPrepareQrKind(qr) == CheckInPrepareQrKind.car) {
      return ContinuousTankScanItem.fail(qr, carBlock);
    }

    if (!MobileAppPolicy.bypassHardwareScan(userinfo) &&
        guessPrepareQrKind(qr) == CheckInPrepareQrKind.equipment) {
      try {
        final status =
            await EquipmentOperationalStatusApi().fetch(context, qr);
        if (status != null && status.needsAttention) {
          final label = status.statusLabel.trim().isNotEmpty
              ? status.statusLabel.trim()
              : status.status;
          return ContinuousTankScanItem.fail(
            qr,
            status.isHardBlock
                ? 'อุปกรณ์ใช้ไม่ได้ ($label)'
                : 'ข้าม — สถานะอุปกรณ์ต้องตรวจ ($label)',
          );
        }
      } catch (_) {}
    }

    final sv = Services()..showLoading = false;
    sv.apiUrl = 'api/checkin';
    final param = <String, dynamic>{
      'qrcode': qr,
      'factory_id': facID,
      'latitude': latitude,
      'longitude': longitude,
      'chk_address': 'โหมดสแกนรวด',
      // omit checkin_mode → server auto-classifies emp/car/equip
    };

    try {
      final res = await sv.postData(param, context, null);
      await _scanLog(
        'saveCheckinAutoSilent qr=$qr status=${res['statusCode']}',
      );
      if (res['statusCode'].toString() != '200') {
        return ContinuousTankScanItem.fail(
          qr,
          'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ (${res['statusCode']})',
        );
      }
      final body = jsonDecode(res['body']);
      if (!checkInPrepareApiSuccess(body)) {
        // รถ/อุปกรณ์ที่เช็คอินไว้แล้ว — เซิร์ฟเวอร์อาจส่ง already_checked_in + แถว checkin
        if (body is Map &&
            body['already_checked_in'] == true &&
            body['checkin'] is List &&
            (body['checkin'] as List).isNotEmpty) {
          await _results.applyCheckInList(
            res,
            context,
            setState,
            showOutsideFactoryAlert: false,
            replaceAll: false,
            expectRows: false,
            silentErrors: true,
          );
          final typeLabel = _checkinTypeLabelFromBody(body);
          final kind = _checkinKindFromBody(body) ??
              (() {
                final guessed = guessPrepareQrKind(qr);
                return guessed == CheckInPrepareQrKind.unknown ? null : guessed;
              })();
          return ContinuousTankScanItem.ok(
            qr,
            message: typeLabel.isEmpty
                ? 'มีในงานแล้ว'
                : 'มี$typeLabelในงานแล้ว',
            kind: kind,
          );
        }
        return ContinuousTankScanItem.fail(
          qr,
          checkInPrepareApiMessage(
            body,
            fallback: 'ไม่พบรหัส QR ในระบบ',
          ),
        );
      }

      await _results.applyCheckInList(
        res,
        context,
        setState,
        showOutsideFactoryAlert: false,
        replaceAll: false,
        expectRows: false,
        silentErrors: true,
      );

      final typeLabel = _checkinTypeLabelFromBody(body);
      final kind = _checkinKindFromBody(body) ??
          (() {
            final guessed = guessPrepareQrKind(qr);
            return guessed == CheckInPrepareQrKind.unknown ? null : guessed;
          })();
      return ContinuousTankScanItem.ok(
        qr,
        message: typeLabel.isEmpty ? 'บันทึกแล้ว' : 'บันทึก$typeLabelแล้ว',
        kind: kind,
      );
    } catch (e, st) {
      await _scanLog('saveCheckinAutoSilent error: $e\n$st', level: 'E');
      return ContinuousTankScanItem.fail(qr, e.toString());
    }
  }

  String _checkinTypeLabelFromBody(dynamic body) {
    if (body is! Map) return '';
    final checkin = body['checkin'];
    if (checkin is! List || checkin.isEmpty) return '';
    final last = checkin.last;
    if (last is! Map) return '';
    final t = last['data_type']?.toString() ?? '';
    switch (t) {
      case 'emp':
        return 'พนักงาน';
      case 'car':
        return 'รถ';
      case 'other':
      case 'scale':
      case 'printer':
      case 'inverter':
        return 'อุปกรณ์';
      default:
        return '';
    }
  }

  String? _checkinKindFromBody(dynamic body) {
    if (body is! Map) return null;
    final checkin = body['checkin'];
    if (checkin is! List || checkin.isEmpty) return null;
    final last = checkin.last;
    if (last is! Map) return null;
    return prepareKindFromCheckinDataType(last['data_type']?.toString());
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
      if (!MobileAppPolicy.bypassGps(userinfo)) {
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
      pos = PositionAndAddress();
    }
    if (pos.position == null) {
      if (!MobileAppPolicy.bypassGps(userinfo)) {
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
    }
    final latitude = pos.position?.latitude.toString() ?? '13.7563';
    final longitude = pos.position?.longitude.toString() ?? '100.5018';
    final chkaddress = pos.fullAddress.isNotEmpty
        ? pos.fullAddress
        : 'โหมดฝึกอบรม';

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
      if (carID.isEmpty) {
        final queued = queueTankUntilCar(qrcode);
        final ctx = dialogCtx();
        if (ctx != null) {
          await _showMessage(
            ctx,
            queued.success ? 'รับถังไว้แล้ว' : 'ไม่สำเร็จ',
            queued.message.isNotEmpty
                ? queued.message
                : (queued.success
                    ? 'สแกนรถแล้วจะขึ้นรถอัตโนมัติ'
                    : 'ไม่สามารถรับถังได้'),
          );
        }
        if (queued.success) {
          setState(() {});
          await persistSession();
        }
        return;
      }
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
            // เซิร์ฟเวอร์เก่าอาจส่ง already_checked_in พร้อม fnsuccess=false — ยังถือว่าใช้งานได้
            if (body is Map &&
                body['already_checked_in'] == true &&
                body['checkin'] is List &&
                (body['checkin'] as List).isNotEmpty) {
              await _results.applyCheckInList(
                res,
                ctx,
                setState,
                showOutsideFactoryAlert: false,
                replaceAll: false,
              );
              await _flushPendingTanksIfCarReady(
                ctx,
                setState,
                latitude: latitude,
                longitude: longitude,
              );
              return;
            }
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
              await _flushPendingTanksIfCarReady(
                ctx,
                setState,
                latitude: latitude,
                longitude: longitude,
                announce: false,
              );
              final title = 'สแกนไม่สำเร็จ';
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
          expectRows: true,
        );
        await _scanLog(
          'saveDATA applied $typeProcess rows=${datas.length} '
          'types=${datas.map((d) => d.dataType).join(',')}',
        );
        await _flushPendingTanksIfCarReady(
          ctx,
          setState,
          latitude: latitude,
          longitude: longitude,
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

  /// ลบพนักงาน/รถ/อุปกรณ์ ที่สแกนเข้างานแล้ว (ก่อนเริ่มเก็บขน)
  Future<void> removePrepareCheckin(
    dynamic context,
    void Function(void Function()) setState,
    MapDataLocalCheckIN row,
  ) async {
    if (!canRemovePrepareScans) {
      await _showMessage(
        context,
        'ลบไม่ได้',
        'เริ่มเก็บขนแล้ว — ไม่สามารถลบหรือแก้ไขรายการสแกนได้',
      );
      return;
    }
    final userId = int.tryParse(row.userId.trim()) ?? 0;
    if (userId < 1 || row.dataType.trim().isEmpty) {
      await _showMessage(context, 'ลบไม่ได้', 'ไม่พบรหัสรายการ');
      return;
    }

    final tankHint = row.dataType == 'car' && prepareTanksOnCar.isNotEmpty
        ? '\n\nจะลบถังขึ้นรถ ${prepareTanksOnCar.length} ใบออกด้วย'
        : (row.dataType == 'car'
            ? '\n\nถ้ามีถังค้างบนรถ ระบบจะลบออกพร้อมกัน'
            : '');
    final confirmed = await Services().showDialogConfirm(
      context,
      'ลบรายการสแกน',
      'ยืนยันลบ「${row.fullname}」ออกจากรายการสแกน?$tankHint',
    );
    if (confirmed != true) {
      return;
    }

    final sv = Services();
    sv.apiUrl = 'api/checkin/remove-prepare-scan';
    sv.showLoading = true;
    try {
      final res = await sv.postData(<String, dynamic>{
        'kind': 'checkin',
        'data_type': row.dataType,
        'user_id': userId,
      }, context, null);
      await ProgressDialog.dismissAllAsync();
      final body = _decodeBody(res);
      if (body['collection_locked'] == true) {
        setState(() => collectionLocked = true);
      }
      if (!_apiOk(res, body)) {
        await _showMessage(
          context,
          'ลบไม่สำเร็จ',
          _removeScanErrorMessage(res, body),
        );
        return;
      }

      setState(() {
        datas.removeWhere(
          (d) => d.dataType == row.dataType && d.userId == row.userId,
        );
        if (row.dataType == 'car') {
          carID = '';
          carNo = '';
          dataBin.group2 = <TankChangeServiceModel>[];
          syncNewscanCount();
        }
      });
      syncCarNoFromDatas();
      if (row.dataType == 'car' && sessionUserKey.trim().isNotEmpty) {
        final svPrefs = Services();
        await svPrefs.setGlobalVariable(
          CheckInPrepareSessionCache.carIdStorageKey(sessionUserKey),
          '',
        );
        await svPrefs.setGlobalVariable(
          CheckInPrepareSessionCache.carNoStorageKey(sessionUserKey),
          '',
        );
      }
      await persistSession();
      await _showMessage(
        context,
        'สำเร็จ',
        body['message']?.toString() ?? 'ลบรายการแล้ว',
      );
    } catch (e) {
      await ProgressDialog.dismissAllAsync();
      await _showMessage(context, 'ผิดพลาด', e.toString());
    }
  }

  /// ลบถังที่สแกนขึ้นรถแล้ว (ก่อนเริ่มเก็บขน)
  Future<void> removePrepareTank(
    dynamic context,
    void Function(void Function()) setState,
    TankChangeServiceModel tank,
  ) async {
    if (!canRemovePrepareScans) {
      await _showMessage(
        context,
        'ลบไม่ได้',
        'เริ่มเก็บขนแล้ว — ไม่สามารถลบหรือแก้ไขรายการสแกนได้',
      );
      return;
    }

    final confirmed = await Services().showDialogConfirm(
      context,
      'ลบถังขึ้นรถ',
      'ยืนยันลบถัง「${tank.qr}」ออกจากรถ?',
    );
    if (confirmed != true) {
      return;
    }

    final sv = Services();
    sv.apiUrl = 'api/checkin/remove-prepare-scan';
    sv.showLoading = true;
    try {
      final res = await sv.postData(<String, dynamic>{
        'kind': 'tank',
        'id': int.tryParse(tank.id) ?? 0,
        'qr': tank.qr,
        'car_id': int.tryParse(carID) ?? 0,
      }, context, null);
      await ProgressDialog.dismissAllAsync();
      final body = _decodeBody(res);
      if (body['collection_locked'] == true) {
        setState(() => collectionLocked = true);
      }
      if (!_apiOk(res, body)) {
        await _showMessage(
          context,
          'ลบไม่สำเร็จ',
          _removeScanErrorMessage(res, body),
        );
        return;
      }

      setState(() {
        dataBin.group2.removeWhere(
          (t) =>
              (tank.id.isNotEmpty && t.id == tank.id) ||
              (tank.qr.isNotEmpty && t.qr == tank.qr),
        );
      });
      syncNewscanCount();
      await persistSession();
      await _showMessage(
        context,
        'สำเร็จ',
        body['message']?.toString() ?? 'ลบถังแล้ว',
      );
    } catch (e) {
      await ProgressDialog.dismissAllAsync();
      await _showMessage(context, 'ผิดพลาด', e.toString());
    }
  }

  /// ลบถังขึ้นรถทั้งหมดบนคันนี้ (รวมถังค้าง)
  Future<void> clearAllPrepareTanks(
    dynamic context,
    void Function(void Function()) setState,
  ) async {
    if (!canRemovePrepareScans) {
      await _showMessage(
        context,
        'ลบไม่ได้',
        'เริ่มเก็บขนแล้ว — ไม่สามารถลบหรือแก้ไขรายการสแกนได้',
      );
      return;
    }
    final carId = int.tryParse(carID) ?? 0;
    if (carId < 1) {
      await _showMessage(context, 'ลบไม่ได้', 'ไม่พบรถในงาน');
      return;
    }

    final count = prepareTanksOnCar.length;
    final confirmed = await Services().showDialogConfirm(
      context,
      'ลบถังทั้งหมด',
      count > 0
          ? 'ยืนยันลบถังขึ้นรถทั้งหมด $count ใบออกจากรถ?'
          : 'ยืนยันลบถังค้างบนรถทั้งหมด (ถ้ามี)?',
    );
    if (confirmed != true) {
      return;
    }

    final sv = Services();
    sv.apiUrl = 'api/checkin/remove-prepare-scan';
    sv.showLoading = true;
    try {
      final res = await sv.postData(<String, dynamic>{
        'kind': 'tank_clear',
        'car_id': carId,
      }, context, null);
      await ProgressDialog.dismissAllAsync();
      final body = _decodeBody(res);
      if (body['collection_locked'] == true) {
        setState(() => collectionLocked = true);
      }
      if (!_apiOk(res, body)) {
        await _showMessage(
          context,
          'ลบไม่สำเร็จ',
          _removeScanErrorMessage(res, body),
        );
        return;
      }

      setState(() {
        dataBin.group2 = <TankChangeServiceModel>[];
        syncNewscanCount();
      });
      await persistSession();
      await _showMessage(
        context,
        'สำเร็จ',
        body['message']?.toString() ?? 'ลบถังแล้ว',
      );
    } catch (e) {
      await ProgressDialog.dismissAllAsync();
      await _showMessage(context, 'ผิดพลาด', e.toString());
    }
  }

  Map<String, dynamic> _decodeBody(dynamic res) {
    try {
      final raw = res['body'];
      if (raw is Map) {
        return Map<String, dynamic>.from(raw);
      }
      final decoded = json.decode(raw?.toString() ?? '{}');
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (_) {}
    return <String, dynamic>{};
  }

  String _removeScanErrorMessage(dynamic res, Map<String, dynamic> body) {
    final code = res['statusCode']?.toString() ?? '';
    final serverMsg = body['message']?.toString().trim() ?? '';
    if (code == '404' || code == '405') {
      return 'เซิร์ฟเวอร์ยังไม่มี API ลบรายการสแกน '
          '(ต้อง deploy เส้นทาง api/checkin/remove-prepare-scan)\n'
          'ตอนนี้ลบผ่านแอปยังไม่ได้ — อัปเดตเซิร์ฟเวอร์แล้วลองใหม่';
    }
    if (serverMsg.isNotEmpty) {
      return serverMsg;
    }
    if (code.isNotEmpty && code != '200') {
      return 'ไม่สามารถลบได้ (HTTP $code)';
    }
    return 'ไม่สามารถลบได้';
  }

  bool _apiOk(dynamic res, Map<String, dynamic> body) {
    if (res['statusCode']?.toString() != '200') {
      return false;
    }
    return body['fnsuccess']?.toString() == 'true';
  }
}
