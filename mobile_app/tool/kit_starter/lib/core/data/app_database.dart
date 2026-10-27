import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'package:{{PACKAGE_NAME}}/core/diagnostics/query_monitor.dart';

part 'app_database.g.dart';

/// Per-user UI preferences (sidebar, panels) when the app has no backend, or as an offline
/// copy. Same table name as the backend kits: `{prefix}user_preferences`.
@DataClassName('UserPreferenceRow')
class UserPreferenceEntries extends Table {
  @override
  String get tableName => '{{TABLE_PREFIX}}user_preferences';

  IntColumn get id => integer().autoIncrement()();

  /// Public id (ULID) of the signed-in user — never the local id of another table.
  TextColumn get userId => text().withLength(min: 1, max: 64)();

  /// Preference name: `sidebar`, `panels`.
  TextColumn get name => text().withLength(min: 1, max: 50)();

  /// JSON-encoded value.
  TextColumn get value => text()();

  DateTimeColumn get updatedAt => dateTime()();

  @override
  List<Set<Column<Object>>> get uniqueKeys => [
    {userId, name},
  ];
}

/// The single on-device database (`.ai/rules/20-data.md`). Features add their tables here.
@DriftDatabase(tables: [UserPreferenceEntries])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? driftDatabase(name: 'app'));

  @override
  int get schemaVersion => 1;

  @override
  MigrationStrategy get migration => MigrationStrategy(
    onCreate: (migrator) => migrator.createAll(),
    // onUpgrade: generated step-by-step helpers from `dart run drift_dev make-migrations`.
    beforeOpen: (details) async {
      await customStatement('PRAGMA foreign_keys = ON');
    },
  );
}

/// Debug/profile builds wrap the executor with [QueryMonitor] (duplicate + slow query log).
final queryMonitorProvider = Provider<QueryMonitor>((ref) => QueryMonitor());

final appDatabaseProvider = Provider<AppDatabase>((ref) {
  final executor = driftDatabase(name: 'app');
  final database = AppDatabase(
    kReleaseMode ? executor : executor.interceptWith(ref.watch(queryMonitorProvider)),
  );
  ref.onDispose(database.close);
  return database;
});
