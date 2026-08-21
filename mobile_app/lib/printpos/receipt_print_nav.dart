import 'package:flutter/material.dart';
import 'package:flutterapp/printpos/print_flow_log.dart';
import 'package:flutterapp/printpos/thermal_printer_pick_sheet.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';

/// ผลการเลือกพิมพ์สลิป thermal
enum ThermalPrintChoice {
  none,
  summary,
  full,
}

extension ThermalPrintChoiceApi on ThermalPrintChoice {
  /// Query `variant` สำหรับ API — ไม่ใช้กับ [ThermalPrintChoice.none]
  String get apiVariant {
    switch (this) {
      case ThermalPrintChoice.summary:
        return 'summary';
      case ThermalPrintChoice.full:
        return 'full';
      case ThermalPrintChoice.none:
        return 'full';
    }
  }

  bool get shouldPrint => this != ThermalPrintChoice.none;
}

/// Bottom sheet 3 ทาง: ฉบับย่อ (เด่น) / ฉบับเต็ม / ไม่พิมพ์
Future<ThermalPrintChoice> confirmPrintSlipVariant(BuildContext context) async {
  final result = await showModalBottomSheet<ThermalPrintChoice>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
    ),
    builder: (ctx) {
      return SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppTheme.gray300,
                    borderRadius: BorderRadius.circular(999),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                'พิมพ์สลิปให้ลูกค้า?',
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.gray900,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                'เลือกฉบับก่อนพิมพ์ — หรือข้ามได้',
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 13,
                  color: AppTheme.gray600,
                  height: 1.35,
                ),
              ),
              const SizedBox(height: 16),
              _SlipVariantCard(
                title: 'ฉบับย่อ',
                subtitle: 'รวมน้ำหนักทั้งหมด · กระดาษสั้น',
                icon: Icons.receipt_long_outlined,
                primary: true,
                onTap: () => Navigator.pop(ctx, ThermalPrintChoice.summary),
              ),
              const SizedBox(height: 10),
              _SlipVariantCard(
                title: 'ฉบับเต็ม',
                subtitle: 'รายถัง / กก. ทุกแถว',
                icon: Icons.list_alt_rounded,
                primary: false,
                onTap: () => Navigator.pop(ctx, ThermalPrintChoice.full),
              ),
              const SizedBox(height: 8),
              TextButton(
                onPressed: () => Navigator.pop(ctx, ThermalPrintChoice.none),
                child: Text(
                  'ไม่พิมพ์สลิป',
                  style: AppTheme.prompt(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.gray600,
                  ),
                ),
              ),
            ],
          ),
        ),
      );
    },
  );
  return result ?? ThermalPrintChoice.none;
}

/// Backward-compatible wrapper — true เมื่อเลือกฉบับย่อหรือเต็ม
@Deprecated('Use confirmPrintSlipVariant')
Future<bool> confirmPrintSlipChoice(BuildContext context) async {
  final choice = await confirmPrintSlipVariant(context);
  return choice.shouldPrint;
}

class _SlipVariantCard extends StatelessWidget {
  const _SlipVariantCard({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.primary,
    required this.onTap,
  });

  final String title;
  final String subtitle;
  final IconData icon;
  final bool primary;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final bg = primary ? AppTheme.primary600 : Colors.white;
    final fg = primary ? Colors.white : AppTheme.gray900;
    final subFg = primary ? Colors.white.withValues(alpha: 0.9) : AppTheme.gray600;
    final border = primary ? AppTheme.primary600 : AppTheme.gray300;

    return Material(
      color: bg,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: border, width: 1.5),
          ),
          child: Row(
            children: [
              Icon(icon, color: fg, size: 28),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: AppTheme.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: fg,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      style: AppTheme.prompt(
                        fontSize: 13,
                        color: subFg,
                        height: 1.3,
                      ),
                    ),
                  ],
                ),
              ),
              Icon(Icons.chevron_right_rounded, color: fg),
            ],
          ),
        ),
      ),
    );
  }
}

/// โหลดข้อมูลสลิป → เลือกเครื่องพิมพ์ → พิมพ์ทันที (ไม่เปิดหน้าใหม่)
Future<void> openMobileReceiptPrint(
  BuildContext context, {
  required String docno,
  ThermalPrintChoice variant = ThermalPrintChoice.full,
  bool askVariant = false,
}) async {
  if (askVariant) {
    final choice = await confirmPrintSlipVariant(context);
    if (!choice.shouldPrint || !context.mounted) return;
    variant = choice;
  } else if (!variant.shouldPrint) {
    return;
  }

  final no = docno.trim();
  if (no.isEmpty) {
    printFlowWarn('reprint_open', 'empty_docno');
    await Services().alertOK(context, 'พิมพ์สลิป', 'ไม่พบเลขที่ธุรกรรม');
    return;
  }

  final apiVariant = variant.apiVariant;
  printFlowLog('reprint_open', 'docno=$no variant=$apiVariant');
  final sv = Services();
  final loading = sv.loadingService(context)..show();
  try {
    sv.apiUrl =
        'api/mobile/documents/receipt?no=${Uri.encodeQueryComponent(no)}'
        '&variant=${Uri.encodeQueryComponent(apiVariant)}';
    printFlowLog('reprint_fetch_start', 'docno=$no variant=$apiVariant');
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
          'variant': apiVariant,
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
        'variant': apiVariant,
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
      extra: {'docno': no, 'variant': apiVariant, 'stack': st.toString()},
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
