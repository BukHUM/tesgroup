class TransactionModel {
  String? ordId;
  String? ordDate;
  String? hospitalName;
  String? hospitalId;
  String? facName;
  String? facId;
  String? status;
  String? createdBy;
  String? createdAt;
  String? updatedAt;

  TransactionModel({
    this.ordId,
    this.ordDate,
    this.hospitalName,
    this.hospitalId,
    this.facName,
    this.facId,
    this.status,
    this.createdBy,
    this.createdAt,
    this.updatedAt,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'ord_id': ordId,
      'ord_date': ordDate,
      'hospital_name': hospitalName,
      'hospital_id': hospitalId,
      'fac_name': facName,
      'fac_id': facId,
      'status': status,
      'created_by': createdBy,
      'created_at': createdAt,
      'updated_at': updatedAt,
    };
  }

  // Create from JSON
  factory TransactionModel.fromJson(Map<String, dynamic> json) {
    return TransactionModel(
      ordId: json['ord_id']?.toString(),
      ordDate: json['ord_date']?.toString(),
      hospitalName: json['hospital_name']?.toString(),
      hospitalId: json['hospital_id']?.toString(),
      facName: json['fac_name']?.toString(),
      facId: json['fac_id']?.toString(),
      status: json['status']?.toString(),
      createdBy: json['created_by']?.toString(),
      createdAt: json['created_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<TransactionModel> list) {
    return list.map((item) => item.toJson()).toList();
  }

  // Create list from JSON
  static List<TransactionModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => TransactionModel.fromJson(json)).toList();
  }

  // Legacy method for compatibility
  List<TransactionModel> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }

  @override
  String toString() {
    return 'TransactionModel(ordId: $ordId, ordDate: $ordDate, hospitalName: $hospitalName)';
  }
}

class UserModel {
  String? id;
  String? uname;
  String? fullName;
  String? userLevel;
  String? userImg;
  String? inactive;
  String? permission;

  UserModel({
    this.id,
    this.uname,
    this.fullName,
    this.userLevel,
    this.userImg,
    this.inactive,
    this.permission,
  });

  // Convert to JSON
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'uname': uname,
      'full_name': fullName,
      'user_level': userLevel,
      'user_img': userImg,
      'inactive': inactive,
      'permission': permission,
    };
  }

  // Create from JSON
  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id']?.toString(),
      uname: json['uname']?.toString(),
      fullName: json['full_name']?.toString(),
      userLevel: json['user_level']?.toString(),
      userImg: json['user_img']?.toString(),
      inactive: json['inactive']?.toString(),
      permission: json['permission']?.toString(),
    );
  }

  @override
  String toString() {
    return 'UserModel(id: $id, uname: $uname, fullName: $fullName)';
  }
}

class ApiResponse<T> {
  bool fnsuccess;
  String? message;
  T? data;
  String? appver;

  ApiResponse({
    required this.fnsuccess,
    this.message,
    this.data,
    this.appver,
  });

  // Create from JSON
  factory ApiResponse.fromJson(
    Map<String, dynamic> json,
    T Function(dynamic)? fromJsonT,
  ) {
    return ApiResponse<T>(
      fnsuccess: json['fnsuccess'] == true || json['fnsuccess'] == 'true',
      message: json['message']?.toString(),
      data: fromJsonT != null && json['data'] != null 
          ? fromJsonT(json['data']) 
          : json['data'],
      appver: json['appver']?.toString(),
    );
  }

  @override
  String toString() {
    return 'ApiResponse(fnsuccess: $fnsuccess, message: $message, data: $data)';
  }
}
