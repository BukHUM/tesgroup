import 'package:drift/drift.dart';

import 'package:{{PACKAGE_NAME}}/core/logging/app_log.dart';

/// Records every SQL statement run by drift (debug/profile builds and tests).
/// Logs duplicates and slow statements; tests assert on [statements].
///
/// Wire it with `executor.interceptWith(monitor)` (drift `QueryInterceptor` API).
class QueryMonitor extends QueryInterceptor {
  QueryMonitor({this.slowThreshold = const Duration(milliseconds: 50), this.logToConsole = true});

  final Duration slowThreshold;
  final bool logToConsole;
  final List<String> statements = [];

  /// Starts a new measurement window (e.g. before a screen load in a test).
  void reset() => statements.clear();

  /// Statements (SQL + arguments) that ran more than once since [reset].
  List<String> get duplicates {
    final seen = <String>{};
    return [for (final statement in statements) if (!seen.add(statement)) statement];
  }

  Future<T> _run<T>(String sql, List<Object?> args, Future<T> Function() operation) async {
    final key = '$sql | $args';
    if (logToConsole && statements.contains(key)) {
      AppLog.warning('Duplicate query: $sql', name: 'query');
    }
    statements.add(key);
    final watch = Stopwatch()..start();
    try {
      return await operation();
    } finally {
      if (logToConsole && watch.elapsed > slowThreshold) {
        AppLog.warning('Slow query (${watch.elapsedMilliseconds} ms): $sql', name: 'query');
      }
    }
  }

  @override
  Future<List<Map<String, Object?>>> runSelect(QueryExecutor executor, String statement, List<Object?> args) =>
      _run(statement, args, () => executor.runSelect(statement, args));

  @override
  Future<int> runInsert(QueryExecutor executor, String statement, List<Object?> args) =>
      _run(statement, args, () => executor.runInsert(statement, args));

  @override
  Future<int> runUpdate(QueryExecutor executor, String statement, List<Object?> args) =>
      _run(statement, args, () => executor.runUpdate(statement, args));

  @override
  Future<int> runDelete(QueryExecutor executor, String statement, List<Object?> args) =>
      _run(statement, args, () => executor.runDelete(statement, args));
}
