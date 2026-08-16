import 'package:flutter/material.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_printer_pick_sheet.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';

/// ถามว่าจะพิมพ์สลิปฉบับย่อหรือไม่ — true = พิมพ์สลิป
Future<bool> confirmPrintSlipChoice(BuildContext context) async {
  final result = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(
        'พิมพ์สลิป?',
        style: AppTheme.prompt(
          fontSize: 18,
          fontWeight: FontWeight.w700,
          color: AppTheme.gray900,
        ),
      ),
      content: Text(
        'ต้องการพิมพ์สลิปฉบับย่อให้ลูกค้าตอนนี้หรือไม่',
        style: AppTheme.prompt(
          fontSize: 14,
          color: AppTheme.gray700,
          height: 1.4,
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(ctx, false),
          child: Text(
            'ไม่พิมพ์สลิป',
            style: AppTheme.prompt(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: AppTheme.gray600,
            ),
          ),
        ),
        TextButton(
          onPressed: () => Navigator.pop(ctx, true),
          child: Text(
            'พิมพ์สลิป',
            style: AppTheme.prompt(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppTheme.primary700,
            ),
          ),
        ),
      ],
    ),
  );
  return result == true;
}

/// โหลดข้อมูลสลิป → เลือกเครื่องพิมพ์ → พิมพ์ทันที (ไม่เปิดหน้าใหม่)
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

    loading.hide();
    printFlowLog('reprint_open_printer_pick', 'docno=$no');
    await showThermalPrinterPickAndPrint(
      context,
      thermal: {
        'docno': no,
        ...thermal,
      },
      docno: no,
    );
    printFlowLog('reprint_printer_pick_done', 'docno=$no');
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
        'เปิดพิมพ์สลิปไม่สำเร็จ — ลองใหม่',
      );
    }
  } finally {
    loading.hide();
  }
}
