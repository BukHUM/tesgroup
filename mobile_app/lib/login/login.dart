import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/debug/debug_log_page.dart';
import 'package:flutterapp/home/home1.dart';
import 'package:flutterapp/manual/manual.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/cache/hospital_list_cache.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/services/mobile_master_sync_service.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';

/// Visual parity with Laravel `resources/views/welcome.blade.php` (staff API still uses `uname`).
class Login extends StatefulWidget {
  const Login({super.key});

  @override
  State<Login> createState() => _LoginState();
}

class _LoginState extends State<Login> {
  final _formKey = GlobalKey<FormState>();
  final _unameController = TextEditingController();
  final _passwordController = TextEditingController();
  final _passwordFocus = FocusNode();

  String _loginAlert = '';
  bool _obscurePassword = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) checkToken();
    });
  }

  @override
  void dispose() {
    _unameController.dispose();
    _passwordController.dispose();
    _passwordFocus.dispose();
    super.dispose();
  }

  void checkToken() {
    Services().getGlobalVariable(Services().keyToken).then((value) async {
      if (!mounted) return;
      if (value.trim() == '') return;
      if (!await GpsRequirement.ensureEnabled(context)) return;
      if (!mounted) return;

      Services().accessAuthToken(context).then((res) {
        if (!mounted) return;
        if (res == null) return;
        if (res['statusCode'].toString() == '200') {
          final body = json.decode(res['body'].toString());
          if (body['fnsuccess'].toString() == 'true') {
            _finishTokenRestore(body, res).then((_) {});
          }
        }
      }).catchError((_) {});
    }).catchError((_) {});
  }

  String _loginFailureMessage(dynamic res) {
    final code = res['statusCode'];
    if (code == 408 || code == -1) {
      return '* เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจสอบอินเทอร์เน็ตหรือว่า Laravel เปิดที่ ${ApiConfig.normalizedRoot()}';
    }
    if (code.toString() == 'AppVersion') {
      return '* เวอร์ชันแอปไม่ตรงกับเซิร์ฟเวอร์ โปรดอัปเดตแอป';
    }

    final raw = res['body']?.toString() ?? '';
    if (raw.isEmpty) {
      return '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง (HTTP $code)';
    }

    try {
      final body = json.decode(raw);
      if (body is Map) {
        final serverMsg = body['message']?.toString().trim() ?? '';
        if (serverMsg.contains('ไม่ได้รับอนุญาต')) {
          return '* $serverMsg';
        }
        if (serverMsg.contains('inactive')) {
          return '* บัญชีถูกปิดใช้งาน โปรดติดต่อผู้ดูแลระบบ';
        }
        if (serverMsg.contains('User not found') ||
            serverMsg.contains('Invalid password')) {
          return '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง';
        }
        if (serverMsg.isNotEmpty) {
          return '* $serverMsg';
        }
        if (body['fnsuccess']?.toString() == 'false') {
          return '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง';
        }
      }
    } catch (_) {
      if (raw.contains('ไม่ได้รับอนุญาต')) {
        return '* บัญชีนี้ไม่ได้รับอนุญาตให้เข้าสู่ระบบผ่านแอปมือถือ';
      }
    }

    return '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง';
  }

  Future<void> _submitLogin() async {
    setState(() => _loginAlert = '');
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_passwordController.text.isEmpty) {
      setState(() => _loginAlert = '* กรุณากรอกรหัสผ่าน');
      return;
    }
    if (!await GpsRequirement.ensureEnabled(context)) return;
    if (!mounted) return;

    final sv1 = Services();
    sv1.showLoading = false;
    sv1.loadingService(context).show();

    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/auth/login';
    final params = <String, String>{
      'uname': _unameController.text.trim(),
      'password': _passwordController.text,
    };

    try {
      final res = await sv.postData(params, context, null);
      if (!mounted) return;

      final status = res['statusCode'];
      final okHttp = status == 200 || status == '200';
      if (okHttp) {
        _passwordController.clear();
        final ok = await saveToken(res);
        if (!mounted) return;
        if (!ok) {
          sv1.loadingService(context).hide();
        }
      } else if (status.toString() == 'AppVersion') {
        setState(() {
          _loginAlert = _loginFailureMessage(res);
        });
        sv1.loadingService(context).hide();
      } else {
        setState(() {
          _loginAlert = _loginFailureMessage(res);
        });
        _passwordController.clear();
        sv1.loadingService(context).hide();
      }
    } catch (e, st) {
      debugPrint('login: $e\n$st');
      if (!mounted) return;
      setState(() {
        _loginAlert =
            '* เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจสอบอินเทอร์เน็ตหรือว่า Laravel เปิดที่ ${ApiConfig.normalizedRoot()}';
      });
      sv1.loadingService(context).hide();
    }
  }

  Future<bool> sendEnterDataManual() async {
    bool succ = false;
    final sv1 = Services();
    sv1.showLoading = false;
    await sv1.getGlobalVariable(sv1.keyManualAddQRCODE).then((datas) async {
      if (!mounted) return;
      if (datas == '') {
        succ = true;
        return;
      }
      final sv = Services();
      final params = {'data': datas};
      sv.showLoading = false;
      sv.apiUrl = 'api/localstorage/data/save';
      if (!mounted) return;
      await sv.postData(params, context, null).then((res) {
        if (!mounted) return;
        succ = true;
        if (res['statusCode'] == 200) {
          final body = json.decode(res['body'].toString());
          if (body['fnsuccess'] == 'true') {
            Services().setGlobalVariable(Services().keyManualAddQRCODE, '');
          }
        }
      }).catchError((_) {
        succ = true;
      });
    });
    return succ;
  }

  Future<bool> saveToken(dynamic res) async {
    final body = json.decode(res['body'].toString());
    if (body['fnsuccess'].toString() != 'true') {
      if (mounted) {
        setState(() {
          _loginAlert =
              '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง ${body['message'] != null ? '[${body['message']}]' : ''}';
        });
      }
      _passwordController.clear();
      return false;
    }

    final users = body['user'];
    if (users is! List || users.isEmpty) {
      if (mounted) {
        setState(() {
          _loginAlert = '* เข้าสู่ระบบแล้วแต่ไม่พบข้อมูลผู้ใช้ โปรดติดต่อผู้ดูแลระบบ';
        });
      }
      return false;
    }

    final sv = Services();
    sv.showLoading = false;
    await MobileMasterSyncService.instance.applyAuthPayload(
      Map<String, dynamic>.from(body as Map),
    );
    final tokenMap = <String, dynamic>{
      'tes_token': body['tes_token'],
      'secret': body['secret'],
    };
    final orig = body['original_token'];
    if (orig != null && orig.toString().trim().isNotEmpty) {
      tokenMap['original_token'] = orig.toString();
    }
    final jsonBody = json.encode(tokenMap);
    await sv.setGlobalVariable(sv.keyToken, jsonBody);
    await sv.setGlobalVariable(
      sv.keyLogIdentity,
      (users[0]['uname'] ?? '').toString(),
    );

    if (!mounted) return false;
    Services().loadingService(context).hide();

    final userinfo = users[0];
    final cacheKey = MobileCacheUserKey.fromUserinfo(userinfo);
    await HospitalListCache.dropLegacySharedCaches(userKey: cacheKey);
    await HomeStatsCache.instance.clear(userKey: cacheKey);

    await Future<void>.delayed(const Duration(milliseconds: 100));
    if (!mounted) return false;
    if (!MobileSuperUser.isActive(userinfo) &&
        !await GpsRequirement.ensureEnabled(context)) {
      return false;
    }

    await sendEnterDataManual();
    if (!mounted) return false;
    final route = MaterialPageRoute(
      builder: (BuildContext context) => MyHome(userinfo: userinfo),
    );
    Navigator.of(context).pushAndRemoveUntil(
      route,
      (Route<dynamic> route) => false,
    );
    unawaited(
      MobileMasterSyncService.instance.syncFromServerIfStale(context),
    );
    return true;
  }

  Future<void> _finishTokenRestore(dynamic body, dynamic res) async {
    final userList = body['user'];
    if (userList is! List || userList.isEmpty) return;

    await MobileMasterSyncService.instance.applyAuthPayload(
      Map<String, dynamic>.from(body as Map),
    );
    final userinfo = userList[0] as Map<String, dynamic>;
    await Services().setGlobalVariable(
      Services().keyLogIdentity,
      (userinfo['uname'] ?? '').toString(),
    );
    await Services().setGlobalVariable(
      Services().keyUserProfile,
      res.toString(),
    );
    await sendEnterDataManual();
    if (!mounted) return;
    await Future<void>.delayed(const Duration(milliseconds: 250));
    if (!mounted) return;
    if (!MobileSuperUser.isActive(userinfo) &&
        !await GpsRequirement.ensureEnabled(context)) {
      return;
    }
    if (!mounted) return;
    final route = MaterialPageRoute(
      builder: (BuildContext context) => MyHome(userinfo: userinfo),
    );
    Navigator.of(context).pushAndRemoveUntil(
      route,
      (Route<dynamic> route) => false,
    );
    unawaited(
      MobileMasterSyncService.instance.syncFromServerIfStale(context),
    );
  }

  InputDecoration _fieldDecoration({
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

  Widget _loginGradientButton({required VoidCallback onPressed}) {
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.primary50,
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) {
            return SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  minHeight: constraints.maxHeight - 48,
                ),
                child: IntrinsicHeight(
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
                            const SizedBox(height: 28),
                            Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            TextFormField(
                              controller: _unameController,
                              textInputAction: TextInputAction.next,
                              autofillHints: const [AutofillHints.username],
                              style: GoogleFonts.prompt(fontSize: 16),
                              decoration: _fieldDecoration(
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
                                  _passwordFocus.requestFocus(),
                            ),
                            const SizedBox(height: 16),
                            TextFormField(
                              controller: _passwordController,
                              focusNode: _passwordFocus,
                              obscureText: _obscurePassword,
                              textInputAction: TextInputAction.done,
                              autofillHints: const [AutofillHints.password],
                              style: GoogleFonts.prompt(fontSize: 16),
                              decoration: _fieldDecoration(
                                label: 'รหัสผ่าน',
                                prefix: FontAwesomeIcons.lock,
                                suffix: IconButton(
                                  tooltip: _obscurePassword
                                      ? 'แสดงรหัสผ่าน'
                                      : 'ซ่อนรหัสผ่าน',
                                  onPressed: () {
                                    setState(() {
                                      _obscurePassword = !_obscurePassword;
                                    });
                                  },
                                  icon: FaIcon(
                                    _obscurePassword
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
                              onFieldSubmitted: (_) => _submitLogin(),
                            ),
                            if (_loginAlert.isNotEmpty) ...[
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
                                        _loginAlert,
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
                            _loginGradientButton(onPressed: _submitLogin),
                          ],
                        ),
                      ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 20),
                      OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppTheme.gray700,
                          side: const BorderSide(color: AppTheme.gray300, width: 1),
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
                      const Spacer(),
                      const SizedBox(height: 24),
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
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}
