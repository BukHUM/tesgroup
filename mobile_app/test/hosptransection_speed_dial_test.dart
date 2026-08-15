import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/hosptransection_speed_dial.dart';

void main() {
  testWidgets('print FAB uses print icon and invokes callback', (tester) async {
    var pressed = false;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          floatingActionButton: HosptransectionSpeedDial(
            signCount: 2,
            onPrintDocuments: () async {
              pressed = true;
            },
          ),
        ),
      ),
    );

    expect(find.byIcon(Icons.print_rounded), findsOneWidget);
    expect(find.byIcon(Icons.menu), findsNothing);
    await tester.tap(find.byType(FloatingActionButton));
    await tester.pump();
    expect(pressed, isTrue);
  });

  testWidgets('print FAB hidden when signatures incomplete', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          floatingActionButton: HosptransectionSpeedDial(
            signCount: 1,
            onPrintDocuments: () async {},
          ),
        ),
      ),
    );

    expect(find.byType(FloatingActionButton), findsNothing);
  });
}
