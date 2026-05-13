class ReqChangePosAllNameModel {
  String name;
  String id;
  String type;
  ReqChangePosAllNameModel({
    this.name = '',
    this.type = '',
    this.id = '',
  });

  List<ReqChangePosAllNameModel> toMyLIST(dynamic json, dynamic newData) {
    final List<ReqChangePosAllNameModel> data = <ReqChangePosAllNameModel>[];
    if (newData != null && newData != '') {
      data.add(ReqChangePosAllNameModel.fromJsonToList(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(ReqChangePosAllNameModel.fromJsonToList(item));
      }
    }
    return data;
  }

  factory ReqChangePosAllNameModel.fromJsonToList(dynamic json) {
    return ReqChangePosAllNameModel(
      id: json['id'].toString(),
      name: json['name'].toString(),
      type: json['type'].toString(),
    );
  }
}

class ReqChangePosReqDataModel {
  String id;
  String datatype;
  String dataid;
  String dataname;
  String qrcode;
  ReqChangePosReqDataModel({
    this.id = '',
    this.datatype = '',
    this.dataid = '',
    this.dataname = '',
    this.qrcode = '',
  });

  List<ReqChangePosReqDataModel> toMyLIST(dynamic json, dynamic newData) {
    final List<ReqChangePosReqDataModel> data = <ReqChangePosReqDataModel>[];
    if (newData != null && newData != '') {
      data.add(ReqChangePosReqDataModel.fromJsonToList(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(ReqChangePosReqDataModel.fromJsonToList(item));
      }
    }
    return data;
  }

  factory ReqChangePosReqDataModel.fromJsonToList(dynamic json) {
    return ReqChangePosReqDataModel(
      id: json['id'].toString(),
      datatype: json['data_type'].toString(),
      dataid: json['data_id'].toString(),
      dataname: json['data_name'].toString(),
      qrcode: json['qrcode'].toString(),
    );
  }
}
