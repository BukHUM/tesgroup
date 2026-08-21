import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';

/// ตารางรายการชั่งถุง — ใช้ร่วมหน้างานรพ. และหน้าชั่งถุง
class BagCollectionLinesTable extends StatelessWidget {
  const BagCollectionLinesTable({
    super.key,
    required this.lines,
    this.onDelete,
    this.deleting = false,
    this.showTotalFooter = false,
  });

  final List<HospTransectionModel> lines;
  final void Function(HospTransectionModel line)? onDelete;
  final bool deleting;
  final bool showTotalFooter;

  static const Color rowDivider = AppTheme.gray300;
  static const double headerFontSize = 13.0;
  static const double dataFontSize = 13.0;

  static String rowLabel(int index, HospTransectionModel line) {
    final name = TransactionCollectionMode.bagRoundDisplayLabel(line.qrcode);
    return 'รอบ ${index + 1} · $name';
  }

  static String weightText(HospTransectionModel line) {
    final raw = line.tankwasteweight.trim().isNotEmpty
        ? line.tankwasteweight
        : line.wasteweight;
    return Services().fnnum(raw, 2);
  }

  static double totalWeightKg(List<HospTransectionModel> lines) {
    var kg = 0.0;
    for (final line in lines) {
      kg += double.tryParse(weightText(line).replaceAll(',', '')) ?? 0;
    }
    return double.parse(kg.toStringAsFixed(2));
  }

  static String totalFooterText(List<HospTransectionModel> lines) {
    return 'รวม ${lines.length} รายการ · '
        '${Services().fnnum(totalWeightKg(lines).toString(), 2)} กก.';
  }

  @override
  Widget build(BuildContext context) {
    if (lines.isEmpty) {
      return const SizedBox.shrink();
    }
    final divider = const BorderSide(color: rowDivider, width: 1);

    return SizedBox(
      width: double.infinity,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Table(
            columnWidths: const {
              0: FlexColumnWidth(0.9),
              1: FlexColumnWidth(2.2),
              2: FlexColumnWidth(1.3),
              3: FixedColumnWidth(44),
            },
            border: TableBorder(
              horizontalInside: divider,
              bottom: divider,
            ),
            defaultVerticalAlignment: TableCellVerticalAlignment.middle,
            children: [
              TableRow(
                children: [
                  _headerCell('รหัส', align: TextAlign.left),
                  _headerCell('รายการ', align: TextAlign.left),
                  _headerCell('น้ำหนักรวม', align: TextAlign.right),
                  const SizedBox.shrink(),
                ],
              ),
              for (var i = 0; i < lines.length; i++)
                TableRow(
                  children: [
                    Padding(
                      padding: const EdgeInsets.symmetric(
                        vertical: 4,
                        horizontal: 4,
                      ),
                      child: Text(
                        TransactionCollectionMode.bagCodeDisplay,
                        textAlign: TextAlign.left,
                        style: AppTheme.prompt(
                          fontSize: dataFontSize,
                          fontWeight: FontWeight.w600,
                          height: 1.2,
                        ),
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.symmetric(
                        vertical: 4,
                        horizontal: 4,
                      ),
                      child: Text(
                        rowLabel(i, lines[i]),
                        textAlign: TextAlign.left,
                        style: AppTheme.prompt(
                          fontSize: dataFontSize,
                          height: 1.2,
                        ),
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.symmetric(
                        vertical: 4,
                        horizontal: 4,
                      ),
                      child: Text(
                        weightText(lines[i]),
                        textAlign: TextAlign.right,
                        style: AppTheme.prompt(
                          fontSize: dataFontSize,
                          fontWeight: FontWeight.w600,
                          height: 1.2,
                        ),
                      ),
                    ),
                    Align(
                      alignment: Alignment.center,
                      child: onDelete == null
                          ? const SizedBox(width: 36, height: 28)
                          : IconButton(
                              padding: EdgeInsets.zero,
                              visualDensity: VisualDensity.compact,
                              constraints: const BoxConstraints(
                                minWidth: 36,
                                minHeight: 28,
                              ),
                              tooltip: 'ลบรายการนี้',
                              onPressed: deleting
                                  ? null
                                  : () => onDelete!(lines[i]),
                              icon: Icon(
                                Icons.delete_forever,
                                color: deleting
                                    ? AppTheme.gray400
                                    : AppTheme.error,
                                size: 22,
                              ),
                            ),
                    ),
                  ],
                ),
            ],
          ),
          if (showTotalFooter)
            Padding(
              padding: const EdgeInsets.fromLTRB(4, 10, 4, 0),
              child: Text(
                totalFooterText(lines),
                style: AppTheme.prompt(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.gray900,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _headerCell(String text, {required TextAlign align}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
      child: Text(
        text,
        textAlign: align,
        style: AppTheme.prompt(
          fontSize: headerFontSize,
          color: AppTheme.primary600,
          height: 1.2,
        ),
      ),
    );
  }
}
