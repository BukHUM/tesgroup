import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:{{PACKAGE_NAME}}/core/auth/session.dart';
import 'package:{{PACKAGE_NAME}}/core/logging/app_log.dart';
import 'package:{{PACKAGE_NAME}}/core/preferences/preference_store.dart';

/// Preferences of the signed-in user, loaded once per session and saved with a debounce.
/// A different user gets a different instance — values are never shared between users.
class UserPreferences {
  UserPreferences(this._store, this.userPublicId, Map<String, Object?> initial, {this.debounce = const Duration(milliseconds: 500)})
    : _values = Map.of(initial);

  final PreferenceStore _store;
  final String userPublicId;
  final Duration debounce;
  final Map<String, Object?> _values;
  final Map<String, Timer> _pending = {};

  Object? read(String name) => _values[name];

  /// Updates memory now; persists after [debounce] (one save per name).
  void write(String name, Object? value) {
    _values[name] = value;
    _pending.remove(name)?.cancel();
    _pending[name] = Timer(debounce, () => unawaited(_save(name)));
  }

  /// Saves pending changes immediately (called when the session ends).
  Future<void> flush() async {
    final names = _pending.keys.toList();
    for (final name in names) {
      _pending.remove(name)?.cancel();
      await _save(name);
    }
  }

  Future<void> _save(String name) async {
    _pending.remove(name);
    try {
      await _store.save(userPublicId, name, _values[name]);
    } on Exception catch (error, stack) {
      AppLog.error('Saving preference "$name" failed', error, stack, name: 'preferences');
    }
  }
}

/// `null` for guests. Rebuilds only when the signed-in user changes (no duplicate loads).
final userPreferencesProvider = FutureProvider<UserPreferences?>((ref) async {
  final userId = ref.watch(sessionProvider.select((user) => user?.publicId));
  if (userId == null) return null;
  final store = ref.watch(preferenceStoreProvider);
  final preferences = UserPreferences(store, userId, await store.load(userId));
  ref.onDispose(() => unawaited(preferences.flush()));
  return preferences;
});
