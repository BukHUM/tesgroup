import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'scan_qr_emp.dart';

class EmpSacnController {


  Future<dynamic> gotoScanPage(HospitalsModel param1, dynamic param2, dynamic context) async {
    var res;
    MaterialPageRoute materialPageRoute = MaterialPageRoute(
        builder: (BuildContext context) =>
            ScanQrEmp(parameters: param1, parameters2: param2));
    await Navigator.of(context).push(materialPageRoute).then((value) {
      // print('---------------------------------------------------------');
      // print(value);
      if(value==null){return null;}

      if (value['statusCode'].toString() == '200') {
        var body = json.decode(value['body']);
        if (body['fnsuccess'].toString() == 'true') {
          //print('body:  '+body.toString());
          if(body['dt_group'].toString()=='car_no'){
            Services().setGlobalVariable(Services().keyCarID, body['qr_id'].toString());
          }
          res = value;
        } else {
          res = null;
          showDialog(
            context: context,
            builder: (context) => new AlertDialog(
              title: new Text('คิวอาร์โค้ดไม่ถูกต้อง!!!'),
              content: new Text(
                'โปรดตรวจสอบและลองใหม่อีกครั้ง!!!',
                style: TextStyle(color: Colors.red),
              ),
              actions: <Widget>[
                new FlatButton(
                  onPressed: () => Navigator.of(context).pop(true),
                  child: new Text('OK'),
                ),
              ],
            ),
          );
        }
      } else {
        res = null;
        showDialog(
          context: context,
          builder: (context) => new AlertDialog(
            title: new Text('Server Error!!!'),
            content: new Text(
              value.toString(),
              style: TextStyle(color: Colors.red),
            ),
            actions: <Widget>[
              new FlatButton(
                onPressed: () => Navigator.of(context).pop(true),
                child: new Text('OK'),
              ),
            ],
          ),
        );
      }
    }).catchError((err) {
      res = null;
      print('error!!! gotoScanPage(): ' + err.toString());
      showDialog(
        context: context,
        builder: (context) => new AlertDialog(
          title: new Text('Server Error!!!'),
          content: new Text(
            err.toString(),
            style: TextStyle(color: Colors.red),
          ),
          actions: <Widget>[
            new FlatButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: new Text('OK'),
            ),
          ],
        ),
      );
    });
    return res;
  }

  Future<ResultTransectionEMP> getData(String transectionid, dynamic context) async {
    Services sv = Services();
    var param = {"transection_id": transectionid};
    ResultTransectionEMP result;
    sv.apiUrl = 'api/transectionemp/get';
    await sv.postData(param,context,null).then((res) {
      // print(res);
      result = fillData(res);
    }).catchError((err) {
      print('error!!! ' + err.toString());
      result = null;
    });
    return result;
  }

  Future<ResultTransectionEMP> deleteData(String rowid, dynamic context) async {
    ResultTransectionEMP result;
    Services sv = Services();
    var param = {"row_id": rowid};
    sv.apiUrl = 'api/transectionemp/del';
    await sv.postData(param,context,null).then((res) {
      //print(res);
      result = fillData(res);
    }).catchError((err) {
      print('error!!! ' + err.toString());
      result = null;
    });
    return result;
  }

  ResultTransectionEMP fillData(dynamic res) {
    List<EmpScanModel> datas = List();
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
    ResultTransectionEMP result = new ResultTransectionEMP();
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
    
    return result;
  }

  Color setColor(EmpScanModel data) {
    Color color;
    if (data.dtgroup == 'car_no') {
      color = Colors.orange.shade400;
    }
    if (data.dtgroup == 'driver') {
      color = Colors.blue.shade400;
    }
    if (data.dtgroup == 'worker') {
      color = Colors.green.shade400;
    }
    return color;
  }


}


