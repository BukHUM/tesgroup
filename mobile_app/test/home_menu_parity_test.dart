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

    // Primary actions (same Thai copy as old_version home, modulo newlines in one label).
    expect(find.textContaining('รายการเก็บขนมูลฝอย'), findsWidgets);
    expect(find.textContaining('โรงพยาบาล'), findsWidgets);
    expect(find.textContaining('รายการส่งมูลฝอย'), findsWidgets);
    expect(find.textContaining('โรงงานเผา'), findsWidgets);
    expect(
      find.textContaining('สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ'),
      findsWidgets,
    );
    expect(find.textContaining('ร้องขอเปลี่ยนข้อมูลถัง'), findsWidgets);
    expect(find.textContaining('เก็บน้ำหนักถังครั้งแรก'), findsWidgets);

    // Logout moved to end drawer (hamburger).
    await tester.tap(find.byIcon(Icons.menu_rounded));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.textContaining('ออกจากระบบ'), findsWidgets);
    expect(find.textContaining('โปรไฟล์'), findsWidgets);

    // New home: dashboard cards (not in legacy) — ensure present for regression guard.
    expect(find.textContaining('สรุปรายการตามวันที่เอกสาร'), findsWidgets);

    expect(find.textContaining('TES Group'), findsWidgets);
  });
}
