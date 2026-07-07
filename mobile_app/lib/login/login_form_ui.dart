import 'dart:ui' show FontFeature;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/login/login_device_status.dart';
import 'package:flutterapp/debug/debug_log_page.dart';
import 'package:flutterapp/manual/manual.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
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
      fontSize: 15,
      color: AppTheme.gray600,
    ),
    floatingLabelStyle: GoogleFonts.prompt(
      fontWeight: FontWeight.w600,
      color: AppTheme.primary600,
    ),
    prefixIcon: Icon(prefix, color: AppTheme.gray600, size: 20),
    suffixIcon: suffix,
    filled: true,
    fillColor: Colors.white,
    contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
    border: OutlineInputBorder(
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      borderSide: const BorderSide(color: AppTheme.gray300, width: 1),
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      borderSide: const BorderSide(color: AppTheme.gray300, width: 1),
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      borderSide: const BorderSide(color: AppTheme.primary500, width: 1.5),
    ),
    errorBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      borderSide: const BorderSide(color: AppTheme.error, width: 1.5),
    ),
  );
}

Widget loginGradientButton({required VoidCallback? onPressed}) {
  return ElevatedButton(
    onPressed: onPressed,
    style: ElevatedButton.styleFrom(
      backgroundColor: AppTheme.primary600,
      foregroundColor: Colors.white,
      elevation: 0,
      padding: const EdgeInsets.symmetric(vertical: 16),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      ),
    ),
    child: Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        const FaIcon(FontAwesomeIcons.rightToBracket, size: 18),
        const SizedBox(width: 10),
        Text(
          'เข้าสู่ระบบ',
          style: GoogleFonts.prompt(
            fontSize: 17,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    ),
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
    required Color borderColor,
    required String title,
    String? subtitle,
  }) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: borderColor),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          FaIcon(icon, size: 18, color: iconColor),
          const SizedBox(width: 10),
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
          borderColor: const Color(0xFFFDE68A),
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
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 12),
      child: Column(
        children: [
          Text(
            'ระบบจัดการขนส่งมูลฝอยติดเชื้อ',
            textAlign: TextAlign.center,
            style: GoogleFonts.prompt(
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: AppTheme.gray600,
              height: 1.35,
            ),
          ),
          const SizedBox(height: 6),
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
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                  color: AppTheme.gray600,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.primary50,
      body: SafeArea(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Expanded(
              child: RefreshIndicator(
                color: AppTheme.primary600,
                onRefresh: onRefresh ?? () async {},
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                      const SizedBox(height: 12),
                      TesElevatedCard(
                        padding: const EdgeInsets.fromLTRB(24, 28, 24, 28),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Center(
                              child: Image.asset(
                                'images/logo-removebg-preview.png',
                                width: 260,
                                height: 72,
                                fit: BoxFit.contain,
                              ),
                            ),
                            const SizedBox(height: 20),
                            if (maintenanceMode) ...[
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFFEF2F2),
                                  borderRadius:
                                      BorderRadius.circular(AppTheme.radiusMd),
                                  border: Border.all(
                                    color: const Color(0xFFFECACA),
                                  ),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Icon(
                                      Icons.build_circle_outlined,
                                      color: Color(0xFFB91C1C),
                                      size: 20,
                                    ),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Text(
                                        loginAlert.isNotEmpty
                                            ? loginAlert
                                            : 'ระบบปิดปรับปรุงชั่วคราว',
                                        style: GoogleFonts.prompt(
                                          fontSize: 13,
                                          color: const Color(0xFF991B1B),
                                          height: 1.35,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 16),
                            ],
                            Text(
                              'WTMS (E-Manifest System)',
                              textAlign: TextAlign.center,
                              style: GoogleFonts.prompt(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: AppTheme.gray600,
                                height: 1.35,
                              ),
                            ),
                            if (isRestoringSession || (loginInProgress && !useUsernameLogin)) ...[
                              const SizedBox(height: 16),
                              InlineLoadingBanner(
                                message: isRestoringSession
                                    ? 'กำลังเข้าสู่ระบบ…'
                                    : 'กำลังเข้าสู่ระบบด้วยเครื่อง…',
                              ),
                            ],
                            const SizedBox(height: 28),
                            if (!useUsernameLogin)
                              _imeiLoginPanel(context)
                            else
                              _usernameLoginPanel(context),
                          ],
                        ),
                      ),
                      if (showLoginEmergencyManual) ...[
                        const SizedBox(height: 20),
                        OutlinedButton.icon(
                          key: const Key('login_emergency_manual_button'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: AppTheme.gray700,
                            side: const BorderSide(
                              color: AppTheme.gray300,
                              width: 1,
                            ),
                            backgroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 14),
                            shape: RoundedRectangleBorder(
                              borderRadius:
                                  BorderRadius.circular(AppTheme.radiusMd),
                            ),
                          ),
                          onPressed: () {
                            Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (context) => const ManualPage(),
                              ),
                            );
                          },
                          icon: const FaIcon(
                            FontAwesomeIcons.triangleExclamation,
                            size: 16,
                            color: AppTheme.error,
                          ),
                          label: Text(
                            'ทำรายการฉุกเฉิน',
                            style: GoogleFonts.prompt(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ],
                  ],
                ),
              ),
              ),
            ),
            _copyrightFooter(context),
          ],
        ),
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
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: AppTheme.error.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: AppTheme.error.withValues(alpha: 0.35),
            ),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const FaIcon(
                FontAwesomeIcons.triangleExclamation,
                size: 18,
                color: AppTheme.error,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  loginAlert,
                  style: GoogleFonts.prompt(
                    fontSize: 13,
                    color: const Color(0xFF991B1B),
                    height: 1.35,
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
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
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                border: Border.all(color: AppTheme.primary100),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      const FaIcon(
                        FontAwesomeIcons.mobileScreen,
                        size: 20,
                        color: AppTheme.primary600,
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          'เข้าสู่ระบบด้วยเครื่องที่ลงทะเบียน',
                          style: GoogleFonts.prompt(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.gray800,
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (deviceRegistrationStatus ==
                      MobileDeviceRegistrationStatus.pending) ...[
                    const SizedBox(height: 10),
                    _deviceRegistrationStatusPanel(),
                  ] else if (_copyableDeviceId != null &&
                      _showDeviceRegistrationActions) ...[
                    const SizedBox(height: 10),
                    Text(
                      'รหัสเครื่อง (แจ้งผู้ดูแลระบบเพื่อลงทะเบียน):',
                      style: GoogleFonts.prompt(
                        fontSize: 11,
                        color: AppTheme.gray600,
                      ),
                    ),
                    const SizedBox(height: 4),
                    SelectableText(
                      _copyableDeviceId!,
                      style: GoogleFonts.prompt(
                        fontSize: 12,
                        color: AppTheme.gray800,
                        fontFeatures: const [FontFeature.tabularFigures()],
                      ).copyWith(fontFamily: 'monospace'),
                    ),
                    const SizedBox(height: 8),
                    OutlinedButton.icon(
                      key: const Key('login_copy_device_id'),
                      onPressed: _formLocked
                          ? null
                          : () => _copyDeviceId(context),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppTheme.primary700,
                        side: const BorderSide(color: AppTheme.primary200),
                        backgroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        shape: RoundedRectangleBorder(
                          borderRadius:
                              BorderRadius.circular(AppTheme.radiusMd),
                        ),
                      ),
                      icon: const FaIcon(
                        FontAwesomeIcons.copy,
                        size: 14,
                        color: AppTheme.primary700,
                      ),
                      label: Text(
                        'คัดลอกรหัสเครื่อง',
                        style: GoogleFonts.prompt(
                          fontWeight: FontWeight.w600,
                          fontSize: 13,
                        ),
                      ),
                    ),
                    if (onRequestDeviceRegistration != null) ...[
                      const SizedBox(height: 8),
                      OutlinedButton.icon(
                        key: const Key('login_request_device_registration'),
                        onPressed: _formLocked
                            ? null
                            : onRequestDeviceRegistration,
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppTheme.primary700,
                          side: const BorderSide(color: AppTheme.primary200),
                          backgroundColor: AppTheme.primary50,
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(
                            borderRadius:
                                BorderRadius.circular(AppTheme.radiusMd),
                          ),
                        ),
                        icon: const FaIcon(
                          FontAwesomeIcons.paperPlane,
                          size: 14,
                          color: AppTheme.primary700,
                        ),
                        label: Text(
                          'ส่งคำขอลงทะเบียนเครื่อง',
                          style: GoogleFonts.prompt(
                            fontWeight: FontWeight.w600,
                            fontSize: 13,
                          ),
                        ),
                      ),
                    ],
                  ] else if (deviceIdDisplay.isNotEmpty &&
                      _showDeviceRegistrationActions) ...[
                    const SizedBox(height: 10),
                    Text(
                      'รหัสเครื่อง: $deviceIdDisplay',
                      style: GoogleFonts.prompt(
                        fontSize: 12,
                        color: AppTheme.gray600,
                      ),
                    ),
                  ],
                  if (_showDeviceRegistrationActions) ...[
                    const SizedBox(height: 8),
                    Text(
                      'ระบบจะใช้รหัสเครื่องนี้ตรวจสอบกับที่ผู้ดูแลระบบลงทะเบียนไว้',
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
            const SizedBox(height: 12),
            if (showUsernameLoginOption)
              TextButton.icon(
                onPressed: _formLocked ? null : onSwitchToUsernameLogin,
                icon: const FaIcon(
                  FontAwesomeIcons.lock,
                  size: 16,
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
              const SizedBox(height: 16),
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
              const SizedBox(height: 32),
              loginGradientButton(
                onPressed: maintenanceMode || _formLocked
                    ? null
                    : () {
                        FocusManager.instance.primaryFocus?.unfocus();
                        onSubmit();
                      },
              ),
              if (onSwitchToImeiLogin != null) ...[
                const SizedBox(height: 12),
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
