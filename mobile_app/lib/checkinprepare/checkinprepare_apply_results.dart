import 'dart:async';
import 'dart:convert';

import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';

/// API result handlers for [CheckInPrepareController].
class CheckInPrepareApplyResults {
  CheckInPrepareApplyResults(this.controller);

  final dynamic controller;

  void applyCheckInList(
    dynamic res,
    dynamic context,
    void Function(void Function()) setState, {
    bool showOutsideFactoryAlert = true,
    bool replaceAll = false,
  }) {
    dynamic dataChkin = [];
    if (res['statusCode'].toString() == '200') {
      dataChkin = json.decode(res['body']);
      if (dataChkin['fnsuccess'].toString() == 'false') {
        Services()
            .alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!')
            .then((_) {});
        return;
      }

      final fieldAlert = dataChkin['field_alert'];
      if (showOutsideFactoryAlert &&
          fieldAlert is Map &&
          fieldAlert['outside_factory_area'] == true) {
        final msg = fieldAlert['message']?.toString() ??
            'เช็คอินนอกพื้นที่โรงกำจัด — ระบบบันทึกแล้ว';
        unawaited(
          Services().alertOK(context, 'เช็คอินนอกพื้นที่', msg),
        );
      }

      controller.isNeedCheckIN = true;
      final rawCheckin = dataChkin['checkin'];
      final List<dynamic> checkin =
          rawCheckin is List ? List<dynamic>.from(rawCheckin) : <dynamic>[];
      final incoming = <MapDataLocalCheckIN>[];
      for (var i = 0; i < checkin.length; i++) {
        final row = checkin[i];
        if (row is! Map) continue;
        incoming.add(MapDataLocalCheckIN(
          fullname: '${row['full_name'] ?? ''}',
          checkin: '${row['checkin'] ?? ''}',
          dataType: '${row['data_type'] ?? 'emp'}',
          userId: '${row['user_id'] ?? ''}',
        ));
        if ('${row['data_type'] ?? ''}' == 'emp') {
          controller.isNeedCheckIN = false;
        }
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
          Services().setGlobalVariable(Services().keyCarID, controller.carID);
          if (controller.facID.isNotEmpty) {
            unawaited(controller.getDTchange(setState, context, controller.facID));
          }
          break;
        }
      }
    } else {
      appDebugLog(res['statusCode']);
      try {
        final body = json.decode(res['body'].toString());
        appDebugLog(body['message']);
      } catch (_) {}
    }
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

  Future<void> applyTankSaveToBin(
    dynamic res,
    dynamic context,
    void Function(void Function()) setState,
  ) async {
    if (res['statusCode'].toString() != '200') {
      await Services().alertOK(
        context,
        'บันทึกถังไม่สำเร็จ',
        'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
      );
      return;
    }
    final body = json.decode(res['body']);
    if (body['fnsuccess'].toString() == 'false') {
      final msg = (body['message'] ?? body['msg'] ?? 'บันทึกถังไม่สำเร็จ').toString();
      await Services().alertOK(context, 'สแกนถังไม่สำเร็จ', msg);
      return;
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
  }
}

bool checkInPrepareBinInCar(dynamic controller, String scanQR) {
  for (final d in controller.dataBin.group2) {
    if (d.qr == scanQR) return true;
  }
  return false;
}
