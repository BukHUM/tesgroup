import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/bag_collection_lines_table.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

/// Weight lines table + per-row delete.
class HosptransectionWeightTable extends StatelessWidget {
  const HosptransectionWeightTable({
    super.key,
    required this.parameters,
    required this.datas,
    required this.onDelete,
    required this.onChangeTankToCar,
  });

  final HospitalsModel parameters;
  final List<HospTransectionModel> datas;
  final void Function(HospTransectionModel data) onDelete;
  /// Kept for call-site compatibility; truck/moveto control removed from the row.
  final void Function(HospTransectionModel data) onChangeTankToCar;

  static const Color _rowDivider = AppTheme.gray700;
  static const double _fontSizeHeader = 10.0;
  static const double _fontSizeData = 11.0;
  static const double _rowIconSize = 18.0;
  static const double _rowIconTap = 28.0;

  @override
  Widget build(BuildContext context) {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    final isBag = TransactionCollectionMode.isBagOnly(parameters.tankcar);
    if (isBag) {
      return Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8),
        child: BagCollectionLinesTable(
          lines: datas,
          onDelete: onDelete,
        ),
      );
    }

    final divider = const BorderSide(color: _rowDivider, width: 1);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 8),
      child: SizedBox(
        width: double.infinity,
        child: Table(
          columnWidths: const {
            0: FlexColumnWidth(0.7),
            1: FlexColumnWidth(2.0),
            2: FlexColumnWidth(1.15),
            3: FlexColumnWidth(1.15),
            4: FlexColumnWidth(1.35),
            5: FixedColumnWidth(_rowIconTap),
          },
          border: TableBorder(
            horizontalInside: divider,
            bottom: divider,
          ),
          defaultVerticalAlignment: TableCellVerticalAlignment.middle,
          children: [
            TableRow(
              children: [
                _headerCell('#', align: TextAlign.center),
                _headerCell('รหัส', align: TextAlign.left),
                _headerCell('นน.ถัง', align: TextAlign.right),
                _headerCell('นน.ขยะ', align: TextAlign.right),
                _headerCell('นน.ถัง+ขยะ', align: TextAlign.right),
                const SizedBox.shrink(),
              ],
            ),
            for (final data in datas)
              TableRow(
                children: [
                  _dataCell(
                    data.seq,
                    align: TextAlign.center,
                  ),
                  _dataCell(
                    data.qrcode,
                    align: TextAlign.left,
                    onTap: () => appDebugLog('Selected ${data.qrcode}'),
                  ),
                  _dataCell(
                    data.tankweight,
                    align: TextAlign.right,
                    onTap: () => appDebugLog('Selected ${data.tankweight}'),
                  ),
                  _dataCell(
                    data.wasteweight,
                    align: TextAlign.right,
                    onTap: () => appDebugLog('Selected weight'),
                  ),
                  _dataCell(
                    data.tankwasteweight,
                    align: TextAlign.right,
                    onTap: () =>
                        appDebugLog('Selected ${data.tankwasteweight}'),
                  ),
                  IconButton(
                    padding: EdgeInsets.zero,
                    visualDensity: VisualDensity.compact,
                    constraints: const BoxConstraints(
                      minWidth: _rowIconTap,
                      minHeight: _rowIconTap,
                    ),
                    icon: const Icon(
                      Icons.delete_forever,
                      color: AppTheme.error,
                      size: _rowIconSize,
                    ),
                    onPressed: () => onDelete(data),
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }

  Widget _headerCell(String text, {required TextAlign align}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 2),
      child: Text(
        text,
        textAlign: align,
        maxLines: 1,
        softWrap: false,
        overflow: TextOverflow.ellipsis,
        style: AppTheme.prompt(
          fontSize: _fontSizeHeader,
          fontWeight: FontWeight.w600,
          color: AppTheme.primary600,
        ),
      ),
    );
  }

  Widget _dataCell(
    String text, {
    required TextAlign align,
    VoidCallback? onTap,
  }) {
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 2),
        child: Text(
          text,
          textAlign: align,
          maxLines: 1,
          softWrap: false,
          overflow: TextOverflow.ellipsis,
          style: AppTheme.prompt(fontSize: _fontSizeData),
        ),
      ),
    );
  }
}
