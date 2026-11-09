import 'package:flutter/material.dart';
import 'package:flutterapp/home/home_server_clock.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/user_avatar_image.dart';
import 'package:intl/intl.dart';

/// แถวทักทายบนหน้าแรก — แทนการ์ดโปรไฟล์ + การ์ดนาฬิกา
/// [showProfile] = widget `employee_profile`, [showClock] = widget `server_clock` (ตั้งค่าได้ต่อบทบาท)
class HomeGreetingRow extends StatelessWidget {
  const HomeGreetingRow({
    super.key,
    required this.userinfo,
    required this.showProfile,
    required this.showClock,
    this.clock,
    this.padding = const EdgeInsets.symmetric(
      horizontal: AppTheme.screenPaddingH,
    ),
  });

  final dynamic userinfo;

  /// ต้องส่งมาเมื่อ [showClock] เป็น true
  final HomeServerClock? clock;
  final bool showProfile;
  final bool showClock;
  final EdgeInsetsGeometry padding;

  String _gv(String key) {
    final u = userinfo;
    if (u is! Map) return '';
    return u[key]?.toString().trim() ?? '';
  }

  String get _name {
    final full = _gv('full_name');
    if (full.isNotEmpty) return full;
    final joined = [
      _gv('first_name'),
      _gv('last_name'),
    ].where((p) => p.isNotEmpty).join(' ');
    return joined.isNotEmpty ? joined : _gv('uname');
  }

  String get _subtitle {
    final routes = userinfo is Map ? userinfo['work_route_list'] : null;
    final firstRoute = routes is List && routes.isNotEmpty
        ? routes.first.toString().trim()
        : _gv('work_route_labels').split(',').first.trim();
    return [
      _gv('position_name'),
      firstRoute,
    ].where((p) => p.isNotEmpty && p != '—').join(' · ');
  }

  String get _initials {
    final parts = _name.split(RegExp(r'\s+')).where((p) => p.isNotEmpty);
    return parts.take(2).map((p) => p.characters.first).join();
  }

  @override
  Widget build(BuildContext context) {
    final serverClock = showClock ? clock : null;
    if (!showProfile && serverClock == null) return const SizedBox.shrink();
    final subtitle = _subtitle;
    return Padding(
      padding: padding,
      child: Row(
        children: [
          if (showProfile) ...[
            Container(
              padding: const EdgeInsets.all(2),
              decoration: const BoxDecoration(
                shape: BoxShape.circle,
                color: AppHomeColors.logoGreen,
              ),
              child: Container(
                padding: const EdgeInsets.all(2),
                decoration: const BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white,
                ),
                child: UserAvatarImage(
                  userinfo: userinfo,
                  size: 36,
                  initials: _initials,
                ),
              ),
            ),
            const SizedBox(width: AppTheme.gapLg),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: AppHomeColors.ink900,
                    ),
                  ),
                  if (subtitle.isNotEmpty)
                    Text(
                      subtitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 12,
                        color: AppHomeColors.ink500,
                      ),
                    ),
                ],
              ),
            ),
          ] else
            const Spacer(),
          if (serverClock != null)
            ValueListenableBuilder<DateTime>(
              valueListenable: serverClock.notifier,
              builder: (context, value, _) {
                final waiting = serverClock.hasError;
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(
                      waiting ? '--:--' : DateFormat('HH:mm').format(value),
                      style: AppTheme.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: AppHomeColors.ink900,
                      ),
                    ),
                    Text(
                      waiting
                          ? 'รอเวลาเซิร์ฟเวอร์…'
                          : formatHomeThaiDate(value),
                      style: AppTheme.prompt(
                        fontSize: 12,
                        color: waiting ? AppTheme.error : AppHomeColors.ink500,
                      ),
                    ),
                  ],
                );
              },
            ),
        ],
      ),
    );
  }
}
