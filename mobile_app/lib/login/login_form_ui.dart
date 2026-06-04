import 'package:flutter/material.dart';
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
    required this.onToggleObscure,
    required this.onSubmit,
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
  final VoidCallback onToggleObscure;
  final VoidCallback onSubmit;

  bool get _formLocked => isRestoringSession || loginInProgress;

  Widget _copyrightFooter(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 12),
      child: Tooltip(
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
              child: SingleChildScrollView(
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
                              'Waste Transportation Management System',
                              textAlign: TextAlign.center,
                              style: GoogleFonts.prompt(
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                                color: AppTheme.gray600,
                                height: 1.35,
                              ),
                            ),
                            if (isRestoringSession) ...[
                              const SizedBox(height: 16),
                              const InlineLoadingBanner(
                                message: 'กำลังเข้าสู่ระบบ…',
                              ),
                            ],
                            const SizedBox(height: 28),
                            IgnorePointer(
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
                                    autofillHints: const [
                                      AutofillHints.username,
                                    ],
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
                                    onFieldSubmitted: (_) =>
                                        passwordFocus.requestFocus(),
                                  ),
                                  const SizedBox(height: 16),
                                  TextFormField(
                                    controller: passwordController,
                                    focusNode: passwordFocus,
                                    obscureText: obscurePassword,
                                    textInputAction: TextInputAction.done,
                                    autofillHints: const [
                                      AutofillHints.password,
                                    ],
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
                                      FocusManager.instance.primaryFocus
                                          ?.unfocus();
                                      onSubmit();
                                    },
                                  ),
                                  if (loginAlert.isNotEmpty) ...[
                                    const SizedBox(height: 16),
                                    Container(
                                      padding: const EdgeInsets.all(12),
                                      decoration: BoxDecoration(
                                        color: AppTheme.error
                                            .withValues(alpha: 0.1),
                                        borderRadius: BorderRadius.circular(12),
                                        border: Border.all(
                                          color: AppTheme.error
                                              .withValues(alpha: 0.35),
                                        ),
                                      ),
                                      child: Row(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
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
                                  const SizedBox(height: 32),
                                  loginGradientButton(
                                    onPressed: maintenanceMode || _formLocked
                                        ? null
                                        : () {
                                            FocusManager.instance.primaryFocus
                                                ?.unfocus();
                                            onSubmit();
                                          },
                                  ),
                                ],
                              ),
                            ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 20),
                      OutlinedButton.icon(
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
                ),
              ),
            ),
            _copyrightFooter(context),
          ],
        ),
      ),
    );
  }
}
