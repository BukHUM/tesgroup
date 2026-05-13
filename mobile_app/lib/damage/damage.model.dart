class DamageModel {
  String qrid;
  String seq;
  String qrcode;
  String createdate;
  String tankweight;
  String status;

  DamageModel({
    this.qrid = '',
    this.seq = '',
    this.qrcode = '',
    this.tankweight = '',
    this.createdate = '',
    this.status = '',
  });

  List<DamageModel> toMyLIST(dynamic json) {
    final List<DamageModel> data = <DamageModel>[];
    final List<dynamic> rows = json is List ? json : <dynamic>[];
    int i = rows.length;
    for (final item in rows) {
      if (item is Map<String, dynamic>) {
        data.add(DamageModel.fromJsonToList(item, i));
      } else if (item is Map) {
        data.add(DamageModel.fromJsonToList(Map<String, dynamic>.from(item), i));
      }
      i--;
    }
    return data;
  }

  DamageModel.fromJsonToList(Map<String, dynamic> json, int i)
      : seq = i.toString(),
        qrid = json['id']?.toString() ?? '',
        qrcode = json['qrcode']?.toString() ?? '',
        tankweight = json['tankweight']?.toString() ?? '',
        createdate = json['createdate']?.toString() ?? '',
        status = json['status']?.toString() ?? '';
}
