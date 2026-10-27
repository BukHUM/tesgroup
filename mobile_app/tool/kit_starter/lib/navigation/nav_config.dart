import 'package:flutter/widgets.dart';

import 'package:{{PACKAGE_NAME}}/core/auth/session.dart';
import 'package:{{PACKAGE_NAME}}/l10n/app_localizations.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';

typedef LabelOf = String Function(AppLocalizations l10n);

/// Route paths shared by the router and the menu — no duplicated strings.
abstract final class AppRoutes {
  static const String login = '/login';
  static const String dashboard = '/';
  static const String orders = '/orders';
  static const String customers = '/customers';
  static const String salesReport = '/reports/sales';
  static const String settings = '/settings';
  static const String users = '/settings/users';
  static const String profile = '/account/profile';
  static const String password = '/account/password';
  static const String security = '/account/security';
  static const String forbidden = '/403';
}

@immutable
sealed class NavEntry {
  const NavEntry({required this.key, required this.label, required this.icon});

  /// Stable key, saved in preferences for groups — never rename without a migration of saved state.
  final String key;
  final LabelOf label;

  /// Required: the icon rail shows icons only.
  final IconData icon;
}

@immutable
final class NavLink extends NavEntry {
  const NavLink({
    required super.key,
    required super.label,
    required super.icon,
    required this.route,
    this.ability,
    this.activePrefixes = const [],
  });

  final String route;

  /// Hidden unless `CurrentUser.can(ability)`. The server still enforces it.
  final String? ability;

  /// Extra path prefixes that mark this item active (e.g. detail pages under another path).
  final List<String> activePrefixes;

  bool matches(String location) {
    bool under(String prefix) => location == prefix || location.startsWith('$prefix/');
    if (route == AppRoutes.dashboard) return location == route || activePrefixes.any(under);
    return under(route) || activePrefixes.any(under);
  }

  bool visibleTo(CurrentUser? user) => ability == null || (user?.can(ability!) ?? false);
}

@immutable
final class NavGroup extends NavEntry {
  const NavGroup({required super.key, required super.label, required super.icon, required this.items});

  final List<NavLink> items;

  bool contains(String location) => items.any((item) => item.matches(location));

  List<NavLink> visibleItems(CurrentUser? user) => items.where((item) => item.visibleTo(user)).toList();
}

/// The ONE menu definition (`.ai/rules/55-layout.md`). Edit here only.
abstract final class NavConfig {
  static final List<NavEntry> entries = [
    NavLink(key: 'dashboard', label: (l) => l.navDashboard, icon: AppIcons.dashboard, route: AppRoutes.dashboard),
    NavGroup(
      key: 'sales',
      label: (l) => l.navGroupSales,
      icon: AppIcons.sales,
      items: [
        NavLink(key: 'orders', label: (l) => l.navOrders, icon: AppIcons.orders, route: AppRoutes.orders, ability: 'orders.view'),
        NavLink(key: 'customers', label: (l) => l.navCustomers, icon: AppIcons.customers, route: AppRoutes.customers, ability: 'customers.view'),
      ],
    ),
    NavGroup(
      key: 'reports',
      label: (l) => l.navGroupReports,
      icon: AppIcons.reports,
      items: [
        NavLink(key: 'sales-report', label: (l) => l.navSalesReport, icon: AppIcons.reports, route: AppRoutes.salesReport, ability: 'reports.view'),
      ],
    ),
    NavGroup(
      key: 'system',
      label: (l) => l.navGroupSystem,
      icon: AppIcons.settings,
      items: [
        NavLink(key: 'settings', label: (l) => l.navSettings, icon: AppIcons.settings, route: AppRoutes.settings, ability: 'settings.manage'),
        NavLink(key: 'users', label: (l) => l.navUsers, icon: AppIcons.users, route: AppRoutes.users, ability: 'users.manage'),
      ],
    ),
  ];

  static Set<String> get groupKeys => {for (final entry in entries) if (entry is NavGroup) entry.key};

  /// The group containing [location], or null for top-level links / unknown paths.
  /// More specific routes win (`/settings/users` belongs to the item `users`).
  static NavGroup? groupFor(String location) {
    NavGroup? best;
    var bestLength = -1;
    for (final group in entries.whereType<NavGroup>()) {
      for (final item in group.items) {
        if (item.matches(location) && item.route.length > bestLength) {
          best = group;
          bestLength = item.route.length;
        }
      }
    }
    return best;
  }

  /// Every link, top-level and inside groups, in menu order.
  static Iterable<NavLink> get allLinks sync* {
    for (final entry in entries) {
      switch (entry) {
        case final NavLink link:
          yield link;
        case NavGroup(:final items):
          yield* items;
      }
    }
  }

  /// The single active link for [location] (most specific route wins).
  static NavLink? activeLink(String location) {
    NavLink? best;
    for (final link in allLinks) {
      if (link.matches(location) && (best == null || link.route.length > best.route.length)) best = link;
    }
    return best;
  }
}
