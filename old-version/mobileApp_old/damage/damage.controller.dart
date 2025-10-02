import 'dart:convert';
import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/damage/captuebins/capture.page.dart';
import 'package:flutterapp/damage/damage.model.dart';
import 'package:flutterapp/utils/services.dart';

class DamageController{
List<DamageModel> datas = List();

  getBinsWaitApprove(context,setState) async{
  Services sv = new Services();
  final params = {"id": ""};
    sv.apiUrl = 'api/damage/binswaitapprove/get';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = DamageModel().toMyLIST(body['data']);
          });
        } else {
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getBinsWaitApprove():  ' + onError.toString());
    });    
  }


  deleteQrCodeScan(context, DamageModel data, setState) async{
    if(data.status!="1"){
      Services().alertOK(context, "ผิดพลาด!!!", "เนื่องจากสำนักงานกำลังตรวจสอบข้อมูล\nไม่สามารถลบรายการนี้ได้!!!");
      return;
    }

    Services sv = new Services();
    sv.alertYesNo(context, "ลบรายการถังชำรุด", "ลบถังชำรุด #" + data.qrcode + " ยืนยันลบหรือไม่?")
    .then((conf) async{
      if(conf==true){
          final params = {"qrid": data.qrid};
            sv.apiUrl = 'api/damage/binswaitapprove/delete';
            await sv.postData(params,context,null).then((res) {
              if (res['statusCode'] == 200) {
                final body = json.decode(res['body']);
                // print(body);
                if (body['fnsuccess'] == 'true') {
                  sv.flushBarAlert(context, "ลบรายการ", "ลบรายการถังชำรุด #" + data.qrcode + " เรียบร้อยแล้ว.", 10, true);
                  setState((){
                  datas = DamageModel().toMyLIST(body['data']);
                  });
                } else {
                  print('Error3!!! '+res['body'].toString());
                }
              } else {
                print('Error2!!! '+res['body'].toString());
              }
            }).catchError((onError) {
              print('Error1!!! deleteQrCodeScan():  ' + onError.toString());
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
            // print(value);
            if(value!=null){
              setState((){
                // ...
              });
            }
          });
      //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
    }


  scanQr(context,setState) async {
    final _flashOnController = TextEditingController(text: "Flash on");
    final _flashOffController = TextEditingController(text: "Flash off");
    final _cancelController = TextEditingController(text: "Cancel");

    var _aspectTolerance = 0.00;
    var _selectedCamera = -1;
    var _useAutoFocus = true;
    var _autoEnableFlash = false;  


    try {
      var options = ScanOptions(
        strings: {
          "cancel": _cancelController.text,
          "flash_on": _flashOnController.text,
          "flash_off": _flashOffController.text,
        },
        //restrictFormat: selectedFormats,
        useCamera: _selectedCamera,
        autoEnableFlash: _autoEnableFlash,
        android: AndroidOptions(
          aspectTolerance: _aspectTolerance,
          useAutoFocus: _useAutoFocus,
        ),
      );


      var result = await BarcodeScanner.scan(options: options);
      String qrcode = result.rawContent; // .toString();
      print(qrcode);
      if(Services().runOnMobliePhone==false){qrcode='01-0000001';}
      if(qrcode!=''){saveStatus(context,setState,qrcode);}
    } catch (e) {
      print(e);
    }
  }


  saveStatus(context,setState,qrcode) async{
  Services sv = new Services();
  final params = {"qrcode": qrcode, "status":"1"};
    sv.apiUrl = 'api/damage/binswaitapprove/save';
    await sv.postData(params,context,null).then((res) {
      print(res);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = DamageModel().toMyLIST(body['data']);
          });
        } else {
          if(body['qrid'].toString()==''){
            Services().alertOK(context, 'ผิดพลาด!!!', body['message'].toString());
          }
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getBinsWaitApprove():  ' + onError.toString());
    });    
  }









}