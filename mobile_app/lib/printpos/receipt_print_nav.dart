import 'package:flutter/material.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/printreceipt.dart';
import 'package:flutterapp/utils/services.dart';

/// เปิดหน้าพิมพ์/พิมพ์ซ้ำสลิปใบเสร็จจากเลขธุรกรรม
Future<void> openMobileReceiptPrint(
  BuildContext context, {
  required String docno,
}) async {
  final no = docno.trim();
  if (no.isEmpty) {
    printFlowWarn('reprint_open', 'empty_docno');
    await Services().alertOK(context, 'พิมพ์สลิป', 'ไม่พบเลขที่ธุรกรรม');
    return;
  }

  printFlowLog('reprint_open', 'docno=$no');
  final sv = Services();
  final loading = sv.loadingService(context)..show();
  try {
    sv.apiUrl =
        'api/mobile/documents/receipt?no=${Uri.encodeQueryComponent(no)}';
    printFlowLog('reprint_fetch_start', 'docno=$no');
    final envelope = await sv.getEnvelope(null);
    if (!context.mounted) {
      printFlowWarn('reprint_fetch', 'context_unmounted_after_fetch');
      return;
    }
    if (!envelope.success || envelope.data is! Map) {
      final msg = envelope.userMessage.isNotEmpty
          ? envelope.userMessage
          : (envelope.message.isNotEmpty
              ? envelope.message
              : 'ไม่สามารถโหลดข้อมูลใบเสร็จ');
      printFlowError(
        'reprint_fetch_failed',
        msg,
        extra: {
          'docno': no,
          'http': envelope.httpStatus,
          'success': envelope.success,
        },
      );
      await sv.alertOK(context, 'พิมพ์สลิป', msg);
      return;
    }

    final thermal = Map<String, dynamic>.from(envelope.data as Map);
    printFlowLog(
      'reprint_fetch_ok',
      'keys=${thermal.keys.length}',
      'I',
      {
        'docno': no,
        'has_preview': thermal['preview_png_base64'] != null,
        'has_hos': thermal['HOS_NAME'] != null,
      },
    );
    if (!context.mounted) return;

    // ปิด loading ก่อน push — อย่า await push ขณะ overlay ค้าง
    loading.hide();
    printFlowLog('reprint_open_print_page', 'docno=$no');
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
    printFlowLog('reprint_print_page_closed', 'docno=$no');
  } catch (error, st) {
    printFlowError(
      'reprint_exception',
      '$error',
      extra: {'docno': no, 'stack': st.toString()},
    );
    if (context.mounted) {
      await sv.alertOK(
        context,
        'พิมพ์สลิป',
        'เปิดหน้าพิมพ์ไม่สำเร็จ — ลองใหม่',
      );
    }
  } finally {
    loading.hide();
  }
}
