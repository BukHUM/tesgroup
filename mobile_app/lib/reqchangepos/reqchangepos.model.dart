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
  String status;
  String statusLabel;
  String note;
  String rejectReason;
  String createdAt;

  ReqChangePosReqDataModel({
    this.id = '',
    this.datatype = '',
    this.dataid = '',
    this.dataname = '',
    this.qrcode = '',
    this.status = 'pending',
    this.statusLabel = 'รออนุมัติ',
    this.note = '',
    this.rejectReason = '',
    this.createdAt = '',
  });

  bool get isPending => status == 'pending';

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
      datatype: (json['data_type'] ?? '').toString(),
      dataid: (json['data_id'] ?? '').toString(),
      dataname: (json['data_name'] ?? '').toString(),
      qrcode: (json['qrcode'] ?? '').toString(),
      status: (json['status'] ?? 'pending').toString(),
      statusLabel: (json['status_label'] ?? 'รออนุมัติ').toString(),
      note: (json['note'] ?? '').toString(),
      rejectReason: (json['reject_reason'] ?? '').toString(),
      createdAt: (json['created_at'] ?? '').toString(),
    );
  }
}

class ReqChangePosTankModel {
  final int id;
  final String qrcode;
  final String tankCode;
  final String tankName;
  final int hospitalId;
  final String hospitalName;
  final String locationNote;
  final List<String> routes;

  const ReqChangePosTankModel({
    required this.id,
    required this.qrcode,
    required this.tankCode,
    required this.tankName,
    required this.hospitalId,
    required this.hospitalName,
    required this.locationNote,
    required this.routes,
  });

  factory ReqChangePosTankModel.fromJson(dynamic json) {
    final routesRaw = json['routes'];
    final routes = <String>[];
    if (routesRaw is List) {
      for (final item in routesRaw) {
        final text = item?.toString().trim() ?? '';
        if (text.isNotEmpty) routes.add(text);
      }
    }

    return ReqChangePosTankModel(
      id: int.tryParse('${json['id'] ?? 0}') ?? 0,
      qrcode: (json['qrcode'] ?? '').toString(),
      tankCode: (json['tank_code'] ?? '').toString(),
      tankName: (json['tank_name'] ?? '').toString(),
      hospitalId: int.tryParse('${json['hospital_id'] ?? 0}') ?? 0,
      hospitalName: (json['hospital_name'] ?? '').toString(),
      locationNote: (json['location_note'] ?? '').toString(),
      routes: routes,
    );
  }

  factory ReqChangePosTankModel.demoPlaceholder(String code) {
    final qr = code.trim().isEmpty ? '01-0000003' : code.trim();
    return ReqChangePosTankModel(
      id: 0,
      qrcode: qr,
      tankCode: qr,
      tankName: 'ถังทดสอบ Demo',
      hospitalId: 0,
      hospitalName: '',
      locationNote: 'Demo Mode — ข้อมูลจำลองสำหรับทดสอบ',
      routes: const [],
    );
  }

  String get currentLocationLabel {
    if (hospitalName.trim().isNotEmpty) return hospitalName;
    if (locationNote.trim().isNotEmpty) return locationNote;
    if (routes.isNotEmpty) return routes.join(', ');
    return 'ยังไม่ระบุ';
  }
}
