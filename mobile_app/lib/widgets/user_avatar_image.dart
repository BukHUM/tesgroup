import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/user_avatar_url.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

/// รูปพนักงานจากโปรไฟล์ login — signed URL หรือ Sanctum fallback
class UserAvatarImage extends StatefulWidget {
  const UserAvatarImage({
    super.key,
    required this.userinfo,
    this.size = 64,
    this.initials,
    this.showSpinnerUntilReady = false,
  });

  final dynamic userinfo;
  final double size;
  final String? initials;
  final bool showSpinnerUntilReady;

  @override
  State<UserAvatarImage> createState() => _UserAvatarImageState();
}

class _UserAvatarImageState extends State<UserAvatarImage> {
  /// In-memory bytes keyed by profile avatar identity (shared across widgets).
  static final Map<String, Uint8List> _memoryCache = <String, Uint8List>{};

  Uint8List? _bytes;
  bool _failed = false;
  bool _loading = false;

  static String _profileAvatarKey(dynamic userinfo) {
    if (userinfo is! Map) {
      return '';
    }
    return [
      userinfo['avatar_url'],
      userinfo['avatar_cache_bust'],
      userinfo['user_img'],
      userinfo['avatar_auth'],
    ].join('|');
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(UserAvatarImage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (_profileAvatarKey(oldWidget.userinfo) !=
        _profileAvatarKey(widget.userinfo)) {
      _bytes = null;
      _failed = false;
      _load();
    }
  }

  Future<void> _load() async {
    final meta = UserAvatarUrl.fromUserinfo(widget.userinfo);
    if (meta == null) {
      if (mounted) {
        setState(() {
          _bytes = null;
          _failed = false;
          _loading = false;
        });
      }
      return;
    }

    final cacheKey = _profileAvatarKey(widget.userinfo);
    final cached = cacheKey.isEmpty ? null : _memoryCache[cacheKey];
    if (cached != null && cached.isNotEmpty) {
      if (mounted) {
        setState(() {
          _bytes = cached;
          _loading = false;
          _failed = false;
        });
      }
      return;
    }

    if (mounted) {
      setState(() {
        _loading = true;
        _failed = false;
      });
    }

    try {
      final uri = UserAvatarUrl.requestUri(meta);
      Map<String, String>? headers;
      if (meta.requiresAuth) {
        final token = await Services().getToken();
        if (token.isEmpty) {
          throw StateError('missing bearer token');
        }
        headers = {'Authorization': 'Bearer $token'};
      }

      final res = await AppApiClient.instance.getUri(
        uri,
        headers: headers,
        timeout: const Duration(seconds: 15),
      );
      if (res.statusCode != 200) {
        throw StateError('avatar http ${res.statusCode}');
      }
      final bytes = res.bodyBytes;
      if (cacheKey.isNotEmpty && bytes.isNotEmpty) {
        _memoryCache[cacheKey] = bytes;
        if (_memoryCache.length > 24) {
          _memoryCache.remove(_memoryCache.keys.first);
        }
      }
      if (!mounted) return;
      setState(() {
        _bytes = bytes;
        _loading = false;
        _failed = false;
      });
    } catch (e, st) {
      if (kDebugMode) {
        unawaited(
          AppFileLogger.instance.log(
            'avatar load failed: $e url=${meta.url} auth=${meta.requiresAuth}',
            level: 'W',
          ),
        );
        debugPrint('UserAvatarImage: $e\n$st');
      }
      if (!mounted) return;
      setState(() {
        _bytes = null;
        _loading = false;
        _failed = true;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_bytes != null && _bytes!.isNotEmpty) {
      return ClipRRect(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: Image.memory(
          _bytes!,
          width: widget.size,
          height: widget.size,
          fit: BoxFit.cover,
          gaplessPlayback: true,
          errorBuilder: (_, __, ___) => _placeholder(),
        ),
      );
    }

    return _placeholder(
      showSpinner: (_loading && !_failed) || widget.showSpinnerUntilReady,
    );
  }

  Widget _placeholder({bool showSpinner = false}) {
    final label = (widget.initials ?? '').trim();
    return Container(
      width: widget.size,
      height: widget.size,
      decoration: BoxDecoration(
        color: AppTheme.primary100,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.primary200),
      ),
      alignment: Alignment.center,
      child: showSpinner
          ? SizedBox(
              width: widget.size * 0.35,
              height: widget.size * 0.35,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                color: AppTheme.primary600.withValues(alpha: 0.7),
              ),
            )
          : label.isNotEmpty
              ? Text(
                  label,
                  style: AppTheme.prompt(
                    fontSize: widget.size * 0.28,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.primary700,
                  ),
                )
              : FaIcon(
                  FontAwesomeIcons.user,
                  size: widget.size * 0.38,
                  color: AppTheme.primary600,
                ),
    );
  }
}
