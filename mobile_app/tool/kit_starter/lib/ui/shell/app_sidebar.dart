import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/core/auth/session.dart';
import 'package:{{PACKAGE_NAME}}/l10n/app_localizations.dart';
import 'package:{{PACKAGE_NAME}}/navigation/nav_config.dart';
import 'package:{{PACKAGE_NAME}}/navigation/nav_state.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_theme.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// Navigation built from `NavConfig` only (`.ai/rules/55-layout.md`).
/// [rail]: icons only (≥ 1024 px, collapsed). [inDrawer]: closes the drawer after navigating.
class AppSidebar extends ConsumerWidget {
  const AppSidebar({super.key, required this.location, this.rail = false, this.inDrawer = false});

  final String location;
  final bool rail;
  final bool inDrawer;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(sessionProvider);
    final nav = ref.watch(navControllerProvider);
    final l10n = AppLocalizations.of(context);
    final activeGroup = NavConfig.groupFor(location)?.key;
    final activeLink = NavConfig.activeLink(location);

    void go(String route) {
      if (inDrawer) Navigator.of(context).pop();
      context.go(route);
    }

    final children = <Widget>[];
    for (final entry in NavConfig.entries) {
      switch (entry) {
        case final NavLink link when link.visibleTo(user):
          children.add(
            _NavTile(
              icon: link.icon,
              label: link.label(l10n),
              active: link == activeLink,
              rail: rail,
              onTap: () => go(link.route),
            ),
          );
        case final NavGroup group:
          final items = group.visibleItems(user);
          if (items.isEmpty) break;
          if (rail) {
            children.add(
              _RailGroup(group: group, items: items, active: group.key == activeGroup, activeLink: activeLink, onSelect: go),
            );
            break;
          }
          final open = nav.isOpen(group.key, activeGroupKey: activeGroup, location: location);
          children.add(
            _GroupHeader(
              group: group,
              open: open,
              active: group.key == activeGroup,
              onTap: () => ref.read(navControllerProvider.notifier).toggleGroup(group.key, location: location),
            ),
          );
          if (open) {
            for (final item in items) {
              children.add(
                _NavTile(
                  icon: item.icon,
                  label: item.label(l10n),
                  active: item == activeLink,
                  rail: false,
                  indent: true,
                  onTap: () => go(item.route),
                ),
              );
            }
          }
        case NavLink():
          break; // not visible to this user
      }
    }

    return Container(
      width: rail ? AppLayout.sidebarRail : AppLayout.sidebarFull,
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: BorderDirectional(end: BorderSide(color: AppColors.ink200)),
      ),
      child: ScrollConfiguration(
        // No visible scrollbar, still scrollable by wheel, touch and keyboard.
        behavior: ScrollConfiguration.of(context).copyWith(scrollbars: false),
        child: ListView(
          padding: const EdgeInsets.symmetric(horizontal: AppSpace.s2, vertical: AppSpace.s3),
          children: children,
        ),
      ),
    );
  }
}

class _NavTile extends StatelessWidget {
  const _NavTile({
    required this.icon,
    required this.label,
    required this.active,
    required this.rail,
    required this.onTap,
    this.indent = false,
  });

  final IconData icon;
  final String label;
  final bool active;
  final bool rail;
  final bool indent;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = active ? AppColors.brand700 : AppColors.ink800;
    final tile = Semantics(
      selected: active,
      button: true,
      label: rail ? label : null,
      child: RingFocus(
        keyboardOnly: true,
        child: Material(
          color: active ? AppColors.brand50 : AppThemeColors.transparent,
          borderRadius: BorderRadius.circular(AppRadius.md),
          child: InkWell(
            borderRadius: BorderRadius.circular(AppRadius.md),
            onTap: onTap,
            child: ConstrainedBox(
              constraints: const BoxConstraints(minHeight: AppLayout.touchTarget),
              child: Padding(
                padding: EdgeInsetsDirectional.only(start: indent ? AppSpace.s8 : AppSpace.s3, end: AppSpace.s3),
                child: Row(
                  mainAxisAlignment: rail ? MainAxisAlignment.center : MainAxisAlignment.start,
                  children: [
                    Icon(icon, size: AppIcons.sizeSmall, color: color),
                    if (!rail) ...[
                      const SizedBox(width: AppSpace.s3),
                      Expanded(
                        child: Text(
                          label,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(fontSize: AppFont.sizeBase, color: color, fontWeight: active ? FontWeight.w500 : null),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
    return rail ? Tooltip(message: label, child: tile) : tile;
  }
}

class _GroupHeader extends StatelessWidget {
  const _GroupHeader({required this.group, required this.open, required this.active, required this.onTap});

  final NavGroup group;
  final bool open;
  final bool active;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final label = group.label(AppLocalizations.of(context));
    return Semantics(
      button: true,
      expanded: open,
      child: RingFocus(
        keyboardOnly: true,
        child: InkWell(
          borderRadius: BorderRadius.circular(AppRadius.md),
          onTap: onTap,
          child: ConstrainedBox(
            constraints: const BoxConstraints(minHeight: AppLayout.touchTarget),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpace.s3),
              child: Row(
                children: [
                  Icon(group.icon, size: AppIcons.sizeSmall, color: active ? AppColors.brand700 : AppColors.ink600),
                  const SizedBox(width: AppSpace.s3),
                  Expanded(
                    child: Text(
                      label,
                      style: const TextStyle(fontSize: AppFont.sizeSm, fontWeight: FontWeight.w500, color: AppColors.ink600),
                    ),
                  ),
                  AnimatedRotation(
                    turns: open ? 0.5 : 0,
                    duration: MediaQuery.disableAnimationsOf(context) ? Duration.zero : AppMotion.fast,
                    child: const Icon(AppIcons.chevronDown, size: AppIcons.sizeSmall, color: AppColors.ink600),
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

/// Rail mode: group icon with tooltip; tap opens a flyout beside the rail. The flyout never
/// changes the saved expanded-groups state.
class _RailGroup extends StatelessWidget {
  const _RailGroup({
    required this.group,
    required this.items,
    required this.active,
    required this.activeLink,
    required this.onSelect,
  });

  final NavGroup group;
  final List<NavLink> items;
  final bool active;
  final NavLink? activeLink;
  final ValueChanged<String> onSelect;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final title = group.label(l10n);
    return MenuAnchor(
      style: const MenuStyle(alignment: AlignmentDirectional.topEnd),
      menuChildren: [
        ExcludeFocus(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(AppSpace.s4, AppSpace.s2, AppSpace.s4, AppSpace.s1),
            child: Text(
              title,
              style: const TextStyle(fontSize: AppFont.sizeSm, fontWeight: FontWeight.w500, color: AppColors.ink600),
            ),
          ),
        ),
        for (final item in items)
          Semantics(
            selected: item == activeLink,
            child: MenuItemButton(
              leadingIcon: Icon(item.icon, size: AppIcons.sizeSmall),
              style: item == activeLink
                  ? const ButtonStyle(
                      backgroundColor: WidgetStatePropertyAll(AppColors.brand50),
                      foregroundColor: WidgetStatePropertyAll(AppColors.brand700),
                    )
                  : null,
              onPressed: () => onSelect(item.route),
              child: Text(item.label(l10n)),
            ),
          ),
      ],
      builder: (context, controller, _) => _NavTile(
        icon: group.icon,
        label: title,
        active: active,
        rail: true,
        onTap: () => controller.isOpen ? controller.close() : controller.open(),
      ),
    );
  }
}
