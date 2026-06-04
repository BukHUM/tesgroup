import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';

/// Hospital name + weight totals above the data table.
class HosptransectionSummaryHeader extends StatelessWidget {
  const HosptransectionSummaryHeader({
    super.key,
    required this.hospitalName,
    required this.totalWasteWeight,
    required this.totalTankWeight,
  });

  final String hospitalName;
  final double totalWasteWeight;
  final double totalTankWeight;

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        Text(
          hospitalName,
          textAlign: TextAlign.center,
          style: AppTheme.prompt(fontSize: 16, color: AppTheme.primary600),
        ),
        const SizedBox(height: 3),
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: <Widget>[
            Text(
              'น้ำหนักขยะทั้งหมด   ',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
            ),
            Text(
              Services().fnnum(totalWasteWeight, 2),
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: AppTheme.primary600,
              ),
            ),
            Text(
              ' กก.',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
            ),
          ],
        ),
        const SizedBox(height: 5),
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: <Widget>[
            Text(
              'น้ำหนักถัง   ',
              style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600),
            ),
            Text(
              Services().fnnum(totalTankWeight, 2),
              style: AppTheme.prompt(
                fontSize: 9,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary600,
              ),
            ),
            Text(
              ' กก.',
              style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600),
            ),
            const SizedBox(width: 5),
            Text(
              'น้ำหนักขยะ+ถัง   ',
              style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600),
            ),
            Text(
              Services().fnnum(totalTankWeight + totalWasteWeight, 2),
              style: AppTheme.prompt(
                fontSize: 9,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary600,
              ),
            ),
            Text(
              ' กก.',
              style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600),
            ),
          ],
        ),
        const SizedBox(height: 3),
      ],
    );
  }
}
