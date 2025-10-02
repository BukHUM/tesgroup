class ManualAllPOSModel{
  String name;
  String id;
  String type;
  ManualAllPOSModel({
    this.name,
    this.type,
    this.id,
  });
  List toMyLIST(dynamic json,dynamic newData) {
    final List<ManualAllPOSModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(ManualAllPOSModel.fromJsonToList(newData));}
    for (var item in json) {
      _data.add(ManualAllPOSModel.fromJsonToList(item));
    }
    return _data;
  }
  ManualAllPOSModel.fromJsonToList(dynamic json) {
    id = json['id'].toString();
    name = json['name'].toString();
    type = json['dt_group'].toString();
  }  
  Map toJson() => {
        'name': name,
        'id': id,
        'type': type
      };  
}

class ManualQrCodeModel{
  String qrcode;
  String id;
  String tankweight;
  ManualQrCodeModel({
    this.qrcode,
    this.tankweight,
    this.id,
  });
  List toMyLIST(dynamic json,dynamic newData) {
    final List<ManualQrCodeModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(ManualQrCodeModel.fromJsonToList(newData));}
    for (var item in json) {
      _data.add(ManualQrCodeModel.fromJsonToList(item));
    }
    return _data;
  }
  ManualQrCodeModel.fromJsonToList(dynamic json) {
    id = json['id'].toString();
    qrcode = json['qrcode'].toString();
    tankweight = json['tank_weight'].toString();
  } 
  Map toJson() => {
        'qrcode': qrcode,
        'id': id,
        'tankweight': tankweight
      };
}

class ManualDataModel{
  String no;
  String tp; //= type = dt_group
  String id; //= id = group_id
  String qid;
  String wg;
  ManualDataModel({
    this.no,
    this.tp, //= type = dt_group
    this.id, //= id = group_id
    this.qid,
    this.wg
  });
  List toMyLIST(dynamic json,dynamic newData) {
    final List<ManualDataModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(ManualDataModel.fromJsonToList(newData));}
    for (var item in json) {
      _data.add(ManualDataModel.fromJsonToList(item));
    }
    return _data;
  }
  ManualDataModel.fromJsonToList(dynamic json) {
    no = json['no'].toString();
    tp = json['tp'].toString();
    id = json['id'].toString();
    qid = json['qid'].toString();
    wg = json['wg'].toString();
  }
  Map toJson() => {
        'no': no,
        'tp': tp,
        'id': id,
        'qid': qid,
        'wg': wg
      };  
}