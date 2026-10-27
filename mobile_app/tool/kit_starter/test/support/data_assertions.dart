import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/core/diagnostics/query_monitor.dart';
import 'package:{{PACKAGE_NAME}}/core/diagnostics/request_monitor.dart';

/// Query assertions for list screens and repositories (`.ai/rules/80-testing.md`).
extension QueryAssertions on QueryMonitor {
  void assertNoDuplicateQueries() => expect(duplicates, isEmpty, reason: 'Duplicate SQL in one load');

  void assertQueryCountAtMost(int max) =>
      expect(statements.length, lessThanOrEqualTo(max), reason: 'Too many queries:\n${statements.join('\n')}');
}

extension RequestAssertions on RequestMonitor {
  void assertNoDuplicateRequests() => expect(duplicates, isEmpty, reason: 'Duplicate requests in one load');

  void assertRequestCountAtMost(int max) =>
      expect(requests.length, lessThanOrEqualTo(max), reason: 'Too many requests:\n${requests.join('\n')}');
}
