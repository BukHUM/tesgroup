import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/utils/services.dart';

class EquipmentOperationalStatus {
  const EquipmentOperationalStatus({
    required this.status,
    required this.statusLabel,
    this.lastScanAt,
    this.locationLabel,
    this.holderName,
    this.transactionId,
  });

  final String status;
  final String statusLabel;
  final String? lastScanAt;
  final String? locationLabel;
  final String? holderName;
  final int? transactionId;

  bool get isAvailable => status == 'available';

  /// แสดง sheet เฉพาะเมื่อไม่ใช่สถานะปกติ (พร้อมใช้งาน)
  bool get needsAttention => !isAvailable;

  /// ถังที่อยู่โรงกำจัด (คืนแล้ว) พร้อมสแกนขึ้นรถเที่ยวใหม่
  bool get canLoadOntoTruck =>
      status == 'available' || status == 'at_factory';

  bool get isHardBlock =>
      status == 'maintenance' || status == 'inactive';

  bool get isWarning =>
      status == 'held_by_team' ||
      status == 'on_truck' ||
      status == 'at_customer' ||
      status == 'at_factory';

  factory EquipmentOperationalStatus.fromMap(Map<String, dynamic> map) {
    final location = map['last_scan_location'];
    final holder = map['holder'];

    return EquipmentOperationalStatus(
      status: map['status']?.toString() ?? '',
      statusLabel: map['status_label']?.toString() ?? '—',
      lastScanAt: map['last_scan_at']?.toString(),
      locationLabel: location is Map ? location['label']?.toString() : null,
      holderName: holder is Map ? holder['driver_name']?.toString() : null,
      transactionId: holder is Map && holder['transaction_id'] != null
          ? int.tryParse(holder['transaction_id'].toString())
          : null,
    );
  }
}

class EquipmentOperationalStatusApi {
  Future<EquipmentOperationalStatus?> fetch(
    dynamic context,
    String qr,
  ) async {
    final sv = Services()
      ..showLoading = false
      ..apiUrl = 'api/mobile/equipment-status?qr=${Uri.encodeQueryComponent(qr)}';

    final envelope = await sv.getEnvelope(context);
    if (!envelope.ok || !envelope.success) {
      return null;
    }

    final status = envelope.raw['status'];
    if (status is! Map) {
      return null;
    }

    return EquipmentOperationalStatus.fromMap(
      Map<String, dynamic>.from(status),
    );
  }

  Future<MobileApiEnvelope> fetchEnvelope(dynamic context, String qr) async {
    final sv = Services()
      ..showLoading = false
      ..apiUrl = 'api/mobile/equipment-status?qr=${Uri.encodeQueryComponent(qr)}';

    return sv.getEnvelope(context);
  }
}
