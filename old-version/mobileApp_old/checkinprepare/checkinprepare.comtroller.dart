import 'dart:convert';
import 'package:barcode_scan/barcode_scan.dart';
import 'package:barcode_scan/model/scan_options.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'checkinprepare.model.dart';




class CheckInPrepareController {
  List<MapDataLocalCheckIN> datas = List();
  TankChangeServiceResultGroupData dataBin = new TankChangeServiceResultGroupData();
  List<SelectFactory> dtFac = List();
  List<HospitalsModel> tranSection = List();
  // dynamic dataChkin = [];
  String facID = '';
  String carID = '';
  String carNo = '';
  bool isNeedCheckIN = true;
  String newscan = '';

  // Future<List<SelectFactory>> 
  void getdtFac(context,setState) async {
    List<SelectFactory> dt = List();
    SelectFactory d;


    bool resSucc = false;

    dataBin.group1 = [];
    dataBin.group2 = [];

    final sv = new Services();
    final params = {"id": ""};
    sv.apiUrl = 'api/mobiletransection/allfacAndCheckin';
    sv.showLoading = false;
    sv.loadingService(context).show();
    await sv.postData(params,context,null)
    .then((res) async {
      // print(res); 
      setResultTodatas(res,context,setState);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        //  print(body);
        if (body['fnsuccess'] == 'true') {
          var data = body['data'];
          // print(body['tankcar']);

          setState((){
            int inewscan = 0;
            dataBin.group2 = TankChangeServiceModel().toMyLIST(body['tankcar'], null);
            dataBin.group2.forEach((item) {
              inewscan += int.parse(item.newscan);
            });
            newscan = inewscan.toString();
          });
          // print(data);
          for(int i=0;i<data.length;i++){
            var dt1 = data[i];
            d = new SelectFactory();
            d.factoryid = dt1["id"].toString();
            d.factoryname = dt1["fac_name"].toString();
            dt.add(d);
          }
          resSucc = true;
          //getTransection(context);
        } else {
          dt = List();
          print('Error3!!! '+res['body'].toString());
        }
      } else {
        dt = List();
        print('Error2!!! '+res['body'].toString());
      }
    })
    .catchError((onError){
      dt = List();
      print(onError.toString());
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
    final sv1 = new Services();
    List<HospitalsModel> listData = new List();
    final params = {"id": ""};
    sv1.showLoading = false;
    sv1.apiUrl = 'api/mobiletransection/hos';
    await sv1.postData(params,context,null).then((res) {
      //print(res);
      //print('-');print('-');print('-');
      if (res['statusCode'] == 200) {
        final body = jsonDecode(res['body']);
        //print(body['data']);
        if (body['fnsuccess'] == 'true') {
          final x = new HospitalsModel();
          listData = x.toMyLIST(body['data'], null,'hos');
          //print(listData.length);
        } else {
          print(res['body']);
        }
      } else {
        print(res['body']);
      }
    }).catchError((onError) {
      print('err->HospitalService.getTransection():  ' + onError.toString());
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
    Services sv = new Services();
    TankChangeServiceResultGroupData datasGroup = new TankChangeServiceResultGroupData();
      final params = {"group1": "fac", "gid1": facID, "group2": "car", "gid2": carID};
      // print(params);
      sv.apiUrl = 'api/mobiletankforchange';
      sv.postData(params,context,null).then((res) {
        // print('/////////////////////////////////////////////////////////////////');
        // print(res);
        if (res['statusCode'] == 200) {
          final body = jsonDecode(res['body']);
          if (body['fnsuccess'] == 'true') {
            // print(body['data']);
            var data = body['data'];
            // print(data['group1']);
            datasGroup.group1 = TankChangeServiceModel().toMyLIST(data['group1'], null);
            datasGroup.group2 = TankChangeServiceModel().toMyLIST(data['group2'], null);
          } else {
            print(res['body']);
          }
        } else {
          print(res['body']);
        }
        setState((){
          dataBin.group1 = datasGroup.group1;
          dataBin.group2 = datasGroup.group2;
        });
      }).catchError((onError) {
        print('err1->CheckInPrepareController.getDTchange():  ' + onError.toString());
      });
  }


  Future scanQr(context,setState,String typeProcess) async {
    if(typeProcess=='tanktocar'){
      if(facID==''){Services().alertOK(context, "เลือกโรงกำจัด!!!", "โปรดเลือกโรงกำจัดก่อน !!!");return;}
      if(carID==''){Services().alertOK(context, "ทะเบียนรถ!!!", "โปรดสแกนคิวอาร์โค้ดทะเบียนรถก่อน !!!");return;}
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
      // print('----------------------------------------------');
      // print('OK');
    } on PlatformException catch (e) {
      // print('----------------------------------------------');
      // print(e.message);
      qrcode='';
      // var result = ScanResult(
      //   type: ResultType.Error,
      //   format: BarcodeFormat.unknown,
      // );
      if (e.code == BarcodeScanner.cameraAccessDenied) {
        Services().alertOK(context, 'Camera Access Denied', 'The user did not grant the camera permission!!!');
      } else {
        Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
      }
    }


    if(qrcode!=''){
      bool isSAVE = true;
      if(typeProcess=='tanktocar'){isSAVE = checkBinInFAC(qrcode);}
      // print('----------------------------------------------');
      // print(isSAVE);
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
    // print('///////////////////////////////////////////////////////');
    // print(tranSection.length);
    for (var tn in tranSection) {
      for (var bn in dataBin.group1) {
        if(qrcode==bn.qr){
          print(tn.zoneid.toString()+'/'+bn.onsite.toString());
          if(tn.zoneid==bn.onsite){found=true;break;}
        }
      }
    }
    return found;
  }



  PositionAndAddress pos;
  void saveDATA(String qrcode,context,setState,String typeProcess) async{
    // var flsh = Services().flushBarAlert(context, 'GPS', 'กำลังค้นหาพิกัด...', 60, true);
    if(pos == null){
      Services().loadingService(context).show();
      pos = await GeoLocateServices().getPositionAndAddress();
      // print('/////////////////////get pos////////////////////////////////////');
    }
    // Services().loadingService(context).hide();
    // flsh.dismiss(context);
    String _latitude = pos.position.latitude.toString();
    String _longitude = pos.position.longitude.toString();
    String _chkaddress = pos.fullAddress;
    
    Services sv = Services();
    var param = {};
    
    if(typeProcess=='checkin'){
      sv.apiUrl = 'api/checkin'; 
      param = { 
                "qrcode": qrcode,
                "latitude":_latitude,
                "longitude":_longitude,
                "chk_address":_chkaddress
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
                "lat":_latitude,
                "lng":_longitude,
                "fac_id":facID
              };      
    }

    // print(param);

    sv.postData(param,context,null).then((res) {
    Services().loadingService(context).hide();
      // print(res);
      if(typeProcess=='checkin'){setResultTodatas(res,context,setState);}
      if(typeProcess=='tanktocar'){ setResultSaveTodataBin(res,context,setState);}
    }).catchError((onError) {
        Services().loadingService(context).hide();
        Services().alertOK(context, 'ผิดพลาด!!!', onError);
    });
  }

  setResultTodatas(res,context,setState){
    //  print(res);
      // print(res["body"]);
      //dataChkin=[];
      dynamic dataChkin = [];
      if (res["statusCode"].toString() == '200') {
        dataChkin = json.decode(res["body"]);
        if(dataChkin["fnsuccess"].toString()=='false'){
          Services().loadingService(context).hide();
          Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!')
          .then((value) {
            
          });
          return;
        }

        isNeedCheckIN=true;
        var checkin = dataChkin["checkin"];
        List<MapDataLocalCheckIN> dt = List();
        for (var i = 0; i < checkin.length; i++) {
          var row = checkin[i];
          MapDataLocalCheckIN d = new MapDataLocalCheckIN();
          d.checkin = row["checkin"].toString();
          d.fullname = row["full_name"].toString();
          dt.add(d);
          if(row['data_type'].toString()=='emp'){isNeedCheckIN=false;}
        }
        setState((){
          datas = dt;
          dataBin.group2 = TankChangeServiceModel().toMyLIST(dataChkin["tankcar"], null);
        });
      } else {
        print(dataChkin["statusCode"]);
        var body = json.decode(dataChkin["body"]);
        print(body["message"]);
      }
    

      var checkin = dataChkin["checkin"];
      for (var i = 0; i < checkin.length; i++) {
        var row = checkin[i];
        if(row['data_type'].toString()=='car'){
          setState((){
            carID = row['user_id'].toString();
            carNo = row['full_name'].toString();
          });
          Services().setGlobalVariable(Services().keyCarID, carID);
          //getDTchange(setState,context,facID);
          break;
        }
      }


      // print(dataChkin);
  }

  setResultSaveTodataBin(res,context,setState){
    Services().loadingService(context).hide();
    if (res["statusCode"].toString() == '200') {
      var body = json.decode(res["body"]);
      if(body["fnsuccess"].toString()=='false'){
        Services().alertOK(context, 'ผิดพลาด!!!', 'ไม่พบข้อมูลในระบบ!!!');
        return;
      }
      // var bin_fac = body["bin_fac"];  
      // var bin_car = body["bin_car"];
      // print(bin_fac);
      // print(bin_car);
      newscan = '0';
      setState((){
        dataBin.group1 = TankChangeServiceModel().toMyLIST(body['bin_fac'], null);
        dataBin.group2 = TankChangeServiceModel().toMyLIST(body['bin_car'], null);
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
  String id; //tb_tank_no_scan.id
  String qrid;
  String qr;
  String tankweight;
  String onsite;
  String newscan;
  TankChangeServiceModel({
    this.no,
    this.id,
    this.qrid,
    this.qr,
    this.tankweight,
    this.onsite,
    this.newscan,
  });
  List toMyLIST(dynamic json,dynamic newData) {
    final List<TankChangeServiceModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(TankChangeServiceModel.fromJson(newData));}
    for (var item in json) {
      _data.add(TankChangeServiceModel.fromJson(item));
    }
    return _data;
  }
  TankChangeServiceModel.fromJson(dynamic json) {
    id = json['id'].toString();
    qrid = json['qr_id'].toString();
    qr = json['qr'].toString();
    tankweight = json['tank_weight'].toString();
    onsite = json['onsite'].toString();
    newscan = json['newscan'].toString();
  }

  // Map<String, dynamic> toJson() {
  // final Map<String, dynamic> data = new Map<String, dynamic>();
  //   data['id']=this.id;
  //   data['tankid']=this.tankid;
  //   data['qr']=this.qr;
  //   data['tankweight']=this.tankweight;
  // return data;
  // }
  
}

class TankChangeServiceResultGroupData {
  List<TankChangeServiceModel> group1;
  List<TankChangeServiceModel> group2;
  TankChangeServiceResultGroupData({this.group1,this.group2});
}