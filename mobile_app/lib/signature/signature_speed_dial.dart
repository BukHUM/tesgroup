import 'package:flutter/material.dart';
import 'package:flutterapp/printpos/receipt_print_nav.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// FAB พิมพ์สลิปหลังลงชื่อครบ — ถามแล้วเลือกเครื่องพิมพ์พิมพ์ทันที
class SignaturePrintSpeedDial extends StatelessWidget {
  const SignaturePrintSpeedDial({
    super.key,
    required this.transectionId,
    required this.signCount,
  });

  final String transectionId;
  final int signCount;

  @override
  Widget build(BuildContext context) {
    if (signCount < 2) {
      return const SizedBox.shrink();
    }

    return FloatingActionButton(
      heroTag: 'signature-print-fab',
      tooltip: 'พิมพ์สลิป',
      backgroundColor: AppTheme.success,
      foregroundColor: Colors.white,
      elevation: 6,
      onPressed: () async {
        final choice = await confirmPrintSlipVariant(context);
        if (!choice.shouldPrint || !context.mounted) return;
        await openMobileReceiptPrint(
          context,
          docno: transectionId,
          variant: choice,
        );
      },
      child: const Icon(Icons.print_rounded, size: 28),
    );
  }
}
