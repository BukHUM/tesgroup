import 'package:flutter/material.dart';
import 'package:flutterapp/services/equipment_operational_status_api.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/thai_date_format.dart';

/// ถามยืนยันก่อนสแกนต่อ — ข้ามเมื่ออุปกรณ์พร้อมใช้งานปกติ
Future<bool> confirmEquipmentOperationalStatusIfNeeded(
  BuildContext context,
  EquipmentOperationalStatus? status, {
  String title = 'สถานะอุปกรณ์',
}) async {
  if (status == null || !status.needsAttention) {
    return true;
  }

  return showEquipmentOperationalStatusSheet(
    context,
    status,
    title: title,
  );
}

Future<bool> showEquipmentOperationalStatusSheet(
  BuildContext context,
  EquipmentOperationalStatus status, {
  String title = 'สถานะอุปกรณ์',
}) async {
  final result = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) {
      return Padding(
        padding: EdgeInsets.fromLTRB(
          20,
          16,
          20,
          16 + MediaQuery.paddingOf(ctx).bottom,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              title,
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray900,
              ),
            ),
            const SizedBox(height: 12),
            _StatusBadge(status: status),
            if (status.lastScanAt != null && status.lastScanAt!.isNotEmpty) ...[
              const SizedBox(height: 12),
              _InfoRow(
                label: 'สแกนล่าสุด',
                value: _formatScanTime(status.lastScanAt!),
              ),
            ],
            if (status.locationLabel != null &&
                status.locationLabel!.isNotEmpty) ...[
              const SizedBox(height: 8),
              _InfoRow(label: 'สถานที่', value: status.locationLabel!),
            ],
            if (status.holderName != null &&
                status.holderName!.trim().isNotEmpty) ...[
              const SizedBox(height: 8),
              _InfoRow(label: 'ผู้ถือ', value: status.holderName!.trim()),
            ],
            if (status.transactionId != null) ...[
              const SizedBox(height: 8),
              _InfoRow(
                label: 'รายการ',
                value: '#${status.transactionId}',
              ),
            ],
            const SizedBox(height: 20),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => Navigator.of(ctx).pop(false),
                    child: const Text('ยกเลิก'),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: FilledButton(
                    onPressed: status.isHardBlock
                        ? null
                        : () => Navigator.of(ctx).pop(true),
                    child: Text(status.isHardBlock ? 'ใช้ไม่ได้' : 'ดำเนินการต่อ'),
                  ),
                ),
              ],
            ),
          ],
        ),
      );
    },
  );

  return result ?? false;
}

/// แจ้งปัญหาจาก API หลังสแกน — ใช้ bottom sheet แทนแถบแดงด้านบน
Future<void> showEquipmentScanProblemSheet(
  BuildContext context, {
  required String title,
  required String message,
}) async {
  if (!context.mounted) {
    return;
  }

  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) {
      return Padding(
        padding: EdgeInsets.fromLTRB(
          20,
          16,
          20,
          16 + MediaQuery.paddingOf(ctx).bottom,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              title,
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray900,
              ),
            ),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: AppTheme.errorContainer,
                borderRadius: BorderRadius.circular(999),
              ),
              child: Text(
                'ไม่สามารถสแกนได้',
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.errorDark,
                ),
              ),
            ),
            const SizedBox(height: 12),
            Text(
              message,
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 14,
                color: AppTheme.gray800,
                height: 1.45,
              ),
            ),
            const SizedBox(height: 20),
            FilledButton(
              onPressed: () => Navigator.of(ctx).pop(),
              style: FilledButton.styleFrom(
                backgroundColor: AppTheme.errorDark,
              ),
              child: const Text('ตกลง'),
            ),
          ],
        ),
      );
    },
  );
}

String _formatScanTime(String raw) {
  final parsed = DateTime.tryParse(raw);
  if (parsed == null) {
    return raw;
  }
  return ThaiDateFormat.formatLastUpdated(parsed.toLocal());
}

class _StatusBadge extends StatelessWidget {
  const _StatusBadge({required this.status});

  final EquipmentOperationalStatus status;

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (status.status) {
      'maintenance' || 'inactive' => (
          AppTheme.errorContainer,
          AppTheme.errorDark,
        ),
      'held_by_team' || 'on_truck' || 'at_customer' || 'at_factory' => (
          AppTheme.warningContainer,
          AppTheme.warningDark,
        ),
      _ => (AppTheme.primary50, AppTheme.primary700),
    };

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        status.statusLabel,
        textAlign: TextAlign.center,
        style: AppTheme.prompt(
          fontSize: 14,
          fontWeight: FontWeight.w600,
          color: fg,
        ),
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 96,
          child: Text(
            label,
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray500),
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray900),
          ),
        ),
      ],
    );
  }
}
