
import 'package:flutter/cupertino.dart';

class HospTransectionModel {
	String id;
	String transectionid;
	String seq;
	String wastetypeid;
	String qrid;
	String tankweight;
	String wasteweight;
	String tankwasteweight;
  String qrcode;
  String idtanknoscan;
  String moveto;
  String tankcar; //ใช้เช็คถัง ตอนสแกนถังลงไว้ที่ศูนย์กำจัด ต้องเป้น 0 ทุกรายการถึงจะยอมให้ลงลายเซ็น


  HospTransectionModel({
	this.id,
	this.transectionid,
	this.seq,
	this.wastetypeid,
	this.qrid,
	this.tankweight,
	this.wasteweight,
	this.tankwasteweight,
  this.qrcode,
  this.idtanknoscan,
  this.moveto,
  this.tankcar,

  });

  List<HospTransectionModel> toMyLIST(dynamic json,dynamic newData) {
    final List<HospTransectionModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(HospTransectionModel.fromJsonToList(newData));}
    for (var item in json) {
      _data.add(HospTransectionModel.fromJsonToList(item));
    }
    return _data;
  }
  HospTransectionModel.fromJsonToList(dynamic json) {
    id = json['id'].toString();
    transectionid = json['transection_id'].toString();
    seq = json['seq'].toString();
    wastetypeid = json['waste_type_id'].toString();
    qrid = json['tank_id'].toString();
    tankweight = json['tank_weight'].toString();
    wasteweight = json['waste_weight'].toString();
    tankwasteweight = json['tank_waste_weight'].toString();
    qrcode = json['qrcode'].toString();
    idtanknoscan = json['id_tank_no_scan'].toString();
    moveto = json['moveto'].toString();
    if(json['tankcar']==null){
      tankcar = '0';
    }else{
      tankcar = json['tankcar'].toString();
    }
  }
  
}


// class ResultTankQrCode {
//   String tank_id;
//   String tank_no;
//   String tank_weight;
//   ResultTankQrCode({
//     this.tank_id,
//     this.tank_no,
//     this.tank_weight,
//   });
// }

class BtnPOP{
  Text label;
  Color color;
  String icon;
  BtnPOP({
    this.label,
    this.color,
    this.icon
  });
}