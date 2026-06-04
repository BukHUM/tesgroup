import 'package:flutterapp/utils/token_secure_store.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// SharedPreferences + secure token storage used by [Services].
class ServicesPrefs {
  Future<bool> setString(String key, String value, {required String tokenKey}) async {
    if (key == tokenKey) {
      await TokenSecureStore.instance.writeJsonPayload(value);
      return true;
    }
    final prefs = await SharedPreferences.getInstance();
    return prefs.setString(key, value);
  }

  Future<String> getString(String key, {required String tokenKey}) async {
    if (key == tokenKey) {
      return TokenSecureStore.instance.readJsonPayload();
    }
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(key) ?? '';
  }

  Future<String> readBearerToken() async {
    return TokenSecureStore.instance.readBearerPlain();
  }
}
