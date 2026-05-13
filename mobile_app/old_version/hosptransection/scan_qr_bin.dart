import 'dart:async';
import 'dart:convert';

import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
// import 'package:progress_dialog/progress_dialog.dart';

class ScanQrBin {



  
  BluetoothServices btSevices = new BluetoothServices();

  scaQRCode() {
    BarcodeScanner.scan()
    .then((value){
      if(value.rawContent==''){}else{scaQRCode();}
    })
    ;
  }

  initStateBluetooth(context){
    btSevices.initState(context);
  }


  // List<HospTransectionModel> _datas;

  Future<String>  scan(dynamic context,List<HospTransectionModel> datas,HospitalsModel widgetParameter) async {
    // _datas = datas;

    final _flashOnController = TextEditingController(text: "Flash on");
    final _flashOffController = TextEditingController(text: "Flash off");
    final _cancelController = TextEditingController(text: "Exit scan");

    var _aspectTolerance = 0.00;
    var _selectedCamera = -1;
    var _useAutoFocus = true;
    var _autoEnableFlash = false;

    String qrcode = '';
    String msg = '';
    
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

      await BarcodeScanner.scan(options: options)
      .then((result){
        qrcode = result.rawContent;
      }).catchError((onError){print('Error:  '+onError.toString());});
    } on PlatformException catch (e) {
      var result = ScanResult(
        type: ResultType.Error,
        format: BarcodeFormat.unknown,
      );

      if (e.code == BarcodeScanner.cameraAccessDenied) {
        qrcode = '';
        msg = 'The user did not grant the camera permission!';
        result.rawContent = msg;
      } else {
        qrcode = '';
        msg = 'Unknown error: $e';
        result.rawContent = msg;
      }
    }


    // if(Services().runOnMobliePhone==false){
    //  qrcode = '01-0005091';
    //   print("scan: " + qrcode);
    // }


    //var resultScan = {"qrcode": qrcode, "msg": msg, "data": tmp };
    //return resultScan;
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

    // print("scan: " + qrcode);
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
            // print('qtyWeight-----------------');
            // print(qtyWeight);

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


      // print(found);

      if(found==false){
                  String moveTo = 'hos';
                  // print(moveTo);
                  // if(qrcode.toString().substring(0,1)=="#"){moveTo='hos';}
                  HospitalsModel param  = widgetParameter;
                  if(param.tankcar=='Y' || qtyWeight=='0.00'){moveTo='car';}

                  await saveTransectionDTL(context, qrcode, qtyWeight,moveTo,true, param ,posGPS)
                  .then((value){
                    print(value);
                    if(value==null){
                        Services().alertOK(context, 'คิวอาร์โค้ด!!!', 'ไม่สารมารถบันทึกข้อมูลได้ !!!\n'+saveresult);
                      } else {
                        datas = HospTransectionModel().toMyLIST(value.jsonData, null);
                      }
                  })
                  .catchError((onError){
                    print("error!!! saveTransectionDTL(): " + onError);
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
        builder: (context) => new AlertDialog(
          title: new Text(title),
          content: new Text(
            content,textAlign: TextAlign.center,
            style: TextStyle(color: Colors.red),
          ),
          actions: <Widget>[
            new FlatButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: new Text('ตกลง'),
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
        builder: (context) => new AlertDialog(

          title: new Text('ถังมูลฝอย #'+qrcode),
          content: new Text(
            'น้ำหนักชั่งได้  '+qtyWeight+' กิโลกรัม\nต้องการนำถังใบนี้ ขึ้นรถ หรือไม่?'
            ,textAlign: TextAlign.center,
            style: TextStyle(color: Colors.red),
          ),
          actions: <Widget>[
            new FlatButton(
              onPressed: () { 
                result = 'hos';
                Navigator.of(context).pop(true);
                // Color color = Colors.blue;
                // showDialogConfirmMoveTo(context, qrcode, qtyWeight, 'hos',color,widgetParameter);
                },
              child: new Text('ไว้ที่เดิม',style: TextStyle(color: Colors.blue,fontWeight: FontWeight.bold),),
            ),
            new FlatButton(
              onPressed: () { 
                result = 'car';
                Navigator.of(context).pop(true);
                // Color color = Colors.green;
                // showDialogConfirmMoveTo(context, qrcode, qtyWeight, 'car',color,widgetParameter);
                },
              child: new Text('นำถังขี้นรถ',style: TextStyle(color: Colors.green,fontWeight: FontWeight.bold,),),
            ),
            new FlatButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: new Text('ย้อนกลับ',style: TextStyle(color: Colors.red,fontWeight: FontWeight.bold),),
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
        builder: (context) => new AlertDialog(
          title: new Text(title),
          content: new Text(
            content,textAlign: TextAlign.center,
            style: TextStyle(color: Colors.black38),
          ),
          actions: <Widget>[
            new FlatButton(
              onPressed: () { Navigator.of(context).pop(true); result = false; },
              child: new Text('ยกเลิก',style: TextStyle(color: Colors.red),),
            ),
            new FlatButton(
              onPressed: () { Navigator.of(context).pop(true); result = true; },
              child: new Text('ตกลง'),
            ),
          ],
        ),
      );
      return result;
  } 

  String saveresult;
  Future<SaveTransectionDTLModel> saveTransectionDTL(dynamic context,String qrcode,String qtyWeight,String moveTo,bool isScan, HospitalsModel widgetParameter,Position gps) async {
    
    String isscan = 'Y';
    if(isScan==false){isscan='N';}

    SaveTransectionDTLModel result = new SaveTransectionDTLModel();
    HospTransectionModel tmp = new HospTransectionModel();
    Services sv = Services();
    // print('param: '+param.toString());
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
              //  print(res);
              if(res['statusCode'].toString()=='200'){
                var body = json.decode(res['body']);
                //print(body);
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

                  result.newData = tmp;
                  result.jsonData = json.decode(json.encode(body['data']));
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
              print('err!!! searchTankQrCode() 1:  '+onError.toString());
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
  HospTransectionModel newData;
  dynamic jsonData;
  SaveTransectionDTLModel({
    this.newData,
    this.jsonData
  });
}