class FirstWeightTankLookup {
  final String qrId;
  final String qrcode;
  final String tankCode;
  final String tankName;
  final String tankWeight;
  final String hospitalId;
  final String hospitalName;
  final String material;
  final String color;
  final String locationNote;

  const FirstWeightTankLookup({
    this.qrId = '',
    this.qrcode = '',
    this.tankCode = '',
    this.tankName = '',
    this.tankWeight = '',
    this.hospitalId = '',
    this.hospitalName = '',
    this.material = '',
    this.color = '',
    this.locationNote = '',
  });

  factory FirstWeightTankLookup.fromJson(Map<String, dynamic> json) {
    return FirstWeightTankLookup(
      qrId: json['qr_id']?.toString() ?? '',
      qrcode: json['qrcode']?.toString() ?? '',
      tankCode: json['tank_code']?.toString() ?? '',
      tankName: json['tank_name']?.toString() ?? '',
      tankWeight: json['tankweight']?.toString() ?? '',
      hospitalId: json['hospital_id']?.toString() ?? '',
      hospitalName: json['hospital_name']?.toString() ?? '',
      material: json['material']?.toString() ?? '',
      color: json['color']?.toString() ?? '',
      locationNote: json['location_note']?.toString() ?? '',
    );
  }

  String get displayTitle {
    if (tankCode.trim().isNotEmpty) {
      return tankCode.trim();
    }
    return qrcode.trim();
  }
}
