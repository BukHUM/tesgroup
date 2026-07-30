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
  /// emp | car | other | scale | printer | inverter
  String dataType;
  String userId;
  /// แผนก/ตำแหน่งจาก tb_department (เช่น พนักงานขับรถ, พนักงานเก็บขน)
  String position;
  String latitude;
  String longitude;
  double? distanceKmFromFactory;
  bool outsideFactory;
  String mapsUrl;

  MapDataLocalCheckIN({
    required this.fullname,
    required this.checkin,
    this.dataType = 'emp',
    this.userId = '',
    this.position = '',
    this.latitude = '',
    this.longitude = '',
    this.distanceKmFromFactory,
    this.outsideFactory = false,
    this.mapsUrl = '',
  });

  bool get hasCoordinates =>
      latitude.trim().isNotEmpty && longitude.trim().isNotEmpty;

  /// อุปกรณ์ขึ้นรถ (UPS / ปริ๊นเตอร์ / เครื่องชั่ง) — รวม kind แยกและค่าเดิม other
  bool get isEquipmentCheckin {
    const kinds = <String>{'other', 'scale', 'printer', 'inverter', 'equip'};
    return kinds.contains(dataType.trim());
  }

  String get coordinateLabel {
    if (!hasCoordinates) {
      return '—';
    }
    return '${latitude.trim()}, ${longitude.trim()}';
  }

  String get locationSummary {
    if (!hasCoordinates) {
      return '—';
    }
    final distance = distanceKmFromFactory;
    if (distance != null) {
      return '$coordinateLabel (${distance.toStringAsFixed(1)} กม.)';
    }
    return coordinateLabel;
  }

  factory MapDataLocalCheckIN.fromCheckinApiRow(Map<String, dynamic> row) {
    final distanceRaw = row['distance_km_from_factory'];
    double? distanceKm;
    if (distanceRaw is num) {
      distanceKm = distanceRaw.toDouble();
    } else if (distanceRaw != null) {
      distanceKm = double.tryParse(distanceRaw.toString());
    }

    return MapDataLocalCheckIN(
      fullname: row['full_name']?.toString() ?? '',
      checkin: row['checkin']?.toString() ?? '',
      dataType: row['data_type']?.toString() ?? 'emp',
      userId: row['user_id']?.toString() ?? '',
      position: row['position']?.toString() ?? '',
      latitude: row['latitude']?.toString() ?? '',
      longitude: row['longitude']?.toString() ?? '',
      distanceKmFromFactory: distanceKm,
      outsideFactory: row['outside_factory'] == true,
      mapsUrl: row['maps_url']?.toString() ?? '',
    );
  }

  factory MapDataLocalCheckIN.fromJson(Map<String, dynamic> json) {
    final row = MapDataLocalCheckIN.fromCheckinApiRow(json);
    return row;
  }

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'full_name': fullname,
      'checkin': checkin,
      'data_type': dataType,
      'user_id': userId,
      'position': position,
      'latitude': latitude,
      'longitude': longitude,
      'distance_km_from_factory': distanceKmFromFactory,
      'outside_factory': outsideFactory,
      'maps_url': mapsUrl,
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
    if (json is Map) {
      return MapDataLocalCheckIN.fromCheckinApiRow(
        Map<String, dynamic>.from(json),
      );
    }
    return MapDataLocalCheckIN(
      fullname: json['full_name'].toString(),
      checkin: json['checkin'].toString(),
      dataType: json['data_type']?.toString() ?? 'emp',
      userId: json['user_id']?.toString() ?? '',
      position: json['position']?.toString() ?? '',
    );
  }
}
