import 'package:flutter/material.dart';
import 'package:flutterapp/widgets/equipment_operational_status_sheet.dart';

/// แจ้งเตือนเมื่อสแกนอุปกรณ์ไม่ได้ (ทีมอื่นใช้อยู่ / สแกนซ้ำ)
class EquipmentScanAlert {
  EquipmentScanAlert._();

  static Future<void> show(
    dynamic context,
    String message, {
    String? holderName,
  }) async {
    if (context is! BuildContext || !context.mounted) {
      return;
    }

    final body = _buildBody(message, holderName);
    final title = _titleForMessage(body);

    await showEquipmentScanProblemSheet(
      context,
      title: title,
      message: body,
    );
  }

  static Future<void> showFromApiBody(
    dynamic context,
    Map<String, dynamic> body,
  ) async {
    final message = body['message']?.toString() ?? '';
    final conflict = body['equipment_conflict'];
    String? holder;
    if (conflict is Map) {
      holder = conflict['holder_name']?.toString();
    }
    await show(context, message, holderName: holder);
  }

  static String _titleForMessage(String message) {
    if (message.contains('ทีมอื่น')) {
      return 'อุปกรณ์ถูกทีมอื่นใช้แล้ว';
    }
    if (message.contains('สแกนในงานนี้แล้ว')) {
      return 'สแกนอุปกรณ์ซ้ำ';
    }
    return 'สแกนอุปกรณ์ไม่สำเร็จ';
  }

  static String _buildBody(String message, String? holderName) {
    final trimmed = message.trim();
    final holder = holderName?.trim() ?? '';
    if (trimmed.isEmpty && holder.isEmpty) {
      return 'ไม่สามารถสแกนอุปกรณ์นี้ได้';
    }
    if (holder.isNotEmpty && !trimmed.contains(holder)) {
      final base = trimmed.isEmpty ? 'อุปกรณ์นี้ถูกทีมอื่นใช้งานอยู่' : trimmed;
      return 'ทีมที่ใช้อยู่: $holder\n$base';
    }
    return trimmed.isEmpty ? 'ไม่สามารถสแกนอุปกรณ์นี้ได้' : trimmed;
  }

  @visibleForTesting
  static String debugTitleForMessage(String message) => _titleForMessage(message);

  @visibleForTesting
  static String debugBodyForMessage(String message, {String? holderName}) =>
      _buildBody(message, holderName);
}
