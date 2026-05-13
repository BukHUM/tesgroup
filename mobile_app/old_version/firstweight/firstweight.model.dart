class FirstWeightModel {
  String qrid;
  String seq;
  String qrcode;
  String tankweight;
  String createdate;
  FirstWeightModel({
    this.qrid,
    this.seq,
    this.qrcode,
    this.tankweight,
    this.createdate
  });
  List toMyLIST(dynamic json) {
    final List<FirstWeightModel> _data = new List();
    int i = json.length;
    for (var item in json) {
      _data.add(FirstWeightModel.fromJsonToList(item,i));
      i--;
    }
    return _data;
  }
  FirstWeightModel.fromJsonToList(dynamic json,int i) {
    seq = i.toString();
    qrid = json['id'].toString();
    qrcode = json['qrcode'].toString();
    tankweight = json['tankweight'].toString();
    createdate = json['createdate'].toString();
  }  

}