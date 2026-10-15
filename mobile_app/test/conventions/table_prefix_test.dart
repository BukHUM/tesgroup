import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/core/config/project.dart';
import 'package:{{PACKAGE_NAME}}/core/data/app_database.dart';

/// AGENTS.md rule 5: every app table in the on-device database has the project prefix.
void main() {
  test('project prefix is configured', () {
    expect(Project.tablePrefix, isNot(contains('{{')), reason: 'Replace {{TABLE_PREFIX}} (AGENTS.md §0)');
    expect(Project.tablePrefix, matches(RegExp(r'^[a-z][a-z0-9]*_$')), reason: 'e.g. crm_');
  });

  test('every app table starts with the prefix', () async {
    final database = AppDatabase(NativeDatabase.memory());
    addTearDown(database.close);

    final rows = await database.customSelect("SELECT name FROM sqlite_master WHERE type = 'table'").get();
    final tables = rows.map((row) => row.read<String>('name')).toList();
    expect(tables, isNotEmpty);

    final offenders = tables.where((name) {
      final isEngine = name.startsWith(Project.engineTablePrefix) || Project.engineTables.contains(name);
      return !isEngine && !name.startsWith(Project.tablePrefix);
    }).toList();
    expect(offenders, isEmpty, reason: 'Tables without "${Project.tablePrefix}": $offenders');
  });
}
