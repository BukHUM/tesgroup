import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:geolocator/geolocator.dart';
import 'firstweight.model.dart';
import 'hospitals/firstweight.hospital.model.dart';
import 'hospitals/firstweight.hospital.page.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class FirstWeightController{
  String paramsdatatype = '';
  late Position gps;
  FirstWeightHospitalModel host = FirstWeightHospitalModel();
  List<FirstWeightModel> datas = <FirstWeightModel>[];
  BluetoothServices btSevices = BluetoothServices();
  TextEditingController fieldBinNumber = TextEditingController();
  String txtTitle = 'เก็บน้ำหนักถังครั้งแรก';
  String txtOnSite = 'หน่วยงาน(เจ้าของถัง)';

  

  void setParamsDataType(String paramsdatatype,context,setState){
    GeoLocateServices().getUserLocation().then((value) {
      gps = value;
      appDebugLog(gps);
    });
    paramsdatatype = paramsdatatype;
    if(paramsdatatype=='setposition'){
      txtTitle = "ระบุสถานที่เก็บถัง";
      txtOnSite = "เลือกสถานที่เก็บถัง";
    }
  }

  void gotoSelectHospitalPage(context, setState, String dataType){
      MaterialPageRoute materialPageRoute = MaterialPageRoute(builder: (BuildContext context) => FirstWeightHospital(dataType: dataType, zoneid: host.zoneid,));
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            if (value is! FirstWeightHospitalModel) return;
            final res = value;
            // appDebugLog(res);
            setState((){
              if(dataType.toLowerCase()=="hos"){
                host.id = res.id;
                host.hospitalname = res.hospitalname;
                host.zoneid = res.zoneid;
                if(host.onsitename.toString().replaceAll('null', '')!=''){host.hospitalname = '${host.hospitalname} (${host.onsitename})';}
              }
              if(dataType.toLowerCase()=="onsite"){
                host.onsiteid = res.id;
                host.onsitename = res.hospitalname;
                if(host.hospitalname.toString().replaceAll('null', '')!=''){host.hospitalname = '${host.hospitalname} (${host.onsitename})';}
              }
              datas = <FirstWeightModel>[];
            });
             if(host.onsitename.toString().replaceAll('null', '')!='' && host.hospitalname.toString().replaceAll('null', '')!=''){
                getBinFirstWeightByHospital(context,setState);
             }
             if(paramsdatatype=='setposition'){
               getBinFirstWeightByHospital(context,setState);
             }
                    });
      //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
    }

  Future scanQr(context,setState) async {
    if(paramsdatatype=='setposition'){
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
      final scanResult = await scanBarcodeOrQr(context as BuildContext);
      qrcode = scanResult ?? '';
      //appDebugLog("scan: " + qrcode);
      if(Services().runOnMobliePhone==false){
        if (qrcode==''){
          qrcode='01-0000003'; // ถัง
        }
      }
    } catch (e) {
      qrcode='';
      Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
    }

    if(qrcode!=''){
      String tankweight="0.00";
      if(paramsdatatype=='setposition'){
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
    final sv = Services();
    sv.showLoading = false;
    final params = {"hosid": host.id,"qrcode": qrcode,"tankweight": tankweight,"onsite":host.onsiteid,"number":fieldBinNumber.text};
    // appDebugLog(params);
    sv.apiUrl = 'api/firstweight/binsbyhospital/save';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = FirstWeightModel().toMyLIST(body['data']);
          });
        } else {
          appDebugLog('Error3!!! ${res['body']}');
          String err = body['err'].toString().trim();
          if(err!=""){
            Services().alertOK(context, "ผิดพลาด!!! #$qrcode", body['message'].toString());
          }
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getTransection():  $onError');
    });    
  }  


  void saveBinPositionHosFac(context,setState,String qrcode, String tankweight) async{
    final sv = Services();
    sv.showLoading = false;
    final params = {"hosid": host.id,"qrcode": qrcode,"onsite":host.onsiteid,"lat":gps.latitude.toString(),"lng":gps.longitude.toString()};
    // appDebugLog(params);
    sv.apiUrl = 'api/firstweight/binsbyhospital/position_hos_fac/save';
    await sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = FirstWeightModel().toMyLIST(body['data']);
          });
        } else {
          appDebugLog('Error3!!! ${res['body']}');
          String err = body['err'].toString().trim();
          if(err!=""){
            sv.alertOK(context, "ผิดพลาด!!! #$qrcode", body['message'].toString());
          }
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getTransection():  $onError');
    });    
  }  

  void getBinFirstWeightByHospital(context,setState) async{
  final sv = Services();
  sv.showLoading = false;
  String onsiteid = host.onsiteid;
  if(paramsdatatype=='setposition'){
    onsiteid = paramsdatatype;
  }
  final params = {"hosid": host.id,"onsiteid":onsiteid};
  appDebugLog(params);
    sv.apiUrl = 'api/firstweight/binsbyhospital/get';
    await sv.postData(params,context,null).then((res) {
      // appDebugLog(res);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        // appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
          datas = FirstWeightModel().toMyLIST(body['data']);
          });
        } else {
          appDebugLog('Error3!!! ${res['body']}');
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getTransection():  $onError');
    });    
  }

  void deleteQrCodeScan(context, FirstWeightModel data, setState) async{
    final sv = Services();
    sv.showLoading = false;
    if(paramsdatatype=='setposition'){
      sv.alertOK(context, 'ผิดพลาด!!!', 'ไม่อนุญาตให้ลบข้อมูล!!!');
      return;
    }
    sv.alertYesNo(context, "ลบรายการน้ำหนักถัง", "ลบน้ำหนักถัง #${data.qrcode} ยืนยันลบหรือไม่?")
    .then((conf) async{
      if(conf==true){
          final params = {"qrid": data.qrid,"hosid": host.id,"onsite":host.onsiteid};
            appDebugLog(params);
            sv.apiUrl = 'api/firstweight/binsbyhospital/delete';
            await sv.postData(params,context,null).then((res) {
              if (res['statusCode'] == 200) {
                final body = json.decode(res['body']);
                // appDebugLog(body);
                if (body['fnsuccess'] == 'true') {
                  sv.flushBarAlert(context, "ลบรายการ", "ลบรายการน้ำหนักถัง #${data.qrcode} เรียบร้อยแล้ว.", 10, true);
                  setState((){
                  datas = FirstWeightModel().toMyLIST(body['data']);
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


}
