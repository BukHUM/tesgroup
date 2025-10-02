class ReqChangePosAllNameModel {
  String? name;
  String? id;
  String? type;
  
  ReqChangePosAllNameModel({
    this.name,
    this.type,
    this.id,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'type': type,
    };
  }

  // Create from JSON
  factory ReqChangePosAllNameModel.fromJson(Map<String, dynamic> json) {
    return ReqChangePosAllNameModel(
      id: json['id']?.toString(),
      name: json['name']?.toString(),
      type: json['type']?.toString(),
    );
  }

  // Legacy method for compatibility
  ReqChangePosAllNameModel.fromJsonToList(dynamic json) {
    id = json['id']?.toString() ?? '';
    name = json['name']?.toString() ?? '';
    type = json['type']?.toString() ?? '';
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<ReqChangePosAllNameModel> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<ReqChangePosAllNameModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => ReqChangePosAllNameModel.fromJson(json)).toList();
  }

  // Legacy method for compatibility
  List toMyLIST(dynamic json, dynamic newData) {
    final List<ReqChangePosAllNameModel> _data = <ReqChangePosAllNameModel>[];
    if (newData == null || newData == '') {
    } else {
      _data.add(ReqChangePosAllNameModel.fromJsonToList(newData));
    }
    for (var item in json) {
      _data.add(ReqChangePosAllNameModel.fromJsonToList(item));
    }
    return _data;
  }

  @override
  String toString() {
    return 'ReqChangePosAllNameModel(id: $id, name: $name, type: $type)';
  }
}


class ReqChangePosReqDataModel {
  String? id;
  String? datatype;
  String? dataid;
  String? dataname;
  String? qrcode;
  
  ReqChangePosReqDataModel({
    this.id,
    this.datatype,
    this.dataid,
    this.dataname,
    this.qrcode,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'data_type': datatype,
      'data_id': dataid,
      'data_name': dataname,
      'qrcode': qrcode,
    };
  }

  // Create from JSON
  factory ReqChangePosReqDataModel.fromJson(Map<String, dynamic> json) {
    return ReqChangePosReqDataModel(
      id: json['id']?.toString(),
      datatype: json['data_type']?.toString(),
      dataid: json['data_id']?.toString(),
      dataname: json['data_name']?.toString(),
      qrcode: json['qrcode']?.toString(),
    );
  }

  // Legacy method for compatibility
  ReqChangePosReqDataModel.fromJsonToList(dynamic json) {
    id = json['id']?.toString() ?? '';
    datatype = json['data_type']?.toString() ?? '';
    dataid = json['data_id']?.toString() ?? '';
    dataname = json['data_name']?.toString() ?? '';
    qrcode = json['qrcode']?.toString() ?? '';
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<ReqChangePosReqDataModel> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<ReqChangePosReqDataModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => ReqChangePosReqDataModel.fromJson(json)).toList();
  }

  // Legacy method for compatibility
  List toMyLIST(dynamic json, dynamic newData) {
    final List<ReqChangePosReqDataModel> _data = <ReqChangePosReqDataModel>[];
    if (newData == null || newData == '') {
    } else {
      _data.add(ReqChangePosReqDataModel.fromJsonToList(newData));
    }
    for (var item in json) {
      _data.add(ReqChangePosReqDataModel.fromJsonToList(item));
    }
    return _data;
  }

  @override
  String toString() {
    return 'ReqChangePosReqDataModel(id: $id, dataname: $dataname, qrcode: $qrcode)';
  }
}