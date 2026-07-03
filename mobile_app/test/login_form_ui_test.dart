import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/login/login_form_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';

Widget _loginBody({
  String deviceIdFull = '',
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
        loginAlert: '',
        deviceIdFull: deviceIdFull,
        onToggleObscure: () {},
        onSubmit: () {},
        onSubmitImei: () {},
        showUsernameLoginOption: true,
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
}
