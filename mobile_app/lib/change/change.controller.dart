

import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:geolocator/geolocator.dart';



class TankChangeService {
  TankChangeService();


  Future<ResultGroupData> getTankChange(String dtgroup,String dtgroupID,BuildContext context,String tnid) async {
    //print(dtgroup);
    //print(dtgroupID);

    List<TankChangeModel> listDataGroup1 = <TankChangeModel>[];
    List<TankChangeModel> listDataGroup2 = <TankChangeModel>[];

    final sv = Services();
    ResultGroupData? listData;
    String carID = '';
    String qtyscan = '0';

    await sv.getGlobalVariable(sv.keyCarID).then((carIDVal) async {
      carID = carIDVal;
      if(carIDVal==''){
        //listData = new ResultGroupData(group1: [], group2: []);
        listData = null;
      } else {
          if (!context.mounted) return;
          //int gid2 = int.parse(id);
          final params = {"group1": dtgroup, "gid1": dtgroupID, "group2": "car", "gid2": carIDVal, "tnid": tnid};
          print(params);
          sv.apiUrl = 'api/mobiletankforchange';
          await sv.postData(params,context,null).then((res) {
            if (!context.mounted) return;
            // print(res);
            if (res['statusCode'] == 200) {
              final body = jsonDecode(res['body']);
              if (body['fnsuccess'] == 'true') {
                final x = TankChangeModel();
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
            print('err1->TankChangeService.getTransection():  $onError');
          });
      }
    }).catchError((onError) {
      print('err2->TankChangeService.getGlobalVariable():  $onError');
    });
    if(carID!=''){listData = ResultGroupData(group1: listDataGroup1, group2: listDataGroup2, qtyscan: qtyscan);}
    return listData ?? ResultGroupData(group1: <TankChangeModel>[], group2: <TankChangeModel>[], qtyscan: '0');
  }  



  Future<TankChangeModel?> scanQr(dynamic context,String dtGroup,HospitalsModel transection,List<TankChangeModel> dataGroup12,Position pos) async {
    TankChangeModel? newData;

    String zoneid = transection.zoneid;
    
    try {
      final scanResult = await scanBarcodeOrQr(context as BuildContext);
      String qrcode = scanResult ?? '';
      if(Services().runOnMobliePhone==false){qrcode='01-0000117';}

      if(qrcode!=''){
        bool found = hasQrCode(qrcode, dataGroup12);
        if(found==true){
          if(transection.dtgroup!='fac'){
            if(hasQrCodeOnSite(qrcode, dataGroup12,zoneid)==false){
              Services().alertOK(context, 'คิวอาร์โค้ดผิดพลาด!!!', 'คิวอาร์โค้ดนี้ไม่ตรงสาย โปรดตรวจสอบข้อมูล!!!');
              return null;            
            }
          }
          Services sv = Services();
          String groupid = '';
          await sv.getGlobalVariable(sv.keyCarID)
          .then((value) async {
            if(dtGroup=='car'){
              if(value==''){
                Services().alertOK(context, 'ทะเบียนรถผิดพลาด', 'โปรดสแกนทะเบียนรถ!!!');
                return;
              }
              groupid = value;
            }else{
              dtGroup = transection.dtgroup;
              if(dtGroup=='hos'){groupid = transection.hospitalid;}
              if(dtGroup=='fac'){groupid = transection.factoryid;}
            }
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
            print('params: $params');
            sv.apiUrl = 'api/savetanknoscanqrcode';
            await sv.postData(params,context,null)
            .then((res){
              pr.hide();
              var body = json.decode(res['body']);
              String fnsuccess = body['fnsuccess'];
              if(fnsuccess=='true'){
                  String tankweight = body['tank_weight'].toString();
                  String tankid = body['tank_id'].toString();
                  String id = body['id'].toString();
                  String qtyscan = body['qty_scan'].toString();
                  var tmp = json.decode(json.encode({"id":id, "tank_weight":tankweight, "tank_id":tankid, "qr":qrcode, "qty_scan":qtyscan}));
                  TankChangeModel data = TankChangeModel.fromJson(tmp);
                  newData = data;
              } else {
                  newData = null;
              }
            })
            .catchError((onError){
              pr.hide();
              print('err-3!!! scanQr(): $onError');
              newData = null;
            });
          })
          .catchError((onError){
            print('err-1!!! scanQr(): $onError');
              newData = null;
          });
        } else {
          Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่มีคิวอาร์โค้ดชุดนี้ในนรถ!!!');
        }
      }
    } catch (e) {
      print('err-2!!! ScanQr(): $e');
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