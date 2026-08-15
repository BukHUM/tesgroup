import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/printpos/receipt_print_nav.dart';

void main() {
  testWidgets('confirmPrintSlipChoice offers print and skip', (tester) async {
    late BuildContext captured;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) {
            captured = context;
            return const Scaffold(body: SizedBox.shrink());
          },
        ),
      ),
    );

    final future = confirmPrintSlipChoice(captured);
    await tester.pumpAndSettle();

    expect(find.text('พิมพ์สลิป?'), findsOneWidget);
    expect(find.text('พิมพ์สลิป'), findsOneWidget);
    expect(find.text('ไม่พิมพ์สลิป'), findsOneWidget);

    await tester.tap(find.text('พิมพ์สลิป'));
    await tester.pumpAndSettle();
    expect(await future, isTrue);
  });

  testWidgets('confirmPrintSlipChoice skip returns false', (tester) async {
    late BuildContext captured;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) {
            captured = context;
            return const Scaffold(body: SizedBox.shrink());
          },
        ),
      ),
    );

    final future = confirmPrintSlipChoice(captured);
    await tester.pumpAndSettle();
    await tester.tap(find.text('ไม่พิมพ์สลิป'));
    await tester.pumpAndSettle();
    expect(await future, isFalse);
  });
}
