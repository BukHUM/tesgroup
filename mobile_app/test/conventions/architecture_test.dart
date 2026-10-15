import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// Source scan of lib/ for rules a linter cannot express (`.ai/rules/80-testing.md`).
void main() {
  final packageName = RegExp(r'^name:\s*(\S+)', multiLine: true).firstMatch(File('pubspec.yaml').readAsStringSync())![1]!;
  final files = Directory('lib')
      .listSync(recursive: true)
      .whereType<File>()
      .where((file) => file.path.endsWith('.dart'))
      .where((file) => !file.path.endsWith('.g.dart') && !file.path.contains('app_localizations'))
      .toList();

  String path(File file) => file.path.replaceAll(r'\', '/');

  /// Fails with every file:line that matches [pattern], except files whose path starts with [allowedIn].
  void forbid(String rule, RegExp pattern, {List<String> allowedIn = const [], RegExp? allowedPaths}) {
    final hits = <String>[];
    for (final file in files) {
      final filePath = path(file);
      if (allowedIn.any(filePath.startsWith) || (allowedPaths?.hasMatch(filePath) ?? false)) continue;
      final lines = file.readAsLinesSync();
      for (var i = 0; i < lines.length; i++) {
        final line = lines[i].trimLeft();
        if (line.startsWith('//')) continue; // comments may mention forbidden things
        if (pattern.hasMatch(lines[i])) hits.add('$filePath:${i + 1}: ${lines[i].trim()}');
      }
    }
    expect(hits, isEmpty, reason: '$rule\n${hits.join('\n')}');
  }

  test('lib/ has Dart files', () => expect(files, isNotEmpty));

  test('rule 18: standalone design packages only', () {
    forbid('Use package:material_ui / cupertino_ui', RegExp(r"package:flutter/(material|cupertino)\.dart"));
  });

  test('no print / debugPrint', () => forbid('Use AppLog', RegExp(r'\b(print|debugPrint)\(')));

  test('dart-define read only in AppConfig', () {
    forbid('Use AppConfig', RegExp(r'\b(String|bool|int)\.fromEnvironment\('), allowedIn: ['lib/core/config/app_config.dart']);
  });

  test('dates formatted only in lib/core/formatting', () {
    forbid('Use ThaiDate / ApiDate', RegExp(r'\bDateFormat\(|toIso8601String\('), allowedIn: ['lib/core/formatting/']);
  });

  test('colours only from tokens', () {
    forbid('Use AppColors / theme', RegExp(r'\bColor\(0x'), allowedIn: ['lib/ui/theme/']);
    forbid('No Colors.* palette', RegExp(r'\bColors\.'), allowedIn: ['lib/ui/theme/']);
  });

  test('rule 11: focus border is defined only by the theme and the kit', () {
    forbid('Ring focus only', RegExp(r'\bfocusedBorder\s*:'), allowedIn: ['lib/ui/theme/', 'lib/ui/kit/']);
  });

  test('network and database access stay in the data layer', () {
    forbid('dio only in core/network and features/*/data', RegExp(r"package:dio/"),
        allowedPaths: RegExp(r'^lib/(core/(network|diagnostics)|features/[^/]+/data)/'));
    forbid('drift only in core/data, core/preferences and features/*/data', RegExp(r"package:drift/"),
        allowedPaths: RegExp(r'^lib/(core/(data|preferences|diagnostics)|features/[^/]+/data)/'));
  });

  test('one icon set, imported in one file', () {
    forbid('Use AppIcons', RegExp(r"package:lucide_icons_flutter/"), allowedIn: ['lib/ui/icons/app_icons.dart']);
    forbid('No Material Icons', RegExp(r'\bIcons\.'));
  });

  test('security: TLS, cleartext, secrets', () {
    forbid('Never accept bad certificates', RegExp(r'badCertificateCallback'));
    forbid('https only', RegExp(r"""['"]http://"""));
    forbid('No secrets in the app', RegExp(r'sk_live_|-----BEGIN [A-Z ]*PRIVATE KEY'));
  });

  test('no emoji in UI code', () {
    forbid('No emoji (rule 10)', RegExp(r'[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}]', unicode: true));
  });

  test("no imports of other packages' src/", () {
    forbid('Upgrade-safe (rule 4)', RegExp("import 'package:(?!$packageName/)[^/']+/src/"));
  });

  test('no centered fixed-width screen bodies (rule 17)', () {
    forbid('Limit widths on elements, not screens', RegExp(r'Center\(\s*child:\s*ConstrainedBox\('));
  });
}
