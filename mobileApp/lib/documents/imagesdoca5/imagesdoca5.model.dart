class ImagesDocA5Model {
  String? id;
  String? documentId;
  String? imageUrl;
  String? imagePath;
  String? imageName;
  String? imageType;
  String? imageSize;
  String? thumbnailUrl;
  String? description;
  String? status;
  String? createdate;
  String? updatedate;
  String? uploadedBy;
  String? tags;

  ImagesDocA5Model({
    this.id,
    this.documentId,
    this.imageUrl,
    this.imagePath,
    this.imageName,
    this.imageType,
    this.imageSize,
    this.thumbnailUrl,
    this.description,
    this.status,
    this.createdate,
    this.updatedate,
    this.uploadedBy,
    this.tags,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'documentId': documentId,
      'imageUrl': imageUrl,
      'imagePath': imagePath,
      'imageName': imageName,
      'imageType': imageType,
      'imageSize': imageSize,
      'thumbnailUrl': thumbnailUrl,
      'description': description,
      'status': status,
      'createdate': createdate,
      'updatedate': updatedate,
      'uploadedBy': uploadedBy,
      'tags': tags,
    };
  }

  // Create from JSON
  factory ImagesDocA5Model.fromJson(Map<String, dynamic> json) {
    return ImagesDocA5Model(
      id: json['id']?.toString(),
      documentId: json['documentId']?.toString(),
      imageUrl: json['imageUrl']?.toString(),
      imagePath: json['imagePath']?.toString(),
      imageName: json['imageName']?.toString(),
      imageType: json['imageType']?.toString(),
      imageSize: json['imageSize']?.toString(),
      thumbnailUrl: json['thumbnailUrl']?.toString(),
      description: json['description']?.toString(),
      status: json['status']?.toString(),
      createdate: json['createdate']?.toString(),
      updatedate: json['updatedate']?.toString(),
      uploadedBy: json['uploadedBy']?.toString(),
      tags: json['tags']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<ImagesDocA5Model> images) {
    return images.map((image) => image.toJson()).toList();
  }

  // Create list from JSON
  static List<ImagesDocA5Model> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => ImagesDocA5Model.fromJson(json)).toList();
  }

  // Helper getters
  String get displayId => id ?? 'ไม่ระบุ';
  String get displayDocumentId => documentId ?? 'ไม่ระบุ';
  String get displayImageUrl => imageUrl ?? 'ไม่ระบุ';
  String get displayImagePath => imagePath ?? 'ไม่ระบุ';
  String get displayImageName => imageName ?? 'ไม่ระบุ';
  String get displayImageType => imageType ?? 'ไม่ระบุ';
  String get displayImageSize => imageSize ?? 'ไม่ระบุ';
  String get displayThumbnailUrl => thumbnailUrl ?? 'ไม่ระบุ';
  String get displayDescription => description ?? 'ไม่ระบุ';
  String get displayStatus => status ?? 'ไม่ระบุ';
  String get displayUploadedBy => uploadedBy ?? 'ไม่ระบุ';
  String get displayTags => tags ?? 'ไม่ระบุ';

  // Check if image is valid
  bool get isValid => 
      imageUrl != null && 
      imageUrl!.isNotEmpty && 
      imageName != null && 
      imageName!.isNotEmpty;

  // Get formatted file size
  String get formattedImageSize {
    if (imageSize == null) return 'N/A';
    try {
      var size = int.parse(imageSize!);
      if (size < 1024) return '${size} B';
      if (size < 1024 * 1024) return '${(size / 1024).toStringAsFixed(1)} KB';
      if (size < 1024 * 1024 * 1024) return '${(size / (1024 * 1024)).toStringAsFixed(1)} MB';
      return '${(size / (1024 * 1024 * 1024)).toStringAsFixed(1)} GB';
    } catch (e) {
      return imageSize!;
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

  // Check if image is active
  bool get isActive => status?.toLowerCase() == 'active' || status == null;

  // Get image extension
  String get imageExtension {
    if (imageName == null) return '';
    var parts = imageName!.split('.');
    return parts.length > 1 ? parts.last.toLowerCase() : '';
  }

  // Check if image is supported
  bool get isSupportedImage {
    var extension = imageExtension;
    return ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'].contains(extension);
  }

  // Get tags as list
  List<String> get tagsList {
    if (tags == null || tags!.isEmpty) return [];
    return tags!.split(',').map((tag) => tag.trim()).where((tag) => tag.isNotEmpty).toList();
  }

  // Check if image has thumbnail
  bool get hasThumbnail => thumbnailUrl != null && thumbnailUrl!.isNotEmpty;

  // Get display name for search
  String get searchDisplayName {
    return '${displayImageName} (${displayImageType})';
  }

  @override
  String toString() {
    return 'ImagesDocA5Model(id: $id, imageName: $imageName, imageType: $imageType)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is ImagesDocA5Model &&
        other.id == id &&
        other.imageName == imageName &&
        other.documentId == documentId;
  }

  @override
  int get hashCode {
    return id.hashCode ^
        imageName.hashCode ^
        documentId.hashCode;
  }
}