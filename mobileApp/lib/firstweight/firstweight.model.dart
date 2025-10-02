class FirstWeightModel {
  String? qrid;
  String? seq;
  String? qrcode;
  String? tankweight;
  String? createdate;
  String? zoneid;
  String? location;
  String? status;
  String? updatedate;

  FirstWeightModel({
    this.qrid,
    this.seq,
    this.qrcode,
    this.tankweight,
    this.createdate,
    this.zoneid,
    this.location,
    this.status,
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
      'zoneid': zoneid,
      'location': location,
      'status': status,
      'updatedate': updatedate,
    };
  }

  // Create from JSON
  factory FirstWeightModel.fromJson(Map<String, dynamic> json) {
    return FirstWeightModel(
      qrid: json['qrid']?.toString(),
      seq: json['seq']?.toString(),
      qrcode: json['qrcode']?.toString(),
      tankweight: json['tankweight']?.toString(),
      createdate: json['createdate']?.toString(),
      zoneid: json['zoneid']?.toString(),
      location: json['location']?.toString(),
      status: json['status']?.toString(),
      updatedate: json['updatedate']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<FirstWeightModel> firstWeights) {
    return firstWeights.map((firstWeight) => firstWeight.toJson()).toList();
  }

  // Create list from JSON
  static List<FirstWeightModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => FirstWeightModel.fromJson(json)).toList();
  }

  // Legacy method for backward compatibility
  List<FirstWeightModel> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }

  // Helper getters
  String get displayQrCode => qrcode ?? 'N/A';
  String get displayTankWeight => tankweight != null ? '$tankweight กก.' : 'N/A';
  String get displayCreateDate => createdate ?? 'N/A';
  String get displayLocation => location ?? 'ไม่ระบุ';
  String get displayStatus => status ?? 'ไม่ระบุ';

  // Check if first weight is valid
  bool get isValid => qrcode != null && qrcode!.isNotEmpty && tankweight != null && tankweight!.isNotEmpty;

  // Get formatted date
  String get formattedDate {
    if (createdate == null) return 'N/A';
    try {
      var date = DateTime.parse(createdate!);
      return '${date.day}/${date.month}/${date.year} ${date.hour}:${date.minute.toString().padLeft(2, '0')}';
    } catch (e) {
      return createdate!;
    }
  }

  // Get weight as double
  double? get weightAsDouble {
    if (tankweight == null) return null;
    return double.tryParse(tankweight!);
  }

  // Check if weight is within range
  bool isWeightInRange(double minWeight, double maxWeight) {
    var weight = weightAsDouble;
    if (weight == null) return false;
    return weight >= minWeight && weight <= maxWeight;
  }

  @override
  String toString() {
    return 'FirstWeightModel(qrid: $qrid, qrcode: $qrcode, tankweight: $tankweight, createdate: $createdate)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is FirstWeightModel &&
        other.qrid == qrid &&
        other.qrcode == qrcode &&
        other.tankweight == tankweight &&
        other.createdate == createdate;
  }

  @override
  int get hashCode {
    return qrid.hashCode ^
        qrcode.hashCode ^
        tankweight.hashCode ^
        createdate.hashCode;
  }
}