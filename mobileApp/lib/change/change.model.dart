import 'package:flutter/material.dart';

class TankChangeModel {
  String? no;
  String? qr;
  String? tankweight;
  String? qtyscan;
  String? id;
  String? factoryId;
  String? factoryName;
  String? changeType;
  String? changeReason;
  String? status;
  String? changeDate;
  String? location;
  String? notes;
  String? createdBy;
  String? createdate;
  String? updatedate;

  TankChangeModel({
    this.no,
    this.qr,
    this.tankweight,
    this.qtyscan,
    this.id,
    this.factoryId,
    this.factoryName,
    this.changeType,
    this.changeReason,
    this.status,
    this.changeDate,
    this.location,
    this.notes,
    this.createdBy,
    this.createdate,
    this.updatedate,
  });

  // JSON serialization
  Map<String, dynamic> toJson() {
    return {
      'no': no,
      'qr': qr,
      'tankweight': tankweight,
      'qtyscan': qtyscan,
      'id': id,
      'factory_id': factoryId,
      'factory_name': factoryName,
      'change_type': changeType,
      'change_reason': changeReason,
      'status': status,
      'change_date': changeDate,
      'location': location,
      'notes': notes,
      'created_by': createdBy,
      'createdate': createdate,
      'updatedate': updatedate,
    };
  }

  // JSON deserialization
  factory TankChangeModel.fromJson(Map<String, dynamic> json) {
    return TankChangeModel(
      no: json['no'],
      qr: json['qr'],
      tankweight: json['tankweight'],
      qtyscan: json['qtyscan'],
      id: json['id'],
      factoryId: json['factory_id'],
      factoryName: json['factory_name'],
      changeType: json['change_type'],
      changeReason: json['change_reason'],
      status: json['status'],
      changeDate: json['change_date'],
      location: json['location'],
      notes: json['notes'],
      createdBy: json['created_by'],
      createdate: json['createdate'],
      updatedate: json['updatedate'],
    );
  }

  // Convert list to JSON
  static List<Map<String, dynamic>> toJsonList(List<TankChangeModel> models) {
    return models.map((model) => model.toJson()).toList();
  }

  // Convert JSON list to models
  static List<TankChangeModel> fromJsonList(List<dynamic> jsonList) {
    return jsonList.map((json) => TankChangeModel.fromJson(json)).toList();
  }

  // Helper getters
  String get displayNo => no ?? 'ไม่ระบุ';
  String get displayQr => qr ?? 'ไม่ระบุ';
  String get displayTankWeight => tankweight ?? '0';
  String get displayQtyScan => qtyscan ?? '0';
  String get displayFactoryName => factoryName ?? 'ไม่ระบุ';
  String get displayChangeType => changeType ?? 'ไม่ระบุ';
  String get displayStatus => status ?? 'ไม่ระบุ';
  String get displayLocation => location ?? 'ไม่ระบุ';
  String get displayChangeDate => changeDate ?? 'ไม่ระบุ';
  bool get isValid => qr != null && tankweight != null;

  // Calculate total weight
  double get totalWeight {
    try {
      final tankWeight = double.tryParse(tankweight ?? '0') ?? 0;
      final qtyScan = double.tryParse(qtyscan ?? '0') ?? 0;
      return tankWeight * qtyScan;
    } catch (e) {
      return 0;
    }
  }

  // Get status color
  Color get statusColor {
    switch (status?.toLowerCase()) {
      case 'pending':
        return Colors.orange;
      case 'approved':
        return Colors.green;
      case 'rejected':
        return Colors.red;
      case 'completed':
        return Colors.blue;
      default:
        return Colors.grey;
    }
  }

  @override
  String toString() {
    return 'TankChangeModel(no: $no, qr: $qr, tankweight: $tankweight, qtyscan: $qtyscan)';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    return other is TankChangeModel && 
           other.qr == qr && 
           other.no == no;
  }

  @override
  int get hashCode => qr.hashCode ^ no.hashCode;

  // Backward compatibility
  List<TankChangeModel> toMyLIST(List<dynamic> data, dynamic context) {
    return fromJsonList(data);
  }
}