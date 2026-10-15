import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/navigation/nav_config.dart';

void main() {
  test('keys are unique across links and groups', () {
    final keys = [
      for (final entry in NavConfig.entries) entry.key,
      for (final group in NavConfig.entries.whereType<NavGroup>()) ...group.items.map((item) => item.key),
    ];
    expect(keys.toSet(), hasLength(keys.length));
  });

  test('top-level links and groups have distinct icons (icon rail)', () {
    final icons = NavConfig.entries.map((entry) => entry.icon).toList();
    expect(icons.toSet(), hasLength(icons.length));
  });

  test('groups are not empty and routes are absolute', () {
    for (final group in NavConfig.entries.whereType<NavGroup>()) {
      expect(group.items, isNotEmpty, reason: group.key);
    }
    for (final link in NavConfig.allLinks) {
      expect(link.route, startsWith('/'), reason: link.key);
    }
  });

  test('group lookup uses the most specific route', () {
    expect(NavConfig.groupFor(AppRoutes.orders)?.key, 'sales');
    expect(NavConfig.groupFor('${AppRoutes.orders}/01J9ZK3X')?.key, 'sales');
    expect(NavConfig.activeLink(AppRoutes.users)?.key, 'users');
    expect(NavConfig.groupFor(AppRoutes.dashboard), isNull);
    expect(NavConfig.activeLink(AppRoutes.dashboard)?.key, 'dashboard');
  });
}
