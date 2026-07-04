import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hospital_work_stepper.dart';

void main() {
  test('unload step done when tankhos meets qty', () {
    final parameters = HospitalsModel(tankhos: '2', qty: '2');
    expect(HospitalWorkStepper.unloadDone(parameters), isTrue);
  });

  test('weigh step done when sumwg positive', () {
    final emp = ResultTransectionEMP(sumwg: 12.5);
    expect(HospitalWorkStepper.weighDone(emp, 0), isTrue);
  });

  test('weigh step done when tank rows exist', () {
    final emp = ResultTransectionEMP();
    expect(HospitalWorkStepper.weighDone(emp, 2), isTrue);
  });

  testWidgets('shows semantic step icons', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: HospitalWorkStepper(
            parameters: HospitalsModel(),
            emp: ResultTransectionEMP(),
            weighedTankCount: 0,
          ),
        ),
      ),
    );

    expect(find.byIcon(Icons.move_down_rounded), findsOneWidget);
    expect(find.byIcon(Icons.scale_rounded), findsOneWidget);
    expect(find.byIcon(Icons.photo_camera_outlined), findsOneWidget);
    expect(find.byIcon(Icons.pin_outlined), findsOneWidget);
    expect(find.byIcon(Icons.circle), findsNothing);
  });
}
