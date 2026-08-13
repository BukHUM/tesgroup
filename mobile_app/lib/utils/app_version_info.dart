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

  /// Keep in sync with `pubspec.yaml` `version:` when PackageInfo omits build.
  static const String pubspecVersion = '1.0.2';
  static const String pubspecBuild = '3';

  /// Play Console / pubspec: `1.0.2+3` → `1.0.2 (3)`.
  String get displayLabel => formatDisplayLabel(version, buildNumber);

  static String formatDisplayLabel(String version, [String buildNumber = '']) {
    final v = version.trim().isEmpty ? pubspecVersion : version.trim();
    var build = buildNumber.trim();
    if (build.isEmpty || build == '0') {
      build = v == pubspecVersion ? pubspecBuild : '';
    }
    if (v.isEmpty) {
      return build.isEmpty ? '—' : build;
    }
    if (build.isEmpty) {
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
      final version = info.version.trim().isEmpty ? pubspecVersion : info.version.trim();
      var build = info.buildNumber.trim();
      if (build.isEmpty || build == '0') {
        build = version == pubspecVersion ? pubspecBuild : build;
      }
      _cached = AppVersionInfo._(
        version: version,
        buildNumber: build,
        appName: info.appName,
        packageName: info.packageName,
      );
      return _cached!;
    }();
  }
}
