import 'package:flutter/material.dart';
import 'package:flutterapp/printpos/printreceipt.dart';
import 'package:flutterapp/utils/services.dart';

/// เปิดหน้าพิมพ์/พิมพ์ซ้ำสลิปใบเสร็จจากเลขธุรกรรม
Future<void> openMobileReceiptPrint(
  BuildContext context, {
  required String docno,
}) async {
  final no = docno.trim();
  if (no.isEmpty) {
    await Services().alertOK(context, 'พิมพ์สลิป', 'ไม่พบเลขที่ธุรกรรม');
    return;
  }

  final sv = Services();
  final loading = sv.loadingService(context)..show();
  try {
    sv.apiUrl =
        'api/mobile/documents/receipt?no=${Uri.encodeQueryComponent(no)}';
    final envelope = await sv.getEnvelope(null);
    if (!context.mounted) return;
    if (!envelope.success || envelope.data is! Map) {
      await sv.alertOK(
        context,
        'พิมพ์สลิป',
        envelope.userMessage.isNotEmpty
            ? envelope.userMessage
            : (envelope.message.isNotEmpty
                ? envelope.message
                : 'ไม่สามารถโหลดข้อมูลใบเสร็จ'),
      );
      return;
    }

    final thermal = Map<String, dynamic>.from(envelope.data as Map);
    if (!context.mounted) return;
    await Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => PrintReceipt([
          {
            'docno': no,
            ...thermal,
          },
        ]),
      ),
    );
  } finally {
    loading.hide();
  }
}
