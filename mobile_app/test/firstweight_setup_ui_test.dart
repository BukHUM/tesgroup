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
    expect(find.text('เลือกสายงานหรือข้ามก่อน'), findsOneWidget);
    expect(find.textContaining('ข้าม — ไม่ผูกสายงาน'), findsOneWidget);
  });

  testWidgets('setup panel enables hospital after route skipped', (tester) async {
    final contrl = FirstWeightController();
    contrl.skipRouteSelection((fn) => fn());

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
    expect(find.text('เลือกสายงานหรือข้ามก่อน'), findsNothing);
    expect(find.textContaining('ข้าม — ถังไม่ผูกโรงพยาบาล'), findsOneWidget);
    expect(find.text('ไม่ผูกสายงาน'), findsOneWidget);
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

  testWidgets('setup panel can revert to unbound route after selection', (tester) async {
    final contrl = FirstWeightController()
      ..host.onsiteid = '10'
      ..host.onsitename = 'สาย 01';

    await tester.pumpWidget(
      MaterialApp(
        home: StatefulBuilder(
          builder: (context, setState) {
            return Scaffold(
              body: FirstWeightSetupPanel(
                contrl: contrl,
                setState: setState,
              ),
            );
          },
        ),
      ),
    );

    expect(find.text('เปลี่ยนเป็นไม่ผูกสายงาน'), findsOneWidget);

    await tester.tap(find.text('เปลี่ยนเป็นไม่ผูกสายงาน'));
    await tester.pump();

    expect(contrl.routeSkipped, isTrue);
    expect(find.text('ไม่ผูกสายงาน'), findsOneWidget);
    expect(find.text('เปลี่ยนเป็นไม่ผูกสายงาน'), findsNothing);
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

  testWidgets('setup panel shows summary when both route and hospital skipped', (tester) async {
    final contrl = FirstWeightController()
      ..routeSkipped = true
      ..host.onsiteid = FirstWeightController.unboundRouteOnsiteId
      ..host.onsitename = 'ไม่ผูกสายงาน'
      ..hospitalSkipped = true
      ..host.hospitalname = 'ไม่ผูกโรงพยาบาล';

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
    expect(find.textContaining('ไม่ผูก (ถังอิสระ)'), findsNWidgets(2));
  });
}
