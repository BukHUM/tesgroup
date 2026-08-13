

class TankChangeModel {
  String no;
  String id;
  String tankid;
  String qr;
  String tankCode;
  String tankweight;
  String onsite;
  String qtyscan;

  TankChangeModel({
    this.no = '',
    this.id = '',
    this.tankid = '',
    this.qr = '',
    this.tankCode = '',
    this.tankweight = '',
    this.onsite = '',
    this.qtyscan = '',
  });

  String get displayCode {
    final code = tankCode.trim();
    if (code.isNotEmpty && code != 'null') {
      return code;
    }
    return qr;
  }

  List<TankChangeModel> toMyLIST(dynamic json, dynamic newData) {
    final List<TankChangeModel> data = <TankChangeModel>[];
    if (newData == null || newData == '') {
    } else {
      data.add(TankChangeModel.fromJson(newData));
    }
    for (final item in json as List<dynamic>) {
      data.add(TankChangeModel.fromJson(item));
    }
    return data;
  }

  factory TankChangeModel.fromJson(dynamic json) {
    return TankChangeModel(
      id: json['id'].toString(),
      tankid: (json['tank_id'] ?? json['qr_id'])?.toString() ?? '',
      qr: json['qr'].toString(),
      tankCode: (json['tank_code'] ?? json['qr'])?.toString() ?? '',
      tankweight: json['tank_weight'].toString(),
      onsite: json['onsite']?.toString() ?? '',
      qtyscan: json['qty_scan'].toString(),
    );
  }
}

class ResultGroupData {
  List<TankChangeModel> group1;
  List<TankChangeModel> group2;
  String qtyscan;
  List<HospitalAssignedTank> hospitalAssignedTanks;

  ResultGroupData({
    required this.group1,
    required this.group2,
    required this.qtyscan,
    this.hospitalAssignedTanks = const [],
  });
}

class HospitalAssignedTank {
  const HospitalAssignedTank({
    required this.qr,
    required this.tankWeight,
  });

  final String qr;
  final String tankWeight;

  factory HospitalAssignedTank.fromJson(Map<String, dynamic> json) {
    return HospitalAssignedTank(
      qr: json['qr']?.toString() ?? '',
      tankWeight: json['tank_weight']?.toString() ?? '',
    );
  }
}
