import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.component.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services_models.dart';

void main() {
  testWidgets('employee scan row keeps remove icon visible on narrow width', (
    tester,
  ) async {
    final comp = CheckInPrepareComponent();

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: Center(
            child: SizedBox(
              width: 320,
              child: Builder(
                builder: (context) {
                  return comp.dataTableCheckINEmployees(
                    [
                      MapDataLocalCheckIN(
                        fullname: 'Chrysoberyl Melodic Long Name',
                        checkin: '2026-07-12 12:44:00',
                        dataType: 'emp',
                        position: 'Administration',
                      ),
                    ],
                    context,
                  );
                },
              ),
            ),
          ),
        ),
      ),
    );

    expect(find.text('Chrysoberyl Melodic Long Name'), findsOneWidget);
    expect(find.byIcon(Icons.remove_circle_outline_rounded), findsOneWidget);

    final icon = tester.getRect(find.byIcon(Icons.remove_circle_outline_rounded));
    final name = tester.getRect(find.text('Chrysoberyl Melodic Long Name'));
    expect(icon.left, greaterThan(name.left));
    // กล่องกว้าง 320 และจัดกึ่งกลางจอทดสอบ — ปุ่มต้องอยู่ในกรอบนั้น
    expect(icon.right - name.left, lessThanOrEqualTo(320));
  });

  testWidgets('vehicle scan row pins remove icon to the right of content', (
    tester,
  ) async {
    final comp = CheckInPrepareComponent();

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: Center(
            child: SizedBox(
              width: 360,
              child: Builder(
                builder: (context) {
                  return comp.dataTableCheckINVehicle(
                    [
                      MapDataLocalCheckIN(
                        fullname: '51-5030',
                        checkin: '2026-07-12 12:19:00',
                        dataType: 'car',
                      ),
                    ],
                    context,
                  );
                },
              ),
            ),
          ),
        ),
      ),
    );

    final plate = tester.getRect(find.text('51-5030'));
    final icon = tester.getRect(find.byIcon(Icons.remove_circle_outline_rounded));
    expect(icon.left, greaterThan(plate.right - 1));
  });
}
