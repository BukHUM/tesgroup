import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/collection/collection_cancel_reason_sheet.dart';

void main() {
  testWidgets(
    'cancel reason sheet keeps submit above Android nav bar (viewPadding)',
    (tester) async {
      const navBarHeight = 48.0;

      await tester.pumpWidget(
        MaterialApp(
          builder: (context, child) {
            final mq = MediaQuery.of(context);
            return MediaQuery(
              data: mq.copyWith(
                // Edge-to-edge: padding.bottom == 0 แต่ viewPadding ยังมีแถบนำทาง
                padding: mq.padding.copyWith(bottom: 0),
                viewPadding: mq.viewPadding.copyWith(bottom: navBarHeight),
              ),
              child: child!,
            );
          },
          home: Builder(
            builder: (context) {
              return Scaffold(
                body: TextButton(
                  onPressed: () => showCollectionCancelReasonSheet(context),
                  child: const Text('open'),
                ),
              );
            },
          ),
        ),
      );

      await tester.tap(find.text('open'));
      await tester.pumpAndSettle();

      final buttonBottom =
          tester.getBottomLeft(find.text('ส่งคำขอยกเลิก')).dy;
      final screenBottom = tester.view.physicalSize.height /
          tester.view.devicePixelRatio;

      expect(
        buttonBottom,
        lessThanOrEqualTo(screenBottom - navBarHeight),
        reason: 'ปุ่มส่งคำขอยกเลิกต้องอยู่เหนือแถบนำทาง Android',
      );
    },
  );
}
