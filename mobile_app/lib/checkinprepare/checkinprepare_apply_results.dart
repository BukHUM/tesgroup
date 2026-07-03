import 'dart:async';
import 'dart:convert';

import 'package:flutterapp/checkinprepare/checkinprepare_api_messages.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_dialogs.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';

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
  }) async {
    if (res['statusCode'].toString() != '200') {
      appDebugLog(res['statusCode']);
      await showCheckInPrepareAlert(
        context,
        'เช็คอินไม่สำเร็จ',
        'เซิร์ฟเวอร์ตอบ ${res['statusCode']} — ตรวจสอบเน็ตหรือลองใหม่',
      );
      return;
    }

    final dataChkin = json.decode(res['body']);
    if (!checkInPrepareApiSuccess(dataChkin)) {
      final msg = checkInPrepareApiMessage(
        dataChkin,
        fallback: 'ไม่พบ QR นี้ในระบบ หรือไม่ตรงประเภทที่เลือกสแกน',
      );
      await showCheckInPrepareAlert(context, 'สแกนไม่สำเร็จ', msg);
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

    if (showOutsideFactoryAlert &&
        fieldAlert is Map &&
        fieldAlert['outside_factory_area'] == true) {
      var msg = fieldAlert['message']?.toString() ??
          'เช็คอินนอกพื้นที่โรงกำจัด — ระบบบันทึกแล้ว';
      final coordRow = incoming.isNotEmpty ? incoming.last : null;
      if (coordRow != null && coordRow.hasCoordinates) {
        msg = '$msg\nพิกัด: ${coordRow.locationSummary}';
      }
      unawaited(
        showCheckInPrepareAlert(context, 'เช็คอินนอกพื้นที่', msg),
      );
    }

    var rowsToApply = incoming;
    if (!replaceAll && rowsToApply.length > 1) {
      rowsToApply = <MapDataLocalCheckIN>[rowsToApply.last];
    }

    setState(() {
      controller.datas = replaceAll
          ? rowsToApply
          : _mergeCheckinRows(
              List<MapDataLocalCheckIN>.from(controller.datas),
              rowsToApply,
            );
      controller.dataBin.group2 =
          TankChangeServiceModel.toMyLIST(dataChkin['tankcar'], null);
    });

    for (var i = 0; i < checkin.length; i++) {
      final row = checkin[i];
      if (row is! Map) continue;
      if ('${row['data_type'] ?? ''}' == 'car') {
        setState(() {
          controller.carID = '${row['user_id'] ?? ''}';
          controller.carNo = '${row['full_name'] ?? ''}';
        });
        controller.syncCarNoFromDatas();
        final sv = Services();
        final userKey = '${controller.sessionUserKey ?? ''}'.trim();
        if (userKey.isNotEmpty) {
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
        if (controller.facID.isNotEmpty) {
          unawaited(controller.getDTchange(setState, context, controller.facID));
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
      return a.userId == b.userId;
    }
    return a.fullname.isNotEmpty && a.fullname == b.fullname;
  }

  Future<bool> applyTankSaveToBin(
    dynamic res,
    dynamic context,
    void Function(void Function()) setState,
  ) async {
    if (res['statusCode'].toString() != '200') {
      await showCheckInPrepareAlert(
        context,
        'สแกนถังไม่สำเร็จ',
        'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ (รหัส ${res['statusCode']})',
      );
      return false;
    }

    final body = json.decode(res['body']);
    if (!checkInPrepareApiSuccess(body)) {
      final msg = checkInPrepareApiMessage(
        body,
        fallback: 'ไม่พบถังในระบบ หรือถังไม่อยู่ในโรงกำจัดที่เลือก',
      );
      await showCheckInPrepareAlert(context, 'สแกนถังไม่สำเร็จ', msg);
      return false;
    }

    controller.newscan = '0';
    setState(() {
      controller.dataBin.group1 =
          TankChangeServiceModel.toMyLIST(body['bin_fac'], null);
      controller.dataBin.group2 =
          TankChangeServiceModel.toMyLIST(body['bin_car'], null);
      for (final d in controller.dataBin.group2) {
        if (d.newscan != '0') {
          controller.newscan =
              (int.parse(controller.newscan) + 1).toString();
        }
      }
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
