import 'dart:ui' show FontFeature;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/login/login_device_status.dart';
import 'package:flutterapp/debug/debug_log_page.dart';
import 'package:flutterapp/manual/manual.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell_buttons.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';

InputDecoration loginFieldDecoration({
  required String label,
  required IconData prefix,
  Widget? suffix,
}) {
  return InputDecoration(
    labelText: label,
    labelStyle: GoogleFonts.prompt(
      fontWeight: FontWeight.w500,
      fontSize: 14,
      color: AppTheme.gray600,
    ),
    floatingLabelStyle: GoogleFonts.prompt(
      fontWeight: FontWeight.w600,
      color: AppTheme.primary700,
    ),
    prefixIcon: Icon(prefix, color: AppTheme.primary700, size: 20),
    suffixIcon: suffix,
    filled: true,
    fillColor: AppTheme.gray100,
    contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 18),
    border: OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: BorderSide.none,
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: BorderSide.none,
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: BorderSide.none,
    ),
    errorBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: const BorderSide(color: AppTheme.error, width: 1),
    ),
    focusedErrorBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(16),
      borderSide: const BorderSide(color: AppTheme.error, width: 1.5),
    ),
  );
}

Widget loginGradientButton({required VoidCallback? onPressed}) {
  return TesGradientActionButton(
    label: 'เข้าสู่ระบบ',
    gradientColors: AppGradients.factory,
    height: 52,
    labelFontSize: 17,
    enabled: onPressed != null,
    onPressed: onPressed ?? () {},
  );
}

/// Login screen layout (form + emergency manual + footer).
class LoginScreenBody extends StatelessWidget {
  const LoginScreenBody({
    super.key,
    required this.formKey,
    required this.unameController,
    required this.passwordController,
    required this.passwordFocus,
    required this.obscurePassword,
    required this.loginAlert,
    this.isRestoringSession = false,
    this.loginInProgress = false,
    this.maintenanceMode = false,
    this.useUsernameLogin = false,
    this.deviceIdDisplay = '',
    this.deviceIdFull = '',
    this.deviceRegistrationStatus = MobileDeviceRegistrationStatus.unknown,
    this.deviceRegistrationMessage = '',
    required this.onToggleObscure,
    required this.onSubmit,
    this.onSubmitImei,
    this.onSwitchToUsernameLogin,
    this.onSwitchToImeiLogin,
    this.showUsernameLoginOption = false,
    this.onRequestDeviceRegistration,
    this.onRefresh,
    this.showLoginEmergencyManual = true,
  });

  final GlobalKey<FormState> formKey;
  final TextEditingController unameController;
  final TextEditingController passwordController;
  final FocusNode passwordFocus;
  final bool obscurePassword;
  final String loginAlert;
  final bool isRestoringSession;
  final bool loginInProgress;
  final bool maintenanceMode;
  final bool useUsernameLogin;
  final String deviceIdDisplay;
  final String deviceIdFull;
  final MobileDeviceRegistrationStatus deviceRegistrationStatus;
  final String deviceRegistrationMessage;
  final VoidCallback onToggleObscure;
  final VoidCallback onSubmit;
  final VoidCallback? onSubmitImei;
  final VoidCallback? onSwitchToUsernameLogin;
  final VoidCallback? onSwitchToImeiLogin;
  final bool showUsernameLoginOption;
  final VoidCallback? onRequestDeviceRegistration;
  final Future<void> Function()? onRefresh;
  final bool showLoginEmergencyManual;

  bool get _formLocked => isRestoringSession || loginInProgress;

  String? get _copyableDeviceId {
    final full = deviceIdFull.trim();
    if (full.isNotEmpty) {
      return full;
    }
    return null;
  }

  bool get _showDeviceRegistrationActions {
    return deviceRegistrationStatus == MobileDeviceRegistrationStatus.unregistered ||
        deviceRegistrationStatus == MobileDeviceRegistrationStatus.unknown;
  }

  Widget _deviceStatusBanner({
    required IconData icon,
    required Color iconColor,
    required Color backgroundColor,
    required String title,
    String? subtitle,
  }) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: iconColor.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(12),
            ),
            alignment: Alignment.center,
            child: FaIcon(icon, size: 16, color: iconColor),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: GoogleFonts.prompt(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.gray800,
                    height: 1.35,
                  ),
                ),
                if (subtitle != null && subtitle.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(
                    subtitle,
                    style: GoogleFonts.prompt(
                      fontSize: 12,
                      color: AppTheme.gray600,
                      height: 1.35,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _deviceRegistrationStatusPanel() {
    final message = deviceRegistrationMessage.trim();
    switch (deviceRegistrationStatus) {
      case MobileDeviceRegistrationStatus.pending:
        return _deviceStatusBanner(
          icon: FontAwesomeIcons.clock,
          iconColor: const Color(0xFFB45309),
          backgroundColor: const Color(0xFFFFFBEB),
          title: 'รออนุมัติการลงทะเบียน',
          subtitle: message.isNotEmpty
              ? message
              : 'ส่งคำขอลงทะเบียนแล้ว — รอผู้ดูแลระบบอนุมัติ',
        );
      case MobileDeviceRegistrationStatus.registered:
      case MobileDeviceRegistrationStatus.unregistered:
      case MobileDeviceRegistrationStatus.unknown:
        return const SizedBox.shrink();
    }
  }

  Future<void> _copyDeviceId(BuildContext context) async {
    final id = _copyableDeviceId;
    if (id == null) {
      return;
    }
    await Clipboard.setData(ClipboardData(text: id));
    if (!context.mounted) {
      return;
    }
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          'คัดลอกรหัสเครื่องแล้ว',
          style: GoogleFonts.prompt(fontWeight: FontWeight.w500),
        ),
        behavior: SnackBarBehavior.floating,
        duration: const Duration(seconds: 2),
      ),
    );
  }

  Widget _copyrightFooter(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 4, 20, 10),
      child: Column(
        children: [
          Text(
            'ระบบจัดการขนส่งมูลฝอยติดเชื้อ',
            textAlign: TextAlign.center,
            style: GoogleFonts.prompt(
              fontSize: 11,
              fontWeight: FontWeight.w500,
              color: AppTheme.gray500,
              height: 1.35,
            ),
          ),
          const SizedBox(height: 4),
          Tooltip(
            message: 'กดค้างเพื่อเปิดไฟล์ล็อก',
            child: GestureDetector(
              onLongPress: () {
                Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => const DebugLogPage(),
                  ),
                );
              },
              child: Text(
                '© TES Group',
                textAlign: TextAlign.center,
                style: GoogleFonts.prompt(
                  fontSize: 10,
                  fontWeight: FontWeight.w500,
                  color: AppTheme.gray400,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _loginHero() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(24, 12, 24, 0),
      child: Column(
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF0D47A1).withValues(alpha: 0.22),
                  blurRadius: 20,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: Image.asset(
              'images/logo-removebg-preview.png',
              width: 200,
              height: 58,
              fit: BoxFit.contain,
            ),
          ),
          const SizedBox(height: 16),
          Text(
            'WTMS',
            style: GoogleFonts.prompt(
              fontSize: 22,
              fontWeight: FontWeight.w700,
              color: Colors.white,
              letterSpacing: 0.5,
              height: 1.2,
              shadows: const [
                Shadow(
                  color: Color(0x40000000),
                  blurRadius: 6,
                  offset: Offset(0, 1),
                ),
              ],
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'E-Manifest System',
            style: GoogleFonts.prompt(
              fontSize: 13,
              fontWeight: FontWeight.w500,
              color: Colors.white.withValues(alpha: 0.92),
              height: 1.3,
              shadows: const [
                Shadow(
                  color: Color(0x33000000),
                  blurRadius: 4,
                  offset: Offset(0, 1),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _loginSheet({required Widget child}) {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(28)),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primary800.withValues(alpha: 0.12),
            blurRadius: 24,
            offset: const Offset(0, -6),
          ),
        ],
      ),
      padding: const EdgeInsets.fromLTRB(24, 28, 24, 8),
      child: child,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.primary700,
      body: Stack(
        fit: StackFit.expand,
        children: [
          DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  const Color(0xFF0D47A1),
                  AppTheme.primary800,
                  AppTheme.primary600,
                  AppTheme.primary100,
                ],
                stops: const [0.0, 0.35, 0.72, 1.0],
              ),
            ),
          ),
          SafeArea(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _loginHero(),
                const SizedBox(height: 20),
                Expanded(
                  child: RefreshIndicator(
                    color: AppTheme.primary600,
                    edgeOffset: 24,
                    onRefresh: onRefresh ?? () async {},
                    child: LayoutBuilder(
                      builder: (context, constraints) {
                        return SingleChildScrollView(
                          physics: const AlwaysScrollableScrollPhysics(
                            parent: BouncingScrollPhysics(),
                          ),
                          child: ConstrainedBox(
                            constraints: BoxConstraints(
                              minHeight: constraints.maxHeight,
                            ),
                            child: IntrinsicHeight(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  Expanded(
                                    child: _loginSheet(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.stretch,
                                        children: [
                                          if (maintenanceMode) ...[
                                            _deviceStatusBanner(
                                              icon: Icons.build_circle_outlined,
                                              iconColor: const Color(0xFFB91C1C),
                                              backgroundColor:
                                                  const Color(0xFFFEF2F2),
                                              title: loginAlert.isNotEmpty
                                                  ? loginAlert
                                                  : 'ระบบปิดปรับปรุงชั่วคราว',
                                            ),
                                            const SizedBox(height: 20),
                                          ],
                                          if (isRestoringSession ||
                                              (loginInProgress &&
                                                  !useUsernameLogin)) ...[
                                            InlineLoadingBanner(
                                              message: isRestoringSession
                                                  ? 'กำลังเข้าสู่ระบบ…'
                                                  : 'กำลังเข้าสู่ระบบด้วยเครื่อง…',
                                            ),
                                            const SizedBox(height: 20),
                                          ],
                                          if (!useUsernameLogin)
                                            _imeiLoginPanel(context)
                                          else
                                            _usernameLoginPanel(context),
                                          if (showLoginEmergencyManual) ...[
                                            const SizedBox(height: 20),
                                            TextButton.icon(
                                              key: const Key(
                                                'login_emergency_manual_button',
                                              ),
                                              style: TextButton.styleFrom(
                                                foregroundColor:
                                                    AppTheme.errorDark,
                                                padding:
                                                    const EdgeInsets.symmetric(
                                                  vertical: 12,
                                                  horizontal: 8,
                                                ),
                                              ),
                                              onPressed: () {
                                                Navigator.of(context).push(
                                                  MaterialPageRoute(
                                                    builder: (context) =>
                                                        const ManualPage(),
                                                  ),
                                                );
                                              },
                                              icon: const FaIcon(
                                                FontAwesomeIcons
                                                    .triangleExclamation,
                                                size: 15,
                                                color: AppTheme.error,
                                              ),
                                              label: Text(
                                                'ทำรายการฉุกเฉิน',
                                                style: GoogleFonts.prompt(
                                                  fontWeight: FontWeight.w600,
                                                  fontSize: 14,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                ),
                ColoredBox(
                  color: Colors.white,
                  child: _copyrightFooter(context),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _loginAlertBox() {
    if (loginAlert.isEmpty || maintenanceMode) {
      return const SizedBox.shrink();
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const SizedBox(height: 16),
        _deviceStatusBanner(
          icon: FontAwesomeIcons.triangleExclamation,
          iconColor: AppTheme.error,
          backgroundColor: AppTheme.error.withValues(alpha: 0.08),
          title: loginAlert,
        ),
      ],
    );
  }

  Widget _secondaryActionButton({
    required Key key,
    required IconData icon,
    required String label,
    required VoidCallback? onPressed,
    Color? backgroundColor,
  }) {
    return Material(
      color: backgroundColor ?? AppTheme.gray100,
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        key: key,
        onTap: onPressed,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 14),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              FaIcon(icon, size: 14, color: AppTheme.primary700),
              const SizedBox(width: 8),
              Text(
                label,
                style: GoogleFonts.prompt(
                  fontWeight: FontWeight.w600,
                  fontSize: 13,
                  color: AppTheme.primary800,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _imeiLoginPanel(BuildContext context) {
    return IgnorePointer(
      ignoring: _formLocked,
      child: Opacity(
        opacity: _formLocked ? 0.55 : 1,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppTheme.primary50,
                borderRadius: BorderRadius.circular(18),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: AppTheme.primary100,
                          borderRadius: BorderRadius.circular(12),
                        ),
                        alignment: Alignment.center,
                        child: const FaIcon(
                          FontAwesomeIcons.mobileScreen,
                          size: 18,
                          color: AppTheme.primary700,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          'เข้าสู่ระบบด้วยเครื่องที่ลงทะเบียน',
                          style: GoogleFonts.prompt(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.gray800,
                            height: 1.35,
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (deviceRegistrationStatus ==
                      MobileDeviceRegistrationStatus.pending) ...[
                    const SizedBox(height: 12),
                    _deviceRegistrationStatusPanel(),
                  ] else if (_copyableDeviceId != null &&
                      _showDeviceRegistrationActions) ...[
                    const SizedBox(height: 14),
                    Text(
                      'รหัสเครื่อง (แจ้งผู้ดูแลระบบ)',
                      style: GoogleFonts.prompt(
                        fontSize: 11,
                        fontWeight: FontWeight.w500,
                        color: AppTheme.gray600,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 10,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: SelectableText(
                        _copyableDeviceId!,
                        style: GoogleFonts.prompt(
                          fontSize: 12,
                          color: AppTheme.gray800,
                          fontFeatures: const [FontFeature.tabularFigures()],
                        ).copyWith(fontFamily: 'monospace'),
                      ),
                    ),
                    const SizedBox(height: 10),
                    _secondaryActionButton(
                      key: const Key('login_copy_device_id'),
                      icon: FontAwesomeIcons.copy,
                      label: 'คัดลอกรหัสเครื่อง',
                      onPressed:
                          _formLocked ? null : () => _copyDeviceId(context),
                    ),
                    if (onRequestDeviceRegistration != null) ...[
                      const SizedBox(height: 8),
                      _secondaryActionButton(
                        key: const Key('login_request_device_registration'),
                        icon: FontAwesomeIcons.paperPlane,
                        label: 'ส่งคำขอลงทะเบียนเครื่อง',
                        onPressed:
                            _formLocked ? null : onRequestDeviceRegistration,
                        backgroundColor: AppTheme.primary100,
                      ),
                    ],
                  ] else if (deviceIdDisplay.isNotEmpty &&
                      _showDeviceRegistrationActions) ...[
                    const SizedBox(height: 12),
                    Text(
                      'รหัสเครื่อง: $deviceIdDisplay',
                      style: GoogleFonts.prompt(
                        fontSize: 12,
                        color: AppTheme.gray600,
                      ),
                    ),
                  ],
                  if (_showDeviceRegistrationActions) ...[
                    const SizedBox(height: 10),
                    Text(
                      'ระบบจะใช้รหัสเครื่องนี้ตรวจสอบกับที่ผู้ดูแลระบบลงทะเบียนไว้',
                      style: GoogleFonts.prompt(
                        fontSize: 12,
                        color: AppTheme.gray600,
                        height: 1.4,
                      ),
                    ),
                  ],
                ],
              ),
            ),
            _loginAlertBox(),
            const SizedBox(height: 24),
            loginGradientButton(
              onPressed: maintenanceMode || _formLocked
                  ? null
                  : () {
                      FocusManager.instance.primaryFocus?.unfocus();
                      onSubmitImei?.call();
                    },
            ),
            if (showUsernameLoginOption) ...[
              const SizedBox(height: 8),
              TextButton.icon(
                onPressed: _formLocked ? null : onSwitchToUsernameLogin,
                icon: const FaIcon(
                  FontAwesomeIcons.lock,
                  size: 15,
                  color: AppTheme.primary700,
                ),
                label: Text(
                  'ล็อกอินด้วยชื่อผู้ใช้',
                  style: GoogleFonts.prompt(
                    fontWeight: FontWeight.w600,
                    color: AppTheme.primary700,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _usernameLoginPanel(BuildContext context) {
    return IgnorePointer(
      ignoring: _formLocked,
      child: Opacity(
        opacity: _formLocked ? 0.55 : 1,
        child: Form(
          key: formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                'ล็อกอินด้วยชื่อผู้ใช้',
                style: GoogleFonts.prompt(
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.gray800,
                ),
              ),
              const SizedBox(height: 16),
              TextFormField(
                controller: unameController,
                textInputAction: TextInputAction.next,
                autofillHints: const [AutofillHints.username],
                style: GoogleFonts.prompt(fontSize: 16),
                decoration: loginFieldDecoration(
                  label: 'อีเมล หรือ ไอดีพนักงาน',
                  prefix: FontAwesomeIcons.user,
                ),
                validator: (v) {
                  if (v == null || v.trim().isEmpty) {
                    return 'กรุณากรอกอีเมลหรือไอดีพนักงาน';
                  }
                  return null;
                },
                onFieldSubmitted: (_) => passwordFocus.requestFocus(),
              ),
              const SizedBox(height: 14),
              TextFormField(
                controller: passwordController,
                focusNode: passwordFocus,
                obscureText: obscurePassword,
                textInputAction: TextInputAction.done,
                autofillHints: const [AutofillHints.password],
                style: GoogleFonts.prompt(fontSize: 16),
                decoration: loginFieldDecoration(
                  label: 'รหัสผ่าน',
                  prefix: FontAwesomeIcons.lock,
                  suffix: IconButton(
                    tooltip: obscurePassword
                        ? 'แสดงรหัสผ่าน'
                        : 'ซ่อนรหัสผ่าน',
                    onPressed: onToggleObscure,
                    icon: FaIcon(
                      obscurePassword
                          ? FontAwesomeIcons.eye
                          : FontAwesomeIcons.eyeSlash,
                      size: 18,
                      color: AppTheme.gray600,
                    ),
                  ),
                ),
                validator: (v) {
                  if (v == null || v.isEmpty) {
                    return 'กรุณากรอกรหัสผ่าน';
                  }
                  return null;
                },
                onFieldSubmitted: (_) {
                  if (_formLocked) return;
                  FocusManager.instance.primaryFocus?.unfocus();
                  onSubmit();
                },
              ),
              _loginAlertBox(),
              const SizedBox(height: 28),
              loginGradientButton(
                onPressed: maintenanceMode || _formLocked
                    ? null
                    : () {
                        FocusManager.instance.primaryFocus?.unfocus();
                        onSubmit();
                      },
              ),
              if (onSwitchToImeiLogin != null) ...[
                const SizedBox(height: 8),
                TextButton(
                  onPressed: _formLocked ? null : onSwitchToImeiLogin,
                  child: Text(
                    'กลับไปล็อกอินด้วยเครื่อง',
                    style: GoogleFonts.prompt(
                      fontWeight: FontWeight.w600,
                      color: AppTheme.primary700,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
