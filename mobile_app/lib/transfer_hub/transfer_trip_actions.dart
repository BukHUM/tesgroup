import 'package:flutter/material.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_api.dart';

/// การกระทำของคนขับกับเที่ยวส่งต่อ — ใช้ร่วมกันระหว่างการ์ดในรายการและหน้ารายละเอียด
class TransferTripActions {
  TransferTripActions({TransferHubApi? api}) : _api = api ?? TransferHubApi();

  final TransferHubApi _api;

  static int shipmentId(Map<String, dynamic> trip) =>
      int.tryParse('${trip['shipment_id'] ?? 0}') ?? 0;

  /// ปุ่มหลักตามสถานะ: draft → ออกเดินทาง, ออกแล้ว/ถึงแล้ว → ส่งมอบโรงกำจัด
  static TransferTripAction? primaryAction(Map<String, dynamic> trip) {
    final status = '${trip['status'] ?? ''}';
    if (status == 'draft') return TransferTripAction.depart;
    if (trip['can_handover'] == true) return TransferTripAction.handover;
    return null;
  }

  void _toast(BuildContext context, String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(message)));
  }

  /// ออกเดินทางจากศูนย์พัก — คืน true เมื่อบันทึกสำเร็จ (ผู้เรียกควรโหลดใหม่)
  Future<bool> depart(BuildContext context, Map<String, dynamic> trip) async {
    final id = shipmentId(trip);
    if (id < 1) return false;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('ออกเดินทางเที่ยว ${trip['trip_label'] ?? ''}?'),
        content: const Text('บันทึกว่ารถออกจากศูนย์พักไปโรงกำจัดปลายทางแล้ว'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('ยกเลิก'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('ออกเดินทาง'),
          ),
        ],
      ),
    );
    if (ok != true || !context.mounted) return false;
    final env = await _api.updateShipment(shipmentId: id, action: 'depart');
    if (!context.mounted) return false;
    _toast(
      context,
      env.userMessage.isNotEmpty
          ? env.userMessage
          : (env.success ? 'บันทึกออกเดินทางแล้ว' : 'ออกเดินทางไม่สำเร็จ'),
    );
    return env.success;
  }

  /// ส่งมอบโรงกำจัด — เปิดรอบรับรถที่ปลายทาง แล้วเข้าขั้นตอนชั่งทั้งคัน
  /// เหมือนรายการเก็บขนทั่วไป คืน true เมื่อมีการเปลี่ยนแปลง (ผู้เรียกควรโหลดใหม่)
  Future<bool> handover(BuildContext context, Map<String, dynamic> trip) async {
    final id = shipmentId(trip);
    if (id < 1) return false;
    final env = await _api.handoverShipment(id);
    if (!context.mounted) return false;
    final data = env.data;
    final visitId = data is Map
        ? int.tryParse('${data['visit_id'] ?? 0}') ?? 0
        : 0;
    if (!env.success || visitId < 1) {
      _toast(
        context,
        env.userMessage.isNotEmpty
            ? env.userMessage
            : 'ส่งมอบโรงกำจัดไม่สำเร็จ',
      );
      return env.success;
    }
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) =>
            FactoryVisitWizardPage(visitId: visitId, driverMode: true),
      ),
    );
    return true;
  }
}

enum TransferTripAction {
  depart('ออกเดินทาง', Icons.local_shipping_outlined),
  handover('ส่งมอบโรงกำจัด', Icons.factory_outlined);

  const TransferTripAction(this.label, this.icon);

  final String label;
  final IconData icon;

  Color get background => switch (this) {
    TransferTripAction.depart => AppHomeColors.primary,
    TransferTripAction.handover => AppHomeColors.greenButton,
  };
}
