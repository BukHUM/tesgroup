import 'package:flutter/material.dart';
import 'package:flutterapp/services/equipment_operational_status_api.dart';
import 'package:flutterapp/theme/app_theme.dart';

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
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray900,
              ),
            ),
            const SizedBox(height: 12),
            _StatusBadge(label: status.statusLabel),
            if (status.lastScanAt != null && status.lastScanAt!.isNotEmpty) ...[
              const SizedBox(height: 12),
              _InfoRow(label: 'สแกนล่าสุด', value: status.lastScanAt!),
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
                    onPressed: () => Navigator.of(ctx).pop(true),
                    child: const Text('ดำเนินการต่อ'),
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

class _StatusBadge extends StatelessWidget {
  const _StatusBadge({required this.label});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: AppTheme.primary50,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        label,
        textAlign: TextAlign.center,
        style: AppTheme.prompt(
          fontSize: 14,
          fontWeight: FontWeight.w600,
          color: AppTheme.primary700,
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
