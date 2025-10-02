class HospitalsModel {
  String? hospitalname;
  String? docdate;
  String? orderno;
  String? refno;
  String? factoryname;
  String? faclat;
  String? faclong;
  String? hosptlat;
  String? hostlong;
  String? tankhos;
  String? qty;
  String? sumwg;

  HospitalsModel({
    this.hospitalname,
    this.docdate,
    this.orderno,
    this.refno,
    this.factoryname,
    this.faclat,
    this.faclong,
    this.hosptlat,
    this.hostlong,
    this.tankhos,
    this.qty,
    this.sumwg,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'hospitalname': hospitalname,
      'docdate': docdate,
      'orderno': orderno,
      'refno': refno,
      'factoryname': factoryname,
      'faclat': faclat,
      'faclong': faclong,
      'hosptlat': hosptlat,
      'hostlong': hostlong,
      'tankhos': tankhos,
      'qty': qty,
      'sumwg': sumwg,
    };
  }

  // Create from JSON
  factory HospitalsModel.fromJson(Map<String, dynamic> json) {
    return HospitalsModel(
      hospitalname: json['hospitalname']?.toString() ?? json['hospital_name']?.toString(),
      docdate: json['docdate']?.toString() ?? json['doc_date']?.toString(),
      orderno: json['orderno']?.toString() ?? json['order_no']?.toString(),
      refno: json['refno']?.toString() ?? json['ref_no']?.toString(),
      factoryname: json['factoryname']?.toString() ?? json['factory_name']?.toString(),
      faclat: json['faclat']?.toString() ?? json['fac_lat']?.toString(),
      faclong: json['faclong']?.toString() ?? json['fac_long']?.toString(),
      hosptlat: json['hosptlat']?.toString() ?? json['hospt_lat']?.toString(),
      hostlong: json['hostlong']?.toString() ?? json['host_long']?.toString(),
      tankhos: json['tankhos']?.toString(),
      qty: json['qty']?.toString(),
      sumwg: json['sumwg']?.toString() ?? json['sum_wg']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<HospitalsModel> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<HospitalsModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => HospitalsModel.fromJson(json)).toList();
  }

  // Legacy method for compatibility
  List<HospitalsModel> toMyLIST(List<dynamic> data, dynamic context) {
    return <HospitalsModel>[];
  }

  // Get latitude as double
  double? get latitude {
    if (faclat == null) return null;
    return double.tryParse(faclat!);
  }

  // Get longitude as double
  double? get longitude {
    if (faclong == null) return null;
    return double.tryParse(faclong!);
  }

  // Check if hospital has valid coordinates
  bool get hasValidCoordinates {
    return latitude != null && longitude != null;
  }

  // Get formatted date
  String? get formattedDate {
    if (docdate == null) return null;
    try {
      var date = DateTime.parse(docdate!);
      return '${date.day}/${date.month}/${date.year}';
    } catch (e) {
      return docdate;
    }
  }

  // Get display name
  String get displayName {
    return hospitalname ?? 'ไม่ระบุชื่อโรงพยาบาล';
  }

  // Get factory display name
  String get factoryDisplayName {
    return factoryname ?? 'ไม่ระบุโรงงาน';
  }

  // Get order number display
  String get orderDisplay {
    return orderno ?? 'ไม่ระบุ';
  }

  // Get reference number display
  String get refDisplay {
    return refno ?? 'ไม่ระบุ';
  }

  // Get coordinates display
  String get coordinatesDisplay {
    if (hasValidCoordinates) {
      return '${latitude!.toStringAsFixed(6)}, ${longitude!.toStringAsFixed(6)}';
    }
    return 'ไม่ระบุ';
  }

  @override
  String toString() {
    return 'HospitalsModel(hospitalname: $hospitalname, factoryname: $factoryname)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is HospitalsModel &&
        other.hospitalname == hospitalname &&
        other.factoryname == factoryname &&
        other.orderno == orderno &&
        other.refno == refno;
  }

  @override
  int get hashCode {
    return hospitalname.hashCode ^
        factoryname.hashCode ^
        orderno.hashCode ^
        refno.hashCode;
  }
}