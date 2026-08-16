import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services_models.dart';
import 'package:flutterapp/utils/thai_date_format.dart';

mixin CheckInPrepareComponentTables {
  Widget dataTableCheckINByType(
    List<MapDataLocalCheckIN> datas,
    String dataType,
    String nameColumnLabel,
    BuildContext context, {
    CheckInPrepareController? contrl,
    void Function(VoidCallback)? setState,
  }) {
    final rows = datas.where((d) => d.dataType == dataType).toList();
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }
    return _checkInList(
      rows: rows,
      nameColumnLabel: nameColumnLabel,
      context: context,
      contrl: contrl,
      setState: setState,
    );
  }

  Widget dataTableCheckINEmployees(
    List<MapDataLocalCheckIN> datas,
    BuildContext context, {
    CheckInPrepareController? contrl,
    void Function(VoidCallback)? setState,
  }) {
    final rows = datas.where((d) => d.dataType == 'emp').toList();
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }
    return _employeeList(
      rows: rows,
      context: context,
      contrl: contrl,
      setState: setState,
    );
  }

  Widget dataTableCheckINVehicle(
    List<MapDataLocalCheckIN> datas,
    BuildContext context, {
    CheckInPrepareController? contrl,
    void Function(VoidCallback)? setState,
  }) {
    return dataTableCheckINByType(
      datas,
      'car',
      'ทะเบียนรถ',
      context,
      contrl: contrl,
      setState: setState,
    );
  }

  Widget dataTableCheckINEquipment(
    List<MapDataLocalCheckIN> datas,
    BuildContext context, {
    CheckInPrepareController? contrl,
    void Function(VoidCallback)? setState,
  }) {
    final rows = datas.where((d) => d.isEquipmentCheckin).toList();
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }
    return _checkInList(
      rows: rows,
      nameColumnLabel: 'อุปกรณ์',
      context: context,
      contrl: contrl,
      setState: setState,
    );
  }

  Widget _emptyTablePlaceholder() {
    return Text(
      '— ยังไม่มีรายการ —',
      style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
    );
  }

  bool _canDelete(CheckInPrepareController? contrl) =>
      contrl != null && contrl.canRemovePrepareScans;

  /// ปุ่มลบชิดขวา — ขนาดแตะพอดี ไม่ถูกคอลัมน์อื่นดันออกนอกจอ
  Widget _deleteTrailingButton({
    required VoidCallback? onPressed,
  }) {
    final enabled = onPressed != null;
    return Tooltip(
      message: enabled ? 'ลบรายการ' : 'เริ่มเก็บขนแล้ว — ลบไม่ได้',
      child: Material(
        color: enabled ? AppTheme.errorContainer : AppTheme.gray100,
        shape: const CircleBorder(),
        child: InkWell(
          customBorder: const CircleBorder(),
          onTap: onPressed,
          child: SizedBox(
            width: 36,
            height: 36,
            child: Icon(
              Icons.remove_circle_outline_rounded,
              size: 22,
              color: enabled ? AppTheme.errorDark : AppTheme.gray400,
            ),
          ),
        ),
      ),
    );
  }

  Widget _listHeader(String left, {String? middle}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4, right: 40),
      child: Row(
        children: [
          Expanded(
            flex: middle == null ? 2 : 3,
            child: Text(
              left,
              style: AppTheme.prompt(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray600,
              ),
            ),
          ),
          if (middle != null)
            Expanded(
              flex: 2,
              child: Text(
                middle,
                style: AppTheme.prompt(
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.gray600,
                ),
              ),
            ),
          Expanded(
            flex: 2,
            child: Text(
              'วัน-เวลาที่สแกน',
              style: AppTheme.prompt(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray600,
              ),
              textAlign: TextAlign.end,
            ),
          ),
        ],
      ),
    );
  }

  Widget _scanListRow({
    required Widget body,
    required Widget trailing,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Expanded(child: body),
          const SizedBox(width: 8),
          trailing,
        ],
      ),
    );
  }

  Widget _divider() => const Divider(height: 1, color: AppTheme.gray200);

  Widget _employeeList({
    required List<MapDataLocalCheckIN> rows,
    required BuildContext context,
    CheckInPrepareController? contrl,
    void Function(VoidCallback)? setState,
  }) {
    final allowDelete = _canDelete(contrl);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (var i = 0; i < rows.length; i++) ...[
          if (i > 0) _divider(),
          _scanListRow(
            body: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  rows[i].fullname,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.prompt(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.primary800,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  [
                    if (rows[i].position.trim().isNotEmpty)
                      rows[i].position.trim()
                    else
                      '—',
                    ThaiDateFormat.formatScanDateTime(rows[i].checkin),
                  ].join(' · '),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.prompt(
                    fontSize: 11,
                    color: AppTheme.gray600,
                    height: 1.25,
                  ),
                ),
              ],
            ),
            trailing: _deleteTrailingButton(
              onPressed: allowDelete && setState != null
                  ? () => contrl!.removePrepareCheckin(
                        context,
                        setState,
                        rows[i],
                      )
                  : null,
            ),
          ),
        ],
      ],
    );
  }

  Widget _checkInList({
    required List<MapDataLocalCheckIN> rows,
    required String nameColumnLabel,
    required BuildContext context,
    CheckInPrepareController? contrl,
    void Function(VoidCallback)? setState,
  }) {
    final allowDelete = _canDelete(contrl);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        _listHeader(nameColumnLabel),
        for (var i = 0; i < rows.length; i++) ...[
          if (i > 0) _divider(),
          _scanListRow(
            body: Row(
              children: [
                Expanded(
                  child: Text(
                    rows[i].fullname,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.prompt(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.primary800,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Flexible(
                  child: Text(
                    ThaiDateFormat.formatScanDateTime(rows[i].checkin),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    textAlign: TextAlign.end,
                    style: AppTheme.prompt(
                      fontSize: 11,
                      color: AppTheme.gray600,
                    ),
                  ),
                ),
              ],
            ),
            trailing: _deleteTrailingButton(
              onPressed: allowDelete && setState != null
                  ? () => contrl!.removePrepareCheckin(
                        context,
                        setState,
                        rows[i],
                      )
                  : null,
            ),
          ),
        ],
      ],
    );
  }

  Widget dataTableBIN(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context,
  ) {
    final pending = contrl.pendingTanksForDisplay;
    final onCar = _numberedTankRows(contrl.prepareTanksOnCar);
    if (onCar.isEmpty && pending.isEmpty) {
      return _emptyTablePlaceholder();
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (pending.isNotEmpty) ...[
          Padding(
            padding: const EdgeInsets.only(bottom: 6),
            child: Text(
              'รอขึ้นรถ (${pending.length}) — สแกนรถแล้วจะบันทึกอัตโนมัติ',
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.warningDark),
            ),
          ),
          for (var i = 0; i < pending.length; i++)
            ListTile(
              dense: true,
              contentPadding: EdgeInsets.zero,
              leading: Text(
                '${i + 1}',
                style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
              ),
              title: Text(pending[i], style: AppTheme.prompt(fontSize: 13)),
              subtitle: Text(
                'รอสแกนรถ',
                style: AppTheme.prompt(fontSize: 11, color: AppTheme.warningDark),
              ),
            ),
          if (onCar.isNotEmpty) const SizedBox(height: 8),
        ],
        if (onCar.isNotEmpty)
          _tankList(
            context: context,
            rows: onCar,
            accentColor: AppTheme.primary600,
            highlightNewScans: true,
            contrl: contrl,
            setState: setState,
          ),
      ],
    );
  }

  List<TankChangeServiceModel> _numberedTankRows(
    List<TankChangeServiceModel> source, {
    bool skipPlaceholderId = false,
  }) {
    final out = <TankChangeServiceModel>[];
    var i = 0;
    for (final item in source) {
      if (skipPlaceholderId && item.id == '0') {
        continue;
      }
      i++;
      item.no = i.toString();
      out.add(item);
    }
    return out;
  }

  Widget _tankList({
    required BuildContext context,
    required List<TankChangeServiceModel> rows,
    required Color accentColor,
    bool highlightNewScans = false,
    CheckInPrepareController? contrl,
    void Function(VoidCallback)? setState,
  }) {
    if (rows.isEmpty) {
      return _emptyTablePlaceholder();
    }

    final allowDelete = _canDelete(contrl);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.only(bottom: 4, right: 40),
          child: Row(
            children: [
              SizedBox(
                width: 36,
                child: Text(
                  'ลำดับ',
                  style: AppTheme.prompt(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.gray600,
                  ),
                ),
              ),
              Expanded(
                child: Text(
                  'รหัสถัง',
                  style: AppTheme.prompt(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.gray600,
                  ),
                ),
              ),
              Text(
                'น้ำหนัก (กก.)',
                style: AppTheme.prompt(
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.gray600,
                ),
              ),
            ],
          ),
        ),
        for (var i = 0; i < rows.length; i++) ...[
          if (i > 0) _divider(),
          Builder(
            builder: (context) {
              final data = rows[i];
              final isNew = highlightNewScans && data.newscan != '0';
              final qrLabel = isNew ? '* ${data.qr}' : data.qr;
              return _scanListRow(
                body: Row(
                  children: [
                    SizedBox(
                      width: 36,
                      child: Text(
                        data.no,
                        style: AppTheme.prompt(
                          fontSize: 12,
                          color: accentColor,
                        ),
                      ),
                    ),
                    Expanded(
                      child: Text(
                        qrLabel,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: AppTheme.prompt(
                          fontSize: 12,
                          fontWeight:
                              isNew ? FontWeight.w700 : FontWeight.w500,
                          color: accentColor,
                        ),
                      ),
                    ),
                    Text(
                      data.tankweight.isNotEmpty ? data.tankweight : '—',
                      style: AppTheme.prompt(
                        fontSize: 12,
                        color: AppTheme.gray600,
                      ),
                    ),
                  ],
                ),
                trailing: _deleteTrailingButton(
                  onPressed: allowDelete && setState != null
                      ? () => contrl!.removePrepareTank(
                            context,
                            setState,
                            data,
                          )
                      : null,
                ),
              );
            },
          ),
        ],
      ],
    );
  }
}
