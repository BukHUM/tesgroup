import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/login/login_auth.dart';
import 'package:flutterapp/login/login_device_registration.dart';
import 'package:flutterapp/login/login_device_status.dart';
import 'package:flutterapp/login/login_form_ui.dart';
import 'package:flutterapp/login/login_imei.dart';
import 'package:flutterapp/login/login_location.dart';
import 'package:flutterapp/login/login_session.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/token_secure_store.dart';

/// Visual parity with Laravel `resources/views/welcome.blade.php` (staff API still uses `uname`).
class Login extends StatefulWidget {
  const Login({
    super.key,
    this.skipAutoImeiLogin = false,
  });

  /// After explicit logout, stay on login until the user taps enter (no silent re-login).
  final bool skipAutoImeiLogin;

  @override
  State<Login> createState() => _LoginState();
}

class _LoginState extends State<Login> with WidgetsBindingObserver {
  final _formKey = GlobalKey<FormState>();
  final _unameController = TextEditingController();
  final _passwordController = TextEditingController();
  final _passwordFocus = FocusNode();

  String _loginAlert = '';
  bool _obscurePassword = true;
  bool _isRestoringSession = false;
  bool _loginInProgress = false;
  bool _maintenanceMode = false;
  String _maintenanceMessage = '';
  bool _useUsernameLogin = false;
  String _deviceIdDisplay = '';
  String _deviceIdFull = '';
  MobileDeviceIdentity? _deviceIdentity;
  MobileDeviceRegistrationState _deviceRegistrationState =
      MobileDeviceRegistrationState.unknown;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    MobileConfigService.instance.addListener(_onRemoteConfigChanged);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        unawaited(_bootstrapLoginScreen());
      }
    });
  }

  @override
  void dispose() {
    MobileConfigService.instance.removeListener(_onRemoteConfigChanged);
    WidgetsBinding.instance.removeObserver(this);
    _unameController.dispose();
    _passwordController.dispose();
    _passwordFocus.dispose();
    super.dispose();
  }

  void _onRemoteConfigChanged() {
    if (!mounted) return;
    setState(_applyPublicConfigState);
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      unawaited(_refreshPublicConfigInBackground());
    }
  }

  bool _looksLikeMaintenanceAlert(String text) {
    final t = text.trim();
    if (t.isEmpty) return false;
    return t.contains('ปิดปรับปรุง') || t == _maintenanceMessage.trim();
  }

  void _applyPublicConfigState() {
    final wasMaintenance = _maintenanceMode;
    _maintenanceMode = MobileAppPolicy.isMaintenanceMode();
    _maintenanceMessage = MobileAppPolicy.maintenanceMessage();
    if (_maintenanceMode) {
      if (_maintenanceMessage.isNotEmpty) {
        _loginAlert = _maintenanceMessage;
      }
      return;
    }
    if (wasMaintenance || _looksLikeMaintenanceAlert(_loginAlert)) {
      _loginAlert = '';
    }
    _maintenanceMessage = '';
  }

  Future<void> _bootstrapLoginScreen() async {
    await _loadPublicConfigFromCache();
    if (!mounted) return;
    final gpsOk = await loginEnsureGpsEnabled(context);
    if (!mounted || !gpsOk) return;
    await _prepareDeviceIdentity();
    if (!mounted) return;
    await _refreshDeviceRegistrationStatus();
    if (!mounted) return;
    await checkToken();
    if (mounted) {
      unawaited(_refreshPublicConfigInBackground());
    }
  }

  Future<bool> _ensureGpsBeforeLogin() async {
    return loginEnsureGpsEnabled(context, reuseRecentOk: true);
  }

  void _showGpsPermissionAlert({bool autoAttempt = false}) {
    if (autoAttempt) return;
    setState(() {
      _loginAlert = '* ต้องเปิด GPS / อนุญาตตำแหน่งก่อนเข้าสู่ระบบ';
    });
  }

  /// Disk cache first — opening login must not wait on the network (up to 12s).
  Future<void> _loadPublicConfigFromCache() async {
    await MobileConfigService.instance.loadPublicCached();
    if (!mounted) return;
    setState(_applyPublicConfigState);
  }

  Future<void> _refreshPublicConfigInBackground() async {
    await MobileConfigService.instance.refreshPublicFromServer(force: true);
    if (!mounted) return;
    setState(_applyPublicConfigState);
  }

  /// Pull-to-refresh: sync maintenance banner + device registration from server.
  Future<void> _refreshLoginScreen() async {
    await Future.wait<void>([
      _refreshPublicConfigInBackground(),
      _refreshDeviceRegistrationStatus(),
    ]);
  }

  Future<void> _prepareDeviceIdentity() async {
    try {
      final identity = await readMobileDeviceIdentity();
      if (!mounted) return;
      setState(() {
        _deviceIdentity = identity;
        if (identity == null) {
          _deviceIdFull = '';
          _deviceIdDisplay = '';
        } else {
          _deviceIdFull = identity.deviceId;
          _deviceIdDisplay = formatDeviceIdForDisplay(identity.deviceId);
        }
      });
    } catch (_) {
      // Device id optional — user can switch to username login.
    }
  }

  Future<void> _refreshDeviceRegistrationStatus() async {
    final identity = _deviceIdentity;
    if (identity == null) {
      if (!mounted) return;
      setState(() {
        _deviceRegistrationState = MobileDeviceRegistrationState.unknown;
      });
      return;
    }

    final state = await fetchDeviceRegistrationStatus(identity);
    if (!mounted) return;
    setState(() => _deviceRegistrationState = state);
  }

  /// If a prior login saved a token but navigation failed, restore instead of
  /// posting another login (which would stack mobile API sessions server-side).
  Future<bool> _tryRestoreWithExistingToken() async {
    final token = await Services().getGlobalVariable(Services().keyToken);
    if (token.trim().isEmpty || !mounted) return false;

    if (await loginTryFastRestore(context)) return true;
    if (!mounted) return false;

    final sv = Services();
    sv.showLoading = false;
    final res = await sv.accessAuthToken(context);
    if (!mounted) return false;
    if (res == null || res['statusCode'].toString() != '200') return false;

    final body = json.decode(res['body'].toString());
    if (body['fnsuccess'].toString() != 'true') return false;

    await loginFinishTokenRestore(context, body);
    return true;
  }

  Future<void> checkToken() async {
    if (!mounted || _loginInProgress) return;
    if (widget.skipAutoImeiLogin) {
      // Explicit logout — never auto-restore Home from a cached token/profile.
      return;
    }
    setState(() => _isRestoringSession = true);
    try {
      if (await loginTryFastRestore(context)) {
        if (mounted) {
          unawaited(loginRefreshSessionInBackground());
        }
        return;
      }
      if (!mounted) return;

      final token = await Services().getGlobalVariable(Services().keyToken);
      if (token.trim().isEmpty) {
        return;
      }
      if (!mounted || _loginInProgress) return;

      final sv = Services();
      sv.showLoading = false;
      final res = await sv.accessAuthToken(context);
      if (!mounted) return;
      if (res == null) return;
      if (res['statusCode'].toString() != '200') return;

      final body = json.decode(res['body'].toString());
      if (body['fnsuccess'].toString() == 'true') {
        await loginFinishTokenRestore(context, body);
      }
    } catch (_) {
    } finally {
      if (mounted) {
        setState(() => _isRestoringSession = false);
      }
    }
  }

  void _switchToUsernameLogin() {
    setState(() {
      _useUsernameLogin = true;
      _loginAlert = '';
    });
  }

  void _switchToImeiLogin() {
    setState(() {
      _useUsernameLogin = false;
      _loginAlert = '';
    });
  }

  Future<void> _submitImeiLogin({required bool autoAttempt}) async {
    if (!mounted || _loginInProgress || _useUsernameLogin || _maintenanceMode) {
      return;
    }

    final identity = _deviceIdentity ?? await readMobileDeviceIdentity();
    if (!mounted) return;
    if (identity == null) {
      if (!autoAttempt) {
        setState(() {
          _loginAlert =
              '* ไม่พบรหัสเครื่อง กรุณาใช้ล็อกอินด้วยชื่อผู้ใช้ หรือติดต่อผู้ดูแลระบบ';
        });
      }
      return;
    }

    if (!await _ensureGpsBeforeLogin()) {
      if (!mounted) return;
      _showGpsPermissionAlert(autoAttempt: autoAttempt);
      return;
    }
    if (!mounted) return;

    if (await _tryRestoreWithExistingToken()) return;
    if (!mounted || _loginInProgress) return;

    setState(() {
      _loginInProgress = true;
      _loginAlert = '';
      _deviceIdentity = identity;
      _deviceIdFull = identity.deviceId;
      _deviceIdDisplay = formatDeviceIdForDisplay(identity.deviceId);
    });

    final sv1 = Services();
    sv1.showLoading = false;
    if (!autoAttempt) {
      sv1.loadingService(context).show();
    }

    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/auth/login-imei';
    final params = <String, String>{
      'device_id': identity.deviceId,
      'device_platform': identity.platform,
      ...await loginLocationParams(),
      ...await loginDeviceMetaParams(identity: identity),
    };

    var navigatedAway = false;
    try {
      final res = await sv.postData(params, context, null);
      if (!mounted) return;

      final status = res['statusCode'];
      final okHttp = status == 200 || status == '200';
      if (okHttp) {
        final ok = await loginSaveTokenAndNavigate(
          context,
          res,
          onAlert: (msg) => setState(() => _loginAlert = msg),
          onPasswordCleared: () {},
        );
        if (!mounted) return;
        if (ok) {
          navigatedAway = true;
          return;
        }
        if (!autoAttempt) {
          sv1.loadingService(context).hide();
        }
        setState(() {
          _loginAlert =
              '* เข้าสู่ระบบแล้วแต่เปิดหน้าหลักไม่ได้ กรุณาลองใหม่หรือรีสตาร์ทแอป';
        });
      } else {
        final message = loginFailureMessage(res);
        if (!autoAttempt || message.isNotEmpty) {
          setState(() => _loginAlert = message);
        }
        if (!autoAttempt) {
          sv1.loadingService(context).hide();
        }
      }
    } catch (e, st) {
      debugPrint('login-imei: $e\n$st');
      if (!mounted) return;
      if (!autoAttempt) {
        setState(() {
          _loginAlert =
              '* เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจสอบอินเทอร์เน็ตหรือว่า Laravel เปิดที่ ${ApiConfig.normalizedRoot()}';
        });
        sv1.loadingService(context).hide();
      }
    } finally {
      if (mounted && !navigatedAway) {
        setState(() => _loginInProgress = false);
      }
    }
  }

  Future<void> _submitLogin() async {
    if (_loginInProgress) return;
    FocusManager.instance.primaryFocus?.unfocus();
    setState(() => _loginAlert = '');
    if (_maintenanceMode) {
      setState(() => _loginAlert = _maintenanceMessage.isNotEmpty
          ? _maintenanceMessage
          : MobileAppPolicy.maintenanceMessage());
      return;
    }
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_passwordController.text.isEmpty) {
      setState(() => _loginAlert = '* กรุณากรอกรหัสผ่าน');
      return;
    }
    if (!mounted) return;

    if (!await _ensureGpsBeforeLogin()) {
      if (!mounted) return;
      _showGpsPermissionAlert();
      return;
    }
    if (!mounted) return;

    if (await _tryRestoreWithExistingToken()) return;
    if (!mounted) return;

    setState(() => _loginInProgress = true);

    final sv1 = Services();
    sv1.showLoading = false;
    sv1.loadingService(context).show();

    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/auth/login';
    final params = <String, String>{
      'uname': _unameController.text.trim(),
      'password': _passwordController.text,
      ...await loginLocationParams(),
      ...await loginDeviceMetaParams(identity: _deviceIdentity),
    };

    var navigatedAway = false;
    try {
      final res = await sv.postData(params, context, null);
      if (!mounted) return;

      final status = res['statusCode'];
      final okHttp = status == 200 || status == '200';
      if (okHttp) {
        final ok = await loginSaveTokenAndNavigate(
          context,
          res,
          onAlert: (msg) => setState(() => _loginAlert = msg),
          onPasswordCleared: () => _passwordController.clear(),
        );
        if (!mounted) return;
        if (ok) {
          navigatedAway = true;
          return;
        }
        sv1.loadingService(context).hide();
        setState(() {
          _loginAlert =
              '* เข้าสู่ระบบแล้วแต่เปิดหน้าหลักไม่ได้ กรุณาลองใหม่หรือรีสตาร์ทแอป';
        });
      } else if (status.toString() == 'AppVersion') {
        setState(() {
          _loginAlert = loginFailureMessage(res);
        });
        sv1.loadingService(context).hide();
      } else {
        setState(() {
          _loginAlert = loginFailureMessage(res);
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
    } finally {
      if (mounted && !navigatedAway) {
        setState(() => _loginInProgress = false);
      }
    }
  }

  Future<void> _requestDeviceRegistration() async {
    if (!mounted || _loginInProgress || _maintenanceMode) {
      return;
    }

    final identity = _deviceIdentity ?? await readMobileDeviceIdentity();
    if (!mounted || identity == null) {
      setState(() {
        _loginAlert =
            '* ไม่พบรหัสเครื่อง กรุณาติดต่อผู้ดูแลระบบ หรือใช้ล็อกอินด้วยชื่อผู้ใช้';
      });
      return;
    }

    final form = await showDeviceRegistrationDialog(
      context: context,
      deviceId: identity.deviceId,
    );
    if (!mounted || form == null) {
      return;
    }

    setState(() {
      _loginInProgress = true;
      _loginAlert = '';
    });

    try {
      await submitDeviceRegistrationRequest(
        context: context,
        userCode: form.userCode,
        identity: identity,
        deviceNote: form.deviceNote,
      );
      if (!mounted) return;
      setState(() {
        _deviceRegistrationState = const MobileDeviceRegistrationState(
          status: MobileDeviceRegistrationStatus.pending,
          message: 'ส่งคำขอลงทะเบียนแล้ว — รอผู้ดูแลระบบอนุมัติ',
        );
      });
      unawaited(_refreshDeviceRegistrationStatus());
    } catch (e) {
      if (!mounted) return;
      final message = e is PlatformException &&
              TokenSecureStore.isCorruptSecureReadError(e)
          ? 'ข้อมูลเข้าสู่ระบบเก่าในเครื่องเสียหาย — ลองส่งคำขออีกครั้ง (หรือล็อกอินด้วยชื่อผู้ใช้)'
          : e.toString().replaceFirst('Exception: ', '');
      setState(() {
        _loginAlert = '* $message';
      });
    } finally {
      if (mounted) {
        setState(() => _loginInProgress = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return LoginScreenBody(
      formKey: _formKey,
      unameController: _unameController,
      passwordController: _passwordController,
      passwordFocus: _passwordFocus,
      obscurePassword: _obscurePassword,
      loginAlert: _loginAlert,
      isRestoringSession: _isRestoringSession,
      loginInProgress: _loginInProgress,
      maintenanceMode: _maintenanceMode,
      useUsernameLogin: _useUsernameLogin,
      deviceIdDisplay: _deviceIdDisplay,
      deviceIdFull: _deviceIdFull,
      deviceRegistrationStatus: _deviceRegistrationState.status,
      deviceRegistrationMessage: _deviceRegistrationState.message,
      onToggleObscure: () {
        setState(() => _obscurePassword = !_obscurePassword);
      },
      onSubmit: () => unawaited(_submitLogin()),
      onSubmitImei: () => unawaited(_submitImeiLogin(autoAttempt: false)),
      onSwitchToUsernameLogin: _switchToUsernameLogin,
      onSwitchToImeiLogin: _switchToImeiLogin,
      showUsernameLoginOption: true,
      onRequestDeviceRegistration: () => unawaited(_requestDeviceRegistration()),
      onRefresh: _refreshLoginScreen,
      showLoginEmergencyManual: MobileAppPolicy.showLoginEmergencyManual(),
    );
  }
}
