import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/user_avatar_url.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

/// รูปพนักงานจากโปรไฟล์ login — รองรับ legacy storage และ avatar ใหม่ (Sanctum).
class UserAvatarImage extends StatelessWidget {
  const UserAvatarImage({
    super.key,
    required this.userinfo,
    this.size = 64,
    this.initials,
  });

  final dynamic userinfo;
  final double size;
  final String? initials;

  @override
  Widget build(BuildContext context) {
    final meta = UserAvatarUrl.fromUserinfo(userinfo);
    if (meta == null) {
      return _placeholder();
    }

    if (meta.requiresAuth) {
      return FutureBuilder<String>(
        future: Services().getToken(),
        builder: (context, snapshot) {
          final token = snapshot.data ?? '';
          if (token.isEmpty) {
            return _placeholder();
          }
          return _networkImage(
            meta.url,
            headers: {'Authorization': 'Bearer $token'},
          );
        },
      );
    }

    return _networkImage(meta.url);
  }

  Widget _networkImage(
    String url, {
    Map<String, String>? headers,
  }) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: Image.network(
        url,
        width: size,
        height: size,
        fit: BoxFit.cover,
        headers: headers,
        errorBuilder: (_, __, ___) => _placeholder(),
        loadingBuilder: (context, child, progress) {
          if (progress == null) {
            return child;
          }
          return _placeholder(showSpinner: true);
        },
      ),
    );
  }

  Widget _placeholder({bool showSpinner = false}) {
    final label = (initials ?? '').trim();
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: AppTheme.primary100,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.primary200),
      ),
      alignment: Alignment.center,
      child: showSpinner
          ? SizedBox(
              width: size * 0.35,
              height: size * 0.35,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                color: AppTheme.primary600.withValues(alpha: 0.7),
              ),
            )
          : label.isNotEmpty
              ? Text(
                  label,
                  style: AppTheme.prompt(
                    fontSize: size * 0.28,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.primary700,
                  ),
                )
              : FaIcon(
                  FontAwesomeIcons.user,
                  size: size * 0.38,
                  color: AppTheme.primary600,
                ),
    );
  }
}
