import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/home/home_drawer_ui.dart';

void main() {
  testWidgets('profile bottom sheet is draggable and scrollable', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) {
            return Scaffold(
              body: Center(
                child: ElevatedButton(
                  onPressed: () => showHomeProfileBottomSheet(context, {
                    'first_name': 'ทดสอบ',
                    'last_name': 'ระบบ',
                    'user_code': 'EMP001',
                    'position_name': 'พนักงานขับรถ',
                    'work_route_labels': 'สาย 1\nสาย 2\nสาย 3',
                    'email': 'test@example.com',
                    'phone': '0812345678',
                  }),
                  child: const Text('open'),
                ),
              ),
            );
          },
        ),
      ),
    );

    await tester.tap(find.text('open'));
    await tester.pumpAndSettle();

    expect(find.byType(DraggableScrollableSheet), findsOneWidget);
    expect(find.text('โปรไฟล์'), findsOneWidget);
    expect(find.text('ทดสอบ'), findsOneWidget);
    expect(find.byType(SingleChildScrollView), findsOneWidget);
  });
}
