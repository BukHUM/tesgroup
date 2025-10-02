

import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:barcode_scan/barcode_scan.dart';
import 'package:flutter/services.dart';
import 'package:geolocator/geolocator.dart';



class TankChangeService {
  TankChangeService();


  Future<ResultGroupData> getTankChange(String dtgroup,String dtgroupID,BuildContext context,String tnid) async {
    //print(dtgroup);
    //print(dtgroupID);

    List<TankChangeModel> listDataGroup1 = new List();
    List<TankChangeModel> listDataGroup2 = new List();

    final sv = new Services();
    var listData;
    var carid;
    String qtyscan = '0';

    await sv.getGlobalVariable(sv.keyCarID).then((carID) async {
      if(carID==''){
        carid = carID;
        //listData = new ResultGroupData(group1: [], group2: []);
        listData = null;
      } else {
          //int gid2 = int.parse(id);
          final params = {"group1": dtgroup, "gid1": dtgroupID, "group2": "car", "gid2": carID, "tnid": tnid};
          print(params);
          sv.apiUrl = 'api/mobiletankforchange';
          await sv.postData(params,context,null).then((res) {
            // print(res);
            if (res['statusCode'] == 200) {
              final body = jsonDecode(res['body']);
              if (body['fnsuccess'] == 'true') {
                final x = new TankChangeModel();
                final data = body['data'];
                qtyscan = body['qty_scan'];
                listDataGroup1 = x.toMyLIST(data['group1'], null);
                listDataGroup2 = x.toMyLIST(data['group2'], null);
              } else {
                print(res['body']);
              }
            } else {
              print(res['body']);
            }
          }).catchError((onError) {
            print('err1->TankChangeService.getTransection():  ' + onError.toString());
          });
      }
    }).catchError((onError) {
      print('err2->TankChangeService.getGlobalVariable():  ' + onError.toString());
    });
    if(carid!=''){listData = new ResultGroupData(group1: listDataGroup1, group2: listDataGroup2, qtyscan: qtyscan);}
    return listData;
  }  



  Future<TankChangeModel> scanQr(dynamic context,String dtGroup,HospitalsModel transection,List<TankChangeModel> dataGroup12,Position pos) async {
    final _flashOnController = TextEditingController(text: "Flash on");
    final _flashOffController = TextEditingController(text: "Flash off");
    final _cancelController = TextEditingController(text: "Cancel");

    var _aspectTolerance = 0.00;
    var _selectedCamera = -1;
    var _useAutoFocus = true;
    var _autoEnableFlash = false;  
    TankChangeModel newData;

    String zoneid = transection.zoneid;
    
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
      // print("scan: " + qrcode);
      if(Services().runOnMobliePhone==false){qrcode='01-0000117';}
      
      
      //  qrcode='01-0000004';


      if(qrcode!=''){
        bool found = hasQrCode(qrcode, dataGroup12);
        if(found==true){
          // print('**********');
          // print(found);
          // print(transection.dtgroup);
          if(transection.dtgroup!='fac'){
            if(hasQrCodeOnSite(qrcode, dataGroup12,zoneid)==false){
              new Services().alertOK(context, 'คิวอาร์โค้ดผิดพลาด!!!', 'คิวอาร์โค้ดนี้ไม่ตรงสาย โปรดตรวจสอบข้อมูล!!!');
              return null;            
            }
          }
          Services sv = new Services();
          String groupid = '';
          await sv.getGlobalVariable(sv.keyCarID)
          .then((value) async {
            if(dtGroup=='car'){
              if(value==''){
                new Services().alertOK(context, 'ทะเบียนรถผิดพลาด', 'โปรดสแกนทะเบียนรถ!!!');
                return null;
              }
              groupid = value;
            }else{
              dtGroup = transection.dtgroup;
              if(dtGroup=='hos'){groupid = transection.hospitalid;}
              if(dtGroup=='fac'){groupid = transection.factoryid;}
            }
            //print(transection.toJson());
            var pr = Services().loadingService(context);
            await pr.show();
            final params = {
              'id':'',
              'inactive':'0',
              'qr':qrcode, 
              'tn_id':transection.id,
              'dt_group':dtGroup,
              'group_id':groupid,
              "lat":pos.latitude.toString(),
              "lng":pos.longitude.toString()
            }; 
            print('params: '+params.toString());
            sv.apiUrl = 'api/savetanknoscanqrcode';
            await sv.postData(params,context,null)
            .then((res){
              pr.hide();
              // print(res);
              var body = json.decode(res['body']);
              String fnsuccess = body['fnsuccess'];
              if(fnsuccess=='true'){
                  String tankweight = body['tank_weight'].toString();
                  String tankid = body['tank_id'].toString();
                  String id = body['id'].toString();
                  String qtyscan = body['qty_scan'].toString();
                  var tmp = json.decode(json.encode({"id":id, "tank_weight":tankweight, "tank_id":tankid, "qr":qrcode, "qty_scan":qtyscan}));
                  TankChangeModel data = new TankChangeModel.fromJson(tmp);
                  newData = data;
              } else {
                  //var tmp = json.decode(json.encode({"id":"", "tank_weight":"", "tank_id":"", "qr": body['msg']}));
                  //TankChangeModel data = new TankChangeModel.fromJson(tmp);
                  //newData = data;
                  newData = null;
              }
            })
            .catchError((onError){
              pr.hide();
              print('err-3!!! scanQr(): '+onError.toString());
              newData = null;
            });
          })
          .catchError((onError){
            print('err-1!!! scanQr(): '+onError.toString());
              newData = null;
          });
        } else {
          new Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่มีคิวอาร์โค้ดชุดนี้ในนรถ!!!');
        }
      }
    } on PlatformException catch (e) {
      print('err-2!!! ScanQr(): '+e.toString());
      newData = null;
    }
    return newData;
  }


  bool hasQrCode(String qr,List<TankChangeModel> dataGroup12){
    bool found = false;
    for(var d in dataGroup12) { 
      // print('hasQrCode---------------------');
      // print(d.qr);
      if(d.qr==qr){found=true;break;}
    }
    return found;
  }

  bool hasQrCodeOnSite(String qr,List<TankChangeModel> dataGroup12,String zoneid){
    bool found = false;
    for(var d in dataGroup12) { 
      if(d.qr==qr){
        if(d.onsite==zoneid){
          found=true;break;
        }
      }
    }
    return found;
  }










}


// class ResultResponse {
//   String fnsuccess;
//   String msg;
//   String id;
//   ResultResponse({
//     this.fnsuccess,
//     this.msg,
//     this.id
//   });
//   ResultResponse.fromJson(dynamic json) {
//     fnsuccess = json['fnsuccess'].toString();
//     msg = json['msg'].toString();
//     id = json['id'].toString();
//   }
// }