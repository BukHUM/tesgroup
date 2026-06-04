import 'package:flutterapp/config/api_config.dart';

/// Resolved avatar URL from login profile (`userinfo`).
class UserAvatarUrl {
  const UserAvatarUrl({
    required this.url,
    required this.requiresAuth,
  });

  final String url;
  final bool requiresAuth;

  static UserAvatarUrl? fromUserinfo(dynamic userinfo) {
    if (userinfo is! Map) {
      return null;
    }

    final url = userinfo['avatar_url']?.toString().trim() ?? '';
    if (url.isNotEmpty) {
      final authRaw = userinfo['avatar_auth'];
      final requiresAuth = authRaw == 1 ||
          authRaw == true ||
          authRaw?.toString() == '1';
      return UserAvatarUrl(url: url, requiresAuth: requiresAuth);
    }

    final img = userinfo['user_img']?.toString().trim() ?? '';
    if (img.isEmpty) {
      return null;
    }

    final root = ApiConfig.normalizedRoot();
    if (img.contains('user_avatars/')) {
      return UserAvatarUrl(
        url: '${root}api/auth/avatar-image',
        requiresAuth: true,
      );
    }

    return UserAvatarUrl(
      url: '${root}storage/$img',
      requiresAuth: false,
    );
  }
}
