import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:{{PACKAGE_NAME}}/core/auth/token_store.dart';
import 'package:{{PACKAGE_NAME}}/core/logging/app_log.dart';
import 'package:{{PACKAGE_NAME}}/core/network/api_client.dart';
import 'package:{{PACKAGE_NAME}}/core/network/api_error.dart';
import 'package:{{PACKAGE_NAME}}/core/preferences/user_preferences.dart';

/// The signed-in user as returned by `GET /api/v1/me`. Abilities only hide UI —
/// the server enforces every permission (`.ai/rules/30-security.md` M3).
@immutable
class CurrentUser {
  const CurrentUser({required this.publicId, required this.name, required this.email, this.abilities = const {}});

  final String publicId;
  final String name;
  final String email;
  final Set<String> abilities;

  bool can(String ability) => abilities.contains(ability);

  /// Avatar initials: first letter of the first two words; Thai leading vowels are skipped
  /// ("ใจดี" → "จ"). Latin letters are upper-cased.
  String get initials {
    final words = name.trim().split(RegExp(r'\s+')).where((word) => word.isNotEmpty).take(2);
    return words.map(_firstLetter).join().toUpperCase();
  }

  static const Set<String> _thaiLeadingVowels = {'เ', 'แ', 'โ', 'ใ', 'ไ'};

  static String _firstLetter(String word) {
    for (final rune in word.runes) {
      final letter = String.fromCharCode(rune);
      if (!_thaiLeadingVowels.contains(letter)) return letter;
    }
    return word.isEmpty ? '' : String.fromCharCode(word.runes.first);
  }
}

/// Session state: `null` = guest. Router guards and the user menu watch this provider.
class SessionNotifier extends Notifier<CurrentUser?> {
  @override
  CurrentUser? build() => null;

  Future<void> signIn(CurrentUser user, String accessToken) async {
    await ref.read(tokenStoreProvider).write(accessToken);
    state = user;
    AppLog.security('login.success', userPublicId: user.publicId);
  }

  /// User-initiated logout: revoke on the server (best effort), then clear everything locally.
  Future<void> signOut() async {
    final user = state;
    await ref.read(userPreferencesProvider).value?.flush(); // save while the token is still valid
    try {
      await ref.read(apiClientProvider).send('DELETE', 'auth/token');
    } on ApiError catch (error) {
      AppLog.warning('Token revoke failed: ${error.runtimeType}');
    }
    await _clearLocal();
    AppLog.security('logout', userPublicId: user?.publicId);
  }

  /// The server answered 401: the token is no longer valid.
  Future<void> expire() async {
    final user = state;
    await _clearLocal();
    AppLog.security('session.expired', userPublicId: user?.publicId);
  }

  Future<void> _clearLocal() async {
    await ref.read(tokenStoreProvider).clear();
    for (final clean in ref.read(logoutCleanupProvider)) {
      await clean();
    }
    state = null;
  }
}

final sessionProvider = NotifierProvider<SessionNotifier, CurrentUser?>(SessionNotifier.new);

/// Deletes user-scoped data on logout (`.ai/rules/30-security.md` M9): add one entry per feature
/// that caches user data, e.g. `() => ref.read(appDatabaseProvider).orderDao.deleteAll()`.
/// Per-user UI preferences are kept on purpose: they are keyed by user id, contain no personal
/// data, and must be restored after re-login (AGENTS.md rule 14).
final logoutCleanupProvider = Provider<List<Future<void> Function()>>((ref) => const []);
