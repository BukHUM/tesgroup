import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/home/home_drawer_ui.dart';
import 'package:flutterapp/models/mobile_public_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/widgets/mobile_offline_status_banner.dart';

void main() {
  setUp(() {
    MobileConfigService.instance.replacePublicConfigForTesting(
      MobilePublicConfig.defaults(),
    );
  });

  testWidgets('drawer hides pending queue when emergency disabled', (tester) async {
    MobileConfigService.instance.replacePublicConfigForTesting(
      const MobilePublicConfig(
        maintenanceEnabled: false,
        maintenanceMessage: '',
        requireGps: true,
        loginEmergencyEnabled: false,
      ),
    );

    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => Scaffold(
            endDrawer: buildHomeEndDrawer(
              context: context,
              userinfo: const {'full_name': 'ทดสอบ'},
            ),
            body: const SizedBox.shrink(),
          ),
        ),
      ),
    );

    final scaffoldState = tester.state<ScaffoldState>(find.byType(Scaffold));
    scaffoldState.openEndDrawer();
    await tester.pumpAndSettle();

    expect(find.text('รายการรอส่ง'), findsNothing);
    expect(find.text('โปรไฟล์'), findsOneWidget);
    expect(find.text('ออกจากระบบ'), findsOneWidget);
  });

  testWidgets('drawer shows pending queue when emergency enabled', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => Scaffold(
            endDrawer: buildHomeEndDrawer(
              context: context,
              userinfo: const {'full_name': 'ทดสอบ'},
            ),
            body: const SizedBox.shrink(),
          ),
        ),
      ),
    );

    await tester.tap(find.byType(Scaffold));
    final scaffoldState = tester.state<ScaffoldState>(find.byType(Scaffold));
    scaffoldState.openEndDrawer();
    await tester.pumpAndSettle();

    expect(find.text('รายการรอส่ง'), findsOneWidget);
  });

  testWidgets('offline banner hidden when emergency disabled', (tester) async {
    MobileConfigService.instance.replacePublicConfigForTesting(
      const MobilePublicConfig(
        maintenanceEnabled: false,
        maintenanceMessage: '',
        requireGps: true,
        loginEmergencyEnabled: false,
      ),
    );

    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: MobileOfflineStatusBanner(),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.textContaining('รอส่ง'), findsNothing);
  });
}
