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
    final map = json is Map ? Map<String, dynamic>.from(json) : <String, dynamic>{};
    final tc = map['tankcar'] == null ? '0' : map['tankcar'].toString();
    return HospTransectionModel(
      id: map['id']?.toString() ?? '',
      transectionid: (map['transection_id'] ?? map['transaction_id'])?.toString() ?? '',
      seq: map['seq']?.toString() ?? '',
      wastetypeid: map['waste_type_id']?.toString() ?? '',
      qrid: (map['tank_id'] ?? map['qr_id'])?.toString() ?? '',
      tankweight: map['tank_weight']?.toString() ?? '0',
      wasteweight: map['waste_weight']?.toString() ?? '0',
      tankwasteweight: map['tank_waste_weight']?.toString() ?? '0',
      qrcode: map['qrcode']?.toString() ?? '',
      idtanknoscan: map['id_tank_no_scan']?.toString() ?? '0',
      moveto: map['moveto']?.toString() ?? '',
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