import 'package:flutter/widgets.dart';

import 'package:{{PACKAGE_NAME}}/navigation/nav_config.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';

@immutable
class UserMenuItem {
  const UserMenuItem({required this.key, required this.label, required this.icon, required this.route});

  final String key;
  final LabelOf label;
  final IconData icon;
  final String route;
}

/// Account actions shown in the top-right user menu ONLY (AGENTS.md rule 17).
/// Logout is not listed here: `UserMenu` always renders it last, after a divider.
abstract final class UserMenuConfig {
  static final List<UserMenuItem> items = [
    UserMenuItem(key: 'profile', label: (l) => l.menuProfile, icon: AppIcons.user, route: AppRoutes.profile),
    UserMenuItem(key: 'password', label: (l) => l.menuChangePassword, icon: AppIcons.password, route: AppRoutes.password),
    UserMenuItem(key: 'security', label: (l) => l.menuAccountSecurity, icon: AppIcons.security, route: AppRoutes.security),
  ];
}
