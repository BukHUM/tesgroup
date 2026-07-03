import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services_models.dart';

mixin CheckInPrepareComponentTables {
  Widget dataTableCheckINByType(
    List<MapDataLocalCheckIN> datas,
    String dataType,
    String nameColumnLabel,
    BuildContext context,
  ) {
    final rows = datas.where((d) => d.dataType == dataType).toList();
    if (rows.isEmpty) {
      return Text(
        '— ยังไม่มีรายการ —',
        style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
      );
    }
    return _checkInDataTable(rows, nameColumnLabel, context);
  }

  Widget dataTableCheckINEmployees(
    List<MapDataLocalCheckIN> datas,
    BuildContext context,
  ) {
    return dataTableCheckINByType(
      datas,
      'emp',
      'ชื่อพนักงาน',
      context,
    );
  }

  Widget dataTableCheckINVehicle(
    List<MapDataLocalCheckIN> datas,
    BuildContext context,
  ) {
    return dataTableCheckINByType(
      datas,
      'car',
      'ทะเบียนรถ',
      context,
    );
  }

  Widget dataTableCheckINEquipment(
    List<MapDataLocalCheckIN> datas,
    BuildContext context,
  ) {
    return dataTableCheckINByType(
      datas,
      'other',
      'อุปกรณ์',
      context,
    );
  }

  Widget _checkInDataTable(
    List<MapDataLocalCheckIN> datas,
    String nameColumnLabel,
    BuildContext context,
  ) {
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
                dataRowMaxHeight: 26,
                columnSpacing: 12,
                horizontalMargin: 8,
                columns: [
                  DataColumn(
                    label: Text(
                      nameColumnLabel,
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ),
                  DataColumn(
                    label: Text(
                      'วัน-เวลาที่สแกน',
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray700,
                      ),
                    ),
                  ),
                ],
                rows: datas
                    .map(
                      (MapDataLocalCheckIN data) => DataRow(
                        cells: [
                          DataCell(
                            Text(
                              data.fullname,
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                          ),
                          DataCell(
                            Text(
                              data.checkin,
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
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

  Widget dataTableBIN(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context,
  ) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final wide = constraints.maxWidth >= 520;
        if (wide) {
          return Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Expanded(child: tableTankFac(contrl, setState, context)),
              const SizedBox(width: AppTheme.gapMd),
              Expanded(child: tableTankCar(contrl, setState, context)),
            ],
          );
        }
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            tableTankFac(contrl, setState, context),
            const SizedBox(height: AppTheme.gapMd),
            tableTankCar(contrl, setState, context),
          ],
        );
      },
    );
  }

  Widget tableTankFac(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context,
  ) {
    final group1 = contrl.dataBin.group1;
    final group = <TankChangeServiceModel>[];
    var i = 0;
    for (final item in group1) {
      if (item.id != '0') {
        i++;
        item.no = i.toString();
        group.add(item);
      }
    }
    return Material(
      color: AppTheme.successContainer,
      borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: DataTable(
          dataRowMinHeight: 24,
          dataRowMaxHeight: 24,
          columnSpacing: 6,
          horizontalMargin: 8,
          headingRowHeight: 30,
          columns: [
            DataColumn(
              label: Text(
                'รายการถัง-ในโรงกำจัด',
                style: AppTheme.prompt(
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.success,
                ),
              ),
            ),
          ],
          rows: group
              .map(
                (data) => DataRow(
                  cells: [
                    DataCell(
                      Align(
                        alignment: Alignment.center,
                        child: Text(
                          '${data.no}.  ${data.qr}',
                          textAlign: TextAlign.center,
                          style: AppTheme.prompt(
                            fontSize: 10,
                            color: AppTheme.successDark,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              )
              .toList(),
        ),
      ),
    );
  }

  Widget tableTankCar(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context,
  ) {
    final group = contrl.dataBin.group2;
    var i = 0;
    for (final item in group) {
      i++;
      item.no = i.toString();
    }
    return Material(
      color: AppTheme.primary50,
      borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: DataTable(
          dataRowMinHeight: 22,
          dataRowMaxHeight: 22,
          columnSpacing: 6,
          horizontalMargin: 8,
          headingRowHeight: 30,
          columns: [
            DataColumn(
              label: Text(
                'รายการถัง-ในรถเก็บขน',
                style: AppTheme.prompt(
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.primary600,
                ),
              ),
            ),
          ],
          rows: group
              .map(
                (data) => DataRow(
                  cells: [
                    DataCell(
                      Align(
                        alignment: Alignment.center,
                        child: txtQrToCar(data),
                      ),
                    ),
                  ],
                ),
              )
              .toList(),
        ),
      ),
    );
  }

  Widget txtQrToCar(TankChangeServiceModel data) {
    if (data.newscan == '0') {
      return Text(
        '${data.no}.  ${data.qr}',
        style: AppTheme.prompt(
          fontSize: 10,
          color: AppTheme.primary600,
        ),
        textAlign: TextAlign.center,
      );
    }
    return Text(
      '* ${data.no}.  ${data.qr}',
      style: AppTheme.prompt(
        fontSize: 10,
        color: AppTheme.primary600,
      ),
      textAlign: TextAlign.center,
    );
  }
}