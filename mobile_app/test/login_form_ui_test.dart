import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/login/login_device_status.dart';
import 'package:flutterapp/login/login_form_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell_buttons.dart';

Widget _loginBody({
  String deviceIdFull = '',
  MobileDeviceRegistrationStatus deviceRegistrationStatus =
      MobileDeviceRegistrationStatus.unregistered,
  String deviceRegistrationMessage = '',
  bool maintenanceMode = false,
  String loginAlert = '',
  bool showLoginEmergencyManual = true,
}) {
  return MaterialApp(
    theme: AppTheme.light(),
    home: Scaffold(
      body: LoginScreenBody(
        formKey: GlobalKey<FormState>(),
        unameController: TextEditingController(),
        passwordController: TextEditingController(),
        passwordFocus: FocusNode(),
        obscurePassword: true,
        loginAlert: loginAlert,
        maintenanceMode: maintenanceMode,
        deviceIdFull: deviceIdFull,
        deviceRegistrationStatus: deviceRegistrationStatus,
        deviceRegistrationMessage: deviceRegistrationMessage,
        onToggleObscure: () {},
        onSubmit: () {},
        onSubmitImei: () {},
        showUsernameLoginOption: true,
        onRequestDeviceRegistration: () {},
        showLoginEmergencyManual: showLoginEmergencyManual,
      ),
    ),
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  String? clipboardText;

  setUp(() {
    clipboardText = null;
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(SystemChannels.platform, (message) async {
      switch (message.method) {
        case 'Clipboard.setData':
          final args = message.arguments as Map<dynamic, dynamic>;
          clipboardText = args['text'] as String?;
          return null;
        case 'Clipboard.getData':
          return <String, dynamic>{'text': clipboardText};
        default:
          return null;
      }
    });
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(SystemChannels.platform, null);
  });

  testWidgets('shows copy button when device id is available', (tester) async {
    await tester.pumpWidget(
      _loginBody(deviceIdFull: 'abc123fulldeviceid'),
    );
    await tester.pump();

    expect(find.byKey(const Key('login_copy_device_id')), findsOneWidget);
    expect(find.byKey(const Key('login_request_device_registration')), findsOneWidget);
    expect(find.text('abc123fulldeviceid'), findsOneWidget);
  });

  testWidgets('copy device id button copies full id to clipboard', (tester) async {
    await tester.pumpWidget(
      _loginBody(deviceIdFull: 'abc123fulldeviceid'),
    );
    await tester.pump();

    await tester.tap(find.byKey(const Key('login_copy_device_id')));
    await tester.pump();

    expect(clipboardText, 'abc123fulldeviceid');
    expect(find.text('คัดลอกรหัสเครื่องแล้ว'), findsOneWidget);
  });

  testWidgets('hides copy button when device id is empty', (tester) async {
    await tester.pumpWidget(_loginBody());
    await tester.pump();

    expect(find.byKey(const Key('login_copy_device_id')), findsNothing);
  });

  testWidgets('hides registered status banner for registered device', (tester) async {
    await tester.pumpWidget(
      _loginBody(
        deviceIdFull: 'abc123fulldeviceid',
        deviceRegistrationStatus: MobileDeviceRegistrationStatus.registered,
        deviceRegistrationMessage: 'เครื่องนี้ลงทะเบียนแล้ว — กดเข้าสู่ระบบได้',
      ),
    );
    await tester.pump();

    expect(find.byKey(const Key('login_copy_device_id')), findsNothing);
    expect(
      find.byKey(const Key('login_request_device_registration')),
      findsNothing,
    );
    expect(find.text('ลงทะเบียนแล้ว'), findsNothing);
    expect(find.text('abc123fulldeviceid'), findsNothing);
    expect(find.byType(TesGradientActionButton), findsOneWidget);
  });

  testWidgets('shows pending status without copy button', (tester) async {
    await tester.pumpWidget(
      _loginBody(
        deviceIdFull: 'abc123fulldeviceid',
        deviceRegistrationStatus: MobileDeviceRegistrationStatus.pending,
      ),
    );
    await tester.pump();

    expect(find.byKey(const Key('login_copy_device_id')), findsNothing);
    expect(find.text('รออนุมัติการลงทะเบียน'), findsOneWidget);
  });

  testWidgets('hides emergency button when disabled by config', (tester) async {
    await tester.pumpWidget(
      _loginBody(showLoginEmergencyManual: false),
    );
    await tester.pump();

    expect(find.byKey(const Key('login_emergency_manual_button')), findsNothing);
    expect(find.text('ทำรายการฉุกเฉิน'), findsNothing);
  });

  testWidgets('shows emergency button by default', (tester) async {
    await tester.pumpWidget(_loginBody());
    await tester.pump();

    expect(find.byKey(const Key('login_emergency_manual_button')), findsOneWidget);
  });

  testWidgets('maintenance mode shows one banner only', (tester) async {
    const msg = 'ระบบปิดปรับปรุงชั่วคราว กรุณารอสักครู่';
    await tester.pumpWidget(
      _loginBody(
        maintenanceMode: true,
        loginAlert: msg,
      ),
    );
    await tester.pump();

    expect(find.text(msg), findsOneWidget);
    expect(find.byIcon(Icons.build_circle_outlined), findsOneWidget);
  });
}
