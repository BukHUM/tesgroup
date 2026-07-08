import 'package:flutter/foundation.dart';

/// Base URL for Laravel API (must end with `/`).
///
/// **Dart defines**
/// - `API_BASE_URL` — full root including trailing slash, e.g.
///   `https://api.example.com/app/public/`
/// - `ALLOW_INSECURE_HTTP` — set to `true` only for non-production builds that
///   must use `http://` (e.g. local XAMPP). Ignored in debug/profile for
///   convenience; in **release**, `http://` is rejected unless this is `true`.
///
/// **Default (no define):** [defaultStagingRoot] — WTMS staging deploy.
///
/// **Local XAMPP:** `--dart-define=API_BASE_URL=http://tesgroup.local/`
///
/// **Android emulator → PC host:** e.g.
/// `--dart-define=API_BASE_URL=http://10.0.2.2/tesgroup/public/`
///
/// **Production (later):** override `API_BASE_URL` at build time; use `https://`
/// and valid TLS; do not ship with `ALLOW_INSECURE_HTTP=true`.
///
/// **S1.3 (optional):** certificate pinning is not enabled in code — add a vetted
/// solution + pin rotation when the API host and ops process are ready.
class ApiConfig {
  ApiConfig._();

  /// WTMS staging — matches `APP_URL` on server (`docs/DEPLOY_AVATAR_UPLOAD.md`).
  static const String defaultStagingRoot = 'https://staging.wtms.thaien.co.th/';

  /// Local dev (XAMPP vhost) — opt-in via `--dart-define=API_BASE_URL=...`.
  static const String localDevRoot = 'http://tesgroup.local/';

  static const String _fromEnv = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: '',
  );

  static const bool _allowInsecureFromEnv = bool.fromEnvironment(
    'ALLOW_INSECURE_HTTP',
    defaultValue: false,
  );

  static String _fallbackRoot() => defaultStagingRoot;

  /// Call from [main] so misconfigured release builds fail fast.
  static void validateForCurrentBuild() {
    normalizedRoot();
  }

  /// Normalized root: non-empty, always has trailing `/`.
  static String normalizedRoot() {
    var u = _fromEnv.trim();
    if (u.isEmpty) {
      u = _fallbackRoot();
    }
    if (!u.endsWith('/')) {
      u = '$u/';
    }
    _enforceTransportSecurity(u);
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

  /// Public privacy policy page on the same WTMS host (Google Play / in-app link).
  static String privacyPolicyUrl() => '${normalizedRoot()}mobile/privacy';

  static void _enforceTransportSecurity(String root) {
    final uri = Uri.tryParse(root);
    if (uri == null || !uri.hasScheme) return;
    if (uri.scheme != 'http') return;

    if (kReleaseMode) {
      if (!_allowInsecureFromEnv) {
        throw StateError(
          'API_BASE_URL uses http in a release build, which is not allowed. '
          'Use https, or for exceptional internal builds only pass '
          '--dart-define=ALLOW_INSECURE_HTTP=true (never for production). '
          'Current value: $root',
        );
      }
    }
  }
}
