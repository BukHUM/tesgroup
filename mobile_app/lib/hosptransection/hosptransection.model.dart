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
  String tankcar;

  HospTransectionModel({
    this.id = '',
    this.transectionid = '',
    this.seq = '',
    this.wastetypeid = '',
    this.qrid = '',
    this.tankweight = '',
    this.wasteweight = '',
    this.tankwasteweight = '',
    this.qrcode = '',
    this.idtanknoscan = '',
    this.moveto = '',
    this.tankcar = '',
  });

  List<HospTransectionModel> toMyLIST(dynamic json, dynamic newData) {
    final List<HospTransectionModel> data = <HospTransectionModel>[];
    if (newData != null && newData != '') {
      data.add(HospTransectionModel.fromJsonToList(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(HospTransectionModel.fromJsonToList(item));
      }
    }
    return data;
  }

  factory HospTransectionModel.fromJsonToList(dynamic json) {
    final tc = json['tankcar'] == null ? '0' : json['tankcar'].toString();
    return HospTransectionModel(
      id: json['id'].toString(),
      transectionid: json['transection_id'].toString(),
      seq: json['seq'].toString(),
      wastetypeid: json['waste_type_id'].toString(),
      qrid: json['tank_id'].toString(),
      tankweight: json['tank_weight'].toString(),
      wasteweight: json['waste_weight'].toString(),
      tankwasteweight: json['tank_waste_weight'].toString(),
      qrcode: json['qrcode'].toString(),
      idtanknoscan: json['id_tank_no_scan'].toString(),
      moveto: json['moveto'].toString(),
      tankcar: tc,
    );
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

class BtnPOP {
  Widget label;
  Color color;
  String icon;
  BtnPOP({
    this.label = const SizedBox.shrink(),
    this.color = const Color(0xFF9E9E9E),
    this.icon = '',
  });
}