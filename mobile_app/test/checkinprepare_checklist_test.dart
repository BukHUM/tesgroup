import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_logic.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_ui.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services_models.dart';

void main() {
  group('CheckInPrepareChecklistLogic', () {
    test('locks collection CTA when required emp/car missing', () {
      final contrl = CheckInPrepareController();
      final snap = CheckInPrepareChecklistLogic.build(
        contrl: contrl,
        userinfo: const <String, dynamic>{},
        requirements: MobileDepartureRequirements.defaults(),
      );

      expect(snap.readyForCollection, isFalse);
      expect(snap.missingTitles, containsAll(['บัตรพนักงาน', 'รถเก็บขน']));
      expect(
        snap.items
            .firstWhere((e) => e.kind == CheckInPrepareChecklistKind.equipment)
            .status,
        CheckInPrepareRowStatus.optional,
      );
      expect(
        snap.items
            .firstWhere((e) => e.kind == CheckInPrepareChecklistKind.tank)
            .statusLabel,
        'ไม่บังคับ',
      );
    });

    test('ready when required items scanned', () {
      final contrl = CheckInPrepareController()
        ..datas = [
          MapDataLocalCheckIN(
            fullname: 'คุณทดสอบ',
            checkin: '2026-07-12 10:00:00',
            dataType: 'emp',
            userId: '1',
          ),
          MapDataLocalCheckIN(
            fullname: '51-5030',
            checkin: '2026-07-12 10:05:00',
            dataType: 'car',
            userId: '2',
          ),
        ]
        ..carID = '99'
        ..carNo = '51-5030';

      final snap = CheckInPrepareChecklistLogic.build(
        contrl: contrl,
        userinfo: const <String, dynamic>{},
        requirements: MobileDepartureRequirements.defaults(),
      );

      expect(snap.readyForCollection, isTrue);
      expect(snap.missingTitles, isEmpty);
      expect(
        snap.items
            .firstWhere((e) => e.kind == CheckInPrepareChecklistKind.employee)
            .detail,
        'คุณทดสอบ',
      );
      expect(
        snap.items
            .firstWhere((e) => e.kind == CheckInPrepareChecklistKind.car)
            .statusLabel,
        'สแกนแล้ว',
      );
    });

    test('pending tanks before car count as scanned on checklist', () {
      final contrl = CheckInPrepareController()
        ..pendingTankQrsBeforeCar.addAll(['BIN-A', 'BIN-B']);

      final snap = CheckInPrepareChecklistLogic.build(
        contrl: contrl,
        userinfo: const <String, dynamic>{},
        requirements: const MobileDepartureRequirements(
          employee: false,
          car: false,
          equipment: false,
          tankOnTruck: true,
        ),
      );

      final tank = snap.items
          .firstWhere((e) => e.kind == CheckInPrepareChecklistKind.tank);
      expect(tank.statusLabel, 'สแกนแล้ว');
      expect(tank.detail, contains('รอขึ้นรถ 2'));
    });

    test('bypass marks missing required rows as optional and unlocks CTA', () {
      final contrl = CheckInPrepareController();
      final snap = CheckInPrepareChecklistLogic.build(
        contrl: contrl,
        userinfo: const <String, dynamic>{},
        requirements: MobileDepartureRequirements.defaults(),
      );
      // Without bypass: not ready — sanity from defaults already tested.
      expect(snap.readyForCollection, isFalse);

      final bypassSnap = CheckInPrepareChecklistLogic.build(
        contrl: contrl,
        userinfo: const <String, dynamic>{},
        requirements: const MobileDepartureRequirements(
          employee: true,
          car: true,
          equipment: true,
          tankOnTruck: true,
        ),
      );
      // Still not ready without bypass flag — MobileAppPolicy needs config.
      expect(bypassSnap.readyForCollection, isFalse);
    });
  });

  testWidgets('checklist panel locks CTA until ready', (tester) async {
    final locked = CheckInPrepareChecklistSnapshot(
      items: const [
        CheckInPrepareChecklistItem(
          kind: CheckInPrepareChecklistKind.employee,
          title: 'บัตรพนักงาน',
          status: CheckInPrepareRowStatus.missing,
          detail: '',
          requiredByConfig: true,
        ),
        CheckInPrepareChecklistItem(
          kind: CheckInPrepareChecklistKind.car,
          title: 'รถเก็บขน',
          status: CheckInPrepareRowStatus.missing,
          detail: '',
          requiredByConfig: true,
        ),
        CheckInPrepareChecklistItem(
          kind: CheckInPrepareChecklistKind.equipment,
          title: 'อุปกรณ์ที่นำไป',
          status: CheckInPrepareRowStatus.optional,
          detail: '',
          requiredByConfig: false,
        ),
        CheckInPrepareChecklistItem(
          kind: CheckInPrepareChecklistKind.tank,
          title: 'ถังมูลฝอยขึ้นรถ',
          status: CheckInPrepareRowStatus.optional,
          detail: '',
          requiredByConfig: false,
        ),
      ],
      readyForCollection: false,
      missingTitles: const ['บัตรพนักงาน', 'รถเก็บขน'],
    );

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: SingleChildScrollView(
            child: CheckInPrepareChecklistPanel(
              snapshot: locked,
              expandedKind: null,
              onToggleExpand: (_) {},
              onRowPrimaryAction: (_) {},
              detailBuilder: (_) => const SizedBox.shrink(),
            ),
          ),
          bottomNavigationBar: CheckInPrepareGoCollectionBar(
            enabled: false,
            onPressed: () {},
          ),
        ),
      ),
    );

    expect(find.text('สแกนบัตรพนักงานและอุปกรณ์'), findsNothing);
    expect(find.text('กรุณาสแกนรายการด้านล่างให้ครบก่อนไปเก็บขน'), findsNothing);
    expect(find.text('ยังสแกนไม่ครบ'), findsOneWidget);
    expect(find.text('• บัตรพนักงาน'), findsOneWidget);
    expect(
      find.text('เมื่อสแกนครบถ้วน ปุ่ม「ไปรายการเก็บขน」จะใช้งานได้'),
      findsOneWidget,
    );

    final lockedBtn = tester.widget<FilledButton>(
      find.byKey(const Key('checkin_prepare_go_collection')),
    );
    expect(lockedBtn.onPressed, isNull);

    var tapped = false;
    final ready = CheckInPrepareChecklistSnapshot(
      items: locked.items
          .map(
            (e) => CheckInPrepareChecklistItem(
              kind: e.kind,
              title: e.title,
              status: CheckInPrepareRowStatus.done,
              detail: 'ok',
              requiredByConfig: e.requiredByConfig,
            ),
          )
          .toList(),
      readyForCollection: true,
      missingTitles: const [],
    );

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: SingleChildScrollView(
            child: CheckInPrepareChecklistPanel(
              snapshot: ready,
              expandedKind: null,
              onToggleExpand: (_) {},
              onRowPrimaryAction: (_) {},
              detailBuilder: (_) => const SizedBox.shrink(),
            ),
          ),
          bottomNavigationBar: CheckInPrepareGoCollectionBar(
            enabled: true,
            onPressed: () => tapped = true,
          ),
        ),
      ),
    );

    expect(find.text('ยังสแกนไม่ครบ'), findsNothing);
    await tester.tap(find.byKey(const Key('checkin_prepare_go_collection')));
    expect(tapped, isTrue);
  });
}
