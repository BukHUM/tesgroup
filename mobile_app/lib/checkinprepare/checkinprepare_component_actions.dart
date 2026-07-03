import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_component_tables.dart';
import 'package:flutterapp/theme/app_theme.dart';

mixin CheckInPrepareComponentActions on CheckInPrepareComponentTables {
  Widget sectionScanButton({
    required BuildContext context,
    required CheckInPrepareController contrl,
    required void Function(VoidCallback) setState,
    required String scanType,
    required String label,
    required IconData icon,
    required Color background,
    bool enabled = true,
  }) {
    return SizedBox(
      width: double.infinity,
      child: FilledButton.icon(
        onPressed: () async {
          await contrl.scanQr(context, setState, scanType);
        },
        icon: Icon(icon, size: 20),
        label: Text(
          label,
          style: AppTheme.prompt(
            fontSize: 14,
            fontWeight: FontWeight.w600,
          ),
        ),
        style: FilledButton.styleFrom(
          backgroundColor: enabled ? background : AppTheme.gray400,
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 16),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          ),
        ),
      ),
    );
  }

  Widget buildFactoryDropdown(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context, {
    required String? selectfacID,
    required void Function(String?) onFactoryChanged,
  }) {
    final List<SelectFactory> dt = contrl.dtFac;
    final selectedId =
        selectfacID ?? (contrl.facID.isNotEmpty ? contrl.facID : null);
    final hasSelection = selectedId != null &&
        dt.any((f) => f.factoryid.toString() == selectedId);

    if (dt.length == 1 && contrl.facID.isEmpty) {
      contrl.facID = dt.first.factoryid;
      onFactoryChanged(contrl.facID);
    }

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
            value: hasSelection ? selectedId : null,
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
            onChanged: (String? facID) async {
              onFactoryChanged(facID);
              if (facID != null) {
                contrl.facID = facID;
                if (contrl.carID.isNotEmpty) {
                  await contrl.getDTchange(setState, context, facID);
                }
              }
            },
          ),
        ),
      ),
    );
  }

  String carLabelForTank(CheckInPrepareController contrl) {
    if (contrl.carNo.trim().isNotEmpty) {
      return contrl.carNo.trim();
    }
    if (contrl.carID.trim().isNotEmpty) {
      return 'รถ #${contrl.carID}';
    }
    return '';
  }
}
