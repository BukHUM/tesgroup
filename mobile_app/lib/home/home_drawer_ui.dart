import 'package:flutter/material.dart';
import 'package:flutterapp/login/auth_logout.dart';
import 'package:flutterapp/widgets/app_about_sheet.dart';
import 'package:flutterapp/offline/offline_pending_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';

const String kHomeDrawerSubtitle = 'WTMS';

Widget homeAppIcon({double size = 48}) {
  final errIconSize = size >= 44 ? 36.0 : 28.0;
  final logoH = size;
  final logoW = size * 2.6;
  return Image.asset(
    'images/logo-removebg-preview.png',
    width: logoW,
    height: logoH,
    fit: BoxFit.contain,
    errorBuilder: (_, __, ___) => FaIcon(
      FontAwesomeIcons.recycle,
      size: errIconSize,
      color: AppTheme.primary600,
    ),
  );
}

Widget homeDrawerCompactHeader(String displayName) {
  return Material(
    color: AppTheme.primaryContainer,
    child: Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            AppTheme.primaryContainer,
            Colors.white.withValues(alpha: 0.92),
          ],
        ),
        border: const Border(
          bottom: BorderSide(color: AppTheme.gray200, width: 1),
        ),
      ),
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          if (displayName.isNotEmpty)
            Text(
              displayName,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.prompt(
                fontSize: 16,
                fontWeight: FontWeight.w700,
                color: AppTheme.gray800,
                height: 1.25,
              ),
            ),
          if (displayName.isNotEmpty) const SizedBox(height: 4),
          Text(
            kHomeDrawerSubtitle,
            style: GoogleFonts.prompt(
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: AppTheme.gray600,
            ),
          ),
        ],
      ),
    ),
  );
}

String homeProfileField(dynamic userinfo, String key) {
  if (userinfo is! Map) return '';
  return userinfo[key]?.toString().trim() ?? '';
}

void showHomeProfileBottomSheet(BuildContext context, dynamic userinfo) {
  showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (sheetContext) {
      final bottomInset = MediaQuery.viewPaddingOf(sheetContext).bottom;

      return Padding(
        padding: EdgeInsets.only(bottom: bottomInset),
        child: DraggableScrollableSheet(
          expand: false,
          initialChildSize: 0.5,
          minChildSize: 0.32,
          maxChildSize: 0.92,
          snap: true,
          snapSizes: const <double>[0.5, 0.92],
          builder: (context, scrollController) {
            return SingleChildScrollView(
              controller: scrollController,
              padding: const EdgeInsets.fromLTRB(20, 4, 20, 24),
              child: _HomeProfileSheetContent(userinfo: userinfo),
            );
          },
        ),
      );
    },
  );
}

class _HomeProfileSheetContent extends StatelessWidget {
  const _HomeProfileSheetContent({required this.userinfo});

  final dynamic userinfo;

  @override
  Widget build(BuildContext context) {
    Widget row(String label, String value) {
      if (value.isEmpty) return const SizedBox.shrink();
      return Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SizedBox(
              width: 88,
              child: Text(
                label,
                style: GoogleFonts.prompt(
                  fontSize: 13,
                  color: AppTheme.gray600,
                ),
              ),
            ),
            Expanded(
              child: Text(
                value,
                style: GoogleFonts.prompt(
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
        ),
      );
    }

    String gv(String k) => homeProfileField(userinfo, k);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          'โปรไฟล์',
          style: GoogleFonts.prompt(
            fontSize: 18,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 12),
        row(
          'ชื่อ',
          gv('first_name').isNotEmpty
              ? gv('first_name')
              : gv('full_name').split(' ').first,
        ),
        row('นามสกุล', gv('last_name')),
        row(
          'รหัสพนักงาน',
          gv('user_code').isNotEmpty ? gv('user_code') : gv('uname'),
        ),
        row('ตำแหน่ง', gv('position_name')),
        row('สายงาน', gv('work_route_labels')),
        row('อีเมล', gv('email')),
        row('เบอร์', gv('phone')),
      ],
    );
  }
}

Future<void> performHomeLogout(BuildContext context, dynamic userinfo) async {
  await performAppLogout(context, userinfo: userinfo);
}

Widget buildHomeEndDrawer({
  required BuildContext context,
  required dynamic userinfo,
}) {
  final displayName = homeProfileField(userinfo, 'full_name').isNotEmpty
      ? homeProfileField(userinfo, 'full_name')
      : homeProfileField(userinfo, 'uname');
  final showPendingQueue = MobileAppPolicy.showOfflinePendingQueue();

  return Drawer(
    backgroundColor: AppTheme.gray50,
    child: SafeArea(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          homeDrawerCompactHeader(displayName),
          Expanded(
            child: ListView(
              padding: EdgeInsets.zero,
              children: [
                ListTile(
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 2,
                  ),
                  leading: const FaIcon(
                    FontAwesomeIcons.user,
                    color: AppTheme.primary700,
                    size: 20,
                  ),
                  title: Text(
                    'โปรไฟล์',
                    style: GoogleFonts.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.gray800,
                    ),
                  ),
                  onTap: () {
                    Navigator.of(context).pop();
                    showHomeProfileBottomSheet(context, userinfo);
                  },
                ),
                if (showPendingQueue) ...[
                  const Divider(
                    height: 1,
                    thickness: 1,
                    color: AppTheme.gray200,
                  ),
                  ListTile(
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 2,
                    ),
                    leading: const FaIcon(
                      FontAwesomeIcons.cloudArrowUp,
                      color: AppTheme.warningDark,
                      size: 20,
                    ),
                    title: Text(
                      'รายการรอส่ง',
                      style: GoogleFonts.prompt(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.gray800,
                      ),
                    ),
                    onTap: () {
                      Navigator.of(context).pop();
                      Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) => const OfflinePendingPage(),
                        ),
                      );
                    },
                  ),
                ],
                const Divider(
                  height: 1,
                  thickness: 1,
                  color: AppTheme.gray200,
                ),
                ListTile(
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 2,
                  ),
                  leading: const FaIcon(
                    FontAwesomeIcons.circleInfo,
                    color: AppTheme.primary700,
                    size: 20,
                  ),
                  title: Text(
                    'เกี่ยวกับแอพ',
                    style: GoogleFonts.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.gray800,
                    ),
                  ),
                  onTap: () {
                    Navigator.of(context).pop();
                    showAppAboutBottomSheet(context);
                  },
                ),
                ListTile(
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 2,
                  ),
                  leading: const FaIcon(
                    FontAwesomeIcons.rightFromBracket,
                    color: AppTheme.error,
                    size: 20,
                  ),
                  title: Text(
                    'ออกจากระบบ',
                    style: GoogleFonts.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.error,
                    ),
                  ),
                  onTap: () {
                    Navigator.of(context).pop();
                    performHomeLogout(context, userinfo);
                  },
                ),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}
