class HospTransactionModel {
  String? id;
  String? transactionid;
  String? seq;
  String? wastetypeid;
  String? qrid;
  String? tankweight;
  String? wasteweight;
  String? tankwasteweight;
  String? qrcode;
  String? idtanknoscan;
  String? moveto;
  String? tankcar;

  HospTransactionModel({
    this.id,
    this.transactionid,
    this.seq,
    this.wastetypeid,
    this.qrid,
    this.tankweight,
    this.wasteweight,
    this.tankwasteweight,
    this.qrcode,
    this.idtanknoscan,
    this.moveto,
    this.tankcar,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'transactionid': transactionid,
      'seq': seq,
      'wastetypeid': wastetypeid,
      'qrid': qrid,
      'tankweight': tankweight,
      'wasteweight': wasteweight,
      'tankwasteweight': tankwasteweight,
      'qrcode': qrcode,
      'idtanknoscan': idtanknoscan,
      'moveto': moveto,
      'tankcar': tankcar,
    };
  }

  // Create from JSON
  factory HospTransactionModel.fromJson(Map<String, dynamic> json) {
    return HospTransactionModel(
      id: json['id']?.toString(),
      transactionid: json['transactionid']?.toString(),
      seq: json['seq']?.toString(),
      wastetypeid: json['wastetypeid']?.toString(),
      qrid: json['qrid']?.toString(),
      tankweight: json['tankweight']?.toString(),
      wasteweight: json['wasteweight']?.toString(),
      tankwasteweight: json['tankwasteweight']?.toString(),
      qrcode: json['qrcode']?.toString(),
      idtanknoscan: json['idtanknoscan']?.toString(),
      moveto: json['moveto']?.toString(),
      tankcar: json['tankcar']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<HospTransactionModel> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<HospTransactionModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => HospTransactionModel.fromJson(json)).toList();
  }

  // Legacy method for compatibility
  List<HospTransactionModel> toMyLIST(List<dynamic> data, dynamic context) {
    return <HospTransactionModel>[];
  }

  @override
  String toString() {
    return 'HospTransactionModel(id: $id, transactionid: $transactionid, qrcode: $qrcode)';
  }
}

class BtnPOP {
  dynamic label;
  dynamic color;
  String? icon;
  
  BtnPOP({this.label, this.color, this.icon});
}
