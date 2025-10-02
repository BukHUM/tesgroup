class HospitalsModel {
  String? hospitalname;
  String? docdate;
  String? orderno;
  String? refno;
  String? id;
  String? address;
  String? phone;
  String? email;
  String? status;
  String? createdate;
  String? updatedate;

  HospitalsModel({
    this.hospitalname,
    this.docdate,
    this.orderno,
    this.refno,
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
      'hospitalname': hospitalname,
      'docdate': docdate,
      'orderno': orderno,
      'refno': refno,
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
  factory HospitalsModel.fromJson(Map<String, dynamic> json) {
    return HospitalsModel(
      hospitalname: json['hospitalname']?.toString(),
      docdate: json['docdate']?.toString(),
      orderno: json['orderno']?.toString(),
      refno: json['refno']?.toString(),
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
  static List<Map<String, dynamic>> toJsonList(List<HospitalsModel> hospitals) {
    return hospitals.map((hospital) => hospital.toJson()).toList();
  }

  // Create list from JSON
  static List<HospitalsModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => HospitalsModel.fromJson(json)).toList();
  }

  // Helper getters
  String get displayHospitalName => hospitalname ?? 'ไม่ระบุชื่อโรงพยาบาล';
  String get displayDocDate => docdate ?? 'ไม่ระบุวันที่';
  String get displayOrderNo => orderno ?? 'ไม่ระบุหมายเลขคำสั่ง';
  String get displayRefNo => refno ?? 'ไม่ระบุหมายเลขอ้างอิง';
  String get displayAddress => address ?? 'ไม่ระบุที่อยู่';
  String get displayPhone => phone ?? 'ไม่ระบุเบอร์โทร';
  String get displayEmail => email ?? 'ไม่ระบุอีเมล';
  String get displayStatus => status ?? 'ไม่ระบุสถานะ';

  // Get formatted date
  String get formattedDocDate {
    if (docdate == null) return 'N/A';
    try {
      var date = DateTime.parse(docdate!);
      return '${date.day}/${date.month}/${date.year}';
    } catch (e) {
      return docdate!;
    }
  }

  // Check if hospital is valid
  bool get isValid => 
      hospitalname != null && 
      hospitalname!.isNotEmpty && 
      orderno != null && 
      orderno!.isNotEmpty;

  @override
  String toString() {
    return 'HospitalsModel(hospitalname: $hospitalname, orderno: $orderno, refno: $refno)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is HospitalsModel &&
        other.hospitalname == hospitalname &&
        other.orderno == orderno &&
        other.refno == refno;
  }

  @override
  int get hashCode {
    return hospitalname.hashCode ^
        orderno.hashCode ^
        refno.hashCode;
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

class DocA5URL {
  String? url;
  String? doc;
  String? id;
  String? title;
  String? description;
  String? fileType;
  String? fileSize;
  String? createdate;
  String? updatedate;
  String? status;

  DocA5URL({
    this.url,
    this.doc,
    this.id,
    this.title,
    this.description,
    this.fileType,
    this.fileSize,
    this.createdate,
    this.updatedate,
    this.status,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'url': url,
      'doc': doc,
      'id': id,
      'title': title,
      'description': description,
      'fileType': fileType,
      'fileSize': fileSize,
      'createdate': createdate,
      'updatedate': updatedate,
      'status': status,
    };
  }

  // Create from JSON
  factory DocA5URL.fromJson(Map<String, dynamic> json) {
    return DocA5URL(
      url: json['url']?.toString(),
      doc: json['doc']?.toString(),
      id: json['id']?.toString(),
      title: json['title']?.toString(),
      description: json['description']?.toString(),
      fileType: json['fileType']?.toString(),
      fileSize: json['fileSize']?.toString(),
      createdate: json['createdate']?.toString(),
      updatedate: json['updatedate']?.toString(),
      status: json['status']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<DocA5URL> docUrls) {
    return docUrls.map((docUrl) => docUrl.toJson()).toList();
  }

  // Create list from JSON
  static List<DocA5URL> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => DocA5URL.fromJson(json)).toList();
  }

  // Legacy method for backward compatibility
  List<DocA5URL> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }

  // Helper getters
  String get displayUrl => url ?? 'ไม่ระบุ URL';
  String get displayDoc => doc ?? 'ไม่ระบุเอกสาร';
  String get displayTitle => title ?? 'ไม่ระบุชื่อ';
  String get displayDescription => description ?? 'ไม่ระบุคำอธิบาย';
  String get displayFileType => fileType ?? 'ไม่ระบุประเภทไฟล์';
  String get displayFileSize => fileSize ?? 'ไม่ระบุขนาดไฟล์';
  String get displayStatus => status ?? 'ไม่ระบุสถานะ';

  // Check if document is valid
  bool get isValid => 
      url != null && 
      url!.isNotEmpty && 
      doc != null && 
      doc!.isNotEmpty;

  // Get formatted file size
  String get formattedFileSize {
    if (fileSize == null) return 'N/A';
    try {
      var size = int.parse(fileSize!);
      if (size < 1024) return '${size} B';
      if (size < 1024 * 1024) return '${(size / 1024).toStringAsFixed(1)} KB';
      if (size < 1024 * 1024 * 1024) return '${(size / (1024 * 1024)).toStringAsFixed(1)} MB';
      return '${(size / (1024 * 1024 * 1024)).toStringAsFixed(1)} GB';
    } catch (e) {
      return fileSize!;
    }
  }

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

  // Check if document is active
  bool get isActive => status?.toLowerCase() == 'active' || status == null;

  @override
  String toString() {
    return 'DocA5URL(url: $url, doc: $doc, title: $title)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is DocA5URL &&
        other.url == url &&
        other.doc == doc;
  }

  @override
  int get hashCode {
    return url.hashCode ^
        doc.hashCode;
  }
}