import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/user_avatar_image.dart';

/// กล่องรายละเอียดพนักงานบนหน้าแรก
class EmployeeProfileCard extends StatelessWidget {
  const EmployeeProfileCard({
    super.key,
    required this.userinfo,
    this.outerPadding,
  });

  final dynamic userinfo;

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

  String _identityLine(String empCode, String firstName, String lastName) {
    final name = [firstName, lastName]
        .where((part) => part.isNotEmpty)
        .join(' ')
        .trim();
    if (empCode.isNotEmpty && name.isNotEmpty) {
      return '$empCode - $name';
    }
    if (empCode.isNotEmpty) {
      return empCode;
    }
    return name;
  }

  String _initials(String firstName, String lastName) {
    final parts = [firstName, lastName]
        .where((part) => part.isNotEmpty)
        .map((part) => part.characters.first)
        .take(2)
        .join();
    return parts.toUpperCase();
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
    final position = _gv('position_name');
    final workRoutes = _gv('work_route_labels');
    final identity = _identityLine(empCode, firstName, lastName);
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
                userinfo: userinfo,
                size: 68,
                initials: initials,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (identity.isNotEmpty)
                    Text(
                      identity,
                      style: AppTheme.prompt(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.gray800,
                        height: 1.3,
                      ),
                    ),
                  if (position.isNotEmpty) ...[
                    if (identity.isNotEmpty) const SizedBox(height: 4),
                    Text(
                      position,
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                        color: AppTheme.gray600,
                        height: 1.35,
                      ),
                    ),
                  ],
                  if (workRoutes.isNotEmpty) ...[
                    if (identity.isNotEmpty || position.isNotEmpty)
                      const SizedBox(height: 6),
                    Text(
                      workRoutes,
                      style: AppTheme.prompt(
                        fontSize: 11,
                        fontWeight: FontWeight.w400,
                        color: AppTheme.gray500,
                        height: 1.4,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
