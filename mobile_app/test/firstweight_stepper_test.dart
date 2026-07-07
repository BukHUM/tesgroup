import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/firstweight/firstweight_stepper.dart';

void main() {
  testWidgets('stepper highlights step 2 when route done', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: FirstWeightStepper(
            isSetPosition: false,
            routeDone: true,
            hospitalDone: false,
            saveDone: false,
          ),
        ),
      ),
    );

    expect(find.text('ขั้นตอนที่ 2 จาก 3'), findsOneWidget);
    expect(find.byIcon(Icons.alt_route_rounded), findsNothing);
    expect(find.byIcon(Icons.check), findsOneWidget);
    expect(find.byIcon(Icons.local_hospital_outlined), findsOneWidget);
  });

  testWidgets('stepper step 3 is scan qr', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: FirstWeightStepper(
            isSetPosition: false,
            routeDone: true,
            hospitalDone: true,
            saveDone: false,
          ),
        ),
      ),
    );

    expect(find.text('สแกน QR'), findsOneWidget);
    expect(find.byIcon(Icons.qr_code_scanner_rounded), findsOneWidget);
  });

  testWidgets('stepper shows all complete state', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: FirstWeightStepper(
            isSetPosition: false,
            routeDone: true,
            hospitalDone: true,
            saveDone: true,
          ),
        ),
      ),
    );

    expect(find.text('ครบทุกขั้นตอนแล้ว'), findsOneWidget);
    expect(find.byIcon(Icons.check), findsNWidgets(3));
  });

  testWidgets('stepper animates when advancing to next step', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: FirstWeightStepper(
            isSetPosition: false,
            routeDone: false,
            hospitalDone: false,
            saveDone: false,
          ),
        ),
      ),
    );

    expect(find.byIcon(Icons.alt_route_rounded), findsOneWidget);

    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: FirstWeightStepper(
            isSetPosition: false,
            routeDone: true,
            hospitalDone: false,
            saveDone: false,
          ),
        ),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 420));

    expect(find.text('ขั้นตอนที่ 2 จาก 3'), findsOneWidget);
    expect(find.byIcon(Icons.check), findsOneWidget);
  });
}
