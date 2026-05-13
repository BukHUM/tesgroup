import 'package:flutter/material.dart';
import 'checkinprepare.comtroller.dart';
import 'checkinprepare.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';

class CheckInPrepareComponent {
  CheckInPrepareComponent();

  /// ความสูงแถบปุ่มสแกนล่าง (คงที่ — กันไม่ให้กินเต็มจอบน Web / layout ผิดพลาด)
  static const double scanActionBarHeight = 88;

  String? selectfacID;

  Widget dataTableCheckIN(List<MapDataLocalCheckIN> datas, BuildContext context) {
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
                      'ชื่อพนักงาน',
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
                            onTap: () {
                              debugPrint('Selected ${data.fullname}');
                            },
                          ),
                          DataCell(
                            Text(
                              data.checkin,
                              style: AppTheme.prompt(
                                fontSize: 11,
                                color: AppTheme.primary600,
                              ),
                            ),
                            onTap: () {
                              debugPrint('Selected ${data.checkin}');
                            },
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

  Widget btnScanQrCheckIN(
    BuildContext context,
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
  ) {
    return SizedBox(
      height: scanActionBarHeight,
      width: double.infinity,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          onTap: () => contrl.scanQr(context, setState, 'checkin'),
          child: Ink(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              gradient: const LinearGradient(
                colors: <Color>[
                  Color(0xFFF57F17),
                  Color(0xFFFDD835),
                ],
              ),
            ),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: <Widget>[
                  Image.asset('images/qrcode.png', height: 28),
                  const SizedBox(width: 8),
                  Flexible(
                    child: Text(
                      'สแกนบัตรพนักงาน\nรถเก็บขน และ UPS',
                      textAlign: TextAlign.center,
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                        height: 1.15,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget selectFactory(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context,
  ) {
    final List<SelectFactory> dt = contrl.dtFac;
    return Material(
      color: AppTheme.gray200,
      borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8),
        child: DropdownButtonHideUnderline(
          child: DropdownButton<String>(
            isExpanded: true,
            hint: Text(
              'โปรดเลือกโรงกำจัด',
              style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray600),
            ),
            value: selectfacID,
            items: dt
                .map(
                  (SelectFactory value) => DropdownMenuItem<String>(
                    value: value.factoryid.toString(),
                    child: Text(
                      value.factoryname,
                      style: AppTheme.prompt(fontSize: 14),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                )
                .toList(),
            onChanged: (String? facID) {
              setState(() {
                selectfacID = facID;
              });
              if (facID != null) {
                contrl.getDTchange(setState, context, facID);
              }
            },
          ),
        ),
      ),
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
    final List<TankChangeServiceModel> group1 = contrl.dataBin.group1;
    final List<TankChangeServiceModel> group = <TankChangeServiceModel>[];
    var i = 0;
    for (final item in group1) {
      if (item.id != '0') {
        i++;
        item.no = i.toString();
        group.add(item);
      }
    }
    return Material(
      color: const Color(0xFFF0FDF4),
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
                            color: const Color(0xFF15803D),
                          ),
                        ),
                      ),
                      onTap: () {
                        debugPrint('Selected ${data.qr}');
                      },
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
    final List<TankChangeServiceModel> group = contrl.dataBin.group2;
    var i = 0;
    for (final item in group) {
      i++;
      item.no = i.toString();
    }
    return Material(
      color: const Color(0xFFEFF6FF),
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
                      onTap: () {
                        debugPrint('Selected ${data.qr}');
                      },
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

  Widget btnScanQrBIN(
    BuildContext context,
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
  ) {
    return SizedBox(
      height: scanActionBarHeight,
      width: double.infinity,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          onTap: () => contrl.scanQr(context, setState, 'tanktocar'),
          child: Ink(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              gradient: const LinearGradient(
                colors: <Color>[
                  Color(0xFF00B0FF),
                  Color(0xFF80D8FF),
                ],
              ),
            ),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: <Widget>[
                  Image.asset('images/qrcode.png', height: 28),
                  const SizedBox(width: 8),
                  Flexible(
                    child: Text(
                      'สแกนถัง (นำถังขึ้นรถ)\nทะเบียน: ${contrl.carNo}',
                      textAlign: TextAlign.center,
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                        height: 1.15,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
