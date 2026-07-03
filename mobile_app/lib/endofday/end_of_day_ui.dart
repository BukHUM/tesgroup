import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

/// Section card — same pattern as [CheckInPrepare] / login screens.
class EndOfDaySectionCard extends StatelessWidget {
  const EndOfDaySectionCard({
    super.key,
    required this.title,
    required this.titleColor,
    required this.children,
    this.subtitle,
  });

  final String title;
  final Color titleColor;
  final List<Widget> children;
  final String? subtitle;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        side: const BorderSide(color: AppTheme.gray200),
      ),
      child: Padding(
        padding: const EdgeInsets.all(AppTheme.screenPaddingH),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            Text(
              title,
              textAlign: TextAlign.center,
              style: GoogleFonts.prompt(
                fontSize: 16,
                fontWeight: FontWeight.w600,
                color: titleColor,
              ),
            ),
            if (subtitle != null && subtitle!.trim().isNotEmpty) ...[
              const SizedBox(height: AppTheme.gapSm),
              Text(
                subtitle!,
                textAlign: TextAlign.center,
                style: AppTheme.prompt(
                  fontSize: 12,
                  color: AppTheme.gray600,
                  height: 1.4,
                ),
              ),
            ],
            ...children,
          ],
        ),
      ),
    );
  }
}

/// Summary chip for pending checkout counts.
class EndOfDayStatusSummary extends StatelessWidget {
  const EndOfDayStatusSummary({
    super.key,
    required this.pendingEquipment,
    required this.pendingEmployees,
    required this.requireEquipmentReturn,
    required this.canEndDay,
  });

  final int pendingEquipment;
  final int pendingEmployees;
  final bool requireEquipmentReturn;
  final bool canEndDay;

  @override
  Widget build(BuildContext context) {
    if (pendingEquipment == 0 && pendingEmployees == 0) {
      return EndOfDaySectionCard(
        title: 'สถานะวันนี้',
        titleColor: AppTheme.success,
        children: <Widget>[
          const SizedBox(height: AppTheme.gapMd),
          Text(
            'ไม่มีรายการค้างเช็คเอาท์ — พร้อมจบวันได้',
            textAlign: TextAlign.center,
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray700),
          ),
        ],
      );
    }

    final parts = <String>[];
    if (pendingEquipment > 0) {
      parts.add('อุปกรณ์/รถ $pendingEquipment');
    }
    if (pendingEmployees > 0) {
      parts.add('พนักงาน $pendingEmployees');
    }

    final hint = requireEquipmentReturn && !canEndDay
        ? 'ต้องสแกนคืนอุปกรณ์/รถให้ครบก่อนกดจบวัน'
        : 'สแกนคืนหรือกดจบวันเพื่อเช็คเอาท์อัตโนมัติ';

    return EndOfDaySectionCard(
      title: 'รายการค้างเช็คเอาท์',
      titleColor: AppTheme.primary600,
      children: <Widget>[
        const SizedBox(height: AppTheme.gapMd),
        Text(
          parts.join(' · '),
          textAlign: TextAlign.center,
          style: AppTheme.prompt(
            fontSize: 14,
            fontWeight: FontWeight.w600,
            color: AppTheme.primary700,
          ),
        ),
        const SizedBox(height: AppTheme.gapSm),
        Text(
          hint,
          textAlign: TextAlign.center,
          style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
        ),
      ],
    );
  }
}

String endOfDayPendingTypeLabel(String? checkinType) {
  switch (checkinType) {
    case 'car':
      return 'รถเก็บขน';
    case 'other':
      return 'อุปกรณ์';
    case 'emp':
      return 'พนักงาน';
    default:
      return checkinType?.trim().isNotEmpty == true ? checkinType! : '—';
  }
}

Widget _emptyTablePlaceholder() {
  return Text(
    '— ยังไม่มีรายการ —',
    style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
  );
}

DataColumn _tableHeader(String label) {
  return DataColumn(
    label: Text(
      label,
      style: AppTheme.prompt(
        fontSize: 12,
        fontWeight: FontWeight.w600,
        color: AppTheme.gray700,
      ),
    ),
  );
}

/// Pending equipment / vehicle rows from end-day-status API.
class EndOfDayPendingEquipmentTable extends StatelessWidget {
  const EndOfDayPendingEquipmentTable({super.key, required this.rows});

  final List<Map<String, dynamic>> rows;

  @override
  Widget build(BuildContext context) {
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        return ClipRRect(
          borderRadius: BorderRadius.circular(AppTheme.radiusSm),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: ConstrainedBox(
              constraints: BoxConstraints(minWidth: constraints.maxWidth),
              child: DataTable(
                headingRowHeight: 28,
                dataRowMinHeight: 26,
                dataRowMaxHeight: 32,
                columnSpacing: 10,
                horizontalMargin: 8,
                columns: [
                  _tableHeader('ประเภท'),
                  _tableHeader('รายการ'),
                  _tableHeader('สถานะ'),
                ],
                rows: rows
                    .map(
                      (row) => DataRow(
                        cells: [
                          DataCell(
                            Text(
                              endOfDayPendingTypeLabel(
                                row['checkin_type']?.toString(),
                              ),
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.gray700,
                              ),
                            ),
                          ),
                          DataCell(
                            Text(
                              row['name']?.toString().trim().isNotEmpty == true
                                  ? row['name'].toString().trim()
                                  : '—',
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                          ),
                          DataCell(
                            Text(
                              'ค้างคืน',
                              style: AppTheme.prompt(
                                fontSize: 11,
                                fontWeight: FontWeight.w600,
                                color: AppTheme.warning,
                              ),
                            ),
                          ),
                        ],
                      ),
                    )
                    .toList(),
              ),
            ),
          ),
        );
      },
    );
  }
}

/// Pending employee rows from end-day-status API.
class EndOfDayPendingEmployeesTable extends StatelessWidget {
  const EndOfDayPendingEmployeesTable({super.key, required this.rows});

  final List<Map<String, dynamic>> rows;

  @override
  Widget build(BuildContext context) {
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }

    return LayoutBuilder(
      builder: (context, constraints) {
        return ClipRRect(
          borderRadius: BorderRadius.circular(AppTheme.radiusSm),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: ConstrainedBox(
              constraints: BoxConstraints(minWidth: constraints.maxWidth),
              child: DataTable(
                headingRowHeight: 28,
                dataRowMinHeight: 26,
                dataRowMaxHeight: 32,
                columnSpacing: 10,
                horizontalMargin: 8,
                columns: [
                  _tableHeader('ชื่อพนักงาน'),
                  _tableHeader('สถานะ'),
                ],
                rows: rows
                    .map(
                      (row) => DataRow(
                        cells: [
                          DataCell(
                            Text(
                              row['name']?.toString().trim().isNotEmpty == true
                                  ? row['name'].toString().trim()
                                  : '—',
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                          ),
                          DataCell(
                            Text(
                              'ค้างออกงาน',
                              style: AppTheme.prompt(
                                fontSize: 11,
                                fontWeight: FontWeight.w600,
                                color: AppTheme.warning,
                              ),
                            ),
                          ),
                        ],
                      ),
                    )
                    .toList(),
              ),
            ),
          ),
        );
      },
    );
  }
}
