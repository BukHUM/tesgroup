class DamageModel {
  String? qrid;
  String? seq;
  String? qrcode;
  String? tankweight;
  String? createdate;
  String? status;
  String? id;
  String? damageType;
  String? damageDescription;
  String? damageLevel;
  String? location;
  String? reportedBy;
  String? reportedDate;
  String? fixedBy;
  String? fixedDate;
  String? notes;
  String? images;
  String? updatedate;

  DamageModel({
    this.qrid,
    this.seq,
    this.qrcode,
    this.tankweight,
    this.createdate,
    this.status,
    this.id,
    this.damageType,
    this.damageDescription,
    this.damageLevel,
    this.location,
    this.reportedBy,
    this.reportedDate,
    this.fixedBy,
    this.fixedDate,
    this.notes,
    this.images,
    this.updatedate,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'qrid': qrid,
      'seq': seq,
      'qrcode': qrcode,
      'tankweight': tankweight,
      'createdate': createdate,
      'status': status,
      'id': id,
      'damageType': damageType,
      'damageDescription': damageDescription,
      'damageLevel': damageLevel,
      'location': location,
      'reportedBy': reportedBy,
      'reportedDate': reportedDate,
      'fixedBy': fixedBy,
      'fixedDate': fixedDate,
      'notes': notes,
      'images': images,
      'updatedate': updatedate,
    };
  }

  // Create from JSON
  factory DamageModel.fromJson(Map<String, dynamic> json) {
    return DamageModel(
      qrid: json['qrid']?.toString(),
      seq: json['seq']?.toString(),
      qrcode: json['qrcode']?.toString(),
      tankweight: json['tankweight']?.toString(),
      createdate: json['createdate']?.toString(),
      status: json['status']?.toString(),
      id: json['id']?.toString(),
      damageType: json['damageType']?.toString(),
      damageDescription: json['damageDescription']?.toString(),
      damageLevel: json['damageLevel']?.toString(),
      location: json['location']?.toString(),
      reportedBy: json['reportedBy']?.toString(),
      reportedDate: json['reportedDate']?.toString(),
      fixedBy: json['fixedBy']?.toString(),
      fixedDate: json['fixedDate']?.toString(),
      notes: json['notes']?.toString(),
      images: json['images']?.toString(),
      updatedate: json['updatedate']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<DamageModel> damages) {
    return damages.map((damage) => damage.toJson()).toList();
  }

  // Create list from JSON
  static List<DamageModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => DamageModel.fromJson(json)).toList();
  }

  // Legacy method for backward compatibility
  List<DamageModel> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }

  // Helper getters
  String get displayQrid => qrid ?? 'ไม่ระบุ';
  String get displaySeq => seq ?? 'ไม่ระบุ';
  String get displayQrcode => qrcode ?? 'ไม่ระบุ';
  String get displayTankweight => tankweight ?? 'ไม่ระบุ';
  String get displayCreatedate => createdate ?? 'ไม่ระบุ';
  String get displayStatus => status ?? 'ไม่ระบุ';
  String get displayId => id ?? 'ไม่ระบุ';
  String get displayDamageType => damageType ?? 'ไม่ระบุ';
  String get displayDamageDescription => damageDescription ?? 'ไม่ระบุ';
  String get displayDamageLevel => damageLevel ?? 'ไม่ระบุ';
  String get displayLocation => location ?? 'ไม่ระบุ';
  String get displayReportedBy => reportedBy ?? 'ไม่ระบุ';
  String get displayReportedDate => reportedDate ?? 'ไม่ระบุ';
  String get displayFixedBy => fixedBy ?? 'ไม่ระบุ';
  String get displayFixedDate => fixedDate ?? 'ไม่ระบุ';
  String get displayNotes => notes ?? 'ไม่ระบุ';
  String get displayImages => images ?? 'ไม่ระบุ';
  String get displayUpdatedate => updatedate ?? 'ไม่ระบุ';

  // Check if damage is valid
  bool get isValid => 
      qrcode != null && 
      qrcode!.isNotEmpty && 
      damageType != null && 
      damageType!.isNotEmpty;

  // Get formatted create date
  String get formattedCreateDate {
    if (createdate == null) return 'N/A';
    try {
      var date = DateTime.parse(createdate!);
      return '${date.day}/${date.month}/${date.year} ${date.hour}:${date.minute.toString().padLeft(2, '0')}';
    } catch (e) {
      return createdate!;
    }
  }

  // Get formatted reported date
  String get formattedReportedDate {
    if (reportedDate == null) return 'N/A';
    try {
      var date = DateTime.parse(reportedDate!);
      return '${date.day}/${date.month}/${date.year}';
    } catch (e) {
      return reportedDate!;
    }
  }

  // Get formatted fixed date
  String get formattedFixedDate {
    if (fixedDate == null) return 'N/A';
    try {
      var date = DateTime.parse(fixedDate!);
      return '${date.day}/${date.month}/${date.year}';
    } catch (e) {
      return fixedDate!;
    }
  }

  // Get weight as double
  double? get weightAsDouble {
    if (tankweight == null) return null;
    return double.tryParse(tankweight!);
  }

  // Check if damage is fixed
  bool get isFixed => status?.toLowerCase() == 'fixed' || status?.toLowerCase() == 'completed';

  // Check if damage is pending
  bool get isPending => status?.toLowerCase() == 'pending' || status?.toLowerCase() == 'reported';

  // Get damage level color
  String get damageLevelColor {
    switch (damageLevel?.toLowerCase()) {
      case 'low':
        return 'green';
      case 'medium':
        return 'orange';
      case 'high':
        return 'red';
      case 'critical':
        return 'purple';
      default:
        return 'grey';
    }
  }

  // Get images as list
  List<String> get imagesList {
    if (images == null || images!.isEmpty) return [];
    return images!.split(',').map((img) => img.trim()).where((img) => img.isNotEmpty).toList();
  }

  // Check if has images
  bool get hasImages => imagesList.isNotEmpty;

  @override
  String toString() {
    return 'DamageModel(id: $id, qrcode: $qrcode, damageType: $damageType, status: $status)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is DamageModel &&
        other.id == id &&
        other.qrcode == qrcode &&
        other.damageType == damageType;
  }

  @override
  int get hashCode {
    return id.hashCode ^
        qrcode.hashCode ^
        damageType.hashCode;
  }
}