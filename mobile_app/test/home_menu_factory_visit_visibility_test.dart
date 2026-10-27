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
    bool needCheckIn = false,
    Map<String, HomeMenuBadge> badges = const {},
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

    // ในแอปจริงเมนูอยู่ใน CustomScrollView ของหน้าแรก
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: SingleChildScrollView(
            child: HomeMainMenuColumn(
              actions: HomeMenuActions(
                userinfo: const {'fullname': 'Admin'},
                isNeedCheckIN: needCheckIn,
                onCheckInResult: (_) {},
              ),
              badges: badges,
            ),
          ),
        ),
      ),
    );
    await tester.pump();
  }

  const allOff = {
    'collection': false,
    'factory': false,
    'factory_visit': false,
    'transfer_hub': false,
    'transfer_haul': false,
    'checkin_prepare': false,
    'tank_change': false,
    'first_weight': false,
    'end_of_day': false,
  };

  testWidgets(
    'shows factory_visit when both factory and factory_visit enabled',
    (tester) async {
      await pumpMenu(
        tester,
        menus: {
          ...allOff,
          'collection': true,
          'factory': true,
          'factory_visit': true,
          'checkin_prepare': true,
          'tank_change': true,
          'first_weight': true,
          'end_of_day': true,
        },
      );

      expect(find.text('ส่งโรงงานเผา'), findsOneWidget);
      expect(find.text('ที่โรงกำจัด'), findsOneWidget);
    },
  );

  testWidgets('hides factory_visit when role layout disables it', (
    tester,
  ) async {
    await pumpMenu(
      tester,
      menus: {...allOff, 'collection': true, 'factory': true},
    );

    expect(find.text('ส่งโรงงานเผา'), findsOneWidget);
    expect(find.text('ที่โรงกำจัด'), findsNothing);
  });

  testWidgets('shows factory_visit alone when factory disabled', (
    tester,
  ) async {
    await pumpMenu(tester, menus: {...allOff, 'factory_visit': true});

    expect(find.text('ส่งโรงงานเผา'), findsNothing);
    expect(find.text('ที่โรงกำจัด'), findsOneWidget);
  });

  testWidgets('groups follow the day and hide when empty', (tester) async {
    await pumpMenu(
      tester,
      menus: {
        ...allOff,
        'collection': true,
        'transfer_haul': true,
        'end_of_day': true,
      },
    );

    expect(find.text('งานประจำวัน'), findsOneWidget);
    expect(find.text('ส่งต่อ'), findsOneWidget);
    expect(find.text('เริ่มและปิดวัน'), findsOneWidget);
    // ไม่มีเมนูในกลุ่ม "อื่น ๆ" → ไม่แสดงหัวกลุ่ม
    expect(find.text('อื่น ๆ'), findsNothing);
    expect(find.text('รายการส่งต่อโรงกำจัด'), findsOneWidget);
    expect(find.text('รายการหน้าลาน'), findsNothing);
  });

  testWidgets('shows badges from home stats', (tester) async {
    await pumpMenu(
      tester,
      menus: {...allOff, 'collection': true, 'transfer_haul': true},
      badges: const {
        'collection': HomeMenuBadge('ค้าง 2', danger: true),
        'transfer_haul': HomeMenuBadge('1 รายการ'),
      },
    );

    expect(find.text('ค้าง 2'), findsOneWidget);
    expect(find.text('1 รายการ'), findsOneWidget);
  });

  testWidgets('check-in gate locks the menu', (tester) async {
    await pumpMenu(
      tester,
      menus: {...allOff, 'collection': true, 'checkin_prepare': true},
      needCheckIn: true,
    );

    expect(find.text('เมนูอื่นจะเปิดหลังสแกนเข้างาน'), findsOneWidget);
    expect(find.text('รายการเก็บขน'), findsNothing);
  });

  testWidgets('menu fits at 360 wide with large text', (tester) async {
    tester.view.physicalSize = const Size(360, 1600);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig.defaults(),
    );
    await tester.pumpWidget(
      MediaQuery(
        data: const MediaQueryData(
          size: Size(360, 1600),
          textScaler: TextScaler.linear(2),
        ),
        child: MaterialApp(
          theme: AppTheme.light(),
          home: Scaffold(
            body: SingleChildScrollView(
              child: HomeMainMenuColumn(
                actions: HomeMenuActions(
                  userinfo: const {},
                  isNeedCheckIN: false,
                  onCheckInResult: (_) {},
                ),
                badges: const {
                  'collection': HomeMenuBadge('เหลือ 5'),
                  'end_of_day': HomeMenuBadge('คืน 3 ชิ้น', danger: true),
                },
              ),
            ),
          ),
        ),
      ),
    );
    expect(tester.takeException(), isNull);
  });
}
