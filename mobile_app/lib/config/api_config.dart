/// Base URL for Laravel API (must end with `/`).
///
/// **Android emulator:** Apache default vhost มักชี้ที่ `htdocs` — ต้องใส่ path ถึง Laravel `public`
/// เช่น `http://10.0.2.2/tesgroup/public/` (ปรับชื่อโฟลเดอร์ให้ตรงกับ `htdocs` ของคุณ)
///
/// รันเช่น:
/// `flutter run -d android --dart-define=API_BASE_URL=http://10.0.2.2/tesgroup/public/`
///
/// **เครื่อง Android จริง:** ใช้ IP LAN ของ PC แทน `10.0.2.2` เช่น
/// `--dart-define=API_BASE_URL=http://192.168.1.10/tesgroup/public/`
///
/// **Chrome / desktop บน PC:** ใช้ vhost ได้ เช่น `http://tesgroup.local/`
class ApiConfig {
  ApiConfig._();

  static const String _fromEnv = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://tesgroup.local/',
  );

  /// Normalized root: non-empty, always has trailing `/`.
  static String normalizedRoot() {
    var u = _fromEnv.trim();
    if (u.isEmpty) {
      return 'http://tesgroup.local/';
    }
    if (!u.endsWith('/')) {
      u = '$u/';
    }
    return u;
  }

  /// Same as [normalizedRoot] without trailing `/` (e.g. display or URL building).
  static String rootWithoutTrailingSlash() {
    final r = normalizedRoot();
    if (r.length > 1 && r.endsWith('/')) {
      return r.substring(0, r.length - 1);
    }
    return r;
  }
}
