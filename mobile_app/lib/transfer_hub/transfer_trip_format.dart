import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/thai_date_format.dart';

/// สีและข้อความสถานะของเที่ยวส่งต่อ (ใช้ทั้งหน้ารายการและหน้ารายละเอียด)
class TripStatusStyle {
  const TripStatusStyle(this.label, this.background, this.foreground);

  final String label;
  final Color background;
  final Color foreground;
}

/// สถานะรอบที่คนขับชั่งทั้งคันครบแล้ว — ตรงกับ FactoryVisitStatus::driverWeighCompleteStatuses
const _driverWeighCompleteStatuses = <String>{
  'tare_weighed',
  'pending_approval',
  'approved',
  'closed',
};

/// คนขับชั่งทั้งคันครบแล้ว (รออนุมัติโรง) — งานคนขับจบแล้วแม้เที่ยวยังไม่ completed
bool tripDriverWeighComplete(Map<String, dynamic> trip) {
  final visit = trip['factory_visit'];
  if (visit is! Map) return false;
  final tare = visit['tare_weight_kg'];
  if (tare != null && '$tare'.trim().isNotEmpty) return true;
  return _driverWeighCompleteStatuses.contains('${visit['status'] ?? ''}');
}

TripStatusStyle tripStatusStyle(Map<String, dynamic> trip) {
  final status = '${trip['status'] ?? ''}';
  final visit = trip['factory_visit'];
  final visitOpen = visit is Map && visit['is_open'] == true;
  switch (status) {
    case 'draft':
      return const TripStatusStyle(
        'รอออกเดินทาง',
        AppHomeColors.warningSoft,
        AppHomeColors.warningText,
      );
    case 'departed':
      return const TripStatusStyle(
        'กำลังเดินทาง',
        AppHomeColors.primarySoft,
        AppHomeColors.primary,
      );
    case 'arrived':
      if (tripDriverWeighComplete(trip)) {
        return const TripStatusStyle(
          'ส่งมอบแล้ว (รออนุมัติ)',
          AppHomeColors.greenSoft,
          AppHomeColors.greenText,
        );
      }
      return TripStatusStyle(
        visitOpen ? 'กำลังส่งมอบ' : 'ถึงปลายทางแล้ว',
        AppHomeColors.primarySoft,
        AppHomeColors.primary,
      );
    case 'completed':
      return const TripStatusStyle(
        'ส่งมอบแล้ว',
        AppHomeColors.greenSoft,
        AppHomeColors.greenText,
      );
    case 'cancelled':
      return const TripStatusStyle(
        'ยกเลิก',
        AppHomeColors.ink50,
        AppHomeColors.ink500,
      );
    default:
      return TripStatusStyle(
        '${trip['status_label'] ?? status}',
        AppHomeColors.ink50,
        AppHomeColors.ink500,
      );
  }
}

/// โรงอนุมัติแล้วหรือยกเลิก — กลุ่ม «ส่งมอบแล้ว»
bool tripIsFinished(Map<String, dynamic> trip) {
  final status = '${trip['status'] ?? ''}';
  return status == 'completed' || status == 'cancelled';
}

/// คนขับยังต้องทำต่อ (ออกเดินทาง / ชั่งทั้งคัน) — กลุ่ม «ต้องดำเนินการ»
bool tripNeedsDriverAction(Map<String, dynamic> trip) {
  return !tripIsFinished(trip) && !tripDriverWeighComplete(trip);
}

/// ชั่งครบแล้วรอโรงอนุมัติ — กลุ่ม «รอโรงกำจัดอนุมัติ»
bool tripAwaitingFactoryApproval(Map<String, dynamic> trip) {
  return !tripIsFinished(trip) && tripDriverWeighComplete(trip);
}

/// น้ำหนักเป็นกก. ทศนิยม 2 ตำแหน่ง — null แสดง "—"
String formatTripKg(Object? value) {
  final kg = double.tryParse('${value ?? ''}');
  if (kg == null) return '—';
  return '${kg.toStringAsFixed(2)} กก.';
}

/// ส่วนต่างมีเครื่องหมาย (+/−) เทียบ Manifest
String formatTripDiffKg(Object? value) {
  final kg = double.tryParse('${value ?? ''}');
  if (kg == null) return '—';
  final sign = kg > 0 ? '+' : '';
  return '$sign${kg.toStringAsFixed(2)} กก.';
}

/// วันที่ + เวลา แบบไทย จาก ISO 8601 — ไม่มีค่า/อ่านไม่ได้ = null
String? formatTripDateTime(Object? iso) {
  final raw = '${iso ?? ''}'.trim();
  if (raw.isEmpty) return null;
  final parsed = DateTime.tryParse(raw);
  if (parsed == null) return null;
  return ThaiDateFormat.formatLastUpdated(parsed.toLocal());
}

String tripCarsText(Map<String, dynamic> trip) {
  final head = '${trip['head_car_no'] ?? ''}'.trim();
  final trailer = '${trip['trailer_car_no'] ?? ''}'.trim();
  final parts = [
    if (head.isNotEmpty) 'หัว $head',
    if (trailer.isNotEmpty) 'พ่วง $trailer',
  ];
  return parts.isEmpty ? '—' : parts.join(' · ');
}

List<Map<String, dynamic>> tripItems(Map<String, dynamic> trip) {
  final raw = trip['items'];
  if (raw is! List) return const <Map<String, dynamic>>[];
  return raw.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
}

double tripItemsKg(Map<String, dynamic> trip) => tripItems(trip).fold<double>(
  0,
  (sum, item) => sum + (double.tryParse('${item['weight_kg'] ?? 0}') ?? 0),
);
