import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/app_alert_sheet.dart';
import 'package:flutterapp/widgets/mobile_demo_banner.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('appAlertToneFromText', () {
    test('detects success', () {
      expect(
        appAlertToneFromText('สำเร็จ', 'บันทึกแล้ว'),
        AppAlertSheetTone.success,
      );
    });

    test('detects error', () {
      expect(
        appAlertToneFromText('สแกนไม่สำเร็จ', 'ไม่พบรหัส'),
        AppAlertSheetTone.error,
      );
    });

    test('detects warning', () {
      expect(
        appAlertToneFromText('คำเตือน!!!', 'โปรดตรวจสอบ'),
        AppAlertSheetTone.warning,
      );
    });
  });

  group('MobileDemoBanner', () {
    tearDown(() {
      MobileConfigService.instance.replaceConfigForTesting(
        MobileRemoteConfig.defaults(),
      );
    });

    test('shows for training mode even without environment banner', () {
      MobileConfigService.instance.replaceConfigForTesting(
        MobileRemoteConfig(
          configVersion: 1,
          flags: MobileRemoteConfigFlags.defaults(),
          features: MobileRemoteConfigFeatures.defaults(),
          messages: MobileRemoteConfigMessages.defaults(),
          userOverrides: const MobileRemoteConfigUserOverrides(
            trainingMode: true,
            effectiveDemo: false,
            mobileSuperUser: false,
            canResolveBacklog: false,
            allowOutsideFactoryCheckin: 'inherit',
            showAllStartWorkFactories: 'inherit',
          ),
          homeLayout: MobileHomeLayout.defaults(),
          departurePrerequisites: MobileDeparturePrerequisites.defaults(),
          signModes: MobileSignModes.defaults(),
        ),
      );
      final cfg = MobileConfigService.instance.config;
      expect(MobileDemoBanner.shouldShowForConfig(cfg), isTrue);
      expect(MobileDemoBanner.labelForConfig(cfg), 'โหมดฝึกอบรม');
    });

    test('shows for demo mode flag', () {
      final base = MobileRemoteConfigFlags.defaults();
      MobileConfigService.instance.replaceConfigForTesting(
        MobileRemoteConfig(
          configVersion: 1,
          flags: MobileRemoteConfigFlags(
            demoModeActive: true,
            maintenanceEnabled: base.maintenanceEnabled,
            requireGps: base.requireGps,
            hospitalCheckinRadiusKm: base.hospitalCheckinRadiusKm,
            factoryCheckinRadiusKm: base.factoryCheckinRadiusKm,
            checkinStaleHours: base.checkinStaleHours,
            checkinGateMode: base.checkinGateMode,
            showEnvironmentBanner: false,
            bypassGps: base.bypassGps,
            bypassProximity: base.bypassProximity,
            allowOutsideFactoryCheckin: base.allowOutsideFactoryCheckin,
            showAllStartWorkFactories: base.showAllStartWorkFactories,
            bypassCheckinGate: base.bypassCheckinGate,
            bypassBacklogGate: base.bypassBacklogGate,
            bypassScheduledDueGate: base.bypassScheduledDueGate,
            bypassWorkRouteScope: base.bypassWorkRouteScope,
            blockTodayWhenBacklogPending: base.blockTodayWhenBacklogPending,
            blockTodayWhenScheduledDuePending:
                base.blockTodayWhenScheduledDuePending,
            skipHospitalTankQrCheck: base.skipHospitalTankQrCheck,
            requireEquipmentReturnBeforeEndDay:
                base.requireEquipmentReturnBeforeEndDay,
            showCheckinPrepareFactorySelector:
                base.showCheckinPrepareFactorySelector,
            clientLoggingEnabled: base.clientLoggingEnabled,
          ),
          features: MobileRemoteConfigFeatures.defaults(),
          messages: MobileRemoteConfigMessages.defaults(),
          userOverrides: MobileRemoteConfigUserOverrides.defaults(),
          homeLayout: MobileHomeLayout.defaults(),
          departurePrerequisites: MobileDeparturePrerequisites.defaults(),
          signModes: MobileSignModes.defaults(),
        ),
      );
      final cfg = MobileConfigService.instance.config;
      expect(MobileDemoBanner.shouldShowForConfig(cfg), isTrue);
      expect(MobileDemoBanner.labelForConfig(cfg), 'Demo Mode');
    });
  });

  testWidgets('showAppAlertSheet matches screenshot layout', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Builder(
          builder: (context) {
            return Scaffold(
              body: Center(
                child: TextButton(
                  onPressed: () {
                    showAppAlertSheet(
                      context,
                      title: 'สแกนอุปกรณ์ไม่สำเร็จ',
                      message: 'ไม่พบรหัส QR ในระบบ',
                      statusLabel: 'ไม่สามารถสแกนได้',
                      tone: AppAlertSheetTone.error,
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

    expect(find.text('สแกนอุปกรณ์ไม่สำเร็จ'), findsOneWidget);
    expect(find.text('ไม่สามารถสแกนได้'), findsOneWidget);
    expect(find.text('ไม่พบรหัส QR ในระบบ'), findsOneWidget);
    expect(find.text('ตกลง'), findsOneWidget);

    await tester.tap(find.text('ตกลง'));
    await tester.pumpAndSettle();
  });
}
