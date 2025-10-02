class TankChangeServiceModel {
  String? factoryid;
  String? factoryname;
  String? id;
  String? name;
  String? status;
  String? createdate;
  String? updatedate;

  TankChangeServiceModel({
    this.factoryid,
    this.factoryname,
    this.id,
    this.name,
    this.status,
    this.createdate,
    this.updatedate,
  });

  // JSON serialization
  Map<String, dynamic> toJson() {
    return {
      'factoryid': factoryid,
      'factoryname': factoryname,
      'id': id,
      'name': name,
      'status': status,
      'createdate': createdate,
      'updatedate': updatedate,
    };
  }

  // JSON deserialization
  factory TankChangeServiceModel.fromJson(Map<String, dynamic> json) {
    return TankChangeServiceModel(
      factoryid: json['factoryid'],
      factoryname: json['factoryname'],
      id: json['id'],
      name: json['name'],
      status: json['status'],
      createdate: json['createdate'],
      updatedate: json['updatedate'],
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<TankChangeServiceModel> models) {
    return models.map((model) => model.toJson()).toList();
  }

  // Convert JSON list to models
  static List<TankChangeServiceModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => TankChangeServiceModel.fromJson(json)).toList();
  }

  // Helper getters
  String get displayFactoryName => factoryname ?? 'ไม่ระบุ';
  String get displayName => name ?? 'ไม่ระบุ';
  String get displayId => id ?? 'ไม่ระบุ';
  bool get isValid => id != null && name != null;

  @override
  String toString() {
    return 'TankChangeServiceModel(id: $id, name: $name, factoryname: $factoryname)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is TankChangeServiceModel && other.id == id;
  }

  @override
  int get hashCode => id.hashCode;

  // Backward compatibility
  List<TankChangeServiceModel> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }
}

class SelectFactory {
  String? id;
  String? name;
  String? code;
  String? address;
  String? status;
  String? createdate;
  String? updatedate;

  SelectFactory({
    this.id,
    this.name,
    this.code,
    this.address,
    this.status,
    this.createdate,
    this.updatedate,
  });

  // JSON serialization
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'code': code,
      'address': address,
      'status': status,
      'createdate': createdate,
      'updatedate': updatedate,
    };
  }

  // JSON deserialization
  factory SelectFactory.fromJson(Map<String, dynamic> json) {
    return SelectFactory(
      id: json['id'],
      name: json['name'],
      code: json['code'],
      address: json['address'],
      status: json['status'],
      createdate: json['createdate'],
      updatedate: json['updatedate'],
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<SelectFactory> models) {
    return models.map((model) => model.toJson()).toList();
  }

  // Convert JSON list to models
  static List<SelectFactory> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => SelectFactory.fromJson(json)).toList();
  }

  // Helper getters
  String get displayName => name ?? 'ไม่ระบุ';
  String get displayCode => code ?? 'ไม่ระบุ';
  String get displayId => id ?? 'ไม่ระบุ';
  bool get isValid => id != null && name != null;

  @override
  String toString() {
    return 'SelectFactory(id: $id, name: $name, code: $code)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is SelectFactory && other.id == id;
  }

  @override
  int get hashCode => id.hashCode;

  // Backward compatibility
  List<SelectFactory> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }
}

class MapDataLocalCheckIN {
  String? fullname;
  String? checkin;
  String? checkinTime;
  String? location;
  String? status;
  String? notes;
  String? createdate;
  String? updatedate;

  MapDataLocalCheckIN({
    this.fullname,
    this.checkin,
    this.checkinTime,
    this.location,
    this.status,
    this.notes,
    this.createdate,
    this.updatedate,
  });

  // JSON serialization
  Map<String, dynamic> toJson() {
    return {
      'fullname': fullname,
      'checkin': checkin,
      'checkinTime': checkinTime,
      'location': location,
      'status': status,
      'notes': notes,
      'createdate': createdate,
      'updatedate': updatedate,
    };
  }

  // JSON deserialization
  factory MapDataLocalCheckIN.fromJson(Map<String, dynamic> json) {
    return MapDataLocalCheckIN(
      fullname: json['fullname'],
      checkin: json['checkin'],
      checkinTime: json['checkinTime'],
      location: json['location'],
      status: json['status'],
      notes: json['notes'],
      createdate: json['createdate'],
      updatedate: json['updatedate'],
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<MapDataLocalCheckIN> models) {
    return models.map((model) => model.toJson()).toList();
  }

  // Convert JSON list to models
  static List<MapDataLocalCheckIN> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => MapDataLocalCheckIN.fromJson(json)).toList();
  }

  // Helper getters
  String get displayFullname => fullname ?? 'ไม่ระบุ';
  String get displayCheckin => checkin ?? 'ไม่ระบุ';
  String get displayCheckinTime => checkinTime ?? 'ไม่ระบุ';
  String get displayLocation => location ?? 'ไม่ระบุ';
  bool get isValid => fullname != null && checkin != null;

  @override
  String toString() {
    return 'MapDataLocalCheckIN(fullname: $fullname, checkin: $checkin)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is MapDataLocalCheckIN && 
           other.fullname == fullname && 
           other.checkin == checkin;
  }

  @override
  int get hashCode => fullname.hashCode ^ checkin.hashCode;

  // Backward compatibility
  List<MapDataLocalCheckIN> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }
}