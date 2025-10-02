class FirstWeightHospitalModel {
  String? onsiteid;
  String? onsitename;
  String? zoneid;
  String? hospitalname;
  String? id;
  String? address;
  String? phone;
  String? email;
  String? status;
  String? createdate;
  String? updatedate;

  FirstWeightHospitalModel({
    this.onsiteid,
    this.onsitename,
    this.zoneid,
    this.hospitalname,
    this.id,
    this.address,
    this.phone,
    this.email,
    this.status,
    this.createdate,
    this.updatedate,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'onsiteid': onsiteid,
      'onsitename': onsitename,
      'zoneid': zoneid,
      'hospitalname': hospitalname,
      'id': id,
      'address': address,
      'phone': phone,
      'email': email,
      'status': status,
      'createdate': createdate,
      'updatedate': updatedate,
    };
  }

  // Create from JSON
  factory FirstWeightHospitalModel.fromJson(Map<String, dynamic> json) {
    return FirstWeightHospitalModel(
      onsiteid: json['onsiteid']?.toString(),
      onsitename: json['onsitename']?.toString(),
      zoneid: json['zoneid']?.toString(),
      hospitalname: json['hospitalname']?.toString(),
      id: json['id']?.toString(),
      address: json['address']?.toString(),
      phone: json['phone']?.toString(),
      email: json['email']?.toString(),
      status: json['status']?.toString(),
      createdate: json['createdate']?.toString(),
      updatedate: json['updatedate']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<FirstWeightHospitalModel> hospitals) {
    return hospitals.map((hospital) => hospital.toJson()).toList();
  }

  // Create list from JSON
  static List<FirstWeightHospitalModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => FirstWeightHospitalModel.fromJson(json)).toList();
  }

  // Legacy method for backward compatibility
  List<FirstWeightHospitalModel> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }

  // Helper getters
  String get displayHospitalName => hospitalname ?? 'ไม่ระบุชื่อโรงพยาบาล';
  String get displayOnsiteName => onsitename ?? 'ไม่ระบุสถานที่';
  String get displayZoneId => zoneid ?? 'ไม่ระบุโซน';
  String get displayAddress => address ?? 'ไม่ระบุที่อยู่';
  String get displayPhone => phone ?? 'ไม่ระบุเบอร์โทร';
  String get displayEmail => email ?? 'ไม่ระบุอีเมล';
  String get displayStatus => status ?? 'ไม่ระบุสถานะ';

  // Check if hospital is valid
  bool get isValid => 
      hospitalname != null && 
      hospitalname!.isNotEmpty && 
      zoneid != null && 
      zoneid!.isNotEmpty;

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

  // Get display name for search
  String get searchDisplayName {
    return '$displayHospitalName - $displayOnsiteName';
  }

  // Check if hospital is active
  bool get isActive => status?.toLowerCase() == 'active' || status == null;

  // Get contact info
  String get contactInfo {
    List<String> info = [];
    if (phone != null && phone!.isNotEmpty) info.add('โทร: $phone');
    if (email != null && email!.isNotEmpty) info.add('อีเมล: $email');
    return info.join(' | ');
  }

  @override
  String toString() {
    return 'FirstWeightHospitalModel(id: $id, hospitalname: $hospitalname, zoneid: $zoneid)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is FirstWeightHospitalModel &&
        other.id == id &&
        other.hospitalname == hospitalname &&
        other.zoneid == zoneid;
  }

  @override
  int get hashCode {
    return id.hashCode ^
        hospitalname.hashCode ^
        zoneid.hashCode;
  }
}