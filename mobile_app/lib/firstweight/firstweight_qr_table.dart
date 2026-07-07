import 'package:flutter/material.dart';
import 'package:flutterapp/firstweight/firstweight.model.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// QR + tank weight DataTable for first-weight capture.
Widget firstWeightQrTable(BuildContext context, dynamic contrl, setState) {
  final setupComplete = contrl.isSetupComplete == true;
  if (!setupComplete) {
    return const SizedBox.shrink();
  }

  final List<FirstWeightModel> datas = List<FirstWeightModel>.from(contrl.datas);

  const double fontSize = 12;
  const double fontSizeData = 11;
  return Padding(
    padding: const EdgeInsets.symmetric(horizontal: AppTheme.gapSm),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.only(bottom: AppTheme.gapSm),
          child: Text(
            'รายการน้ำหนักถังตามคิวอาร์โค้ด',
            style: AppTheme.prompt(
              color: AppTheme.gray600,
              fontWeight: FontWeight.w600,
            ),
            textAlign: TextAlign.center,
          ),
        ),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: DataTable(
            headingRowHeight: 40,
            dataRowMinHeight: 36,
            dataRowMaxHeight: 44,
            columnSpacing: 12,
            columns: [
              DataColumn(
                label: Text(
                  '#',
                  style: AppTheme.prompt(
                    fontSize: fontSize,
                    color: AppTheme.success,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              DataColumn(
                label: Text(
                  'เบอร์ถัง',
                  style: AppTheme.prompt(
                    fontSize: fontSize,
                    color: AppTheme.success,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              DataColumn(
                label: Text(
                  'คิวอาร์โค้ด',
                  style: AppTheme.prompt(
                    fontSize: fontSize,
                    color: AppTheme.success,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              DataColumn(
                label: Text(
                  'นน.ถัง',
                  style: AppTheme.prompt(
                    fontSize: fontSize,
                    color: AppTheme.success,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              DataColumn(
                label: Text(
                  'วันที่บันทึก',
                  style: AppTheme.prompt(
                    fontSize: fontSize,
                    color: AppTheme.success,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              DataColumn(
                label: Text(
                  'ลบ',
                  style: AppTheme.prompt(
                    fontSize: fontSize,
                    color: AppTheme.success,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
            rows: datas
                .map(
                  (data) => DataRow(
                    cells: [
                      DataCell(
                        Text(
                          data.seq,
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        Text(
                          data.tankCode.isNotEmpty ? data.tankCode : '-',
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        Text(
                          data.qrcode,
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        Text(
                          data.tankweight,
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        Text(
                          data.createdate,
                          style: AppTheme.prompt(
                            color: AppTheme.gray700,
                            fontSize: fontSizeData,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      DataCell(
                        IconButton(
                          padding: EdgeInsets.zero,
                          constraints: const BoxConstraints(
                            minWidth: 40,
                            minHeight: 40,
                          ),
                          icon: const Icon(
                            Icons.delete_outline_rounded,
                            color: AppTheme.error,
                            size: 22,
                          ),
                          tooltip: 'ลบ',
                          onPressed: () {
                            contrl.deleteQrCodeScan(context, data, setState);
                          },
                        ),
                      ),
                    ],
                  ),
                )
                .toList(),
          ),
        ),
      ],
    ),
  );
}
