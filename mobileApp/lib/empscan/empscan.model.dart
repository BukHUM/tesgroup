class EmpScanModel {
  String? prename;
  String? localname;
  String? scandate;
  String? tessignname;
  String? hossignname;
  String? facsignname;
  String? empid;
  String? empname;
  String? empcode;
  String? department;
  String? position;
  String? status;
  String? createdate;
  String? updatedate;
  String? location;
  String? notes;

  EmpScanModel({
    this.prename,
    this.localname,
    this.scandate,
    this.tessignname,
    this.hossignname,
    this.facsignname,
    this.empid,
    this.empname,
    this.empcode,
    this.department,
    this.position,
    this.status,
    this.createdate,
    this.updatedate,
    this.location,
    this.notes,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'prename': prename,
      'localname': localname,
      'scandate': scandate,
      'tessignname': tessignname,
      'hossignname': hossignname,
      'facsignname': facsignname,
      'empid': empid,
      'empname': empname,
      'empcode': empcode,
      'department': department,
      'position': position,
      'status': status,
      'createdate': createdate,
      'updatedate': updatedate,
      'location': location,
      'notes': notes,
    };
  }

  // Create from JSON
  factory EmpScanModel.fromJson(Map<String, dynamic> json) {
    return EmpScanModel(
      prename: json['prename']?.toString(),
      localname: json['localname']?.toString(),
      scandate: json['scandate']?.toString(),
      tessignname: json['tessignname']?.toString(),
      hossignname: json['hossignname']?.toString(),
      facsignname: json['facsignname']?.toString(),
      empid: json['empid']?.toString(),
      empname: json['empname']?.toString(),
      empcode: json['empcode']?.toString(),
      department: json['department']?.toString(),
      position: json['position']?.toString(),
      status: json['status']?.toString(),
      createdate: json['createdate']?.toString(),
      updatedate: json['updatedate']?.toString(),
      location: json['location']?.toString(),
      notes: json['notes']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<EmpScanModel> empScans) {
    return empScans.map((empScan) => empScan.toJson()).toList();
  }

  // Create list from JSON
  static List<EmpScanModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => EmpScanModel.fromJson(json)).toList();
  }

  // Legacy method for backward compatibility
  List<EmpScanModel> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }

  // Helper getters
  String get displayPrename => prename ?? 'ไม่ระบุ';
  String get displayLocalname => localname ?? 'ไม่ระบุ';
  String get displayScandate => scandate ?? 'ไม่ระบุ';
  String get displayTessignname => tessignname ?? 'ไม่ระบุ';
  String get displayHossignname => hossignname ?? 'ไม่ระบุ';
  String get displayFacsignname => facsignname ?? 'ไม่ระบุ';
  String get displayEmpid => empid ?? 'ไม่ระบุ';
  String get displayEmpname => empname ?? 'ไม่ระบุ';
  String get displayEmpcode => empcode ?? 'ไม่ระบุ';
  String get displayDepartment => department ?? 'ไม่ระบุ';
  String get displayPosition => position ?? 'ไม่ระบุ';
  String get displayStatus => status ?? 'ไม่ระบุ';
  String get displayLocation => location ?? 'ไม่ระบุ';
  String get displayNotes => notes ?? 'ไม่ระบุ';

  // Check if emp scan is valid
  bool get isValid => 
      empid != null && 
      empid!.isNotEmpty && 
      empname != null && 
      empname!.isNotEmpty;

  // Get formatted scan date
  String get formattedScandate {
    if (scandate == null) return 'N/A';
    try {
      var date = DateTime.parse(scandate!);
      return '${date.day}/${date.month}/${date.year} ${date.hour}:${date.minute.toString().padLeft(2, '0')}';
    } catch (e) {
      return scandate!;
    }
  }

  // Get formatted create date
  String get formattedCreateDate {
    if (createdate == null) return 'N/A';
    try {
      var date = DateTime.parse(createdate!);
      return '${date.day}/${date.month}/${date.year}';
    } catch (e) {
      return createdate!;
    }
  }

  // Get full name
  String get fullName {
    List<String> nameParts = [];
    if (prename != null && prename!.isNotEmpty) nameParts.add(prename!);
    if (localname != null && localname!.isNotEmpty) nameParts.add(localname!);
    return nameParts.join(' ');
  }

  // Get display name for search
  String get searchDisplayName {
    return '$fullName (${displayEmpcode})';
  }

  // Check if employee is active
  bool get isActive => status?.toLowerCase() == 'active' || status == null;

  // Get signature status
  String get signatureStatus {
    List<String> signatures = [];
    if (tessignname != null && tessignname!.isNotEmpty) signatures.add('TES');
    if (hossignname != null && hossignname!.isNotEmpty) signatures.add('HOS');
    if (facsignname != null && facsignname!.isNotEmpty) signatures.add('FAC');
    
    if (signatures.isEmpty) return 'ไม่มีลายเซ็น';
    return 'ลายเซ็น: ${signatures.join(', ')}';
  }

  @override
  String toString() {
    return 'EmpScanModel(empid: $empid, empname: $empname, empcode: $empcode)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is EmpScanModel &&
        other.empid == empid &&
        other.empname == empname &&
        other.empcode == empcode;
  }

  @override
  int get hashCode {
    return empid.hashCode ^
        empname.hashCode ^
        empcode.hashCode;
  }
}

class ResultTransectionEMP {
  String? transactionId;
  String? empId;
  String? empName;
  String? scanDate;
  String? status;
  String? message;
  Map<String, dynamic>? data;

  ResultTransectionEMP({
    this.transactionId,
    this.empId,
    this.empName,
    this.scanDate,
    this.status,
    this.message,
    this.data,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'transactionId': transactionId,
      'empId': empId,
      'empName': empName,
      'scanDate': scanDate,
      'status': status,
      'message': message,
      'data': data,
    };
  }

  // Create from JSON
  factory ResultTransectionEMP.fromJson(Map<String, dynamic> json) {
    return ResultTransectionEMP(
      transactionId: json['transactionId']?.toString(),
      empId: json['empId']?.toString(),
      empName: json['empName']?.toString(),
      scanDate: json['scanDate']?.toString(),
      status: json['status']?.toString(),
      message: json['message']?.toString(),
      data: json['data'] as Map<String, dynamic>?,
    );
  }

  // Helper getters
  String get displayTransactionId => transactionId ?? 'ไม่ระบุ';
  String get displayEmpId => empId ?? 'ไม่ระบุ';
  String get displayEmpName => empName ?? 'ไม่ระบุ';
  String get displayScanDate => scanDate ?? 'ไม่ระบุ';
  String get displayStatus => status ?? 'ไม่ระบุ';
  String get displayMessage => message ?? 'ไม่ระบุ';

  // Check if transaction is successful
  bool get isSuccess => status?.toLowerCase() == 'success';

  // Get formatted scan date
  String get formattedScanDate {
    if (scanDate == null) return 'N/A';
    try {
      var date = DateTime.parse(scanDate!);
      return '${date.day}/${date.month}/${date.year} ${date.hour}:${date.minute.toString().padLeft(2, '0')}';
    } catch (e) {
      return scanDate!;
    }
  }

  @override
  String toString() {
    return 'ResultTransectionEMP(transactionId: $transactionId, empId: $empId, status: $status)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is ResultTransectionEMP &&
        other.transactionId == transactionId &&
        other.empId == empId;
  }

  @override
  int get hashCode {
    return transactionId.hashCode ^
        empId.hashCode;
  }
}