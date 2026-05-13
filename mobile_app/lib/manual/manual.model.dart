class ManualAllPOSModel {
  String name;
  String id;
  String type;
  ManualAllPOSModel({
    this.name = '',
    this.type = '',
    this.id = '',
  });

  List<ManualAllPOSModel> toMyLIST(dynamic json, dynamic newData) {
    final List<ManualAllPOSModel> data = <ManualAllPOSModel>[];
    if (newData != null && newData != '') {
      data.add(ManualAllPOSModel.fromJsonToList(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(ManualAllPOSModel.fromJsonToList(item));
      }
    }
    return data;
  }

  factory ManualAllPOSModel.fromJsonToList(dynamic json) {
    return ManualAllPOSModel(
      id: json['id'].toString(),
      name: json['name'].toString(),
      type: json['dt_group'].toString(),
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
        'name': name,
        'id': id,
        'type': type,
      };
}

class ManualQrCodeModel {
  String qrcode;
  String id;
  String tankweight;
  ManualQrCodeModel({
    this.qrcode = '',
    this.tankweight = '',
    this.id = '',
  });

  List<ManualQrCodeModel> toMyLIST(dynamic json, dynamic newData) {
    final List<ManualQrCodeModel> data = <ManualQrCodeModel>[];
    if (newData != null && newData != '') {
      data.add(ManualQrCodeModel.fromJsonToList(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(ManualQrCodeModel.fromJsonToList(item));
      }
    }
    return data;
  }

  factory ManualQrCodeModel.fromJsonToList(dynamic json) {
    return ManualQrCodeModel(
      id: json['id'].toString(),
      qrcode: json['qrcode'].toString(),
      tankweight: json['tank_weight'].toString(),
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
        'qrcode': qrcode,
        'id': id,
        'tankweight': tankweight,
      };
}

class ManualDataModel {
  String no;
  String tp;
  String id;
  String qid;
  String wg;
  ManualDataModel({
    this.no = '',
    this.tp = '',
    this.id = '',
    this.qid = '',
    this.wg = '',
  });

  List<ManualDataModel> toMyLIST(dynamic json, dynamic newData) {
    final List<ManualDataModel> data = <ManualDataModel>[];
    if (newData != null && newData != '') {
      data.add(ManualDataModel.fromJsonToList(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(ManualDataModel.fromJsonToList(item));
      }
    }
    return data;
  }

  factory ManualDataModel.fromJsonToList(dynamic json) {
    return ManualDataModel(
      no: json['no'].toString(),
      tp: json['tp'].toString(),
      id: json['id'].toString(),
      qid: json['qid'].toString(),
      wg: json['wg'].toString(),
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
        'no': no,
        'tp': tp,
        'id': id,
        'qid': qid,
        'wg': wg,
      };
}
