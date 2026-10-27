import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:{{PACKAGE_NAME}}/core/data/app_database.dart';
import 'package:{{PACKAGE_NAME}}/core/network/api_client.dart';

/// Where per-user UI preferences are kept (AGENTS.md rule 14). Two real implementations:
/// [RemotePreferenceStore] when a backend exists, [LocalPreferenceStore] otherwise.
abstract interface class PreferenceStore {
  /// All preferences of one user, loaded once per session.
  Future<Map<String, Object?>> load(String userPublicId);

  Future<void> save(String userPublicId, String name, Object? value);
}

/// On-device store: `{prefix}user_preferences`, unique (user_id, name).
class LocalPreferenceStore implements PreferenceStore {
  LocalPreferenceStore(this._database);

  final AppDatabase _database;

  @override
  Future<Map<String, Object?>> load(String userPublicId) async {
    final table = _database.userPreferenceEntries;
    final rows = await (_database.select(table)..where((row) => row.userId.equals(userPublicId))).get();
    return {for (final row in rows) row.name: jsonDecode(row.value)};
  }

  @override
  Future<void> save(String userPublicId, String name, Object? value) async {
    final table = _database.userPreferenceEntries;
    final encoded = jsonEncode(value);
    final now = DateTime.now().toUtc();
    await _database
        .into(table)
        .insert(
          UserPreferenceEntriesCompanion.insert(userId: userPublicId, name: name, value: encoded, updatedAt: now),
          onConflict: DoUpdate(
            (_) => UserPreferenceEntriesCompanion(value: Value(encoded), updatedAt: Value(now)),
            target: [table.userId, table.name],
          ),
        );
  }
}

/// Backend store — contract shared with the backend kit:
/// `GET me/preferences` → `{"data": {"sidebar": {...}, "panels": [...]}}`,
/// `PATCH me/preferences/{name}` with `{"value": ...}`. The server scopes it to the token's user,
/// so [userPublicId] is not sent.
class RemotePreferenceStore implements PreferenceStore {
  RemotePreferenceStore(this._client);

  final ApiClient _client;

  @override
  Future<Map<String, Object?>> load(String userPublicId) async {
    final body = await _client.get('me/preferences');
    if (body case {'data': final Map<String, Object?> data}) return data;
    throw const FormatException('Invalid preferences response');
  }

  @override
  Future<void> save(String userPublicId, String name, Object? value) async {
    await _client.send('PATCH', 'me/preferences/$name', body: {'value': value});
  }
}

/// Default: local. With a backend, override in `bootstrap.dart`:
/// `preferenceStoreProvider.overrideWith((ref) => RemotePreferenceStore(ref.watch(apiClientProvider)))`.
final preferenceStoreProvider = Provider<PreferenceStore>(
  (ref) => LocalPreferenceStore(ref.watch(appDatabaseProvider)),
);
