import 'dart:convert';

import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/utils/services.dart';


class HospTransctionCtrl {

  Future<List<HospTransectionModel>> deleteAndinsertTransectionDTL(dynamic context, String transectionid,String seq,String qrcode) async{
    // List<HospTransectionModel> datas = List();

    // print('>>>>>>>>>>>>>>>>>>> seq: ' + seq);
    //return null;
    List<HospTransectionModel> result= List();
    Services sv = Services();
    var param = {"transection_id":transectionid,"seq":seq,"qrcode":qrcode,"dt_group":"car"};
    print('param: '+param.toString());
    sv.apiUrl = 'api/transectiondtl/del';
    await sv.postData(param,context,null)
    .then((res){
      // print('---------------------------------------------------------------');
      // print(res);
      if(res['statusCode'].toString()=='200'){
        var body = json.decode(res['body']);
        print(body);
        if(body['fnsuccess'].toString()=='true'){
          var jsn = json.decode(json.encode(body['data']));
          result = new HospTransectionModel().toMyLIST(jsn,null);
        } else {
          result = null;
          print('Error3!!! deleteTransectionDTL():  '+res['msg'].toString());
        }
      }else{
        result = null;
        print('Error2!!! deleteTransectionDTL():  '+res['statusCode'].toString());
      }
    })
    .catchError((onError){
      result = null;
      print('Error1!!! deleteTransectionDTL():  '+onError.toString());
    });
    return result; 
  }

  Future<List<HospTransectionModel>> saveTankChangeToCAR(context, widget,HospTransectionModel data) async{
    List<HospTransectionModel> dataRES = List();
    ResultTransectionEMP resEMP = widget.resultTransectionEMP;
    HospitalsModel parameters  = widget.parameters;
    String groupid;
    String dtgroup;

    if(data.moveto=='car'){
      dtgroup='hos';
      groupid = parameters.hospitalid;
    }else{
      dtgroup='car';
      for (var i = 0; i < resEMP.datas.length; i++) {
        if(resEMP.datas[0].dtgroup=='car_no'){
          groupid = resEMP.datas[0].qrid;
          break;
        }
      }
    }

    if(groupid==''){
      Services().alertOK(context, "ทะเบียนรถ!!!", "โปรดสแกนทะเบียนรถอีกครั้ง !!!");
      return null;
    }


    String transectionid = parameters.id;
    String tndtlid = data.id;
    String qrcode = data.qrcode;

    
    Services sv = Services();
    var param = {"tn_id":transectionid,"tndtl_id":tndtlid,"qrcode":qrcode,"dt_group":dtgroup,"group_id":groupid};
    // print('param: '+param.toString());
    sv.apiUrl = 'api/tanknoscan/changeto';
    await sv.postData(param,context,null)
    .then((res){
      // print('*********************************');
      // print(res);
      if(res['statusCode'].toString()=='200'){
        var body = json.decode(res['body']);
        if(body['fnsuccess'].toString()=='true'){
          var jsn = json.decode(json.encode(body['data']));
          dataRES = HospTransectionModel().toMyLIST(jsn, null);
        }
      } else {
        dataRES = null;
      }
    })
    .catchError((onError){
      dataRES = null;
      print('error!!! saveTankChangeToCAR(): ' + onError);
    });
    return dataRES;
  }
 


  //Future<List<HospTransectionModel>> getData(dynamic context,HospitalsModel parameters) async {
  Future<dynamic> getData(dynamic context,HospitalsModel parameters) async {
    List<HospTransectionModel> datas = List();
    HospitalsModel tn = new HospitalsModel();
    int sign;
    var qrcodecanover;

    dynamic tankhos = [];
    dynamic tankcar = [];

    Services sv = Services();
    var param = {"transection_id":parameters.id,"hospital_id":parameters.hospitalid,"car_id":parameters.carid,"zone_id":parameters.zoneid,};
    // print('param: '+param.toString());
    sv.apiUrl = 'api/transectiondtl/get';
    await sv.postData(param,context,null)
    .then((res){
      // print('-----------------------------');
      // print(res);

      datas = List();
      sign = 0;
      qrcodecanover=null;
      if(res['statusCode'].toString()=='200'){
        var body = json.decode(res['body']);
        // print('-----------------------------');
        // print(body);
        if(body['fnsuccess'].toString()=='true'){
          tankhos = body['tank_hos'];
          tankcar = body['tank_car'];
          var jsn = json.decode(json.encode(body['data']));
          datas = HospTransectionModel().toMyLIST(jsn, null);
          String tntankcar = body['tn_tankcar'].toString();
          // print('-----------------------------');
          // print(parameters.tankcar);
          // print(tntankcar);
          if(parameters.tankcar!=tntankcar){
            Services().alertOK(context, 'ผิดพลาด!!!', 'โปรดกลับไปเลือกโรงพยาบาลใหม่');
            return null;
          }
          sign = int.parse(body['sign'].toString());
          qrcodecanover = body['qrcode_can_over'];
        } else {
          print('Error3!!! msg: '+body['fnsuccess'].toString());
          return null;
        }
      } else {
        print('Error2!!! statusCode: '+res['statusCode'].toString());
        return null;
      }
    })
    .catchError((onError){
      sign = 0;
      datas = List();
      qrcodecanover=null;
      print('Error1!!! getData(): '+onError.toString());
      return null;
    });
    return {"data":datas,"tn":tn,"sign":sign,"qrcode_can_over":qrcodecanover,"tank_hos":tankhos,"tank_car":tankcar};
  }  




}