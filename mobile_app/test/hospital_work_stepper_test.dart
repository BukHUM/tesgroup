import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hospital_work_stepper.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';

void main() {
  test('unload step done when tankhos meets planned qty', () {
    final parameters = HospitalsModel(
      tankhos: '2',
      qty: '2',
      transactionQty: '2',
    );
    expect(HospitalWorkStepper.unloadDone(parameters), isTrue);
  });

  test('unload step done after any drop when no planned qty', () {
    final parameters = HospitalsModel(
      tankhos: '2',
      qty: '15',
      transactionQty: '0',
    );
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

  testWidgets('bag mode order is weigh then photo then sign', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: HospitalWorkStepper(
            parameters: HospitalsModel(tankcar: 'N'),
            emp: ResultTransectionEMP(
              customerSignMode: MobileSignModes.modeSignature,
            ),
            weighedTankCount: 0,
          ),
        ),
      ),
    );

    expect(find.text('ชั่งถุง'), findsOneWidget);
    expect(find.text('ถ่ายรูป'), findsOneWidget);
    expect(find.text('ลงชื่อ'), findsOneWidget);
    expect(find.text('ลูกค้า/เจ้าหน้าที่'), findsOneWidget);
    expect(find.text('ไม่บังคับ'), findsNothing);
    expect(find.byIcon(Icons.move_down_rounded), findsNothing);

    final weigh = tester.getTopLeft(find.text('ชั่งถุง'));
    final photo = tester.getTopLeft(find.text('ถ่ายรูป'));
    final sign = tester.getTopLeft(find.text('ลงชื่อ'));
    expect(weigh.dx, lessThan(photo.dx));
    expect(photo.dx, lessThan(sign.dx));
  });
}
