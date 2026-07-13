import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// ไอคอนโดเมนโรงกำจัด — ให้สอดคล้องหน้าเก็บขน / สถานะการ์ด / เมนูหน้าแรก
class FactoryWeighIcons {
  FactoryWeighIcons._();

  static const IconData factory = Icons.factory_rounded;
  static const IconData truck = Icons.local_shipping_rounded;
  static const IconData cargo = Icons.inventory_2_rounded;
  static const IconData weigh = Icons.scale_rounded;
}

/// Labeled tap-to-select row used on the FAC weigh header.
class FactoryWeighSelectionField extends StatelessWidget {
  const FactoryWeighSelectionField({
    super.key,
    required this.step,
    required this.label,
    required this.value,
    required this.placeholder,
    required this.icon,
    required this.enabled,
    required this.onTap,
    this.hint = '',
    this.accentColor = AppTheme.primary700,
  });

  final int step;
  final String label;
  final String value;
  final String placeholder;
  final IconData icon;
  final bool enabled;
  final VoidCallback onTap;
  final String hint;
  final Color accentColor;

  @override
  Widget build(BuildContext context) {
    final hasValue = value.trim().isNotEmpty;
    final softAccent =
        Color.lerp(accentColor, Colors.white, 0.88) ?? AppTheme.primary50;
    final borderColor = !enabled
        ? AppTheme.gray200
        : (hasValue
            ? Color.lerp(accentColor, AppTheme.primary200, 0.35) ??
                AppTheme.primary200
            : AppTheme.gray300);

    return Material(
      color: enabled ? Colors.white : AppTheme.gray50,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: InkWell(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        onTap: enabled ? onTap : null,
        child: Container(
          padding: const EdgeInsets.fromLTRB(10, 12, 12, 12),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: borderColor, width: hasValue ? 1.5 : 1),
          ),
          child: Row(
            children: [
              Container(
                width: 4,
                height: 48,
                decoration: BoxDecoration(
                  color: hasValue ? accentColor : AppTheme.gray300,
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
              const SizedBox(width: 10),
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: hasValue ? softAccent : AppTheme.gray100,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  icon,
                  size: 22,
                  color: hasValue
                      ? accentColor
                      : (enabled ? AppTheme.gray500 : AppTheme.gray400),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 7,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: hasValue ? softAccent : AppTheme.gray100,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            'ขั้น $step',
                            style: AppTheme.prompt(
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                              color: hasValue ? accentColor : AppTheme.gray500,
                            ),
                          ),
                        ),
                        const SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            label,
                            style: AppTheme.prompt(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.gray600,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      hasValue ? value : placeholder,
                      style: AppTheme.prompt(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: hasValue ? AppTheme.gray900 : AppTheme.gray400,
                        height: 1.25,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (hint.trim().isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        hint,
                        style: AppTheme.prompt(
                          fontSize: 11,
                          color: AppTheme.gray500,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ],
                ),
              ),
              Icon(
                enabled
                    ? Icons.keyboard_arrow_down_rounded
                    : Icons.lock_outline_rounded,
                color: enabled ? accentColor : AppTheme.gray300,
                size: 22,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class FactoryWeighPickerItem {
  const FactoryWeighPickerItem({
    required this.id,
    required this.title,
    this.subtitle = '',
    this.icon = FactoryWeighIcons.factory,
  });

  final int id;
  final String title;
  final String subtitle;
  final IconData icon;
}

Future<FactoryWeighPickerItem?> showFactoryWeighPickerSheet({
  required BuildContext context,
  required String title,
  required List<FactoryWeighPickerItem> items,
  int? selectedId,
  IconData headerIcon = FactoryWeighIcons.factory,
  Color accentColor = AppTheme.primary700,
}) async {
  if (items.isEmpty) return null;

  return showModalBottomSheet<FactoryWeighPickerItem>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(AppTheme.radiusLg)),
    ),
    builder: (sheetContext) {
      final maxHeight = MediaQuery.sizeOf(sheetContext).height * 0.7;
      final softAccent =
          Color.lerp(accentColor, Colors.white, 0.88) ?? AppTheme.primary50;
      return SizedBox(
        height: maxHeight,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const SizedBox(height: 8),
            Center(
              child: Container(
                width: 36,
                height: 4,
                decoration: BoxDecoration(
                  color: AppTheme.gray300,
                  borderRadius: BorderRadius.circular(999),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 8, 10),
              child: Row(
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: softAccent,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(headerIcon, size: 22, color: accentColor),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          title,
                          style: AppTheme.prompt(
                            fontSize: 17,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.gray900,
                          ),
                        ),
                        Text(
                          'เลือก 1 รายการจาก ${items.length} ตัวเลือก',
                          style: AppTheme.prompt(
                            fontSize: 12,
                            color: AppTheme.gray500,
                          ),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(sheetContext),
                    icon: const Icon(Icons.close_rounded),
                  ),
                ],
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: ListView.separated(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 16),
                itemCount: items.length,
                separatorBuilder: (_, __) => const SizedBox(height: 8),
                itemBuilder: (context, index) {
                  final item = items[index];
                  final selected = selectedId != null && item.id == selectedId;
                  return Material(
                    color: selected ? softAccent : AppTheme.gray50,
                    borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                    child: InkWell(
                      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                      onTap: () => Navigator.pop(sheetContext, item),
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 12,
                        ),
                        decoration: BoxDecoration(
                          borderRadius:
                              BorderRadius.circular(AppTheme.radiusMd),
                          border: Border.all(
                            color: selected ? accentColor : AppTheme.gray200,
                            width: selected ? 1.5 : 1,
                          ),
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 42,
                              height: 42,
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(11),
                                border: Border.all(
                                  color: selected
                                      ? Color.lerp(
                                            accentColor,
                                            Colors.white,
                                            0.55,
                                          ) ??
                                          AppTheme.primary200
                                      : AppTheme.gray200,
                                ),
                              ),
                              child: Icon(
                                item.icon,
                                size: 20,
                                color: selected
                                    ? accentColor
                                    : AppTheme.gray600,
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    item.title,
                                    style: AppTheme.prompt(
                                      fontSize: 15,
                                      fontWeight: FontWeight.w700,
                                      color: AppTheme.gray900,
                                    ),
                                  ),
                                  if (item.subtitle.isNotEmpty) ...[
                                    const SizedBox(height: 2),
                                    Text(
                                      item.subtitle,
                                      style: AppTheme.prompt(
                                        fontSize: 12,
                                        color: AppTheme.gray500,
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            ),
                            Icon(
                              selected
                                  ? Icons.check_circle_rounded
                                  : Icons.circle_outlined,
                              color: selected
                                  ? accentColor
                                  : AppTheme.gray300,
                              size: 22,
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      );
    },
  );
}
