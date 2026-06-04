import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/damage/captuebins/capture.page.dart';
import 'package:flutterapp/damage/damage.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class DamageController{
List<DamageModel> datas = <DamageModel>[];

  Future<void> getBinsWaitApprove(context,setState) async{
  final sv = Services();
  sv.showLoading = false;
  final params = {"id": ""};
    sv.apiUrl = 'api/damage/binswaitapprove/get';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = DamageModel().toMyLIST(body['data']);
          });
        } else {
          appDebugLog('Error3!!! ${res['body']}');
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getBinsWaitApprove():  $onError');
    });    
  }


  deleteQrCodeScan(context, DamageModel data, setState) async{
    if(data.status!="1"){
      Services().alertOK(context, "ผิดพลาด!!!", "เนื่องจากสำนักงานกำลังตรวจสอบข้อมูล\nไม่สามารถลบรายการนี้ได้!!!");
      return;
    }

    final sv = Services();
    sv.showLoading = false;
    sv.alertYesNo(context, "ลบรายการถังชำรุด", "ลบถังชำรุด #${data.qrcode} ยืนยันลบหรือไม่?")
    .then((conf) async{
      if(conf==true){
          final params = {"qrid": data.qrid};
            sv.apiUrl = 'api/damage/binswaitapprove/delete';
            await sv.postData(params,context,null).then((res) {
              if (res['statusCode'] == 200) {
                final body = json.decode(res['body']);
                // appDebugLog(body);
                if (body['fnsuccess'] == 'true') {
                  sv.flushBarAlert(context, "ลบรายการ", "ลบรายการถังชำรุด #${data.qrcode} เรียบร้อยแล้ว.", 10, true);
                  setState((){
                  datas = DamageModel().toMyLIST(body['data']);
                  });
                } else {
                  appDebugLog('Error3!!! ${res['body']}');
                }
              } else {
                appDebugLog('Error2!!! ${res['body']}');
              }
            }).catchError((onError) {
              appDebugLog('Error1!!! deleteQrCodeScan():  $onError');
            }); 
      }
    });

  }


  gotoCaptureBinPage(context,DamageModel data,setState){
      MaterialPageRoute materialPageRoute =
          MaterialPageRoute(builder: (BuildContext context) => CaptureBinPage(qrcode:data.qrcode,qrid: data.qrid,));
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            // appDebugLog(value);
            if(value!=null){
              setState((){
                // ...
              });
            }
          });
      //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
    }


  scanQr(context,setState) async {
    try {
      final scanResult = await scanBarcodeOrQr(context as BuildContext);
      String qrcode = scanResult ?? '';
      appDebugLog(qrcode);
      if(Services().runOnMobliePhone==false){qrcode='01-0000001';}
      if(qrcode!=''){saveStatus(context,setState,qrcode);}
    } catch (e) {
      appDebugLog(e);
    }
  }


  saveStatus(context,setState,qrcode) async{
  final sv = Services();
  sv.showLoading = false;
  final params = {"qrcode": qrcode, "status":"1"};
    sv.apiUrl = 'api/damage/binswaitapprove/save';
    await sv.postData(params,context,null).then((res) {
      appDebugLog(res);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = DamageModel().toMyLIST(body['data']);
          });
        } else {
          if(body['qrid'].toString()==''){
            Services().alertOK(context, 'ผิดพลาด!!!', body['message'].toString());
          }
          appDebugLog('Error3!!! ${res['body']}');
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getBinsWaitApprove():  $onError');
    });    
  }









}
