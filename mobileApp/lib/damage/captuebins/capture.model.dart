class CaptureBinModel {
  String? id;
  String? qrcode;
  String? imageUrls;
  String? notes;
  String? location;
  String? captureDate;
  String? status;
  String? createdate;
  String? updatedate;
  String? capturedBy;

  CaptureBinModel({
    this.id,
    this.qrcode,
    this.imageUrls,
    this.notes,
    this.location,
    this.captureDate,
    this.status,
    this.createdate,
    this.updatedate,
    this.capturedBy,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'qrcode': qrcode,
      'imageUrls': imageUrls,
      'notes': notes,
      'location': location,
      'captureDate': captureDate,
      'status': status,
      'createdate': createdate,
      'updatedate': updatedate,
      'capturedBy': capturedBy,
    };
  }

  // Create from JSON
  factory CaptureBinModel.fromJson(Map<String, dynamic> json) {
    return CaptureBinModel(
      id: json['id']?.toString(),
      qrcode: json['qrcode']?.toString(),
      imageUrls: json['imageUrls']?.toString(),
      notes: json['notes']?.toString(),
      location: json['location']?.toString(),
      captureDate: json['captureDate']?.toString(),
      status: json['status']?.toString(),
      createdate: json['createdate']?.toString(),
      updatedate: json['updatedate']?.toString(),
      capturedBy: json['capturedBy']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<CaptureBinModel> captures) {
    return captures.map((capture) => capture.toJson()).toList();
  }

  // Create list from JSON
  static List<CaptureBinModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => CaptureBinModel.fromJson(json)).toList();
  }

  // Helper getters
  String get displayId => id ?? 'ไม่ระบุ';
  String get displayQrcode => qrcode ?? 'ไม่ระบุ';
  String get displayImageUrls => imageUrls ?? 'ไม่ระบุ';
  String get displayNotes => notes ?? 'ไม่ระบุ';
  String get displayLocation => location ?? 'ไม่ระบุ';
  String get displayCaptureDate => captureDate ?? 'ไม่ระบุ';
  String get displayStatus => status ?? 'ไม่ระบุ';
  String get displayCreatedate => createdate ?? 'ไม่ระบุ';
  String get displayUpdatedate => updatedate ?? 'ไม่ระบุ';
  String get displayCapturedBy => capturedBy ?? 'ไม่ระบุ';

  // Check if capture is valid
  bool get isValid => 
      qrcode != null && 
      qrcode!.isNotEmpty && 
      imageUrls != null && 
      imageUrls!.isNotEmpty;

  // Get formatted capture date
  String get formattedCaptureDate {
    if (captureDate == null) return 'N/A';
    try {
      var date = DateTime.parse(captureDate!);
      return '${date.day}/${date.month}/${date.year} ${date.hour}:${date.minute.toString().padLeft(2, '0')}';
    } catch (e) {
      return captureDate!;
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

  // Get images as list
  List<String> get imagesList {
    if (imageUrls == null || imageUrls!.isEmpty) return [];
    return imageUrls!.split(',').map((url) => url.trim()).where((url) => url.isNotEmpty).toList();
  }

  // Check if has images
  bool get hasImages => imagesList.isNotEmpty;

  // Get image count
  int get imageCount => imagesList.length;

  // Check if capture is active
  bool get isActive => status?.toLowerCase() == 'active' || status == null;

  // Get display name for search
  String get searchDisplayName {
    return 'QR Code: $displayQrcode (${imageCount} รูป)';
  }

  @override
  String toString() {
    return 'CaptureBinModel(id: $id, qrcode: $qrcode, imageCount: $imageCount)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is CaptureBinModel &&
        other.id == id &&
        other.qrcode == qrcode;
  }

  @override
  int get hashCode {
    return id.hashCode ^
        qrcode.hashCode;
  }
}