import 'dart:convert';

class MapHTTP {
  String statusCode;
  MapBody body;

  MapHTTP({
    required this.statusCode,
    required this.body,
  });

  factory MapHTTP.fromJson(Map<String, dynamic> json) {
    return MapHTTP(
      statusCode: json['statusCode'].toString(),
      body: MapBody.fromJson(
        jsonDecode(json['body'].toString()) as Map<String, dynamic>,
      ),
    );
  }

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'statusCode': statusCode,
      'body': body.toJson(),
    };
  }
}

class MapBody {
  String fnsuccess;
  dynamic data;
  String message;

  MapBody({
    required this.fnsuccess,
    required this.data,
    required this.message,
  });

  MapBody.fromJson(Map<String, dynamic> json)
      : fnsuccess = json['fnsuccess'].toString(),
        data = json['data'],
        message = json['message'].toString();

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'fnsuccess': fnsuccess,
      'data': data,
      'message': message,
    };
  }
}

class MapDataLocalCheckIN {
  String fullname;
  String checkin;
  /// emp | car | other (equipment / UPS / …)
  String dataType;
  String userId;

  MapDataLocalCheckIN({
    required this.fullname,
    required this.checkin,
    this.dataType = 'emp',
    this.userId = '',
  });

  factory MapDataLocalCheckIN.fromJson(Map<String, dynamic> json) {
    return MapDataLocalCheckIN(
      fullname: json['full_name'].toString(),
      checkin: json['checkin'].toString(),
      dataType: json['data_type']?.toString() ?? 'emp',
      userId: json['user_id']?.toString() ?? '',
    );
  }

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'full_name': fullname,
      'checkin': checkin,
      'data_type': dataType,
      'user_id': userId,
    };
  }

  List<MapDataLocalCheckIN> toMyLIST(dynamic json, dynamic newData) {
    final List<MapDataLocalCheckIN> data = <MapDataLocalCheckIN>[];
    if (newData != null && newData != '') {
      data.add(MapDataLocalCheckIN.fromJsonToList(newData));
    }
    for (final item in json as List) {
      data.add(MapDataLocalCheckIN.fromJsonToList(item));
    }
    return data;
  }

  factory MapDataLocalCheckIN.fromJsonToList(dynamic json) {
    return MapDataLocalCheckIN(
      fullname: json['full_name'].toString(),
      checkin: json['checkin'].toString(),
      dataType: json['data_type']?.toString() ?? 'emp',
      userId: json['user_id']?.toString() ?? '',
    );
  }
}
