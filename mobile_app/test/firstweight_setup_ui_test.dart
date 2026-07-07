import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/firstweight/firstweight.controller.dart';
import 'package:flutterapp/firstweight/firstweight_setup_ui.dart';

void main() {
  testWidgets('setup panel shows route then hospital fields', (tester) async {
    final contrl = FirstWeightController();

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: FirstWeightSetupPanel(
            contrl: contrl,
            setState: (_) {},
          ),
        ),
      ),
    );

    expect(find.textContaining('เลือกสายงาน'), findsWidgets);
    expect(find.textContaining('โรงพยาบาล (เจ้าของถัง)'), findsOneWidget);
    expect(find.text('เลือกสายงานก่อน'), findsOneWidget);
  });

  testWidgets('setup panel enables hospital after route selected', (tester) async {
    final contrl = FirstWeightController()
      ..host.onsiteid = '10'
      ..host.onsitename = 'สาย 01';

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: FirstWeightSetupPanel(
            contrl: contrl,
            setState: (_) {},
          ),
        ),
      ),
    );

    expect(find.text('แตะเพื่อเลือกโรงพยาบาล'), findsOneWidget);
    expect(find.text('เลือกสายงานก่อน'), findsNothing);
  });

  testWidgets('setup panel shows skip hospital option after route', (tester) async {
    final contrl = FirstWeightController()
      ..host.onsiteid = '10'
      ..host.onsitename = 'สาย 01';

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: FirstWeightSetupPanel(
            contrl: contrl,
            setState: (_) {},
          ),
        ),
      ),
    );

    expect(find.textContaining('ข้าม — ถังไม่ผูกโรงพยาบาล'), findsOneWidget);
  });

  testWidgets('setup panel shows summary when complete', (tester) async {
    final contrl = FirstWeightController()
      ..host.onsiteid = '10'
      ..host.onsitename = 'สาย 01'
      ..host.id = '5'
      ..host.hospitalname = 'รพ.ทดสอบ';

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: FirstWeightSetupPanel(
            contrl: contrl,
            setState: (_) {},
          ),
        ),
      ),
    );

    expect(find.text('พร้อมบันทึกถัง'), findsOneWidget);
    expect(find.textContaining('รพ.ทดสอบ'), findsWidgets);
  });
}
