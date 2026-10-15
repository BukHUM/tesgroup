import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/core/data/app_database.dart';
import 'package:{{PACKAGE_NAME}}/core/diagnostics/query_monitor.dart';
import 'package:{{PACKAGE_NAME}}/core/preferences/preference_store.dart';
import 'package:{{PACKAGE_NAME}}/core/preferences/user_preferences.dart';

import '../support/data_assertions.dart';

void main() {
  late AppDatabase database;
  late QueryMonitor monitor;
  late LocalPreferenceStore store;

  setUp(() {
    monitor = QueryMonitor(logToConsole: false);
    database = AppDatabase(NativeDatabase.memory().interceptWith(monitor));
    store = LocalPreferenceStore(database);
  });
  tearDown(() => database.close());

  test('preferences are stored per user and never shared', () async {
    await store.save('user-a', 'sidebar', {'expanded': ['sales'], 'collapsed': false});
    await store.save('user-b', 'sidebar', {'expanded': <String>[], 'collapsed': true});

    expect(await store.load('user-a'), {
      'sidebar': {'expanded': ['sales'], 'collapsed': false},
    });
    expect((await store.load('user-b'))['sidebar'], {'expanded': <String>[], 'collapsed': true});
    expect(await store.load('user-c'), isEmpty);
  });

  test('saving the same name updates the row (unique user_id + name)', () async {
    await store.save('user-a', 'panels', ['settings.integrations.line']);
    await store.save('user-a', 'panels', <String>[]);
    expect((await store.load('user-a'))['panels'], isEmpty);
    expect(await database.select(database.userPreferenceEntries).get(), hasLength(1));
  });

  test('loading is one query (no N+1, no duplicates)', () async {
    await store.save('user-a', 'sidebar', {'expanded': <String>[], 'collapsed': false});
    await store.save('user-a', 'panels', <String>[]);
    monitor.reset();
    await store.load('user-a');
    monitor
      ..assertNoDuplicateQueries()
      ..assertQueryCountAtMost(1);
  });

  test('UserPreferences debounces writes', () async {
    final preferences = UserPreferences(store, 'user-a', const {}, debounce: const Duration(milliseconds: 10));
    preferences
      ..write('sidebar', {'expanded': ['a'], 'collapsed': false})
      ..write('sidebar', {'expanded': ['b'], 'collapsed': false});
    await Future<void>.delayed(const Duration(milliseconds: 50));
    expect((await store.load('user-a'))['sidebar'], {'expanded': ['b'], 'collapsed': false});
  });
}
