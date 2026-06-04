import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

/// Saved weight lines on the manual entry screen.
class HosptransectionEnterDataLinesTable extends StatelessWidget {
  const HosptransectionEnterDataLinesTable({
    super.key,
    required this.datas,
    required this.onDelete,
  });

  final List<HospTransectionModel> datas;
  final void Function(HospTransectionModel row) onDelete;

  @override
  Widget build(BuildContext context) {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    return DataTable(
      columnSpacing: 15,
      columns: [
        DataColumn(
          label: Text('#', style: AppTheme.prompt(fontSize: 16)),
        ),
        DataColumn(
          label: Text('คิวอาร์โค้ด', style: AppTheme.prompt(fontSize: 16)),
        ),
        DataColumn(
          label: Text('นน.ถัง', style: AppTheme.prompt(fontSize: 16)),
        ),
        DataColumn(
          label: Text('นน.ขยะ', style: AppTheme.prompt(fontSize: 16)),
        ),
        DataColumn(
          label: Text('นน.ถัง+ขยะ', style: AppTheme.prompt(fontSize: 16)),
        ),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                DataCell(
                  Text(data.seq, style: AppTheme.prompt(fontSize: 13)),
                  onTap: () => appDebugLog('Selected ${data.seq}'),
                ),
                DataCell(
                  Text(
                    data.qrcode,
                    style: AppTheme.prompt(fontSize: 13),
                    textAlign: TextAlign.center,
                  ),
                  onTap: () => appDebugLog('Selected ${data.qrcode}'),
                ),
                DataCell(
                  Text(
                    data.tankweight,
                    style: AppTheme.prompt(fontSize: 13),
                    textAlign: TextAlign.center,
                  ),
                  onTap: () => appDebugLog('Selected ${data.tankweight}'),
                ),
                DataCell(
                  Text(
                    data.wasteweight,
                    style: AppTheme.prompt(fontSize: 13),
                    textAlign: TextAlign.center,
                  ),
                  onTap: () => appDebugLog('Selected ${data.wasteweight}'),
                ),
                DataCell(
                  Row(
                    children: <Widget>[
                      Expanded(
                        child: SizedBox(
                          width: 60,
                          child: Text(
                            data.tankwasteweight,
                            style: AppTheme.prompt(fontSize: 13),
                            textAlign: TextAlign.left,
                          ),
                        ),
                      ),
                      IconButton(
                        alignment: Alignment.centerLeft,
                        padding: EdgeInsets.zero,
                        icon: const Icon(
                          Icons.delete_forever,
                          color: AppTheme.error,
                          size: 30,
                        ),
                        onPressed: () => onDelete(data),
                      ),
                    ],
                  ),
                  onTap: () =>
                      appDebugLog('Selected ${data.tankwasteweight}'),
                ),
              ],
            ),
          )
          .toList(),
    );
  }
}
