class DamageModel{
  String qrid;
  String seq;
  String qrcode;
  String createdate;
  String tankweight;
  String status;
  DamageModel({
    this.qrid,
    this.seq,
    this.qrcode,
    this.tankweight,
    this.createdate,
    this.status,
  });
  List toMyLIST(dynamic json) {
    final List<DamageModel> _data = new List();
    int i = json.length;
    for (var item in json) {
      _data.add(DamageModel.fromJsonToList(item,i));
      i--;
    }
    return _data;
  }
  DamageModel.fromJsonToList(dynamic json,int i) {
    seq = i.toString();
    qrid = json['id'].toString();
    qrcode = json['qrcode'].toString();
    tankweight = json['tankweight'].toString();
    createdate = json['createdate'].toString();
    status = json['status'].toString();
  }
}