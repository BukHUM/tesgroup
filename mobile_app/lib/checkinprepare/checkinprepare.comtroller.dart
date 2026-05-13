import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'checkinprepare.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';




class CheckInPrepareController {
  List<MapDataLocalCheckIN> datas = <MapDataLocalCheckIN>[];
  TankChangeServiceResultGroupData dataBin = TankChangeServiceResultGroupData();
  List<SelectFactory> dtFac = <SelectFactory>[];
  List<HospitalsModel> tranSection = <HospitalsModel>[];
  // dynamic dataChkin = [];
  String facID = '';
  String carID = '';
  String carNo = '';
  bool isNeedCheckIN = true;
  String newscan = '';

  // Future<List<SelectFactory>> 
  void getdtFac(context,setState) async {
    List<SelectFactory> dt = <SelectFactory>[];
    late SelectFactory d;


    bool resSucc = false;

    dataBin.group1 = [];
    dataBin.group2 = [];

    final sv = Services();
    final params = {"id": ""};
    sv.apiUrl = 'api/mobiletransection/allfacAndCheckin';
    sv.showLoading = false;
    sv.loadingService(context).show();
    await sv.postData(params,context,null)
    .then((res) async {
      // appDebugLog(res); 
      setResultTodatas(res,context,setState);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        //  appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          var data = body['data'];
          // appDebugLog(body['tankcar']);

          setState((){
            int inewscan = 0;
            dataBin.group2 = TankChangeServiceModel.toMyLIST(body['tankcar'], null);
            for (var item in dataBin.group2) {
              inewscan += int.parse(item.newscan);
            }
            newscan = inewscan.toString();
          });
          // appDebugLog(data);
          for(int i=0;i<data.length;i++){
            var dt1 = data[i];
            d = SelectFactory();
            d.factoryid = dt1["id"].toString();
            d.factoryname = dt1["fac_name"].toString();
            dt.add(d);
          }
          resSucc = true;
          //getTransection(context);
        } else {
          dt = <SelectFactory>[];
          appDebugLog('Error3!!! ${res['body']}');
        }
      } else {
        dt = <SelectFactory>[];
        appDebugLog('Error2!!! ${res['body']}');
      }
    })
    .catchError((onError){
      dt = <SelectFactory>[];
      appDebugLog(onError.toString());
      Services().flushBarAlert(context, "error!!!", onError.toString(), 15, true);
    });

    // for(int i=1;i<200;i++){
    // d = new SelectFactory();
    // d.factoryid = i.toString();
    // d.factoryname = 'test'+i.toString();
    // dt.add(d);
    // }
    setState(() {
      dtFac = dt;
    });
    if(resSucc==true){
      await getTransection(context);
      // new Future.delayed(const Duration(milliseconds: 10), () {
      //   getTransection(context);
      // });
    }
    sv.loadingService(context).hide();
    // return dt;
  }

  getTransection(context) async{
    final sv1 = Services();
    List<HospitalsModel> listData = <HospitalsModel>[];
    final params = {"id": ""};
    sv1.showLoading = false;
    sv1.apiUrl = 'api/mobiletransection/hos';
    await sv1.postData(params,context,null).then((res) {
      //appDebugLog(res);
      //appDebugLog('-');appDebugLog('-');appDebugLog('-');
      if (res['statusCode'] == 200) {
        final body = jsonDecode(res['body']);
        //appDebugLog(body['data']);
        if (body['fnsuccess'] == 'true') {
          final x = HospitalsModel();
          listData = x.toMyLIST(body['data'], null,'hos');
          //appDebugLog(listData.length);
        } else {
          appDebugLog(res['body']);
        }
      } else {
        appDebugLog(res['body']);
      }
    }).catchError((onError) {
      appDebugLog('err->HospitalService.getTransection():  $onError');
    });
    tranSection = listData;
    
  }
 


  void getDTchange(setState,context,String factoryID) {
    if(carID==""){
      Services().alertOK(context, 'ทะเบียนรถ!!!', "โปรดสแกนทะเบียนรถก่อน!!!");
      return;
    }
    facID = factoryID;
    // setState((){
    //   dataBin.group1 = List();
    //   dataBin.group2 = List();
    // });
    Services sv = Services();
    TankChangeServiceResultGroupData datasGroup = TankChangeServiceResultGroupData();
      final params = {"group1": "fac", "gid1": facID, "group2": "car", "gid2": carID};
      // appDebugLog(params);
      sv.apiUrl = 'api/mobiletankforchange';
      sv.postData(params,context,null).then((res) {
        // appDebugLog('/////////////////////////////////////////////////////////////////');
        // appDebugLog(res);
        if (res['statusCode'] == 200) {
          final body = jsonDecode(res['body']);
          if (body['fnsuccess'] == 'true') {
            // appDebugLog(body['data']);
            var data = body['data'];
            // appDebugLog(data['group1']);
            datasGroup.group1 = TankChangeServiceModel.toMyLIST(data['group1'], null);
            datasGroup.group2 = TankChangeServiceModel.toMyLIST(data['group2'], null);
          } else {
            appDebugLog(res['body']);
          }
        } else {
          appDebugLog(res['body']);
        }
        setState((){
          dataBin.group1 = datasGroup.group1;
          dataBin.group2 = datasGroup.group2;
        });
      }).catchError((onError) {
        appDebugLog('err1->CheckInPrepareController.getDTchange():  $onError');
      });
  }


  Future scanQr(context,setState,String typeProcess) async {
    if(typeProcess=='tanktocar'){
      if(facID==''){Services().alertOK(context, "เลือกโรงกำจัด!!!", "โปรดเลือกโรงกำจัดก่อน !!!");return;}
      if(carID==''){Services().alertOK(context, "ทะเบียนรถ!!!", "โปรดสแกนคิวอาร์โค้ดทะเบียนรถก่อน !!!");return;}
    }
    var qrcode='';
    try {
      final scanResult = await scanBarcodeOrQr(context as BuildContext);
      qrcode = scanResult ?? '';
      //appDebugLog("scan: " + qrcode);
      if(Services().runOnMobliePhone==false){
        if (qrcode==''){

          if(typeProcess=='checkin'){ 
            qrcode='TESD039'; // พนักงนขับรถ
            // qrcode='TESM157'; // พนักงานเก็บขน
            // qrcode='03-0000001'; // ทะเบียนรถ
            // qrcode='05-0000001'; // เครื่องพิมพ์เอกสาร
            // qrcode='06-0000001'; // เครื่องชั่งน้ำหนัก
            
            // qrcode='02-0000001'; // ชานลเองครัช
            //qrcode='04-0000001'; // UPS เครื่องสำรองไฟ
            }

          if(typeProcess=='tanktocar'){ 
            qrcode='01-0000003'; // ถัง
            }
        }
      }
      // appDebugLog('----------------------------------------------');
      // appDebugLog('OK');
    } catch (e) {
      qrcode='';
      Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
    }


    if(qrcode!=''){
      bool isSAVE = true;
      if(typeProcess=='tanktocar'){isSAVE = checkBinInFAC(qrcode);}
      // appDebugLog('----------------------------------------------');
      // appDebugLog(isSAVE);
      if(isSAVE){
        saveDATA(qrcode,context,setState,typeProcess);
      } else {
        if(checkBinInCAR(qrcode)==false){
          Services().alertOK(context, "คิวอาร์โค้ด!!!", "ไม่พบคิวอาร์โค้ดนี้ในโรงกำจัด !!!");
        } else {
          Services().alertOK(context, "คิวอาร์โค้ด!!!", "คิวอาร์โค้ดนี้ถังนี้อยู่ในรถแล้ว !!!");
        }
      }
    }
  }
  
  bool checkBinInFAC(String scanQR){
    bool found = false;
    for (var i = 0; i < dataBin.group1.length; i++) {
      TankChangeServiceModel d = dataBin.group1[i];
      String qr = d.qr;
      if(qr==scanQR){
        found = true;
        break;
      }
    }
    return found;
  }
  bool checkBinInCAR(String scanQR){
    bool found = false;
    for (var i = 0; i < dataBin.group2.length; i++) {
      TankChangeServiceModel d = dataBin.group2[i];
      String qr = d.qr;
      if(qr==scanQR){
        found = true;
        break;
      }
    }
    return found;
  }  

  bool chkBinOnSite(String qrcode){
    bool found = false;
    // appDebugLog('///////////////////////////////////////////////////////');
    // appDebugLog(tranSection.length);
    for (var tn in tranSection) {
      for (var bn in dataBin.group1) {
        if(qrcode==bn.qr){
          appDebugLog('${tn.zoneid}/${bn.onsite}');
          if(tn.zoneid==bn.onsite){found=true;break;}
        }
      }
    }
    return found;
  }



  void saveDATA(String qrcode,context,setState,String typeProcess) async{
    // var flsh = Services().flushBarAlert(context, 'GPS', 'กำลังค้นหาพิกัด...', 60, true);
    final pos = await GeoLocateServices().getPositionAndAddress();
    if (pos.position == null) {
      Services().alertOK(context, 'GPS', 'ไม่สามารถระบุพิกัดได้');
      return;
    }
    String latitude = pos.position!.latitude.toString();
    String longitude = pos.position!.longitude.toString();
    String chkaddress = pos.fullAddress;
    
    Services sv = Services();
    var param = {};
    
    if(typeProcess=='checkin'){
      sv.apiUrl = 'api/checkin'; 
      param = { 
                "qrcode": qrcode,
                "latitude":latitude,
                "longitude":longitude,
                "chk_address":chkaddress
              };
    }

    if(typeProcess=='tanktocar'){
      if(chkBinOnSite(qrcode)==false){
        Services().alertOK(context, "คิวอาร์โค้ด!!!", "คิวอาร์โค้ดนี้ไม่ตรงสาย ไม่สามารถนำขึ้นรถ !!!");  
        return;
      }
      
      sv.apiUrl = 'api/savetanknoscanqrcode';
      param = { 
                "id": "",
                "inactive": "0",
                "qr": qrcode,
                "tn_id": "-1",
                "dt_group": 'car',
                "group_id": carID,
                "lat":latitude,
                "lng":longitude,
                "fac_id":facID
              };      
    }

    // appDebugLog(param);

    sv.postData(param,context,null).then((res) {
      // Loading dialog is closed in [Services.postData] when [showLoading] is true (default).
      // appDebugLog(res);
      if(typeProcess=='checkin'){setResultTodatas(res,context,setState);}
      if(typeProcess=='tanktocar'){ setResultSaveTodataBin(res,context,setState);}
    }).catchError((onError) {
        Services().alertOK(context, 'ผิดพลาด!!!', onError);
    });
  }

  setResultTodatas(res,context,setState){
    //  appDebugLog(res);
      // appDebugLog(res["body"]);
      //dataChkin=[];
      dynamic dataChkin = [];
      if (res["statusCode"].toString() == '200') {
        dataChkin = json.decode(res["body"]);
        if(dataChkin["fnsuccess"].toString()=='false'){
          Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!')
          .then((value) {
            
          });
          return;
        }

        isNeedCheckIN=true;
        final rawCheckin = dataChkin["checkin"];
        final List<dynamic> checkin = rawCheckin is List ? List<dynamic>.from(rawCheckin) : <dynamic>[];
        List<MapDataLocalCheckIN> dt = <MapDataLocalCheckIN>[];
        for (var i = 0; i < checkin.length; i++) {
          final row = checkin[i];
          if (row is! Map) continue;
          dt.add(MapDataLocalCheckIN(
            fullname: '${row["full_name"] ?? ''}',
            checkin: '${row["checkin"] ?? ''}',
          ));
          if ('${row['data_type'] ?? ''}' == 'emp') {
            isNeedCheckIN = false;
          }
        }
        setState((){
          datas = dt;
          dataBin.group2 = TankChangeServiceModel.toMyLIST(dataChkin["tankcar"], null);
        });

        for (var i = 0; i < checkin.length; i++) {
          final row = checkin[i];
          if (row is! Map) continue;
          if ('${row['data_type'] ?? ''}' == 'car') {
            setState(() {
              carID = '${row['user_id'] ?? ''}';
              carNo = '${row['full_name'] ?? ''}';
            });
            Services().setGlobalVariable(Services().keyCarID, carID);
            break;
          }
        }
      } else {
        appDebugLog(res["statusCode"]);
        try {
          final body = json.decode(res["body"].toString());
          appDebugLog(body["message"]);
        } catch (_) {}
      }


      // appDebugLog(dataChkin);
  }

  setResultSaveTodataBin(res,context,setState){
    if (res["statusCode"].toString() == '200') {
      var body = json.decode(res["body"]);
      if(body["fnsuccess"].toString()=='false'){
        Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!');
        return;
      }
      // var bin_fac = body["bin_fac"];  
      // var bin_car = body["bin_car"];
      // appDebugLog(bin_fac);
      // appDebugLog(bin_car);
      newscan = '0';
      setState((){
        dataBin.group1 = TankChangeServiceModel.toMyLIST(body['bin_fac'], null);
        dataBin.group2 = TankChangeServiceModel.toMyLIST(body['bin_car'], null);
        for (var d in dataBin.group2) {
          if(d.newscan!='0'){
            newscan = (int.parse(newscan)+1).toString();
          }
        }
      });
    }
  }

















}



class TankChangeServiceModel {
  String no;
  String id;
  String qrid;
  String qr;
  String tankweight;
  String onsite;
  String newscan;
  TankChangeServiceModel({
    this.no = '',
    this.id = '',
    this.qrid = '',
    this.qr = '',
    this.tankweight = '',
    this.onsite = '',
    this.newscan = '',
  });

  static List<TankChangeServiceModel> toMyLIST(dynamic json, dynamic newData) {
    final List<TankChangeServiceModel> data = <TankChangeServiceModel>[];
    if (newData != null && newData != '') {
      data.add(TankChangeServiceModel.fromJson(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(TankChangeServiceModel.fromJson(item));
      }
    }
    return data;
  }

  factory TankChangeServiceModel.fromJson(dynamic json) {
    return TankChangeServiceModel(
      id: json['id']?.toString() ?? '',
      qrid: json['qr_id']?.toString() ?? '',
      qr: json['qr']?.toString() ?? '',
      tankweight: json['tank_weight']?.toString() ?? '',
      onsite: json['onsite']?.toString() ?? '',
      newscan: json['newscan']?.toString() ?? '',
    );
  }
}

class TankChangeServiceResultGroupData {
  List<TankChangeServiceModel> group1;
  List<TankChangeServiceModel> group2;
  TankChangeServiceResultGroupData({
    List<TankChangeServiceModel>? group1,
    List<TankChangeServiceModel>? group2,
  })  : group1 = group1 ?? <TankChangeServiceModel>[],
        group2 = group2 ?? <TankChangeServiceModel>[];
}
