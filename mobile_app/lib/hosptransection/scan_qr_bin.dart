import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
// import 'package:flutterapp/utils/progress_dialog_compat.dart';

class ScanQrBin {



  
  BluetoothServices btSevices = BluetoothServices();

  /// Legacy helper (only referenced from commented code in login).
  Future<void> scaQRCode(BuildContext context) async {
    await scanBarcodeOrQr(context);
  }

  initStateBluetooth(context){
    btSevices.initState(context);
  }


  // List<HospTransectionModel> _datas;

  Future<String>  scan(dynamic context,List<HospTransectionModel> datas,HospitalsModel widgetParameter) async {
    String qrcode = '';
    try {
      qrcode = (await scanBarcodeOrQr(context as BuildContext)) ?? '';
    } catch (e) {
      appDebugLog('Error scan: $e');
    }
    return qrcode;
  }
  
  String getDataFromBluetooth() {
    String qtyWeight = '0.00';
    if(btSevices.isConnectedBluetooth){
      qtyWeight = btSevices.stringData.toString().replaceAll('+', '').replaceAll('kg', '').trim();    
    }
    if(double.parse(qtyWeight) < 0){qtyWeight='0.00';}
    return qtyWeight;
  }

  Future subScanConfirm(context,qrcode,datas,widgetParameter,qrcodecanover,posGPS) async {
    // String msg = '';
    String qtyWeight = '';

    // appDebugLog("scan: " + qrcode);
    // msg = 'scan completed.';
    bool found = false;

    if (qrcode==''){
      // msg = '';
    } else {
       if(Services().runOnMobliePhone==true){
          if(btSevices.isConnectedBluetooth==false){
            qrcode = '';
            qtyWeight = '';
            // msg = '';
            Services().alertOK(context, 'Blutooth!!!', 'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!');
            return datas;
          } else{
            qtyWeight = btSevices.stringData.toString().replaceAll('+', '').replaceAll('kg', '').trim();
            // appDebugLog('qtyWeight-----------------');
            // appDebugLog(qtyWeight);

            if( double.parse(qtyWeight) < 0.00 ){qtyWeight='0.00';}

            if(qtyWeight=='' || qtyWeight=='0.00'){
              qtyWeight='0.00';
              // qrcode = '';
              //// msg = '';
              // Services().alertOK(context, 'น้ำหนักมูลฝอย!!!', 'น้ำหนักมูลฝอย ผิดพลาด!!!');
              // return datas;
            }


            if(qrcode!='01-0000000'){
              // ใช้ตรวจสอบว่ามียิง QRCODE ซ้ำหรือไม่ *******************************************
              for(HospTransectionModel item in datas){ // ใช้ตรวจสอบว่ามียิง QRCODE ซ้ำหรือไม่
                if(item.qrcode==qrcode){
                  found=true;  //<<<<<<<<<<<<< ถ้าไม่ต้องการให้ QRCODE ซ้ำต้องเปิดให้เป็น  true
                  // found=false;  //<<<<<<<<<<<<< ถ้าไม่ต้องการให้ QRCODE ซ้ำต้องเปิดให้เป็น  true
                  break;
                }
              } 
              // *************************************************************************
            }


          }
       } else {
          qtyWeight = '111.11';


            if(qrcode!='01-0000000'){
              // ใช้ตรวจสอบว่ามียิง QRCODE ซ้ำหรือไม่ *******************************************
              for(HospTransectionModel item in datas){ // ใช้ตรวจสอบว่ามียิง QRCODE ซ้ำหรือไม่
                if(item.qrcode==qrcode){
                  found=true;  //<<<<<<<<<<<<< ถ้าไม่ต้องการให้ QRCODE ซ้ำต้องเปิดให้เป็น  true
                  // found=false;  //<<<<<<<<<<<<< ถ้าไม่ต้องการให้ QRCODE ซ้ำต้องเปิดให้เป็น  true
                  break;
                }
              } 
              // *************************************************************************
            }            


       }

       if(found==true){
         for(int i=0;i<qrcodecanover.length;i++){
           dynamic qrcanover = qrcodecanover[i];
           if(qrcanover['qrcode'].toString()==qrcode){
             found=false;
             break;
           }
         }
       }


      // appDebugLog(found);

      if(found==false){
                  String moveTo = 'hos';
                  // appDebugLog(moveTo);
                  // if(qrcode.toString().substring(0,1)=="#"){moveTo='hos';}
                  HospitalsModel param  = widgetParameter;
                  if(param.tankcar=='Y' || qtyWeight=='0.00'){moveTo='car';}

                  await saveTransectionDTL(context, qrcode, qtyWeight,moveTo,true, param ,posGPS)
                  .then((value){
                    appDebugLog(value);
                    if (value != null && value.jsonData != null) {
                      datas = HospTransectionModel().toMyLIST(value.jsonData, null);
                    }
                                      })
                  .catchError((onError){
                    appDebugLog('error!!! saveTransectionDTL(): $onError');
                    //datas = null;
                  });
      } else {
        //datas = null;
        showDialogQrCodeError(context);
      }
    }
    return datas;
  }


  void showDialogQrCodeError(dynamic context){
    String title = 'คิวอาร์โค้ดซ้ำ!!!';
    String content = 'คิวอาร์โค้ดเบอร์นี้ถูกสแกนไปแล้ว\nโปรดตรวจสอบโค้ดหรือลบรายการเก่า\nแล้วสแกนโค้ดใหม่อีกครั้ง!!!';
    showDialogAlert(context, title, content);
  }
  void showDialogQrCodeErrorNotFound(dynamic context){
    String title = 'ไม่พบคิวอาร์ในระบบ!!!';
    String content = 'ไม่พบคิวอาร์โค้ดนี้\nโปรดตรวจสอบโค้ดหรือแจ้งบริษัท\nหรือลองสแกนโค้ดใหม่อีกครั้ง!!!';
    showDialogAlert(context, title, content);
  }  
  void showDialogAlert(dynamic context,String title,String content){
      showDialog(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(title),
          content: Text(
            content,textAlign: TextAlign.center,
            style: AppTheme.prompt(color: AppTheme.error, fontWeight: FontWeight.w600),
          ),
          actions: <Widget>[
            TextButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: Text('ตกลง'),
            ),
          ],
        ),
      );    
  }  

  Future<String> showDialogMoveTo(dynamic context,String qrcode,String qtyWeight,HospitalsModel widgetParameter) async {
      String result='';
      await showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => AlertDialog(

          title: Text('ถังมูลฝอย #$qrcode'),
          content: Text(
            'น้ำหนักชั่งได้  $qtyWeight กิโลกรัม\nต้องการนำถังใบนี้ ขึ้นรถ หรือไม่?'
            ,textAlign: TextAlign.center,
            style: AppTheme.prompt(color: AppTheme.error, fontWeight: FontWeight.w600),
          ),
          actions: <Widget>[
            TextButton(
              onPressed: () { 
                result = 'hos';
                Navigator.of(context).pop(true);
                // Color color = Colors.blue;
                // showDialogConfirmMoveTo(context, qrcode, qtyWeight, 'hos',color,widgetParameter);
                },
              child: Text('ไว้ที่เดิม',style: AppTheme.prompt(color: AppTheme.primary600,fontWeight: FontWeight.w700),),
            ),
            TextButton(
              onPressed: () { 
                result = 'car';
                Navigator.of(context).pop(true);
                // Color color = Colors.green;
                // showDialogConfirmMoveTo(context, qrcode, qtyWeight, 'car',color,widgetParameter);
                },
              child: Text('นำถังขี้นรถ',style: AppTheme.prompt(color: AppTheme.success,fontWeight: FontWeight.w700,),),
            ),
            TextButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: Text('ย้อนกลับ',style: AppTheme.prompt(color: AppTheme.error,fontWeight: FontWeight.w700),),
            ),
          ],
        ),
      );
      return result;      
  }
  

  Future<bool> showDialogConfirmEnterDATA(dynamic context,String title,String content) async {
    bool result = false;
      await showDialog(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(title),
          content: Text(
            content,textAlign: TextAlign.center,
            style: AppTheme.prompt(color: AppTheme.gray600),
          ),
          actions: <Widget>[
            TextButton(
              onPressed: () { Navigator.of(context).pop(true); result = false; },
              child: Text('ยกเลิก',style: AppTheme.prompt(color: AppTheme.error),),
            ),
            TextButton(
              onPressed: () { Navigator.of(context).pop(true); result = true; },
              child: Text('ตกลง'),
            ),
          ],
        ),
      );
      return result;
  } 

  String saveresult = '';
  Future<SaveTransectionDTLModel?> saveTransectionDTL(dynamic context,String qrcode,String qtyWeight,String moveTo,bool isScan, HospitalsModel widgetParameter,Position gps) async {
    
    String isscan = 'Y';
    if(isScan==false){isscan='N';}

    SaveTransectionDTLModel? result = SaveTransectionDTLModel();
    HospTransectionModel tmp = HospTransectionModel();
    Services sv = Services();
    // appDebugLog('param: '+param.toString());
    sv.apiUrl = 'api/transectiondtl/save';
    // await GeoLocateServices().getUserLocationAndLoading(context)
    // var pr1 = sv.loadingService(context);
    // pr1.show();
            String lat = gps.latitude.toString();
            String lng = gps.longitude.toString();
            var param = {"qrcode": qrcode,"transection_id":widgetParameter.id,"weight":qtyWeight,"waste_type_id":widgetParameter.wastetypeid,"move_to": moveTo,"is_scan":isscan,"lat":lat,"lng":lng};
            await sv.postData(param,context,null)
            .then((res){
              // pr1.hide();
              //  appDebugLog(res);
              if(res['statusCode'].toString()=='200'){
                var body = json.decode(res['body']);
                //appDebugLog(body);
                if(body['fnsuccess'].toString()=='true'){
                  tmp.id = body['id'].toString();
                  tmp.transectionid = body['transection_id'].toString();      
                  tmp.seq = body['seq'].toString();      
                  tmp.wastetypeid = body['waste_type_id'].toString();      
                  tmp.qrid = body['qr_id'].toString();      
                  tmp.tankweight = body['tank_weight'].toString();      
                  tmp.wasteweight = body['waste_weight'].toString();      
                  tmp.tankwasteweight = body['tank_waste_weight'].toString();      
                  tmp.qrcode = body['qrcode'].toString();      
                  tmp.idtanknoscan = body['id_tank_no_scan'].toString();

                  result!.newData = tmp;
                  result!.jsonData = json.decode(json.encode(body['data']));
                } else {
                  saveresult = body['msg'].toString();
                  if(saveresult.length>50){
                    saveresult = saveresult.substring(0,50);
                  }
                  result = null;
                }
              } else {
                result = null;
              }
        })
        .catchError((onError){
              // pr1.hide();
              result = null;
              appDebugLog('err!!! searchTankQrCode() 1:  $onError');
        });

    //result.id = 'test';
    return result;
  }

  


  Future<String> getWeightFromBluetooth() async{
    String qtyWeight = '';

    return qtyWeight;
  }


}

class SaveTransectionDTLModel {
  HospTransectionModel? newData;
  dynamic jsonData;
  SaveTransectionDTLModel({
    this.newData,
    this.jsonData,
  });
}
