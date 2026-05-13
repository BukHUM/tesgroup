import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:flutterapp/main.dart' as app;

/// Device / emulator smoke. Run:
/// `flutter test integration_test/app_boot_test.dart -d <device_id>`
void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('app boots to login', (tester) async {
    app.main();
    await tester.pump();
    await tester.pumpAndSettle(const Duration(seconds: 3));
    expect(find.textContaining('เข้าสู่ระบบ'), findsWidgets);
  });

  testWidgets('login screen shows id and password fields', (tester) async {
    app.main();
    await tester.pump();
    await tester.pumpAndSettle(const Duration(seconds: 3));
    expect(find.byType(TextFormField), findsNWidgets(2));
  });
}
