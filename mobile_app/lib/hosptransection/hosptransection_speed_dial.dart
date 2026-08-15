import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// FAB พิมพ์เอกสารหลังลงชื่อครบ (กดแล้วพิมพ์ทันที — ไม่ใช้เมนูซ้อน)
class HosptransectionSpeedDial extends StatelessWidget {
  const HosptransectionSpeedDial({
    super.key,
    required this.signCount,
    required this.onPrintDocuments,
  });

  final int signCount;
  final VoidCallback onPrintDocuments;

  @override
  Widget build(BuildContext context) {
    if (signCount < 2) {
      return const SizedBox.shrink();
    }

    return FloatingActionButton(
      heroTag: 'hosptransection-print-fab',
      tooltip: 'พิมพ์เอกสาร',
      backgroundColor: AppTheme.success,
      foregroundColor: Colors.white,
      elevation: 6,
      onPressed: onPrintDocuments,
      child: const Icon(Icons.print_rounded, size: 28),
    );
  }
}
