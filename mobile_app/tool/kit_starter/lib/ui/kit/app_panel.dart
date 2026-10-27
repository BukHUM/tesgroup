import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/core/preferences/user_preferences.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// Expanded panels of the signed-in user (preference `panels`: list of panel keys).
class PanelController extends Notifier<Set<String>> {
  static const String preferenceName = 'panels';

  /// `{screen}.{tab}.{panel}`, e.g. `settings.integrations.line`.
  static final RegExp keyPattern = RegExp(r'^[a-z0-9_-]+\.[a-z0-9_-]+\.[a-z0-9_-]+$');

  @override
  Set<String> build() {
    final saved = ref.watch(userPreferencesProvider).value?.read(preferenceName);
    if (saved is! List<Object?>) return const {}; // default: every panel collapsed
    return saved.whereType<String>().where(keyPattern.hasMatch).toSet();
  }

  void toggle(String panelKey) {
    if (!keyPattern.hasMatch(panelKey)) throw ArgumentError.value(panelKey, 'panelKey', 'expected screen.tab.panel');
    state = state.contains(panelKey) ? ({...state}..remove(panelKey)) : {...state, panelKey};
    ref.read(userPreferencesProvider).value?.write(preferenceName, state.toList()..sort());
  }
}

final panelControllerProvider = NotifierProvider<PanelController, Set<String>>(PanelController.new);

/// Level-2 section of settings-type screens: collapsed by default, remembered per user,
/// opens itself when its fields have errors; the badge stays visible while collapsed.
class AppPanel extends ConsumerWidget {
  const AppPanel({
    super.key,
    required this.panelKey,
    required this.title,
    required this.child,
    this.description,
    this.badge,
    this.hasErrors = false,
  });

  final String panelKey;
  final String title;
  final String? description;

  /// e.g. `AppBadge` "เชื่อมต่อแล้ว" / "ยังไม่เปิดใช้".
  final Widget? badge;
  final bool hasErrors;
  final Widget child;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final open = hasErrors || ref.watch(panelControllerProvider).contains(panelKey);
    final theme = Theme.of(context);
    final animate = !MediaQuery.disableAnimationsOf(context);
    return Card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Semantics(
            button: true,
            expanded: open,
            child: RingFocus(
              keyboardOnly: true,
              child: InkWell(
                borderRadius: BorderRadius.circular(AppRadius.md),
                onTap: () => ref.read(panelControllerProvider.notifier).toggle(panelKey),
                child: Padding(
                  padding: const EdgeInsets.all(AppSpace.s4),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(title, style: theme.textTheme.titleSmall),
                            if (description != null)
                              Text(description!, style: theme.textTheme.bodySmall?.copyWith(color: AppColors.ink600)),
                          ],
                        ),
                      ),
                      if (badge != null) ...[badge!, const SizedBox(width: AppSpace.s3)],
                      AnimatedRotation(
                        turns: open ? 0.5 : 0,
                        duration: animate ? AppMotion.fast : Duration.zero,
                        child: const Icon(AppIcons.chevronDown, size: AppIcons.size, color: AppColors.ink600),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
          if (open) ...[
            const Divider(),
            Padding(padding: const EdgeInsets.all(AppSpace.s4), child: child),
          ],
        ],
      ),
    );
  }
}

enum AppBadgeTone { neutral, success, warning, danger, info }

/// Small status label (panel headers, table cells). Text, not colour alone, carries the meaning.
class AppBadge extends StatelessWidget {
  const AppBadge(this.label, {super.key, this.tone = AppBadgeTone.neutral});

  final String label;
  final AppBadgeTone tone;

  @override
  Widget build(BuildContext context) {
    final (background, foreground) = switch (tone) {
      AppBadgeTone.neutral => (AppColors.ink100, AppColors.ink700),
      AppBadgeTone.success => (AppColors.success50, AppColors.success700),
      AppBadgeTone.warning => (AppColors.warning50, AppColors.warning700),
      AppBadgeTone.danger => (AppColors.danger50, AppColors.danger700),
      AppBadgeTone.info => (AppColors.info50, AppColors.info700),
    };
    return DecoratedBox(
      decoration: BoxDecoration(color: background, borderRadius: BorderRadius.circular(AppRadius.sm)),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: AppSpace.s2, vertical: 2),
        child: Text(label, style: TextStyle(color: foreground, fontSize: AppFont.sizeXs, fontWeight: FontWeight.w500)),
      ),
    );
  }
}
