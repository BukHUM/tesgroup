import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/user_avatar_image.dart';

/// กล่องรายละเอียดพนักงานบนหน้าแรก
class EmployeeProfileCard extends StatelessWidget {
  const EmployeeProfileCard({
    super.key,
    required this.userinfo,
    this.outerPadding,
    this.avatarSyncPending = false,
  });

  final dynamic userinfo;
  final bool avatarSyncPending;

  /// ค่าเริ่มต้นมี padding แนวนอน — ส่ง [EdgeInsets.zero] เมื่ออยู่ใน scroll ที่มี padding แล้ว
  final EdgeInsetsGeometry? outerPadding;

  String _gv(String key) {
    final u = userinfo;
    if (u is! Map) return '';
    return u[key]?.toString().trim() ?? '';
  }

  (String first, String last) _splitName(String full) {
    final parts =
        full.trim().split(RegExp(r'\s+')).where((p) => p.isNotEmpty).toList();
    if (parts.isEmpty) {
      return ('', '');
    }
    if (parts.length == 1) {
      return (parts.first, '');
    }
    return (parts.first, parts.sublist(1).join(' '));
  }

  String _fullName(String firstName, String lastName) {
    return [firstName, lastName]
        .where((part) => part.isNotEmpty)
        .join(' ')
        .trim();
  }

  String _nameWithEmployeeCode(String fullName, String empCode) {
    final name = fullName.trim();
    final code = empCode.trim();
    if (name.isEmpty) {
      return code;
    }
    if (code.isEmpty) {
      return name;
    }
    return '$name - $code';
  }

  List<String> _workRouteLines(String labels) {
    final list = userinfo is Map ? userinfo['work_route_list'] : null;
    if (list is List) {
      return list
          .map((item) => item.toString().trim())
          .where((item) => item.isNotEmpty && item != '—')
          .toList();
    }

    if (labels.isEmpty) {
      return const [];
    }

    return labels
        .split(RegExp(r',\s*(?=สาย\s)'))
        .map((item) => item.trim())
        .where((item) => item.isNotEmpty && item != '—')
        .toList();
  }

  String _initials(String firstName, String lastName) {
    final parts = [firstName, lastName]
        .where((part) => part.isNotEmpty)
        .map((part) => part.characters.first)
        .take(2)
        .join();
    return parts.toUpperCase();
  }

  Widget _textLine(
    String value, {
    required double fontSize,
    required FontWeight fontWeight,
    required Color color,
    double topGap = 0,
  }) {
    if (value.isEmpty) {
      return const SizedBox.shrink();
    }
    return Padding(
      padding: EdgeInsets.only(top: topGap),
      child: Text(
        value,
        style: AppTheme.prompt(
          fontSize: fontSize,
          fontWeight: fontWeight,
          color: color,
          height: 1.35,
        ),
      ),
    );
  }

  Widget _workRouteList(List<String> routes) {
    if (routes.isEmpty) {
      return const SizedBox.shrink();
    }

    return Padding(
      padding: const EdgeInsets.only(top: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          for (var i = 0; i < routes.length; i++)
            Padding(
              padding: EdgeInsets.only(top: i == 0 ? 0 : 4),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text(
                      '•',
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.primary600,
                        height: 1.35,
                      ),
                    ),
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      routes[i],
                      style: AppTheme.prompt(
                        fontSize: 11,
                        fontWeight: FontWeight.w400,
                        color: AppTheme.gray500,
                        height: 1.4,
                      ),
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final firstFromApi = _gv('first_name');
    final lastFromApi = _gv('last_name');
    final full = _gv('full_name');
    final split = _splitName(full);
    final firstName =
        firstFromApi.isNotEmpty ? firstFromApi : split.$1;
    final lastName = lastFromApi.isNotEmpty ? lastFromApi : split.$2;
    final empCode = _gv('user_code').isNotEmpty
        ? _gv('user_code')
        : _gv('uname');
    final fullName = _fullName(firstName, lastName);
    final nameWithCode = _nameWithEmployeeCode(fullName, empCode);
    final position = _gv('position_name');
    final workRoutes = _workRouteLines(_gv('work_route_labels'));
    final initials = _initials(firstName, lastName);

    return Padding(
      padding: outerPadding ??
          const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.gray200),
          boxShadow: AppTheme.cardShadow,
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            DecoratedBox(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd + 2),
                boxShadow: [
                  BoxShadow(
                    color: AppTheme.primary500.withValues(alpha: 0.12),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: UserAvatarImage(
                key: ValueKey(
                  'avatar-${_gv('avatar_cache_bust')}-${_gv('avatar_url')}-${_gv('user_img')}',
                ),
                userinfo: userinfo,
                size: 68,
                initials: initials,
                showSpinnerUntilReady: avatarSyncPending,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _textLine(
                    nameWithCode,
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.gray800,
                  ),
                  _textLine(
                    position,
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                    color: AppTheme.gray600,
                    topGap: nameWithCode.isNotEmpty ? 4 : 0,
                  ),
                  _workRouteList(workRoutes),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
