class ReqChangePosAllNameModel{
  String name;
  String id;
  String type;
  ReqChangePosAllNameModel({
    this.name,
    this.type,
    this.id,
  });
  List toMyLIST(dynamic json,dynamic newData) {
    final List<ReqChangePosAllNameModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(ReqChangePosAllNameModel.fromJsonToList(newData));}
    for (var item in json) {
      _data.add(ReqChangePosAllNameModel.fromJsonToList(item));
    }
    return _data;
  }
  ReqChangePosAllNameModel.fromJsonToList(dynamic json) {
    id = json['id'].toString();
    name = json['name'].toString();
    type = json['type'].toString();
  }  
}


class ReqChangePosReqDataModel{
  String id;
  String datatype;
  String dataid;
  String dataname;
  String qrcode;
  ReqChangePosReqDataModel({
    this.id,
    this.datatype,
    this.dataid,
    this.dataname,
    this.qrcode,
  });
  List toMyLIST(dynamic json,dynamic newData) {
    final List<ReqChangePosReqDataModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(ReqChangePosReqDataModel.fromJsonToList(newData));}
    for (var item in json) {
      _data.add(ReqChangePosReqDataModel.fromJsonToList(item));
    }
    return _data;
  }
  ReqChangePosReqDataModel.fromJsonToList(dynamic json) {
    id = json['id'].toString();
    datatype = json['data_type'].toString();
    dataid = json['data_id'].toString();
    dataname = json['data_name'].toString();
    qrcode = json['qrcode'].toString();
  }  
}