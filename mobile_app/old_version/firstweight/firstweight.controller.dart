import 'dart:convert';

import 'package:barcode_scan/barcode_scan.dart';
import 'package:barcode_scan/model/android_options.dart';
import 'package:barcode_scan/model/scan_options.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
import 'firstweight.model.dart';
import 'hospitals/firstweight.hospital.model.dart';
import 'hospitals/firstweight.hospital.page.dart';

class FirstWeightController{
  String paramsdatatype;
  Position gps;
  FirstWeightHospitalModel host = new FirstWeightHospitalModel();
  List<FirstWeightModel> datas = List();
  BluetoothServices btSevices = new BluetoothServices();
  TextEditingController fieldBinNumber = new TextEditingController();
  String txtTitle = 'เก็บน้ำหนักถังครั้งแรก';
  String txtOnSite = 'หน่วยงาน(เจ้าของถัง)';

  

  void setParamsDataType(String _paramsdatatype,context,setState){
    GeoLocateServices().getUserLocation().then((value) {
      this.gps = value;
      print(this.gps);
    });
    this.paramsdatatype = _paramsdatatype;
    if(this.paramsdatatype=='setposition'){
      this.txtTitle = "ระบุสถานที่เก็บถัง";
      this.txtOnSite = "เลือกสถานที่เก็บถัง";
    }
  }

  void gotoSelectHospitalPage(context, setState, String dataType){
      MaterialPageRoute materialPageRoute = MaterialPageRoute(builder: (BuildContext context) => FirstWeightHospital(dataType: dataType, zoneid: host.zoneid,));
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            FirstWeightHospitalModel res = value;
            // print(res);
            if(res!=null){
              setState((){
                if(dataType.toLowerCase()=="hos"){
                  host.id = res.id;
                  host.hospitalname = res.hospitalname;
                  host.zoneid = res.zoneid;
                  if(host.onsitename.toString().replaceAll('null', '')!=''){host.hospitalname = host.hospitalname + ' (' + host.onsitename + ')';}
                }
                if(dataType.toLowerCase()=="onsite"){
                  host.onsiteid = res.id;
                  host.onsitename = res.hospitalname;
                  if(host.hospitalname.toString().replaceAll('null', '')!=''){host.hospitalname = host.hospitalname + ' (' + host.onsitename + ')';}
                }
                datas = List();
              });
               if(host.onsitename.toString().replaceAll('null', '')!='' && host.hospitalname.toString().replaceAll('null', '')!=''){
                  getBinFirstWeightByHospital(context,setState);
               }
               if(this.paramsdatatype=='setposition'){
                 getBinFirstWeightByHospital(context,setState);
               }
            }
          });
      //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
    }

  Future scanQr(context,setState) async {
    if(this.paramsdatatype=='setposition'){
        host.onsiteid = host.zoneid;
    } else {
        if(host.id==''){
          Services().alertOK(context, "เลือกหน่วยงาน", "โปรดเลือกหน่วยงาน เจ้าของถังมูลฝอย !!!");
          return;
        }

        if(host.onsiteid.replaceAll('null', '')==''){
          Services().alertOK(context, "เลือกสายงาน", "โปรดเลือกสายงานที่ใช้ถังกลุ่มนี้ !!!");
          return;      
        }

        if(fieldBinNumber.text.replaceAll('null', '')==''){
          Services().alertOK(context, "เบอร์ถัง", "โปรดกรอกเบอร์ถังก่อนสแกนโค้ด !!!");
          return;      
        }    

        if(Services().runOnMobliePhone==true){
          if(btSevices.isConnectedBluetooth==false){
            Services().alertOK(context, "บลูทูธ!!!", "โปรดตรวจสอบการเชื่อมต่อบลูทูธ!!!");
            return;
          }
        }
    }




    var qrcode='';
    try {
      var _aspectTolerance = 0.00;
      var _selectedCamera = -1;
      var _useAutoFocus = true;
      var _autoEnableFlash = false;

      var options = ScanOptions(
        strings: {
          "cancel": "Cancel",
          "flash_on": "Flash on",
          "flash_off": "Flash off",          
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
      qrcode = result.rawContent; // .toString();
      //print("scan: " + qrcode);
      if(Services().runOnMobliePhone==false){
        if (qrcode==''){
          qrcode='01-0000003'; // ถัง
        }
      }
    } on PlatformException catch (e) {
      qrcode='';
      if (e.code == BarcodeScanner.cameraAccessDenied) {
        Services().alertOK(context, 'Camera Access Denied', 'The user did not grant the camera permission!!!');
      } else {
        Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
      }
    }

    if(qrcode!=''){
      String tankweight="0.00";
      if(this.paramsdatatype=='setposition'){
          saveBinPositionHosFac(context,setState,qrcode, tankweight);
      } else {
          if(Services().runOnMobliePhone==true){
            if(btSevices.isConnectedBluetooth){
              tankweight = btSevices.stringData.toString().replaceAll('+', '').replaceAll('kg', '').trim();
              saveBinFirstWeightByHospital(context,setState,qrcode, tankweight);
            } else {
              Services().alertOK(context, "บลูทูธ!!!", "โปรดตรวจสอบการเชื่อมต่อบลูทูธ!!!");
            }
          } else {
            tankweight="99.99";
            saveBinFirstWeightByHospital(context,setState,qrcode, tankweight);
          }
      }
    } else {
        Services().alertOK(context, "คิวอาร์โค้ด!!!", "ไม่พบคิวอาร์โค้ดนี้ !!!");
    }
  }

  void saveBinFirstWeightByHospital(context,setState,String qrcode, String tankweight) async{
    Services sv = new Services();
    final params = {"hosid": host.id,"qrcode": qrcode,"tankweight": tankweight,"onsite":host.onsiteid,"number":fieldBinNumber.text};
    // print(params);
    sv.apiUrl = 'api/firstweight/binsbyhospital/save';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        print(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = FirstWeightModel().toMyLIST(body['data']);
          });
        } else {
          print('Error3!!! '+res['body']);
          String err = body['err'].toString().trim();
          if(err!=""){
            Services().alertOK(context, "ผิดพลาด!!! #" + qrcode, body['message'].toString());
          }
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getTransection():  ' + onError.toString());
    });    
  }  


  void saveBinPositionHosFac(context,setState,String qrcode, String tankweight) async{
    Services sv = new Services();
    final params = {"hosid": host.id,"qrcode": qrcode,"onsite":host.onsiteid,"lat":gps.latitude.toString(),"lng":gps.longitude.toString()};
    // print(params);
    sv.apiUrl = 'api/firstweight/binsbyhospital/position_hos_fac/save';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        print(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = FirstWeightModel().toMyLIST(body['data']);
          });
        } else {
          print('Error3!!! '+res['body']);
          String err = body['err'].toString().trim();
          if(err!=""){
            sv.alertOK(context, "ผิดพลาด!!! #" + qrcode, body['message'].toString());
          }
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getTransection():  ' + onError.toString());
    });    
  }  

  void getBinFirstWeightByHospital(context,setState) async{
  Services sv = new Services();
  String onsiteid = host.onsiteid;
  if(this.paramsdatatype=='setposition'){
    onsiteid = this.paramsdatatype;
  }
  final params = {"hosid": host.id,"onsiteid":onsiteid};
  print(params);
    sv.apiUrl = 'api/firstweight/binsbyhospital/get';
    await sv.postData(params,context,null).then((res) {
      // print(res);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // print(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = FirstWeightModel().toMyLIST(body['data']);
          });
        } else {
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        print('Error2!!! '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getTransection():  ' + onError.toString());
    });    
  }

  void deleteQrCodeScan(context, FirstWeightModel data, setState) async{
    Services sv = new Services();
    if(this.paramsdatatype=='setposition'){
      sv.alertOK(context, 'ผิดพลาด!!!', 'ไม่อนุญาตให้ลบข้อมูล!!!');
      return;
    }
    sv.alertYesNo(context, "ลบรายการน้ำหนักถัง", "ลบน้ำหนักถัง #" + data.qrcode + " ยืนยันลบหรือไม่?")
    .then((conf) async{
      if(conf==true){
          final params = {"qrid": data.qrid,"hosid": host.id,"onsite":host.onsiteid};
            print(params);
            sv.apiUrl = 'api/firstweight/binsbyhospital/delete';
            await sv.postData(params,context,null).then((res) {
              if (res['statusCode'] == 200) {
                final body = json.decode(res['body']);
                // print(body);
                if (body['fnsuccess'] == 'true') {
                  sv.flushBarAlert(context, "ลบรายการ", "ลบรายการน้ำหนักถัง #" + data.qrcode + " เรียบร้อยแล้ว.", 10, true);
                  setState((){
                  datas = FirstWeightModel().toMyLIST(body['data']);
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


}