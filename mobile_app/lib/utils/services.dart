import 'package:another_flushbar/flushbar.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/api/mobile_api_body_codec.dart';
import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/login/login_imei.dart';
import 'package:flutterapp/utils/app_mobile_http.dart';
import 'package:flutterapp/utils/services_dialogs.dart';
import 'package:flutterapp/utils/services_format.dart';
import 'package:flutterapp/utils/services_prefs.dart';
import 'package:flutterapp/utils/services_thai_bytes.dart';
import 'package:flutterapp/utils/token_secure_store.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';

export 'services_models.dart';

/// App-wide facade: HTTP, dialogs, prefs, formatting (split into part files).
class Services {
  Services() {
    _http = AppMobileHttp(
      clientAppVersion: appVersion,
      readBearerToken: getToken,
      onAppVersionBlocked: (ctx, serverVer) => alertOK(
        ctx,
        'อัพเดทเวอร์ชั่น!!!',
        'โปรดอัปเดตแอปเป็นเวอร์ชัน $serverVer ขึ้นไป (เวอร์ชันปัจจุบัน $appVersion)',
      ),
    );
  }

  late final AppMobileHttp _http;
  final ServicesPrefs _prefs = ServicesPrefs();

  final String appVersion = '1.21';

  String host2 = ApiConfig.normalizedRoot();

  final String keyLocalCheckIN = 'LocalCheckIN';
  final String keyCarID = 'LocalCarID';
  final String keyCarNo = 'LocalCarNo';
  final String keyCheckInPrepareFacID = 'LocalCheckInPrepareFacID';
  final String keyCheckInPrepareSession = 'LocalCheckInPrepareSession';
  final String keyUserProfile = 'LocalUserProfile';
  final String keyToken = TokenSecureStore.storageKey;
  final String keyLogIdentity = 'LocalLogIdentity';

  final String keyAllPOS = 'LocalAllPOS';
  final String keyQRCODE = 'LocalQRCODE';
  final String keyManualAddQRCODE = 'LocalManualAddQRCODE';

  final String bluetoothName = 'TES-GROUP';

  final String companyName = 'บริษัท ไทยเอ็นไวรอนเม้นท์ ซีสเท็มส์ จำกัด';
  final String companyShotName = 'TES Group';

  final String printerIP = '192.168.43.162';

  bool get runOnMobliePhone {
    if (kReleaseMode) return true;
    const allowMock = bool.fromEnvironment('ALLOW_MOCK_QR', defaultValue: false);
    return !allowMock;
  }

  bool showLoading = false;

  String apiUrl = '';

  bool isClientAppVersionOk(dynamic serverAppVer) =>
      AppMobileHttp.isClientVersionOk(appVersion, serverAppVer);

  Future<dynamic> getData(
    params,
    dynamic context,
    aaa, {
    Duration? timeout,
    bool retry = true,
  }) async {
    return _http.get(
      apiUrl: apiUrl,
      context: context is BuildContext ? context : null,
      showLoading: showLoading,
      timeout: timeout,
      retry: retry,
    );
  }

  Future<dynamic> postData(
    params,
    dynamic context,
    aaa, {
    String? idempotencyKey,
    bool retry = false,
  }) async {
    return _http.post(
      apiUrl: apiUrl,
      context: context is BuildContext ? context : null,
      showLoading: showLoading,
      body: params,
      idempotencyKey: idempotencyKey,
      retry: retry,
    );
  }

  /// Typed mobile API envelope — prefer for new code.
  Future<MobileApiEnvelope> getEnvelope(
    dynamic context, {
    Duration? timeout,
    bool retry = true,
  }) async {
    return _http.getEnvelope(
      apiUrl: apiUrl,
      context: context is BuildContext ? context : null,
      showLoading: showLoading,
      timeout: timeout,
      retry: retry,
    );
  }

  Future<MobileApiEnvelope> postEnvelope(
    Object? params,
    dynamic context, {
    String? idempotencyKey,
    bool retry = false,
  }) async {
    return _http.postEnvelope(
      apiUrl: apiUrl,
      context: context is BuildContext ? context : null,
      showLoading: showLoading,
      body: params,
      idempotencyKey: idempotencyKey,
      retry: retry,
    );
  }

  Future<void> revokeAuthTokenOnServer() async {
    final token = await getToken();
    if (token.isEmpty) return;
    try {
      await AppApiClient.instance.post(
        'api/auth/logout',
        headers: MobileApiBodyCodec.buildHeaders(
          bearerToken: token,
          postJson: true,
        ),
        body: MobileApiBodyCodec.encodePostBody({}),
        timeout: const Duration(seconds: 20),
      );
    } catch (_) {}
  }

  Future<dynamic> accessAuthToken(context) async {
    apiUrl = 'api/auth/getUserLogin';
    final value = await postData(
      await loginDeviceMetaParams(),
      context,
      null,
      retry: true,
    );
    if (value['statusCode'] == 200) {
      return value;
    }
    return null;
  }

  Future<String> getToken() => _prefs.readBearerToken();

  Future<bool> setGlobalVariable(String key, String value) =>
      _prefs.setString(key, value, tokenKey: keyToken);

  Future<String> getGlobalVariable(String key) =>
      _prefs.getString(key, tokenKey: keyToken);

  Future<bool> alertYesNo(dynamic context, String title, String content) =>
      ServicesDialogs.alertYesNo(context as BuildContext, title, content);

  Future<bool> showDialogConfirm(dynamic context, String title, String content) =>
      ServicesDialogs.showDialogConfirm(context as BuildContext, title, content);

  Future<String> showDialogEnterData(
    dynamic context,
    String title,
    String content,
  ) =>
      ServicesDialogs.showDialogEnterData(context as BuildContext, title, content);

  Future<bool> alertOK(dynamic context, String title, String content) =>
      ServicesDialogs.alertOK(context as BuildContext, title, content);

  Flushbar? flushBarAlert(
    dynamic context,
    String title,
    String message,
    int duration,
    bool colorRED,
  ) =>
      ServicesDialogs.flushBarAlert(
        context as BuildContext,
        title,
        message,
        duration,
        colorRED,
      );

  /// สถานะกำลังทำงาน (เช่น GPS) — dismiss ได้
  Flushbar? flushBarProgress(
    dynamic context,
    String title,
    String message,
    int duration,
  ) =>
      ServicesDialogs.flushBarProgress(
        context as BuildContext,
        title,
        message,
        duration,
      );

  ProgressDialog loadingService(context) {
    return ProgressDialog(
      context as BuildContext,
      type: ProgressDialogType.plain,
      isDismissible: true,
      showLogs: true,
    );
  }

  String fnnum(dynamic number, int decimal) =>
      formatServiceNumber(number, decimal);

  List<int> toRawByte(String txt) => thaiTextToRawBytes(txt);

  Uint8List toUint8List(String txt) => thaiTextToUint8List(txt);
}
