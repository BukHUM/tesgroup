import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/home/home_menu.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';

void main() {
  tearDown(() {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig.defaults(),
    );
  });

  Future<void> pumpMenu(
    WidgetTester tester, {
    required Map<String, bool> menus,
  }) async {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 1,
        flags: MobileRemoteConfigFlags.defaults(),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout(
          code: 'admin',
          name: 'admin',
          widgets: const ['menu_tiles'],
          menus: menus,
        ),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: HomeMainMenuColumn(
            userinfo: const {'fullname': 'Admin'},
            isNeedCheckIN: false,
            onCheckInResult: (_) {},
          ),
        ),
      ),
    );
    await tester.pump();
  }

  testWidgets('shows factory_visit when both factory and factory_visit enabled',
      (tester) async {
    await pumpMenu(
      tester,
      menus: const {
        'collection': true,
        'factory': true,
        'factory_visit': true,
        'checkin_prepare': true,
        'tank_change': true,
        'first_weight': true,
        'end_of_day': true,
      },
    );

    expect(find.textContaining('รายการส่งมูลฝอยโรงงานเผา'), findsOneWidget);
    expect(find.textContaining('รายการที่โรงกำจัด'), findsOneWidget);
  });

  testWidgets('hides factory_visit when role layout disables it', (tester) async {
    await pumpMenu(
      tester,
      menus: const {
        'collection': true,
        'factory': true,
        'factory_visit': false,
        'checkin_prepare': false,
        'tank_change': false,
        'first_weight': false,
        'end_of_day': false,
      },
    );

    expect(find.textContaining('รายการส่งมูลฝอยโรงงานเผา'), findsOneWidget);
    expect(find.textContaining('รายการที่โรงกำจัด'), findsNothing);
  });

  testWidgets('shows factory_visit alone when factory disabled', (tester) async {
    await pumpMenu(
      tester,
      menus: const {
        'collection': false,
        'factory': false,
        'factory_visit': true,
        'checkin_prepare': false,
        'tank_change': false,
        'first_weight': false,
        'end_of_day': false,
      },
    );

    expect(find.textContaining('รายการส่งมูลฝอยโรงงานเผา'), findsNothing);
    expect(find.textContaining('รายการที่โรงกำจัด'), findsOneWidget);
  });
}
