import 'dart:convert';

import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_tank_change_host.dart';
import 'package:flutterapp/hosptransection/hosptransection_tankcar_sync.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class HospTransctionCtrl {
  Future<List<HospTransectionModel>?> deleteAndinsertTransectionDTL(
      dynamic context,
      String transectionid,
      String seq,
      String qrcode) async {
    List<HospTransectionModel>? result = <HospTransectionModel>[];
    final sv = Services();
    sv.showLoading = false;
    final param = {
      "transection_id": transectionid,
      "seq": seq,
      "qrcode": qrcode,
      "dt_group": "car"
    };
    appDebugLog('param: $param');
    sv.apiUrl = 'api/transectiondtl/del';
    await sv.postData(param, context, null).then((res) {
      if (res['statusCode'].toString() == '200') {
        final body = json.decode(res['body']);
        appDebugLog(body);
        if (body['fnsuccess'].toString() == 'true') {
          final jsn = json.decode(json.encode(body['data']));
          result = HospTransectionModel().toMyLIST(jsn, null);
        } else {
          result = null;
          appDebugLog('Error3!!! deleteTransectionDTL():  ${res['msg']}');
        }
      } else {
        result = null;
        appDebugLog('Error2!!! deleteTransectionDTL():  ${res['statusCode']}');
      }
    }).catchError((onError) {
      result = null;
      appDebugLog('Error1!!! deleteTransectionDTL():  $onError');
    });
    return result;
  }

  Future<List<HospTransectionModel>?> saveTankChangeToCAR(
      context, HosptransectionTankChangeHost host, HospTransectionModel data) async {
    List<HospTransectionModel>? dataRES = <HospTransectionModel>[];
    final ResultTransectionEMP resEMP = host.resultTransectionEMP;
    final HospitalsModel parameters = host.parameters;
    String groupid = '';
    late String dtgroup;

    if (data.moveto == 'car') {
      dtgroup = 'hos';
      groupid = parameters.hospitalid;
    } else {
      dtgroup = 'car';
      for (var i = 0; i < resEMP.datas.length; i++) {
        if (resEMP.datas[0].dtgroup == 'car_no') {
          groupid = resEMP.datas[0].qrid;
          break;
        }
      }
    }

    if (groupid == '') {
      Services().alertOK(context, "ทะเบียนรถ!!!", "โปรดสแกนทะเบียนรถอีกครั้ง !!!");
      return null;
    }

    final transectionid = parameters.id;
    final tndtlid = data.id;
    final qrcode = data.qrcode;

    final sv = Services();
    sv.showLoading = false;
    final param = {
      "tn_id": transectionid,
      "tndtl_id": tndtlid,
      "qrcode": qrcode,
      "dt_group": dtgroup,
      "group_id": groupid
    };
    sv.apiUrl = 'api/tanknoscan/changeto';
    await sv.postData(param, context, null).then((res) {
      if (res['statusCode'].toString() == '200') {
        final body = json.decode(res['body']);
        if (body['fnsuccess'].toString() == 'true') {
          final jsn = json.decode(json.encode(body['data']));
          dataRES = HospTransectionModel().toMyLIST(jsn, null);
        } else {
          dataRES = null;
          final msg = body['message']?.toString().trim();
          if (msg != null && msg.isNotEmpty) {
            Services().alertOK(context, 'สแกนถังซ้ำ', msg);
          }
        }
      } else {
        dataRES = null;
      }
    }).catchError((onError) {
      dataRES = null;
      appDebugLog('error!!! saveTankChangeToCAR(): $onError');
    });
    return dataRES;
  }

  Future<dynamic> getData(dynamic context, HospitalsModel parameters) async {
    List<HospTransectionModel> datas = <HospTransectionModel>[];
    final HospitalsModel tn = HospitalsModel();
    int sign = 0;
    dynamic qrcodecanover;

    dynamic tankhos = [];
    dynamic tankcar = [];

    final sv = Services();
    sv.showLoading = false;
    final param = {
      "transection_id": parameters.id,
      "hospital_id": parameters.hospitalid,
      "car_id": parameters.carid,
      "zone_id": parameters.zoneid,
    };
    sv.apiUrl = 'api/transectiondtl/get';
    await sv.postData(param, context, null).then((res) {
      datas = <HospTransectionModel>[];
      sign = 0;
      qrcodecanover = null;
      if (res['statusCode'].toString() == '200') {
        final body = json.decode(res['body']);
        if (body['fnsuccess'].toString() == 'true') {
          tankhos = body['tank_hos'] is List ? body['tank_hos'] : <dynamic>[];
          tankcar = body['tank_car'] is List ? body['tank_car'] : <dynamic>[];
          final jsn = json.decode(json.encode(body['data']));
          datas = HospTransectionModel().toMyLIST(jsn, null);
          final rawTnTankcar = body['tn_tankcar'];
          // API เก่าส่ง tn_tankcar — ถ้าไม่มี (null) อย่าเทียบเป็นสตริง "null" แล้วเด้ง error
          if (syncHospitalTankcarFromDtl(parameters, rawTnTankcar)) {
            appDebugLog(
              'getData: tankcar synced → ${parameters.tankcar}',
            );
          }
          sign = int.tryParse(body['sign']?.toString() ?? '') ?? 0;
          qrcodecanover = body['qrcode_can_over'];
        } else {
          appDebugLog('Error3!!! msg: ${body['fnsuccess']}');
        }
      } else {
        appDebugLog('Error2!!! statusCode: ${res['statusCode']}');
      }
    }).catchError((onError) {
      sign = 0;
      datas = <HospTransectionModel>[];
      qrcodecanover = null;
      appDebugLog('Error1!!! getData(): $onError');
    });
    return {
      "data": datas,
      "tn": tn,
      "sign": sign,
      "qrcode_can_over": qrcodecanover,
      "tank_hos": tankhos,
      "tank_car": tankcar
    };
  }
}
