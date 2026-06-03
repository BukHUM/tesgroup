import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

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

    return Padding(
      padding: outerPadding ??
          const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.fromLTRB(12, 12, 12, 10),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.gray200),
          boxShadow: AppTheme.cardShadow,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                const FaIcon(
                  FontAwesomeIcons.idCard,
                  size: 18,
                  color: AppTheme.primary700,
                ),
                const SizedBox(width: 8),
                Text(
                  'รายละเอียดพนักงาน',
                  style: AppTheme.prompt(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.gray700,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            _row('ชื่อ', firstName),
            _row('นามสกุล', lastName),
            _row('รหัสพนักงาน', empCode),
            _row('ตำแหน่ง', position),
            _row('สายงาน', workRoutes),
          ],
        ),
      ),
    );
  }

  Widget _row(String label, String value) {
    if (value.isEmpty) {
      return const SizedBox.shrink();
    }
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 92,
            child: Text(
              label,
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: AppTheme.prompt(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray800,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
