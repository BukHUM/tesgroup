import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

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
  });

  final int step;
  final String label;
  final String value;
  final String placeholder;
  final IconData icon;
  final bool enabled;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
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
                  size: 18,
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
                        color: hasValue ? AppTheme.gray900 : AppTheme.gray400,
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
}

class FactoryWeighPickerItem {
  const FactoryWeighPickerItem({
    required this.id,
    required this.title,
    this.subtitle = '',
  });

  final int id;
  final String title;
  final String subtitle;
}

Future<FactoryWeighPickerItem?> showFactoryWeighPickerSheet({
  required BuildContext context,
  required String title,
  required List<FactoryWeighPickerItem> items,
  int? selectedId,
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
      return SizedBox(
        height: maxHeight,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 8, 8),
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
            const Divider(height: 1),
            Expanded(
              child: ListView.separated(
                padding: const EdgeInsets.symmetric(vertical: 8),
                itemCount: items.length,
                separatorBuilder: (_, __) => const Divider(height: 1),
                itemBuilder: (context, index) {
                  final item = items[index];
                  final selected = selectedId != null && item.id == selectedId;
                  return ListTile(
                    leading: Icon(
                      selected
                          ? FontAwesomeIcons.circleCheck
                          : FontAwesomeIcons.circle,
                      size: 18,
                      color: selected ? AppTheme.primary600 : AppTheme.gray400,
                    ),
                    title: Text(
                      item.title,
                      style: AppTheme.prompt(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray900,
                      ),
                    ),
                    subtitle: item.subtitle.isEmpty
                        ? null
                        : Text(
                            item.subtitle,
                            style: AppTheme.prompt(
                              fontSize: 12,
                              color: AppTheme.gray500,
                            ),
                          ),
                    onTap: () => Navigator.pop(sheetContext, item),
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
