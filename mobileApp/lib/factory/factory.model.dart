class FactoryModel {
  String? id;
  String? factoryName;
  String? factoryCode;
  String? address;
  String? phone;
  String? email;
  String? contactPerson;
  String? status;
  String? createdate;
  String? updatedate;
  String? zoneid;
  String? latitude;
  String? longitude;
  String? description;

  FactoryModel({
    this.id,
    this.factoryName,
    this.factoryCode,
    this.address,
    this.phone,
    this.email,
    this.contactPerson,
    this.status,
    this.createdate,
    this.updatedate,
    this.zoneid,
    this.latitude,
    this.longitude,
    this.description,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'factoryName': factoryName,
      'factoryCode': factoryCode,
      'address': address,
      'phone': phone,
      'email': email,
      'contactPerson': contactPerson,
      'status': status,
      'createdate': createdate,
      'updatedate': updatedate,
      'zoneid': zoneid,
      'latitude': latitude,
      'longitude': longitude,
      'description': description,
    };
  }

  // Create from JSON
  factory FactoryModel.fromJson(Map<String, dynamic> json) {
    return FactoryModel(
      id: json['id']?.toString(),
      factoryName: json['factoryName']?.toString(),
      factoryCode: json['factoryCode']?.toString(),
      address: json['address']?.toString(),
      phone: json['phone']?.toString(),
      email: json['email']?.toString(),
      contactPerson: json['contactPerson']?.toString(),
      status: json['status']?.toString(),
      createdate: json['createdate']?.toString(),
      updatedate: json['updatedate']?.toString(),
      zoneid: json['zoneid']?.toString(),
      latitude: json['latitude']?.toString(),
      longitude: json['longitude']?.toString(),
      description: json['description']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<FactoryModel> factories) {
    return factories.map((factory) => factory.toJson()).toList();
  }

  // Create list from JSON
  static List<FactoryModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => FactoryModel.fromJson(json)).toList();
  }

  // Helper getters
  String get displayFactoryName => factoryName ?? 'ไม่ระบุชื่อโรงงาน';
  String get displayFactoryCode => factoryCode ?? 'ไม่ระบุรหัสโรงงาน';
  String get displayAddress => address ?? 'ไม่ระบุที่อยู่';
  String get displayPhone => phone ?? 'ไม่ระบุเบอร์โทร';
  String get displayEmail => email ?? 'ไม่ระบุอีเมล';
  String get displayContactPerson => contactPerson ?? 'ไม่ระบุผู้ติดต่อ';
  String get displayStatus => status ?? 'ไม่ระบุสถานะ';
  String get displayZoneId => zoneid ?? 'ไม่ระบุโซน';
  String get displayDescription => description ?? 'ไม่ระบุคำอธิบาย';

  // Check if factory is valid
  bool get isValid => 
      factoryName != null && 
      factoryName!.isNotEmpty && 
      factoryCode != null && 
      factoryCode!.isNotEmpty;

  // Get formatted date
  String get formattedCreateDate {
    if (createdate == null) return 'N/A';
    try {
      var date = DateTime.parse(createdate!);
      return '${date.day}/${date.month}/${date.year}';
    } catch (e) {
      return createdate!;
    }
  }

  // Get formatted update date
  String get formattedUpdateDate {
    if (updatedate == null) return 'N/A';
    try {
      var date = DateTime.parse(updatedate!);
      return '${date.day}/${date.month}/${date.year}';
    } catch (e) {
      return updatedate!;
    }
  }

  // Get coordinates as double
  double? get latitudeAsDouble {
    if (latitude == null) return null;
    return double.tryParse(latitude!);
  }

  double? get longitudeAsDouble {
    if (longitude == null) return null;
    return double.tryParse(longitude!);
  }

  // Check if factory has coordinates
  bool get hasCoordinates => latitudeAsDouble != null && longitudeAsDouble != null;

  // Get contact info
  String get contactInfo {
    List<String> info = [];
    if (phone != null && phone!.isNotEmpty) info.add('โทร: $phone');
    if (email != null && email!.isNotEmpty) info.add('อีเมล: $email');
    if (contactPerson != null && contactPerson!.isNotEmpty) info.add('ผู้ติดต่อ: $contactPerson');
    return info.join(' | ');
  }

  // Check if factory is active
  bool get isActive => status?.toLowerCase() == 'active' || status == null;

  // Get display name for search
  String get searchDisplayName {
    return '$displayFactoryName ($displayFactoryCode)';
  }

  @override
  String toString() {
    return 'FactoryModel(id: $id, factoryName: $factoryName, factoryCode: $factoryCode)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is FactoryModel &&
        other.id == id &&
        other.factoryName == factoryName &&
        other.factoryCode == factoryCode;
  }

  @override
  int get hashCode {
    return id.hashCode ^
        factoryName.hashCode ^
        factoryCode.hashCode;
  }
}
