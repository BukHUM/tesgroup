class FirstWeightModel {
  String qrid;
  String seq;
  String qrcode;
  String tankweight;
  String tankCode;
  String createdate;
  FirstWeightModel({
    this.qrid = '',
    this.seq = '',
    this.qrcode = '',
    this.tankweight = '',
    this.tankCode = '',
    this.createdate = '',
  });

  List<FirstWeightModel> toMyLIST(dynamic json) {
    final List<FirstWeightModel> data = <FirstWeightModel>[];
    if (json is! List) return data;
    int i = json.length;
    for (final item in json) {
      data.add(FirstWeightModel.fromJsonToList(item, i));
      i--;
    }
    return data;
  }

  factory FirstWeightModel.fromJsonToList(dynamic json, int i) {
    return FirstWeightModel(
      seq: i.toString(),
      qrid: json['id'].toString(),
      qrcode: json['qrcode'].toString(),
      tankweight: json['tankweight'].toString(),
      tankCode: json['tank_code']?.toString() ?? '',
      createdate: json['createdate'].toString(),
    );
  }
}
