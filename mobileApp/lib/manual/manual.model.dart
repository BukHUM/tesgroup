class ManualAllPOSModel {
  String? name;
  String? type;
  String? id;

  ManualAllPOSModel({this.name, this.type, this.id});

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'type': type,
    };
  }

  // Create from JSON
  factory ManualAllPOSModel.fromJson(Map<String, dynamic> json) {
    return ManualAllPOSModel(
      id: json['id']?.toString(),
      name: json['name']?.toString(),
      type: json['type']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<ManualAllPOSModel> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<ManualAllPOSModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => ManualAllPOSModel.fromJson(json)).toList();
  }

  // Legacy method for compatibility
  List<ManualAllPOSModel> toMyLIST(List<dynamic> data, dynamic context) {
    return <ManualAllPOSModel>[];
  }

  @override
  String toString() {
    return 'ManualAllPOSModel(id: $id, name: $name, type: $type)';
  }
}

class ManualQrCodeModel {
  String? qrcode;
  String? tankweight;
  String? id;

  ManualQrCodeModel({this.qrcode, this.tankweight, this.id});

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'qrcode': qrcode,
      'tankweight': tankweight,
    };
  }

  // Create from JSON
  factory ManualQrCodeModel.fromJson(Map<String, dynamic> json) {
    return ManualQrCodeModel(
      id: json['id']?.toString(),
      qrcode: json['qrcode']?.toString(),
      tankweight: json['tankweight']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<ManualQrCodeModel> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<ManualQrCodeModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => ManualQrCodeModel.fromJson(json)).toList();
  }

  // Legacy method for compatibility
  List<ManualQrCodeModel> toMyLIST(List<dynamic> data, dynamic context) {
    return <ManualQrCodeModel>[];
  }

  @override
  String toString() {
    return 'ManualQrCodeModel(id: $id, qrcode: $qrcode, tankweight: $tankweight)';
  }
}

class ManualDataModel {
  String? no;
  String? tp;
  String? id;
  String? qid;
  String? wg;

  ManualDataModel({this.no, this.tp, this.id, this.qid, this.wg});

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'no': no,
      'tp': tp,
      'qid': qid,
      'wg': wg,
    };
  }

  // Create from JSON
  factory ManualDataModel.fromJson(Map<String, dynamic> json) {
    return ManualDataModel(
      id: json['id']?.toString(),
      no: json['no']?.toString(),
      tp: json['tp']?.toString(),
      qid: json['qid']?.toString(),
      wg: json['wg']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<ManualDataModel> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<ManualDataModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => ManualDataModel.fromJson(json)).toList();
  }

  // Legacy method for compatibility
  List<ManualDataModel> toMyLIST(List<dynamic> data, dynamic context) {
    return <ManualDataModel>[];
  }

  @override
  String toString() {
    return 'ManualDataModel(id: $id, no: $no, tp: $tp, qid: $qid, wg: $wg)';
  }
}