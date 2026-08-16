import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/scan/continuous_tank_scan_models.dart';
import 'package:flutterapp/scan/continuous_tank_scan_page.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';

void main() {
  setUp(() {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 1,
        flags: MobileRemoteConfigFlags.fromJson({
          'bypass_hardware_scan': true,
        }),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );
  });

  Future<void> pumpPage(
    WidgetTester tester, {
    required ContinuousTankScanProcessor processQr,
    String Function()? mockQrProvider,
  }) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: ContinuousTankScanPage(
          title: 'ทดสอบสแกนต่อเนื่อง',
          processQr: processQr,
          mockQrProvider: mockQrProvider,
        ),
      ),
    );
    await tester.pump();
  }

  testWidgets('continuous scan queues unique QRs and done returns to previous',
      (tester) async {
    final processed = <String>[];
    ContinuousTankScanSessionResult? popped;

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Builder(
          builder: (context) {
            return Scaffold(
              body: Center(
                child: FilledButton(
                  onPressed: () async {
                    popped = await Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) => ContinuousTankScanPage(
                          title: 'ทดสอบสแกนต่อเนื่อง',
                          processQr: (qr) async {
                            processed.add(qr);
                            return ContinuousTankScanItem.ok(qr);
                          },
                          mockQrProvider: () => 'BIN-MOCK',
                        ),
                      ),
                    );
                  },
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

    final state = tester.state<ContinuousTankScanPageState>(
      find.byType(ContinuousTankScanPage),
    );

    await state.enqueueQr('BIN-A');
    await tester.pump();
    await state.enqueueQr('BIN-A'); // debounce / duplicate in-session
    await tester.pump();
    await state.enqueueQr('BIN-B');
    await tester.pump();

    expect(processed, ['BIN-A', 'BIN-B']);
    expect(state.successCount, 2);
    expect(state.failCount, 0);

    await tester.tap(find.text('เสร็จ'));
    await tester.pumpAndSettle();

    expect(find.text('สรุปรอบสแกน'), findsNothing);
    expect(find.byType(ContinuousTankScanPage), findsNothing);
    expect(popped?.successCount, 2);
  });

  testWidgets('failed QR can be retried', (tester) async {
    var failOnce = true;

    await pumpPage(
      tester,
      processQr: (qr) async {
        if (failOnce) {
          failOnce = false;
          return ContinuousTankScanItem.fail(qr, 'เน็ตหลุด');
        }
        return ContinuousTankScanItem.ok(qr);
      },
    );

    final state = tester.state<ContinuousTankScanPageState>(
      find.byType(ContinuousTankScanPage),
    );

    await state.enqueueQr('BIN-RETRY');
    await tester.pump();
    expect(state.failCount, 1);
    expect(state.successCount, 0);

    await state.enqueueQr('BIN-RETRY');
    await tester.pump();
    expect(state.successCount, 1);
    expect(state.failCount, 1);
  });

  testWidgets('prepare category stats count by kind', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: ContinuousTankScanPage(
          title: 'สแกนเตรียมงาน',
          showPrepareCategoryStats: true,
          hint: '',
          processQr: (qr) async {
            if (qr.startsWith('EMP')) {
              return ContinuousTankScanItem.ok(qr, kind: 'emp');
            }
            if (qr.startsWith('CAR')) {
              return ContinuousTankScanItem.ok(qr, kind: 'car');
            }
            if (qr.startsWith('BIN')) {
              return ContinuousTankScanItem.ok(qr, kind: 'tank');
            }
            return ContinuousTankScanItem.ok(qr, kind: 'equip');
          },
        ),
      ),
    );
    await tester.pump();

    expect(find.text('ทีมงาน'), findsOneWidget);
    expect(find.text('รถเก็บขน'), findsOneWidget);
    expect(find.text('ถัง'), findsOneWidget);
    expect(find.text('อุปกรณ์'), findsOneWidget);
    expect(find.text('สำเร็จ'), findsNothing);
    expect(
      find.textContaining('ระบบแยกประเภทให้อัตโนมัติ'),
      findsNothing,
    );

    final state = tester.state<ContinuousTankScanPageState>(
      find.byType(ContinuousTankScanPage),
    );
    await state.enqueueQr('EMP-1');
    await tester.pump();
    await state.enqueueQr('CAR-1');
    await tester.pump();
    await state.enqueueQr('BIN-1');
    await tester.pump();
    await state.enqueueQr('INV-1');
    await tester.pump();

    expect(state.countPrepareKind('emp'), 1);
    expect(state.countPrepareKind('car'), 1);
    expect(state.countPrepareKind('tank'), 1);
    expect(state.countPrepareKind('equip'), 1);
  });

  test('session result counts successes and failures', () {
    const result = ContinuousTankScanSessionResult(
      items: [
        ContinuousTankScanItem(qr: 'a', success: true),
        ContinuousTankScanItem(qr: 'b', success: false, message: 'x'),
        ContinuousTankScanItem(qr: 'c', success: true),
      ],
    );
    expect(result.successCount, 2);
    expect(result.failCount, 1);
    expect(result.failures.single.qr, 'b');
  });
}
