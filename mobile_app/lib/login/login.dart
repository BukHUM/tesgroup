import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/debug/debug_log_page.dart';
import 'package:flutterapp/home/home1.dart';
import 'package:flutterapp/manual/manual.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Visual parity with Laravel `resources/views/welcome.blade.php` (staff API still uses `uname`).
class Login extends StatefulWidget {
  const Login({super.key});

  @override
  State<Login> createState() => _LoginState();
}

class _LoginState extends State<Login> {
  static const String _prefRemember = 'login_remember_uname';
  static const String _prefLastUname = 'login_last_uname';

  final _formKey = GlobalKey<FormState>();
  final _unameController = TextEditingController();
  final _passwordController = TextEditingController();
  final _passwordFocus = FocusNode();

  String _loginAlert = '';
  bool _obscurePassword = true;
  bool _rememberMe = false;

  @override
  void initState() {
    super.initState();
    _loadSavedUsername();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) checkToken();
    });
  }

  Future<void> _loadSavedUsername() async {
    final p = await SharedPreferences.getInstance();
    if (!mounted) return;
    final remember = p.getBool(_prefRemember) ?? false;
    final last = p.getString(_prefLastUname) ?? '';
    if (remember && last.isNotEmpty) {
      setState(() {
        _rememberMe = true;
        _unameController.text = last;
      });
    }
  }

  Future<void> _persistUsernamePreference() async {
    final p = await SharedPreferences.getInstance();
    if (_rememberMe) {
      await p.setBool(_prefRemember, true);
      await p.setString(_prefLastUname, _unameController.text.trim());
    } else {
      await p.setBool(_prefRemember, false);
      await p.remove(_prefLastUname);
    }
  }

  @override
  void dispose() {
    _unameController.dispose();
    _passwordController.dispose();
    _passwordFocus.dispose();
    super.dispose();
  }

  void checkToken() {
    Services().getGlobalVariable(Services().keyToken).then((value) {
      if (!mounted) return;
      if (value.trim() == '') return;

      Services().accessAuthToken(context).then((res) {
        if (!mounted) return;
        if (res == null) return;
        if (res['statusCode'].toString() == '200') {
          final body = json.decode(res['body'].toString());
          if (body['fnsuccess'].toString() == 'true') {
            Services()
                .setGlobalVariable(Services().keyAllPOS, json.encode(body['allpos']))
                .then((_) {
              Services()
                  .setGlobalVariable(Services().keyQRCODE, json.encode(body['qr']))
                  .then((_) {
                final userList = body['user'];
                if (userList is! List || userList.isEmpty) return;
                final userinfo = userList[0];
                Services()
                    .setGlobalVariable(
                      Services().keyLogIdentity,
                      (userinfo['uname'] ?? '').toString(),
                    )
                    .then((_) {
                  Services()
                      .setGlobalVariable(Services().keyUserProfile, res.toString())
                      .then((_) {
                    sendEnterDataManual().then((_) {
                      Future.delayed(const Duration(milliseconds: 250), () {
                        if (!mounted) return;
                        final route = MaterialPageRoute(
                          builder: (BuildContext context) =>
                              MyHome(userinfo: userinfo),
                        );
                        Navigator.of(context).pushAndRemoveUntil(
                          route,
                          (Route<dynamic> route) => false,
                        );
                      });
                    });
                  });
                });
              });
            });
          }
        }
      }).catchError((_) {});
    }).catchError((_) {});
  }

  Future<void> _submitLogin() async {
    setState(() => _loginAlert = '');
    if (!(_formKey.currentState?.validate() ?? false)) return;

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

      if (res['statusCode'] == 200) {
        _passwordController.clear();
        final ok = await saveToken(res);
        if (!mounted) return;
        if (!ok) {
          sv1.loadingService(context).hide();
        }
      } else if (res['statusCode'].toString() == 'AppVersion') {
        setState(() {
          _loginAlert = '* เวอร์ชันแอปไม่ตรงกับเซิร์ฟเวอร์ โปรดอัปเดตแอป';
        });
        sv1.loadingService(context).hide();
      } else {
        setState(() {
          _loginAlert = '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง';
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
    await sv.setGlobalVariable(sv.keyAllPOS, json.encode(body['allpos']));
    await sv.setGlobalVariable(sv.keyQRCODE, json.encode(body['qr']));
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
    await _persistUsernamePreference();

    if (!mounted) return false;
    Services().loadingService(context).hide();

    final userinfo = users[0];

    Future.delayed(const Duration(milliseconds: 100), () {
      if (!mounted) return;
      sendEnterDataManual().then((_) {
        if (!mounted) return;
        final route = MaterialPageRoute(
          builder: (BuildContext context) => MyHome(userinfo: userinfo),
        );
        Navigator.of(context).pushAndRemoveUntil(
          route,
          (Route<dynamic> route) => false,
        );
      });
    });
    return true;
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
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: AppTheme.gray200, width: 1),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: AppTheme.gray200, width: 1),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: AppTheme.primary500, width: 1.5),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: AppTheme.error, width: 1),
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
          borderRadius: BorderRadius.circular(16),
        ),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const FaIcon(FontAwesomeIcons.rocket, size: 18),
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
      backgroundColor: AppTheme.gray50,
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) {
            return SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 32),
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  minHeight: constraints.maxHeight - 64, // Account for padding
                ),
                child: IntrinsicHeight(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const SizedBox(height: 20),
                      Center(
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(24),
                          child: Image.asset(
                            'images/app_icon_wtms.png',
                            width: 100,
                            height: 100,
                          ),
                        ),
                      ),
                      const SizedBox(height: 24),
                      Text(
                        'WTMS',
                        textAlign: TextAlign.center,
                        style: GoogleFonts.prompt(
                          fontSize: 32,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.primary700,
                          letterSpacing: 1.0,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'Waste Transportation\nManagement System',
                        textAlign: TextAlign.center,
                        style: GoogleFonts.prompt(
                          fontSize: 15,
                          fontWeight: FontWeight.w500,
                          color: AppTheme.gray600,
                          height: 1.3,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        Services().companyName,
                        textAlign: TextAlign.center,
                        style: GoogleFonts.prompt(
                          fontSize: 12,
                          color: AppTheme.gray600,
                        ),
                      ),
                      const SizedBox(height: 48),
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
                            const SizedBox(height: 16),
                            Row(
                              children: [
                                SizedBox(
                                  height: 24,
                                  width: 24,
                                  child: Checkbox(
                                    value: _rememberMe,
                                    activeColor: AppTheme.primary600,
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(4),
                                    ),
                                    onChanged: (v) {
                                      setState(() {
                                        _rememberMe = v ?? false;
                                      });
                                    },
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: GestureDetector(
                                    onTap: () {
                                      setState(() {
                                        _rememberMe = !_rememberMe;
                                      });
                                    },
                                    child: Text(
                                      'จดจำการเข้าสู่ระบบ',
                                      style: GoogleFonts.prompt(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w500,
                                        color: AppTheme.gray700,
                                      ),
                                    ),
                                  ),
                                ),
                              ],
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
                      const SizedBox(height: 24),
                      OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppTheme.gray700,
                          side: const BorderSide(color: AppTheme.gray300, width: 1),
                          backgroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(16),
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
