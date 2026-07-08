import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() async {
    TestWidgetsFlutterBinding.ensureInitialized();
    SharedPreferences.setMockInitialValues({});
  });

  testWidgets('Login form shows required fields and submit', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: const Login(),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.text('WTMS'), findsOneWidget);
    expect(find.text('E-Manifest System'), findsOneWidget);
    expect(find.text('นโยบายความเป็นส่วนตัว'), findsOneWidget);
    expect(
      find.textContaining('ด้วยเครื่องที่ลงทะเบียน'),
      findsOneWidget,
    );
    expect(find.textContaining('ล็อกอินด้วยชื่อผู้ใช้'), findsOneWidget);

    await tester.tap(find.textContaining('ล็อกอินด้วยชื่อผู้ใช้'));
    await tester.pumpAndSettle();

    expect(find.textContaining('อีเมล หรือ ไอดีพนักงาน'), findsWidgets);
    expect(find.textContaining('รหัสผ่าน'), findsWidgets);
    expect(find.textContaining('เข้าสู่ระบบ'), findsWidgets);

    // MobileConfigService schedules a 3s log flush timer — drain it before dispose.
    await tester.pump(const Duration(seconds: 4));
  });
}
