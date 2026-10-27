import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/home/home1.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// UX parity vs `old_version/home/home1.dart`: same primary menu copy and routes
/// (visuals differ — new app uses [AppTheme] + Prompt). Network calls from
/// [MyHome.initState] may fail offline; we only assert labels after layout.
void main() {
  testWidgets('MyHome exposes legacy primary menu labels', (tester) async {
    final userinfo = <String, dynamic>{
      'checkin_diff_hh': '0',
      'fullname': 'Tester',
    };

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: MyHome(userinfo: userinfo),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    // ชื่อเมนูหน้าแรกแบบใหม่ (docs/mockups/home-next-action) — ชื่อเดิมย้ายไปบรรทัดรอง
    expect(find.text('รายการเก็บขน'), findsWidgets);
    expect(find.text('ส่งโรงงานเผา'), findsWidgets);
    expect(find.textContaining('รายการส่งมูลฝอยไปโรงงานเผา'), findsWidgets);
    expect(find.text('สแกนเข้างาน'), findsWidgets);
    expect(find.text('ขอเปลี่ยนข้อมูลถัง'), findsWidgets);
    expect(find.text('ชั่งถังครั้งแรก'), findsWidgets);

    // Logout moved to end drawer (hamburger).
    await tester.tap(find.byIcon(Icons.menu_rounded));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.textContaining('ออกจากระบบ'), findsWidgets);
    expect(find.textContaining('โปรไฟล์'), findsWidgets);

    expect(find.textContaining('ระบบขนส่งมูลฝอยติดเชื้อ'), findsWidgets);
    expect(find.textContaining('WTMS'), findsWidgets);
  });
}
