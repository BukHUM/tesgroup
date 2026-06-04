class TankChangeServiceModel {
  String no;
  String id;
  String qrid;
  String qr;
  String tankweight;
  String onsite;
  String newscan;
  TankChangeServiceModel({
    this.no = '',
    this.id = '',
    this.qrid = '',
    this.qr = '',
    this.tankweight = '',
    this.onsite = '',
    this.newscan = '',
  });

  static List<TankChangeServiceModel> toMyLIST(dynamic json, dynamic newData) {
    final List<TankChangeServiceModel> data = <TankChangeServiceModel>[];
    if (newData != null && newData != '') {
      data.add(TankChangeServiceModel.fromJson(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(TankChangeServiceModel.fromJson(item));
      }
    }
    return data;
  }

  factory TankChangeServiceModel.fromJson(dynamic json) {
    return TankChangeServiceModel(
      id: json['id']?.toString() ?? '',
      qrid: json['qr_id']?.toString() ?? '',
      qr: json['qr']?.toString() ?? '',
      tankweight: json['tank_weight']?.toString() ?? '',
      onsite: json['onsite']?.toString() ?? '',
      newscan: json['newscan']?.toString() ?? '',
    );
  }
}

class TankChangeServiceResultGroupData {
  List<TankChangeServiceModel> group1;
  List<TankChangeServiceModel> group2;
  TankChangeServiceResultGroupData({
    List<TankChangeServiceModel>? group1,
    List<TankChangeServiceModel>? group2,
  })  : group1 = group1 ?? <TankChangeServiceModel>[],
        group2 = group2 ?? <TankChangeServiceModel>[];
}
