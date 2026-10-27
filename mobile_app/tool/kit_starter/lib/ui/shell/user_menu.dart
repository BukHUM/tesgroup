import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/core/auth/session.dart';
import 'package:{{PACKAGE_NAME}}/l10n/app_localizations.dart';
import 'package:{{PACKAGE_NAME}}/navigation/user_menu_config.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// Top-right account menu — the ONLY place for account actions; logout last (AGENTS.md rule 17).
class UserMenu extends ConsumerWidget {
  const UserMenu({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(sessionProvider);
    if (user == null) return const SizedBox.shrink();
    final l10n = AppLocalizations.of(context);
    final showName = MediaQuery.sizeOf(context).width >= AppBreakpoints.sm;
    final theme = Theme.of(context);

    return MenuAnchor(
      style: const MenuStyle(alignment: AlignmentDirectional.bottomEnd),
      alignmentOffset: const Offset(0, AppSpace.s1),
      menuChildren: [
        // Header: name + email (not focusable).
        ExcludeFocus(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(AppSpace.s4, AppSpace.s3, AppSpace.s4, AppSpace.s2),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(user.name, style: theme.textTheme.titleSmall),
                Text(user.email, style: theme.textTheme.bodySmall?.copyWith(color: AppColors.ink600)),
              ],
            ),
          ),
        ),
        const Divider(),
        for (final item in UserMenuConfig.items)
          MenuItemButton(
            leadingIcon: Icon(item.icon, size: AppIcons.sizeSmall),
            onPressed: () => context.go(item.route),
            child: Text(item.label(l10n)),
          ),
        const Divider(),
        MenuItemButton(
          leadingIcon: const Icon(AppIcons.logout, size: AppIcons.sizeSmall),
          onPressed: () => ref.read(sessionProvider.notifier).signOut(),
          child: Text(l10n.menuLogout),
        ),
      ],
      builder: (context, controller, _) => RingFocus(
        keyboardOnly: true,
        child: Semantics(
          button: true,
          expanded: controller.isOpen,
          label: l10n.userMenuLabel,
          child: InkWell(
            borderRadius: BorderRadius.circular(AppRadius.md),
            onTap: () => controller.isOpen ? controller.close() : controller.open(),
            child: ConstrainedBox(
              constraints: const BoxConstraints(minHeight: AppLayout.touchTarget, minWidth: AppLayout.touchTarget),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  CircleAvatar(
                    radius: 16,
                    backgroundColor: AppColors.brand50,
                    child: Text(
                      user.initials,
                      style: const TextStyle(color: AppColors.brand700, fontSize: AppFont.sizeSm, fontWeight: FontWeight.w600),
                    ),
                  ),
                  if (showName) ...[
                    const SizedBox(width: AppSpace.s2),
                    ExcludeSemantics(child: Text(user.name, style: theme.textTheme.labelLarge)),
                    const SizedBox(width: AppSpace.s1),
                    const Icon(AppIcons.chevronDown, size: AppIcons.sizeSmall, color: AppColors.ink600),
                  ],
                  const SizedBox(width: AppSpace.s1),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
