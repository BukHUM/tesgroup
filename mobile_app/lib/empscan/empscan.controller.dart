import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'scan_qr_emp.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class EmpSacnController {


  Future<dynamic> gotoScanPage(HospitalsModel param1, dynamic param2, dynamic context) async {
    dynamic res;
    MaterialPageRoute materialPageRoute = MaterialPageRoute(
        builder: (BuildContext context) =>
            ScanQrEmp(parameters: param1, parameters2: param2));
    await Navigator.of(context).push(materialPageRoute).then((value) {
      // appDebugLog('---------------------------------------------------------');
      // appDebugLog(value);
      if(value==null){return null;}

      if (value['statusCode'].toString() == '200') {
        var body = json.decode(value['body']);
        if (body['fnsuccess'].toString() == 'true') {
          //appDebugLog('body:  '+body.toString());
          if(body['dt_group'].toString()=='car_no'){
            Services().setGlobalVariable(Services().keyCarID, body['qr_id'].toString());
          }
          res = value;
        } else {
          res = null;
          showDialog(
            context: context,
            builder: (context) => AlertDialog(
              title: Text('คิวอาร์โค้ดไม่ถูกต้อง!!!'),
              content: Text(
                'โปรดตรวจสอบและลองใหม่อีกครั้ง!!!',
                style: AppTheme.prompt(color: AppTheme.error),
              ),
              actions: <Widget>[
                TextButton(
                  onPressed: () => Navigator.of(context).pop(true),
                  child: Text('OK'),
                ),
              ],
            ),
          );
        }
      } else {
        res = null;
        showDialog(
          context: context,
          builder: (context) => AlertDialog(
            title: Text('Server Error!!!'),
            content: Text(
              value.toString(),
              style: AppTheme.prompt(color: AppTheme.error),
            ),
            actions: <Widget>[
              TextButton(
                onPressed: () => Navigator.of(context).pop(true),
                child: Text('OK'),
              ),
            ],
          ),
        );
      }
    }).catchError((err) {
      res = null;
      appDebugLog('error!!! gotoScanPage(): $err');
      showDialog(
        context: context,
        builder: (context) => AlertDialog(
          title: Text('Server Error!!!'),
          content: Text(
            err.toString(),
            style: AppTheme.prompt(color: AppTheme.error),
          ),
          actions: <Widget>[
            TextButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: Text('OK'),
            ),
          ],
        ),
      );
    });
    return res;
  }

  Future<ResultTransectionEMP> getData(String transectionid, dynamic context) async {
    final sv = Services();
    sv.showLoading = false;
    var param = {"transection_id": transectionid};
    ResultTransectionEMP result = ResultTransectionEMP();
    sv.apiUrl = 'api/transectionemp/get';
    await sv.postData(param,context,null).then((res) {
      // appDebugLog(res);
      result = fillData(res);
    }).catchError((err) {
      appDebugLog('error!!! $err');
      result = ResultTransectionEMP();
    });
    return result;
  }

  Future<ResultTransectionEMP> deleteData(String rowid, dynamic context) async {
    ResultTransectionEMP result = ResultTransectionEMP();
    final sv = Services();
    sv.showLoading = false;
    var param = {"row_id": rowid};
    sv.apiUrl = 'api/transectionemp/del';
    await sv.postData(param,context,null).then((res) {
      //appDebugLog(res);
      result = fillData(res);
    }).catchError((err) {
      appDebugLog('error!!! $err');
      result = ResultTransectionEMP();
    });
    return result;
  }

  ResultTransectionEMP fillData(dynamic res) {
    List<EmpScanModel> datas = <EmpScanModel>[];
    int countCAR = 0;
    int countDRIVER = 0;
    int countWORKER = 0;
    int countsign = 0;
    int counttank = 0;
    double sumwg = 0;
    String carno = '';
    String drivername = '';
    String worker1name = '';
    String worker2name = '';
    String worker3name = '';
    String worker4name = '';
    String worker5name = '';
    String driverphone = '';
    String tessign = '';
    String hossign = '';
    String facsign = '';
    String tessignname = '';
    String hossignname = '';
    String facsignname = '';
    bool customerConfirmed = false;
    bool portalDeferred = false;
    bool canDeferPortal = false;
    bool photosComplete = false;
    int photoCount = 0;
    int photosMax = 5;
    bool equipmentOnTruck = false;
    bool personnelReady = false;
    String personnelSource = '';
    String customerSignMode = '';

    if (res['statusCode'].toString() == '200') {
      var body = json.decode(res['body']);
      if (body['fnsuccess'].toString() == 'true') {
        datas = EmpScanModel().toMyLIST(body['data'], null);
        countsign = int.parse(body['sign'].toString());
        counttank = int.parse(body['tank'].toString());
        sumwg = double.parse(body['weight'].toString());
        carno = body['car_no'];
        drivername = body['driver_name'];
        worker1name = body['worker1_name'];
        worker2name = body['worker2_name'];
        worker3name = body['worker3_name'];
        worker4name = body['worker4_name'];
        worker5name = body['worker5_name'];
        driverphone = body['driver_phone'];
        tessign = body['tes_sign'];
        hossign = body['hos_sign'];
        facsign = body['fac_sign'];
        tessignname = body['tes_sign_name'];
        hossignname = body['hos_sign_name'];
        facsignname = body['fac_sign_name'];
        final cc = body['customer_confirmation'];
        if (cc is Map) {
          customerConfirmed = _flagTrue(cc['confirmed']);
          portalDeferred = _flagTrue(cc['portal_deferred']);
          canDeferPortal = _flagTrue(cc['can_defer_portal']);
          photosComplete = _flagTrue(cc['photos_complete']);
          photoCount = int.tryParse('${cc['photo_count']}') ?? 0;
          photosMax = int.tryParse('${cc['photos_max']}') ?? 5;
          if (photosMax < 1) photosMax = 5;
          equipmentOnTruck = _flagTrue(cc['equipment_on_truck']);
          customerSignMode = cc['customer_sign_mode']?.toString() ?? '';
        }
        personnelReady = _flagTrue(body['personnel_ready']);
        personnelSource = body['personnel_source']?.toString() ?? '';
      }
    }
    for (EmpScanModel item in datas) {
      if (item.dtgroup == 'car_no') {
        countCAR++;
      }
      if (item.dtgroup == 'driver') {
        countDRIVER++;
      }
      if (item.dtgroup == 'worker') {
        countWORKER++;
      }
    }
    ResultTransectionEMP result = ResultTransectionEMP();
    result.datas = datas;
    result.countCAR = countCAR.toString();
    result.countDRIVER = countDRIVER.toString();
    result.countWORKER = countWORKER.toString();
    result.countsign = countsign;
    result.counttank = counttank;
    result.sumwg = sumwg;
    result.carno = carno;
    result.drivername = drivername;
    result.worker1name = worker1name;
    result.worker2name = worker2name;
    result.worker3name = worker3name;
    result.worker4name = worker4name;
    result.worker5name = worker5name;
    result.driverphone = driverphone;
    result.tessign = tessign;
    result.hossign = hossign;
    result.facsign = facsign;
    result.tessignname = tessignname;
    result.hossignname = hossignname;
    result.facsignname = facsignname;
    result.customerConfirmed = customerConfirmed;
    result.portalDeferred = portalDeferred;
    result.canDeferPortal = canDeferPortal;
    result.photosComplete = photosComplete;
    result.photoCount = photoCount;
    result.photosMax = photosMax;
    result.equipmentOnTruck = equipmentOnTruck;
    result.personnelReady = personnelReady;
    result.personnelSource = personnelSource;
    result.customerSignMode = customerSignMode;
    
    return result;
  }

  static bool _flagTrue(dynamic value) {
    if (value == true || value == 1) return true;
    final s = value?.toString().trim().toLowerCase() ?? '';
    return s == '1' || s == 'true' || s == 'yes';
  }

  Color setColor(EmpScanModel data) {
    if (data.dtgroup == 'car_no') {
      return Colors.orange.shade400;
    }
    if (data.dtgroup == 'driver') {
      return Colors.blue.shade400;
    }
    if (data.dtgroup == 'worker') {
      return Colors.green.shade400;
    }
    return Colors.grey.shade400;
  }


}


