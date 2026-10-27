import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/l10n/app_localizations.dart';
import 'package:{{PACKAGE_NAME}}/navigation/nav_config.dart';
import 'package:{{PACKAGE_NAME}}/navigation/nav_state.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/shell/app_gutter.dart';
import 'package:{{PACKAGE_NAME}}/ui/shell/app_sidebar.dart';
import 'package:{{PACKAGE_NAME}}/ui/shell/user_menu.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// App shell (`.ai/rules/55-layout.md`): top bar (hamburger · title · user menu) + navigation.
/// ≥ 1024 px: persistent sidebar, hamburger toggles full ↔ icon rail (saved per user).
/// < 1024 px: modal drawer, closed by default (not saved).
class AppShell extends ConsumerWidget {
  const AppShell({super.key, required this.location, required this.child});

  /// `GoRouterState.uri.path` of the current route.
  final String location;
  final Widget child;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isLarge = MediaQuery.sizeOf(context).width >= AppBreakpoints.lg;
    final railCollapsed = ref.watch(navControllerProvider.select((state) => state.railCollapsed));

    return Scaffold(
      drawer: isLarge
          ? null
          : Drawer(
              width: AppLayout.sidebarFull,
              shape: const RoundedRectangleBorder(),
              child: SafeArea(child: AppSidebar(location: location, inDrawer: true)),
            ),
      body: SafeArea(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (isLarge) AppSidebar(location: location, rail: railCollapsed),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  _TopBar(location: location, isLarge: isLarge, railCollapsed: railCollapsed),
                  Expanded(child: child),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _TopBar extends ConsumerWidget {
  const _TopBar({required this.location, required this.isLarge, required this.railCollapsed});

  final String location;
  final bool isLarge;
  final bool railCollapsed;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final title = NavConfig.activeLink(location)?.label(l10n) ?? '';
    return Container(
      height: AppLayout.topBar,
      padding: AppGutter.horizontal(context), // same gutter as AppPage → edges line up
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: Border(bottom: BorderSide(color: AppColors.ink200)),
      ),
      child: Row(
        children: [
          RingFocus(
            keyboardOnly: true,
            child: Semantics(
              expanded: isLarge ? !railCollapsed : null,
              child: IconButton(
                tooltip: l10n.toggleNavigation,
                icon: const Icon(AppIcons.menu, size: AppIcons.size),
                onPressed: () => isLarge
                    ? ref.read(navControllerProvider.notifier).toggleRail()
                    : Scaffold.of(context).openDrawer(),
              ),
            ),
          ),
          const SizedBox(width: AppSpace.s2),
          Expanded(
            child: Text(
              title,
              overflow: TextOverflow.ellipsis,
              style: Theme.of(context).textTheme.titleMedium,
            ),
          ),
          const UserMenu(),
        ],
      ),
    );
  }
}
