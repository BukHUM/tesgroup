import 'dart:convert';

import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';

/// API result handlers for [CheckInPrepareController].
class CheckInPrepareApplyResults {
  CheckInPrepareApplyResults(this.controller);

  final dynamic controller;

  void applyCheckInList(dynamic res, dynamic context, void Function(void Function()) setState) {
    dynamic dataChkin = [];
    if (res['statusCode'].toString() == '200') {
      dataChkin = json.decode(res['body']);
      if (dataChkin['fnsuccess'].toString() == 'false') {
        Services()
            .alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!')
            .then((_) {});
        return;
      }

      controller.isNeedCheckIN = true;
      final rawCheckin = dataChkin['checkin'];
      final List<dynamic> checkin =
          rawCheckin is List ? List<dynamic>.from(rawCheckin) : <dynamic>[];
      final dt = <MapDataLocalCheckIN>[];
      for (var i = 0; i < checkin.length; i++) {
        final row = checkin[i];
        if (row is! Map) continue;
        dt.add(MapDataLocalCheckIN(
          fullname: '${row['full_name'] ?? ''}',
          checkin: '${row['checkin'] ?? ''}',
        ));
        if ('${row['data_type'] ?? ''}' == 'emp') {
          controller.isNeedCheckIN = false;
        }
      }
      setState(() {
        controller.datas = dt;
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

  void applyTankSaveToBin(dynamic res, dynamic context, void Function(void Function()) setState) {
    if (res['statusCode'].toString() == '200') {
      final body = json.decode(res['body']);
      if (body['fnsuccess'].toString() == 'false') {
        Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!');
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
}

bool checkInPrepareBinInFac(dynamic controller, String scanQR) {
  for (final d in controller.dataBin.group1) {
    if (d.qr == scanQR) return true;
  }
  return false;
}

bool checkInPrepareBinInCar(dynamic controller, String scanQR) {
  for (final d in controller.dataBin.group2) {
    if (d.qr == scanQR) return true;
  }
  return false;
}

bool checkInPrepareBinOnSite(dynamic controller, String qrcode) {
  for (final tn in controller.tranSection) {
    for (final bn in controller.dataBin.group1) {
      if (qrcode == bn.qr && tn.zoneid == bn.onsite) {
        return true;
      }
    }
  }
  return false;
}
