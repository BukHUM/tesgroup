import 'package:flutterapp/config/api_config.dart';

/// Resolved avatar URL from login profile (`userinfo`).
class UserAvatarUrl {
  const UserAvatarUrl({
    required this.url,
    required this.requiresAuth,
    this.apiPath,
  });

  final String url;
  final bool requiresAuth;

  /// Relative path for [AppApiClient] when [requiresAuth] (e.g. `api/auth/avatar-image`).
  final String? apiPath;

  static UserAvatarUrl? fromUserinfo(dynamic userinfo) {
    if (userinfo is! Map) {
      return null;
    }

    final bust = userinfo['avatar_cache_bust']?.toString().trim() ?? '';

    final url = userinfo['avatar_url']?.toString().trim() ?? '';
    if (url.isNotEmpty) {
      final authRaw = userinfo['avatar_auth'];
      final requiresAuth = authRaw == 1 ||
          authRaw == true ||
          authRaw?.toString() == '1';
      return UserAvatarUrl(
        url: _withCacheBust(url, bust),
        requiresAuth: requiresAuth,
        apiPath: requiresAuth ? 'api/auth/avatar-image' : null,
      );
    }

    final img = _normalizeStoredUserImg(
      userinfo['user_img']?.toString() ?? '',
      userinfo['id']?.toString(),
    );
    if (img == null || img.isEmpty) {
      return null;
    }

    final root = ApiConfig.normalizedRoot();
    if (img.contains('user_avatars/')) {
      return UserAvatarUrl(
        url: _withCacheBust('${root}api/auth/avatar-image', bust),
        requiresAuth: true,
        apiPath: 'api/auth/avatar-image',
      );
    }

    return UserAvatarUrl(
      url: _withCacheBust('${root}storage/$img', bust),
      requiresAuth: false,
    );
  }

  /// Legacy SQL used `CONCAT('img', id, '/', user_img)` — strip when present.
  static String? _normalizeStoredUserImg(String raw, String? userId) {
    var img = raw.trim();
    if (img.isEmpty) {
      return null;
    }

    final legacyPrefix = RegExp(r'^img\d+/(.+)$');
    final match = legacyPrefix.firstMatch(img);
    if (match != null) {
      img = match.group(1)!.trim();
    }

    if (!img.contains('/') && userId != null && userId.isNotEmpty) {
      img = 'img$userId/$img';
    }

    return img;
  }

  static String _withCacheBust(String url, String bust) {
    if (bust.isEmpty) {
      return url;
    }
    // Laravel signed URL — ห้ามต่อ query เพิ่มหลัง sign ไม่งั้นได้ 403
    if (url.contains('signature=')) {
      return url;
    }
    final sep = url.contains('?') ? '&' : '?';
    return '$url${sep}v=$bust';
  }

  /// Path + query relative to API root for HTTP GET.
  String get relativeRequestPath {
    final parsed = Uri.tryParse(url);
    if (parsed != null && parsed.path.isNotEmpty) {
      final path =
          parsed.path.startsWith('/') ? parsed.path.substring(1) : parsed.path;
      final q = parsed.hasQuery ? '?${parsed.query}' : '';
      return '$path$q';
    }
    return url;
  }

  /// URI สำหรับโหลดรูป — ใช้ URL เต็มจาก API (signed URL) โดยตรง
  static Uri requestUri(UserAvatarUrl meta) {
    final parsed = Uri.tryParse(meta.url);
    if (parsed != null &&
        parsed.hasScheme &&
        (parsed.scheme == 'http' || parsed.scheme == 'https')) {
      return parsed;
    }
    return Uri.parse('${ApiConfig.normalizedRoot()}${meta.relativeRequestPath}');
  }
}
