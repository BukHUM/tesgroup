import 'package:another_flushbar/flushbar.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_user_alert.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('resolveDialogContext returns null without widget tree', () {
    expect(AppUserAlert.resolveDialogContext(null), isNull);
  });

  test('error and info banner durations are defined', () {
    expect(AppUserAlert.errorBannerSeconds, greaterThan(0));
    expect(AppUserAlert.infoBannerSeconds, greaterThan(0));
    expect(AppUserAlert.toastBannerSeconds, greaterThan(0));
  });

  testWidgets('showBanner shows alert sheet with ตกลง', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Builder(
          builder: (context) {
            return Scaffold(
              body: Center(
                child: TextButton(
                  onPressed: () {
                    AppUserAlert.showBanner(
                      context,
                      'สแกนถังไม่สำเร็จ',
                      'ถังนี้อยู่บนรถอื่นแล้ว',
                      isError: true,
                    );
                  },
                  child: const Text('show'),
                ),
              ),
            );
          },
        ),
      ),
    );

    await tester.tap(find.text('show'));
    await tester.pumpAndSettle();

    expect(find.byType(Flushbar), findsNothing);
    expect(find.text('สแกนถังไม่สำเร็จ'), findsOneWidget);
    expect(find.text('ถังนี้อยู่บนรถอื่นแล้ว'), findsOneWidget);
    expect(find.text('ตกลง'), findsOneWidget);

    await tester.tap(find.text('ตกลง'));
    await tester.pumpAndSettle();
  });

  testWidgets('toast shows alert sheet with success tone', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Builder(
          builder: (context) {
            return Scaffold(
              body: Center(
                child: TextButton(
                  onPressed: () {
                    AppUserAlert.toast(
                      context,
                      'คัดลอกแล้ว',
                      title: 'คัดลอก',
                      tone: AppUserAlertTone.success,
                    );
                  },
                  child: const Text('toast'),
                ),
              ),
            );
          },
        ),
      ),
    );

    await tester.tap(find.text('toast'));
    await tester.pumpAndSettle();

    expect(find.byType(Flushbar), findsNothing);
    expect(find.text('คัดลอก'), findsOneWidget);
    expect(find.text('คัดลอกแล้ว'), findsOneWidget);
    expect(find.text('ตกลง'), findsOneWidget);

    await tester.tap(find.text('ตกลง'));
    await tester.pumpAndSettle();
  });

  testWidgets('showProgressBanner still uses Flushbar', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Builder(
          builder: (context) {
            return Scaffold(
              body: Center(
                child: TextButton(
                  onPressed: () {
                    AppUserAlert.showProgressBanner(
                      context,
                      'GPS',
                      'กำลังค้นหาพิกัด...',
                      durationSeconds: 2,
                    );
                  },
                  child: const Text('progress'),
                ),
              ),
            );
          },
        ),
      ),
    );

    await tester.tap(find.text('progress'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));

    final flushbar = tester.widget<Flushbar>(find.byType(Flushbar));
    expect(flushbar.flushbarPosition, FlushbarPosition.BOTTOM);
    expect(find.text('GPS'), findsOneWidget);

    await tester.pump(const Duration(seconds: 3));
  });

  testWidgets('success title shows สำเร็จ pill even when isError defaults true', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Builder(
          builder: (context) {
            return Scaffold(
              body: Center(
                child: TextButton(
                  onPressed: () {
                    AppUserAlert.showAlert(
                      context,
                      'สำเร็จ',
                      'ลบพนักงานออกจากรายการสแกนแล้ว',
                    );
                  },
                  child: const Text('show'),
                ),
              ),
            );
          },
        ),
      ),
    );

    await tester.tap(find.text('show'));
    await tester.pumpAndSettle();

    expect(find.text('สำเร็จ'), findsWidgets);
    expect(find.text('ไม่สำเร็จ'), findsNothing);
    expect(find.text('ลบพนักงานออกจากรายการสแกนแล้ว'), findsOneWidget);
  });
}
