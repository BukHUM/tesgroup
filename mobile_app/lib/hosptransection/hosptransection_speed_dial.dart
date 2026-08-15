import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// FAB พิมพ์สลิปหลังลงชื่อครบ — กดแล้วถาม พิมพ์สลิป / ไม่พิมพ์สลิป
/// แล้วไปหน้าพิมพ์ฉบับย่อโดยตรง (ไม่ผ่านรายการพิมพ์เอกสาร A5)
class HosptransectionSpeedDial extends StatelessWidget {
  const HosptransectionSpeedDial({
    super.key,
    required this.signCount,
    required this.onPrintDocuments,
  });

  final int signCount;
  final Future<void> Function() onPrintDocuments;

  @override
  Widget build(BuildContext context) {
    if (signCount < 2) {
      return const SizedBox.shrink();
    }

    return FloatingActionButton(
      heroTag: 'hosptransection-print-fab',
      tooltip: 'พิมพ์สลิป',
      backgroundColor: AppTheme.success,
      foregroundColor: Colors.white,
      elevation: 6,
      onPressed: () {
        // ignore: discarded_futures
        onPrintDocuments();
      },
      child: const Icon(Icons.print_rounded, size: 28),
    );
  }
}
