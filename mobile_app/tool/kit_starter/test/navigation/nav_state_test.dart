import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/navigation/nav_state.dart';

void main() {
  const allowed = {'sales', 'reports', 'system'};

  test('every group is collapsed by default', () {
    final state = NavState.fromPreference(null, allowedGroups: allowed);
    for (final group in allowed) {
      expect(state.isOpen(group, activeGroupKey: null, location: '/'), isFalse);
    }
    expect(state.railCollapsed, isFalse);
  });

  test('the group of the current location opens automatically', () {
    const state = NavState();
    expect(state.isOpen('sales', activeGroupKey: 'sales', location: '/orders'), isTrue);
    expect(state.isOpen('reports', activeGroupKey: 'sales', location: '/orders'), isFalse);
  });

  test('closing the active group sticks only on that location', () {
    final closed = const NavState().toggled('sales', activeGroupKey: 'sales', location: '/orders');
    expect(closed.isOpen('sales', activeGroupKey: 'sales', location: '/orders'), isFalse);
    expect(closed.isOpen('sales', activeGroupKey: 'sales', location: '/customers'), isTrue);
    expect(closed.expanded, isEmpty);
  });

  test('toggle saves expanded groups, sorted', () {
    final state = const NavState()
        .toggled('system', activeGroupKey: null, location: '/')
        .toggled('reports', activeGroupKey: null, location: '/')
        .withRailCollapsed(true);
    expect(state.toPreference(), {
      'expanded': ['reports', 'system'],
      'collapsed': true,
    });
  });

  test('saved keys are whitelisted against the menu config', () {
    final state = NavState.fromPreference({
      'expanded': ['sales', 'admin-hack', 42],
      'collapsed': true,
    }, allowedGroups: allowed);
    expect(state.expanded, {'sales'});
    expect(state.railCollapsed, isTrue);
  });

  test('malformed saved value falls back to defaults', () {
    expect(NavState.fromPreference({'expanded': 'sales'}, allowedGroups: allowed).expanded, isEmpty);
  });
}
