import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:flutterapp/main.dart' as app;

/// C.12 smoke on device/emulator (boot + login UI).
///
/// Full flow (login → list → empscan → signature) needs credentials:
/// `flutter test integration_test/mobile_collection_smoke_test.dart -d emulator-5554`
/// `--dart-define=MOBILE_TEST_USER=... --dart-define=MOBILE_TEST_PASS=...`
void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('C.12 step 1: app boots to login', (tester) async {
    app.main();
    await tester.pump();
    await tester.pumpAndSettle(const Duration(seconds: 5));
    expect(find.textContaining('เข้าสู่ระบบ'), findsWidgets);
    expect(find.byType(TextFormField), findsNWidgets(2));
  });

  testWidgets('C.12 step 2: optional login when dart-define set', (tester) async {
    const user = String.fromEnvironment('MOBILE_TEST_USER');
    const pass = String.fromEnvironment('MOBILE_TEST_PASS');
    if (user.isEmpty || pass.isEmpty) {
      return;
    }

    app.main();
    await tester.pumpAndSettle(const Duration(seconds: 5));

    final fields = find.byType(TextFormField);
    await tester.enterText(fields.at(0), user);
    await tester.enterText(fields.at(1), pass);
    await tester.pump();

    final loginBtn = find.textContaining('เข้าสู่ระบบ');
    await tester.tap(loginBtn.last);
    await tester.pump();
    await tester.pumpAndSettle(const Duration(seconds: 15));

    // Home hub should expose collection menu after successful login.
    expect(
      find.textContaining('เก็บขนสิ่งปฏิกูล'),
      findsWidgets,
    );
  });
}
