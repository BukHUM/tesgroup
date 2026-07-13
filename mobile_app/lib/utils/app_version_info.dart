import 'package:package_info_plus/package_info_plus.dart';

/// App version from `pubspec.yaml` (`version: x.y.z+n` → name x.y.z, build n).
class AppVersionInfo {
  AppVersionInfo._({
    required this.version,
    required this.buildNumber,
    required this.appName,
    required this.packageName,
  });

  final String version;
  final String buildNumber;
  final String appName;
  final String packageName;

  /// e.g. `1.0.1 (2)` for pubspec `1.0.1+2`.
  String get displayLabel => formatDisplayLabel(version, buildNumber);

  static String formatDisplayLabel(String version, String buildNumber) {
    final v = version.trim();
    final build = buildNumber.trim();
    if (v.isEmpty) {
      return build.isEmpty ? '—' : build;
    }
    if (build.isEmpty || build == '0') {
      return v;
    }
    return '$v ($build)';
  }

  static AppVersionInfo? _cached;
  static Future<AppVersionInfo>? _loading;

  static Future<AppVersionInfo> load() {
    return _loading ??= () async {
      if (_cached != null) {
        return _cached!;
      }
      final info = await PackageInfo.fromPlatform();
      _cached = AppVersionInfo._(
        version: info.version,
        buildNumber: info.buildNumber,
        appName: info.appName,
        packageName: info.packageName,
      );
      return _cached!;
    }();
  }
}
