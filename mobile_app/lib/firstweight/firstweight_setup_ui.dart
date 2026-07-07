import 'package:flutter/material.dart';
import 'package:flutterapp/firstweight/firstweight.controller.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight_hospital_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// Inline wizard: เลือกสายงาน → โรงพยาบาล → บันทึกถัง (บนหน้าเดียว)
class FirstWeightSetupPanel extends StatelessWidget {
  const FirstWeightSetupPanel({
    super.key,
    required this.contrl,
    required this.setState,
  });

  final FirstWeightController contrl;
  final void Function(VoidCallback fn) setState;

  bool get _isSetPosition => contrl.paramsdatatype == 'setposition';

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _stepIndicator(),
          const SizedBox(height: AppTheme.gapMd),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppTheme.primary50,
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(
                color: AppTheme.primary200.withValues(alpha: 0.9),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.info_outline_rounded,
                  size: 20,
                  color: AppTheme.primary700,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    _isSetPosition
                        ? 'เลือกโรงพยาบาล แล้วสแกนคิวอาร์โค้ดเพื่อบันทึกตำแหน่งถัง'
                        : 'เลือกสายงาน → โรงพยาบาล → กรอกเบอร์ถัง → สแกนคิวอาร์โค้ด',
                    style: AppTheme.prompt(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.primary800,
                      height: 1.35,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppTheme.gapMd),
          if (!_isSetPosition) ...[
            _selectionField(
              context: context,
              step: 1,
              label: 'สายงาน (ที่ใช้ถังกลุ่มนี้)',
              value: contrl.host.onsitename,
              placeholder: 'แตะเพื่อเลือกสายงาน',
              icon: Icons.alt_route_rounded,
              enabled: true,
              onTap: () => contrl.openRoutePicker(context, setState),
            ),
            const SizedBox(height: AppTheme.gapSm),
          ],
          _selectionField(
            context: context,
            step: _isSetPosition ? 1 : 2,
            label: _isSetPosition ? 'โรงพยาบาล / หน่วยงาน' : 'โรงพยาบาล (เจ้าของถัง)',
            value: contrl.host.hospitalname,
            placeholder: _isSetPosition
                ? 'แตะเพื่อเลือกโรงพยาบาล'
                : (contrl.host.onsiteid.isEmpty
                    ? 'เลือกสายงานก่อน'
                    : 'แตะเพื่อเลือกโรงพยาบาล'),
            icon: Icons.local_hospital_outlined,
            enabled: _isSetPosition || contrl.host.onsiteid.isNotEmpty,
            onTap: () => contrl.openHospitalPicker(context, setState),
          ),
          if (contrl.isSetupComplete) ...[
            const SizedBox(height: AppTheme.gapMd),
            _summaryCard(),
          ],
        ],
      ),
    );
  }

  Widget _stepIndicator() {
    final steps = _isSetPosition
        ? const ['เลือก รพ.', 'สแกน QR']
        : const ['เลือกสายงาน', 'เลือก รพ.', 'บันทึกถัง'];

    return Row(
      children: [
        for (var i = 0; i < steps.length; i++) ...[
          if (i > 0)
            Expanded(
              child: Container(
                height: 2,
                color: _stepDone(i) ? AppTheme.primary400 : AppTheme.gray200,
              ),
            ),
          _stepChip(index: i + 1, label: steps[i], done: _stepDone(i)),
        ],
      ],
    );
  }

  bool _stepDone(int index) {
    if (_isSetPosition) {
      if (index == 0) {
        return contrl.host.hospitalname.isNotEmpty;
      }
      return contrl.isSetupComplete;
    }
    if (index == 0) {
      return contrl.host.onsitename.isNotEmpty;
    }
    if (index == 1) {
      return contrl.host.hospitalname.isNotEmpty;
    }
    return contrl.isSetupComplete;
  }

  Widget _stepChip({
    required int index,
    required String label,
    required bool done,
  }) {
    final color = done ? AppTheme.primary600 : AppTheme.gray400;
    return Column(
      children: [
        CircleAvatar(
          radius: 13,
          backgroundColor: done ? AppTheme.primary100 : AppTheme.gray100,
          child: Text(
            '$index',
            style: AppTheme.prompt(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: color,
            ),
          ),
        ),
        const SizedBox(height: 4),
        SizedBox(
          width: 72,
          child: Text(
            label,
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.prompt(
              fontSize: 10,
              fontWeight: FontWeight.w600,
              color: color,
              height: 1.2,
            ),
          ),
        ),
      ],
    );
  }

  Widget _selectionField({
    required BuildContext context,
    required int step,
    required String label,
    required String value,
    required String placeholder,
    required IconData icon,
    required bool enabled,
    required VoidCallback onTap,
  }) {
    final hasValue = value.trim().isNotEmpty;
    return Material(
      color: enabled ? Colors.white : AppTheme.gray50,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: InkWell(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        onTap: enabled ? onTap : null,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(
              color: hasValue ? AppTheme.primary200 : AppTheme.gray200,
            ),
          ),
          child: Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: hasValue ? AppTheme.primary100 : AppTheme.gray100,
                  borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                ),
                child: Icon(
                  icon,
                  size: 20,
                  color: hasValue ? AppTheme.primary700 : AppTheme.gray500,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '$step. $label',
                      style: AppTheme.prompt(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray500,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      hasValue ? value : placeholder,
                      style: AppTheme.prompt(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        color: hasValue
                            ? AppTheme.gray900
                            : AppTheme.gray400,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              Icon(
                Icons.unfold_more_rounded,
                color: enabled ? AppTheme.gray500 : AppTheme.gray300,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _summaryCard() {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.primary200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'พร้อมบันทึกถัง',
            style: AppTheme.prompt(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: AppTheme.primary700,
            ),
          ),
          if (!_isSetPosition && contrl.host.onsitename.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              'สายงาน: ${contrl.host.onsitename}',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray700),
            ),
          ],
          if (contrl.host.hospitalname.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              'โรงพยาบาล: ${contrl.host.hospitalname}',
              style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray700),
            ),
          ],
        ],
      ),
    );
  }
}

Future<FirstWeightHospitalModel?> showFirstWeightPickerSheet({
  required BuildContext context,
  required String dataType,
  required String title,
  required Future<List<FirstWeightHospitalModel>> Function() loadItems,
}) async {
  final searchController = TextEditingController();
  List<FirstWeightHospitalModel> allItems = [];
  List<FirstWeightHospitalModel> visibleItems = [];
  var isLoading = true;

  Future<void> reload(StateSetter sheetSetState) async {
    sheetSetState(() => isLoading = true);
    try {
      allItems = await loadItems();
      visibleItems = List<FirstWeightHospitalModel>.from(allItems);
    } finally {
      if (context.mounted) {
        sheetSetState(() => isLoading = false);
      }
    }
  }

  void filter(StateSetter sheetSetState, String query) {
    if (query.trim().isEmpty) {
      sheetSetState(() {
        visibleItems = List<FirstWeightHospitalModel>.from(allItems);
      });
      return;
    }
    final upper = query.toUpperCase();
    sheetSetState(() {
      visibleItems = allItems.where((item) {
        final hospital = item.hospitalname.toUpperCase();
        final onsite = item.onsitename.toUpperCase();
        if (dataType == 'onsite' || dataType == 'route') {
          return hospital.contains(upper) || onsite.contains(upper);
        }
        return hospital.contains(upper);
      }).toList();
    });
  }

  final result = await showModalBottomSheet<FirstWeightHospitalModel>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
    ),
    builder: (sheetContext) {
      return StatefulBuilder(
        builder: (context, sheetSetState) {
          if (isLoading && allItems.isEmpty) {
            reload(sheetSetState);
          }

          final maxHeight = MediaQuery.sizeOf(context).height * 0.85;
          return SizedBox(
            height: maxHeight,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 8, 0),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          title,
                          style: AppTheme.prompt(
                            fontSize: 17,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                      IconButton(
                        onPressed: () => Navigator.pop(sheetContext),
                        icon: const Icon(Icons.close_rounded),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: FirstWeightHospitalPickerBody(
                    dataType: dataType,
                    isLoading: isLoading,
                    items: visibleItems,
                    searchController: searchController,
                    onSearchChanged: (value) => filter(sheetSetState, value),
                    onItemTap: (item) => Navigator.pop(sheetContext, item),
                  ),
                ),
              ],
            ),
          );
        },
      );
    },
  );

  searchController.dispose();
  return result;
}
