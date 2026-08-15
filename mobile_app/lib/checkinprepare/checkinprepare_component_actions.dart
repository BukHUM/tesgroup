import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_session_cache.dart';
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
        onPressed: enabled
            ? () async {
                await contrl.scanAllPrepareContinuous(context, setState);
              }
            : null,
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
    required void Function(String?) onFactoryChanged,
    VoidCallback? onReload,
  }) {
    final List<SelectFactory> dt = contrl.dtFac;
    final effectiveValue = _resolveFactoryDropdownValue(
      contrl: contrl,
      dt: dt,
    );

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (contrl.factorySourceLabel.trim().isNotEmpty) ...[
          Text(
            'อ้างอิง: ${contrl.factorySourceLabel.trim()}',
            textAlign: TextAlign.center,
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
          ),
          const SizedBox(height: AppTheme.gapSm),
        ],
        Material(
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
                value: effectiveValue,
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
                onChanged: dt.isEmpty
                    ? null
                    : (String? facID) async {
                        onFactoryChanged(facID);
                        if (facID != null) {
                          contrl.facID = facID;
                          await CheckInPrepareSessionCache.saveFacId(
                            facID,
                            contrl.sessionUserKey,
                          );
                          await contrl.persistSession();
                          if (contrl.carID.isNotEmpty) {
                            await contrl.getDTchange(setState, context, facID);
                          }
                        }
                      },
              ),
            ),
          ),
        ),
        if (contrl.factoryOptionsLoaded &&
            dt.isEmpty &&
            contrl.factoryLoadError.trim().isNotEmpty) ...[
          const SizedBox(height: AppTheme.gapSm),
          Text(
            contrl.factoryLoadError.trim(),
            textAlign: TextAlign.center,
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.warningDark),
          ),
          if (onReload != null) ...[
            const SizedBox(height: AppTheme.gapSm),
            Align(
              alignment: Alignment.center,
              child: TextButton.icon(
                onPressed: onReload,
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: Text(
                  'โหลดโรงกำจัดใหม่',
                  style: AppTheme.prompt(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.primary600,
                  ),
                ),
              ),
            ),
          ],
        ],
      ],
    );
  }

  String? _resolveFactoryDropdownValue({
    required CheckInPrepareController contrl,
    required List<SelectFactory> dt,
  }) {
    if (dt.isEmpty) {
      return null;
    }

    final candidates = <String>[
      if (contrl.facID.isNotEmpty) contrl.facID,
      if (contrl.primaryFactoryId != null && contrl.primaryFactoryId!.isNotEmpty)
        contrl.primaryFactoryId!,
    ];

    for (final id in candidates) {
      if (dt.any((f) => f.factoryid == id)) {
        return id;
      }
    }

    if (dt.length == 1) {
      return dt.first.factoryid;
    }

    return null;
  }

  String carLabelForTank(CheckInPrepareController contrl) {
    return contrl.carPlateLabel();
  }
}
