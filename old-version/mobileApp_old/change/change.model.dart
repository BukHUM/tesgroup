


class TankChangeModel {
  String no;
  String id; //tb_tank_no_scan.id
  String tankid;
  String qr;
  String tankweight;
  String onsite;
  String qtyscan;
  
  TankChangeModel({
    this.no,
    this.id,
    this.tankid,
    this.qr,
    this.tankweight,
    this.onsite,
    this.qtyscan
  });
  List toMyLIST(dynamic json,dynamic newData) {
    final List<TankChangeModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(TankChangeModel.fromJson(newData));}
    for (var item in json) {
      _data.add(TankChangeModel.fromJson(item));
    }
    return _data;
  }
  TankChangeModel.fromJson(dynamic json) {
    id = json['id'].toString();
    tankid = json['tank_id'].toString();
    qr = json['qr'].toString();
    tankweight = json['tank_weight'].toString();
    onsite = json['onsite'].toString();
    qtyscan = json['qty_scan'].toString();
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

class ResultGroupData {
  List<TankChangeModel> group1;
  List<TankChangeModel> group2;
  String qtyscan;
  ResultGroupData({this.group1,this.group2,this.qtyscan});
}