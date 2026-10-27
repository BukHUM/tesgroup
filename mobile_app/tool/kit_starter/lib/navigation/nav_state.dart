import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:{{PACKAGE_NAME}}/core/preferences/user_preferences.dart';
import 'package:{{PACKAGE_NAME}}/navigation/nav_config.dart';

/// Sidebar state (AGENTS.md rule 14). Persisted shape (preference `sidebar`):
/// `{"expanded": ["sales"], "collapsed": false}`.
@immutable
class NavState {
  const NavState({this.expanded = const {}, this.railCollapsed = false, this.closedActive});

  /// Restores saved state, keeping only keys that exist in [allowedGroups] (whitelist).
  factory NavState.fromPreference(Object? saved, {required Set<String> allowedGroups}) {
    if (saved case {'expanded': final List<Object?> expanded, 'collapsed': final bool collapsed}) {
      return NavState(
        expanded: expanded.whereType<String>().where(allowedGroups.contains).toSet(),
        railCollapsed: collapsed,
      );
    }
    return const NavState(); // default: every group collapsed, full sidebar
  }

  /// Groups the user opened (saved per user).
  final Set<String> expanded;

  /// ≥ 1024 px: icon rail instead of the full sidebar (saved per user).
  final bool railCollapsed;

  /// The active group the user closed, valid only on that exact location (not saved).
  final ({String group, String location})? closedActive;

  /// Open = saved as expanded, or it contains the current location (unless the user closed it here).
  bool isOpen(String groupKey, {required String? activeGroupKey, required String location}) {
    if (expanded.contains(groupKey)) return true;
    if (groupKey != activeGroupKey) return false;
    return closedActive != (group: groupKey, location: location);
  }

  NavState toggled(String groupKey, {required String? activeGroupKey, required String location}) {
    if (isOpen(groupKey, activeGroupKey: activeGroupKey, location: location)) {
      return NavState(
        expanded: {...expanded}..remove(groupKey),
        railCollapsed: railCollapsed,
        closedActive: groupKey == activeGroupKey ? (group: groupKey, location: location) : closedActive,
      );
    }
    return NavState(
      expanded: {...expanded, groupKey},
      railCollapsed: railCollapsed,
      closedActive: closedActive?.group == groupKey ? null : closedActive,
    );
  }

  NavState withRailCollapsed(bool value) =>
      NavState(expanded: expanded, railCollapsed: value, closedActive: closedActive);

  Map<String, Object?> toPreference() => {
    'expanded': (expanded.toList()..sort()),
    'collapsed': railCollapsed,
  };
}

class NavController extends Notifier<NavState> {
  static const String preferenceName = 'sidebar';

  @override
  NavState build() {
    final preferences = ref.watch(userPreferencesProvider).value;
    return NavState.fromPreference(preferences?.read(preferenceName), allowedGroups: NavConfig.groupKeys);
  }

  void toggleGroup(String groupKey, {required String location}) {
    if (!NavConfig.groupKeys.contains(groupKey)) return;
    state = state.toggled(groupKey, activeGroupKey: NavConfig.groupFor(location)?.key, location: location);
    _save();
  }

  void toggleRail() {
    state = state.withRailCollapsed(!state.railCollapsed);
    _save();
  }

  void _save() => ref.read(userPreferencesProvider).value?.write(preferenceName, state.toPreference());
}

final navControllerProvider = NotifierProvider<NavController, NavState>(NavController.new);
