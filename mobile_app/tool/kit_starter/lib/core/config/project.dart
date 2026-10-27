/// Project-wide conventions (AGENTS.md §0). Edit once per project.
abstract final class Project {
  /// Prefix of every app-owned table in the on-device database (AGENTS.md rule 5).
  /// Must match the literal `tableName` of every drift table.
  static const String tablePrefix = '{{TABLE_PREFIX}}';

  /// Tables created by SQLite or the platform; they keep their own names.
  static const String engineTablePrefix = 'sqlite_';
  static const Set<String> engineTables = {'android_metadata'};
}
