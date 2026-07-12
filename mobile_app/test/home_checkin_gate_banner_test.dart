import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/home/home1.dart';
import 'package:flutterapp/theme/app_theme.dart';

void main() {
  testWidgets('MyHome shows check-in gate banner when menu is locked', (
    tester,
  ) async {
    final userinfo = <String, dynamic>{
      'needs_checkin_gate': 1,
      'checkin_diff_hh': '20',
      'checkin_stale_hours': 4,
      'checkin_gate_mode': 'last_active_hours',
      'full_name': 'Tester',
    };

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: MyHome(userinfo: userinfo),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(
      find.text('กรุณาสแกนบัตรพนักงานเพื่อทำงานต่อ'),
      findsOneWidget,
    );
    expect(find.textContaining('20 ชม.'), findsOneWidget);
    expect(find.textContaining('4 ชม.'), findsOneWidget);
    expect(
      find.textContaining('สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ'),
      findsWidgets,
    );
    // When check-in gate locks the menu, the collection list entry is hidden.
    expect(find.textContaining('รวมรายการเก็บขนมูลฝอย'), findsNothing);
    expect(find.text('รายการเก็บขน'), findsNothing);
  });
}
