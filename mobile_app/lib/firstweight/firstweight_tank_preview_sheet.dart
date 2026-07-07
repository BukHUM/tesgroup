import 'package:flutter/material.dart';
import 'package:flutterapp/firstweight/firstweight_tank_lookup.dart';
import 'package:flutterapp/theme/app_theme.dart';

Future<bool> showFirstWeightTankPreviewSheet({
  required BuildContext context,
  required FirstWeightTankLookup tank,
}) {
  return showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
    ),
    builder: (sheetContext) {
      return Padding(
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    'ข้อมูลถังจากระบบ',
                    style: AppTheme.prompt(
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.pop(sheetContext, false),
                  icon: const Icon(Icons.close_rounded),
                ),
              ],
            ),
            const SizedBox(height: 8),
            _infoRow('QR Code', tank.qrcode),
            if (tank.tankCode.trim().isNotEmpty)
              _infoRow('เบอร์ถัง', tank.tankCode),
            if (tank.tankName.trim().isNotEmpty)
              _infoRow('ชื่อถัง', tank.tankName),
            if (tank.hospitalName.trim().isNotEmpty)
              _infoRow('โรงพยาบาล (ในระบบ)', tank.hospitalName),
            if (tank.material.trim().isNotEmpty)
              _infoRow('วัสดุ', tank.material),
            if (tank.color.trim().isNotEmpty) _infoRow('สี', tank.color),
            if (tank.locationNote.trim().isNotEmpty)
              _infoRow('ตำแหน่ง', tank.locationNote),
            if (tank.tankWeight.trim().isNotEmpty &&
                tank.tankWeight != '0' &&
                tank.tankWeight != '0.00')
              _infoRow('น้ำหนักเดิม', '${tank.tankWeight} กก.'),
            const SizedBox(height: 16),
            FilledButton.icon(
              onPressed: () => Navigator.pop(sheetContext, true),
              icon: const Icon(Icons.scale_rounded),
              label: const Text('เริ่มชั่งน้ำหนักถังเปล่า'),
              style: FilledButton.styleFrom(
                backgroundColor: AppTheme.primary600,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ],
        ),
      );
    },
  ).then((value) => value ?? false);
}

Widget _infoRow(String label, String value) {
  return Padding(
    padding: const EdgeInsets.only(bottom: 8),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 120,
          child: Text(
            label,
            style: AppTheme.prompt(
              fontSize: 13,
              color: AppTheme.gray500,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: AppTheme.prompt(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: AppTheme.gray900,
            ),
          ),
        ),
      ],
    ),
  );
}
