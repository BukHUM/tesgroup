import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_theme.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

@immutable
class AppTabSpec {
  const AppTabSpec({required this.key, required this.label});

  /// Value of `?tab=` — whitelisted with `TabSelection.resolve`.
  final String key;
  final String label;
}

/// Level-1 sections of settings-type screens (`.ai/rules/50-ui-ux.md`).
/// URL-driven: [onSelected] should `context.go('/settings?tab=$key')`. Only [child] (the active
/// tab's content) is built. The bar scrolls horizontally without a scrollbar on narrow screens.
class AppTabs extends StatelessWidget {
  const AppTabs({super.key, required this.tabs, required this.selectedKey, required this.onSelected, required this.child});

  final List<AppTabSpec> tabs;
  final String selectedKey;
  final ValueChanged<String> onSelected;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ScrollConfiguration(
          behavior: ScrollConfiguration.of(context).copyWith(scrollbars: false),
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                for (final tab in tabs)
                  _TabButton(tab: tab, selected: tab.key == selectedKey, onSelected: onSelected),
              ],
            ),
          ),
        ),
        const Divider(),
        const SizedBox(height: AppSpace.s4),
        Expanded(child: child),
      ],
    );
  }
}

class _TabButton extends StatelessWidget {
  const _TabButton({required this.tab, required this.selected, required this.onSelected});

  final AppTabSpec tab;
  final bool selected;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    final style = Theme.of(context).textTheme.labelLarge?.copyWith(
      color: selected ? AppColors.brand700 : AppColors.ink600,
    );
    return Semantics(
      selected: selected,
      button: true,
      child: RingFocus(
        keyboardOnly: true,
        borderRadius: AppRadius.sm,
        child: InkWell(
          onTap: selected ? null : () => onSelected(tab.key),
          child: Container(
            constraints: const BoxConstraints(minHeight: AppLayout.touchTarget),
            padding: const EdgeInsets.symmetric(horizontal: AppSpace.s4),
            alignment: Alignment.center,
            decoration: BoxDecoration(
              border: Border(
                bottom: BorderSide(color: selected ? AppColors.brand600 : AppThemeColors.transparent, width: 2),
              ),
            ),
            child: Text(tab.label, style: style),
          ),
        ),
      ),
    );
  }
}
