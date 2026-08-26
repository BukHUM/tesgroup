import 'dart:async';
import 'dart:convert';

import 'package:flutterapp/checkinprepare/checkinprepare_api_messages.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_dialogs.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/app_user_alert.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';

/// Whether to show the post-check-in「นอกพื้นที่」notice.
///
/// Skipped in Demo/training / proximity-bypass — check-in already succeeded.
bool shouldShowOutsideFactoryCheckinNotice({
  required bool showOutsideFactoryAlert,
  required bool outsideFactoryArea,
  required dynamic userinfo,
}) {
  if (!showOutsideFactoryAlert || !outsideFactoryArea) {
    return false;
  }
  if (MobileAppPolicy.bypassProximity(userinfo)) {
    return false;
  }
  if (MobileAppPolicy.isTrainingMode(userinfo)) {
    return false;
  }
  if (MobileAppPolicy.effectiveDemo(userinfo)) {
    return false;
  }
  if (MobileConfigService.instance.config.flags.demoModeActive) {
    return false;
  }
  return true;
}

/// API result handlers for [CheckInPrepareController].
class CheckInPrepareApplyResults {
  CheckInPrepareApplyResults(this.controller);

  final dynamic controller;

  Future<void> applyCheckInList(
    dynamic res,
    dynamic context,
    void Function(void Function()) setState, {
    bool showOutsideFactoryAlert = true,
    bool replaceAll = false,
    bool silentErrors = false,
    bool expectRows = false,
  }) async {
    final ctx = refreshCheckInPrepareDialogContext(context);

    if (res['statusCode'].toString() != '200') {
      appDebugLog(res['statusCode']);
      if (silentErrors) {
        return;
      }
      await showCheckInPrepareAlert(
        ctx ?? context,
        'เช็คอินไม่สำเร็จ',
        'เซิร์ฟเวอร์ตอบ ${res['statusCode']} — ตรวจสอบเน็ตหรือลองใหม่',
      );
      return;
    }

    final dataChkin = json.decode(res['body']);
    final alreadyCheckedIn = dataChkin is Map &&
        dataChkin['already_checked_in'] == true &&
        dataChkin['checkin'] is List &&
        (dataChkin['checkin'] as List).isNotEmpty;
    if (!checkInPrepareApiSuccess(dataChkin) && !alreadyCheckedIn) {
      final msg = checkInPrepareApiMessage(
        dataChkin,
        fallback: 'ไม่พบ QR นี้ในระบบ หรือไม่ตรงประเภทที่เลือกสแกน',
      );
      if (silentErrors) {
        appDebugLog('applyCheckInList silent: $msg');
        return;
      }
      await showCheckInPrepareAlert(ctx ?? context, 'สแกนไม่สำเร็จ', msg);
      return;
    }

    final fieldAlert = dataChkin['field_alert'];
    if (replaceAll) {
      controller.isNeedCheckIN = true;
    }
    final rawCheckin = dataChkin['checkin'];
    final List<dynamic> checkin =
        rawCheckin is List ? List<dynamic>.from(rawCheckin) : <dynamic>[];
    final incoming = <MapDataLocalCheckIN>[];
    for (var i = 0; i < checkin.length; i++) {
      final row = checkin[i];
      if (row is! Map) continue;
      incoming.add(MapDataLocalCheckIN.fromCheckinApiRow(
        Map<String, dynamic>.from(row),
      ));
      if ('${row['data_type'] ?? ''}' == 'emp') {
        controller.isNeedCheckIN = false;
      }
    }

    // สแกนสำเร็จแต่เซิร์ฟเวอร์ไม่ส่งแถวกลับ — เดิมเงียบทั้งจอและ log
    if (expectRows && incoming.isEmpty) {
      final serverMsg = dataChkin['message']?.toString().trim() ?? '';
      appDebugLog(
        'applyCheckInList: fnsuccess=true but no rows — body=${res['body']}',
        level: 'W',
      );
      unawaited(
        AppFileLogger.instance.log(
          'checkin-prepare: server returned no checkin rows (msg="$serverMsg")',
          level: 'W',
          enqueueRemote: false,
        ),
      );
      if (!silentErrors) {
        await showCheckInPrepareAlert(
          ctx ?? context,
          'สแกนแล้วแต่ไม่มีรายการกลับมา',
          serverMsg.isEmpty
              ? 'เซิร์ฟเวอร์ตอบสำเร็จแต่ไม่ส่งรายการที่สแกน — ลองดึงหน้าลงเพื่อรีเฟรช หรือแจ้งผู้ดูแลระบบ'
              : serverMsg,
          isError: false,
          tone: AppUserAlertTone.warning,
        );
      }
      return;
    }

    final scannedIsEmployee = incoming.isNotEmpty &&
        (replaceAll
            ? incoming.any((row) => row.dataType == 'emp')
            : incoming.last.dataType == 'emp');

    final outsideFactory = fieldAlert is Map &&
        fieldAlert['outside_factory_area'] == true;
    if (scannedIsEmployee &&
        shouldShowOutsideFactoryCheckinNotice(
          showOutsideFactoryAlert: showOutsideFactoryAlert,
          outsideFactoryArea: outsideFactory,
          userinfo: controller.userinfo,
        )) {
      var msg = fieldAlert['message']?.toString().trim() ?? '';
      if (msg.isEmpty) {
        msg = 'เช็คอินนอกพื้นที่โรงกำจัด — ระบบบันทึกแล้ว';
      } else if (!msg.contains('บันทึก')) {
        msg = '$msg\nระบบบันทึกการเช็คอินแล้ว';
      }
      final coordRow = incoming.isNotEmpty ? incoming.last : null;
      if (coordRow != null && coordRow.hasCoordinates) {
        msg = '$msg\nพิกัด: ${coordRow.locationSummary}';
      }
      // Warning — not failure (check-in already saved).
      unawaited(
        showCheckInPrepareAlert(
          ctx ?? context,
          'เช็คอินนอกพื้นที่',
          msg,
          isError: false,
          tone: AppUserAlertTone.warning,
        ),
      );
    }

    // เดิมเก็บแค่แถวสุดท้ายเมื่อ API ส่งทั้งกะ — ทำให้รถ/พนักงานหายจากรายการ
    // โหมด incremental ต้อง merge ทุกแถวที่ตอบกลับ
    final rowsToApply = incoming;

    setState(() {
      if (dataChkin.containsKey('collection_locked')) {
        controller.collectionLocked = dataChkin['collection_locked'] == true;
      }
      // กะถูกเช็คเอาท์ครบแล้ว — ปลดล็อกให้สแกนเที่ยวถัดไปได้
      if (replaceAll && rowsToApply.isEmpty) {
        controller.collectionLocked = false;
      }
      controller.datas = replaceAll
          ? List<MapDataLocalCheckIN>.from(rowsToApply)
          : _mergeCheckinRows(
              List<MapDataLocalCheckIN>.from(controller.datas),
              rowsToApply,
            );
    });

    for (var i = 0; i < checkin.length; i++) {
      final row = checkin[i];
      if (row is! Map) continue;
      if ('${row['data_type'] ?? ''}' == 'car') {
        final nextCarId = '${row['user_id'] ?? ''}'.trim();
        final nextCarNo = '${row['full_name'] ?? ''}'.trim();
        setState(() {
          if (nextCarId.isNotEmpty) {
            controller.carID = nextCarId;
          }
          if (nextCarNo.isNotEmpty) {
            controller.carNo = nextCarNo;
          }
        });
        // กันกรณี carID ว่างแต่มีแถวรถในรายการ — ยังถือว่ามีรถในงาน
        if (controller.carID.trim().isEmpty) {
          final fromDatas = controller.datas.where((d) => d.dataType == 'car');
          for (final d in fromDatas) {
            if (d.userId.trim().isNotEmpty) {
              setState(() => controller.carID = d.userId.trim());
              break;
            }
          }
        }
        controller.syncCarNoFromDatas();
        final sv = Services();
        final userKey = '${controller.sessionUserKey ?? ''}'.trim();
        if (userKey.isNotEmpty && controller.carID.trim().isNotEmpty) {
          await sv.setGlobalVariable(
            CheckInPrepareSessionCache.carIdStorageKey(userKey),
            controller.carID,
          );
          if (controller.carNo.trim().isNotEmpty) {
            await sv.setGlobalVariable(
              CheckInPrepareSessionCache.carNoStorageKey(userKey),
              controller.carNo.trim(),
            );
          }
        }
        break;
      }
    }
    await controller.persistSession();
  }

  List<MapDataLocalCheckIN> _mergeCheckinRows(
    List<MapDataLocalCheckIN> existing,
    List<MapDataLocalCheckIN> incoming,
  ) {
    for (final row in incoming) {
      final idx = existing.indexWhere((d) => _sameCheckinEntity(d, row));
      if (idx >= 0) {
        existing[idx] = row;
      } else {
        existing.add(row);
      }
    }
    return existing;
  }

  bool _sameCheckinEntity(MapDataLocalCheckIN a, MapDataLocalCheckIN b) {
    if (a.dataType != b.dataType) {
      return false;
    }
    if (a.userId.isNotEmpty && b.userId.isNotEmpty) {
      if (a.userId != b.userId) {
        return false;
      }
      // เดิม other+user_id ชนกันข้ามชนิด — ถ้ายังเป็น other ให้เทียบชื่อด้วย
      if (a.dataType == 'other' && b.dataType == 'other') {
        return a.fullname == b.fullname;
      }
      return true;
    }
    return a.fullname.isNotEmpty && a.fullname == b.fullname;
  }

  Future<bool> applyTankSaveToBin(
    dynamic res,
    dynamic context,
    void Function(void Function()) setState, {
    String scannedQr = '',
    bool silent = false,
  }) async {
    if (res['statusCode'].toString() != '200') {
      if (!silent) {
        await showCheckInPrepareAlert(
          context,
          'สแกนถังไม่สำเร็จ',
          'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ (รหัส ${res['statusCode']})',
        );
      }
      return false;
    }

    final body = json.decode(res['body']);
    if (!checkInPrepareApiSuccess(body)) {
      if (!silent) {
        final msg = checkInPrepareApiMessage(
          body,
          fallback: 'ไม่พบถังในระบบ หรือถังไม่อยู่ในโรงกำจัดที่เลือก',
        );
        await showCheckInPrepareAlert(context, 'สแกนถังไม่สำเร็จ', msg);
      }
      return false;
    }

    final scanId = body['id']?.toString() ?? '';
    final binCar = TankChangeServiceModel.toMyLIST(body['bin_car'], null);
    TankChangeServiceModel? added;
    for (final row in binCar) {
      if (scanId.isNotEmpty && row.id == scanId) {
        added = row;
        break;
      }
    }
    if (added == null && scannedQr.trim().isNotEmpty) {
      for (final row in binCar) {
        if (row.qr == scannedQr.trim()) {
          added = row;
          break;
        }
      }
    }
    added ??= TankChangeServiceModel(
      id: scanId,
      qrid: body['tank_id']?.toString() ?? '',
      qr: scannedQr.trim(),
      tankweight: body['tank_weight']?.toString() ?? '',
      newscan: '1',
    );
    added.newscan = '1';

    setState(() {
      controller.dataBin.group1 =
          TankChangeServiceModel.toMyLIST(body['bin_fac'], null);
      final qr = added!.qr.trim();
      if (qr.isNotEmpty && !checkInPrepareBinInCar(controller, qr)) {
        controller.dataBin.group2.add(added);
      } else if (qr.isEmpty && scanId.isNotEmpty) {
        final idx = controller.dataBin.group2.indexWhere((r) => r.id == scanId);
        if (idx < 0) {
          controller.dataBin.group2.add(added);
        }
      }
      controller.syncNewscanCount();
    });
    await controller.persistSession();
    return true;
  }
}

bool checkInPrepareBinInCar(dynamic controller, String scanQR) {
  for (final d in controller.dataBin.group2) {
    if (d.qr == scanQR) return true;
  }
  return false;
}
