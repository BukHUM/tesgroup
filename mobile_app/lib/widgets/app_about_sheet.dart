import 'package:flutter/material.dart';
import 'package:flutterapp/privacy/privacy_policy_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_version_info.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';

Future<void> showAppAboutBottomSheet(BuildContext context) async {
  final info = await AppVersionInfo.load();
  if (!context.mounted) {
    return;
  }

  await showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    builder: (sheetContext) {
      final bottomInset = MediaQuery.viewPaddingOf(sheetContext).bottom;

      return Padding(
        padding: EdgeInsets.fromLTRB(20, 4, 20, 24 + bottomInset),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'เกี่ยวกับแอพ',
              style: GoogleFonts.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 16),
            _aboutRow('ชื่อแอพ', info.appName),
            _aboutRow('เวอร์ชัน', info.displayLabel),
            _aboutRow('แพ็กเกจ', info.packageName),
            const SizedBox(height: 8),
            Text(
              'ระบบจัดการขนส่งมูลฝอยติดเชื้อ (WTMS)',
              style: GoogleFonts.prompt(
                fontSize: 13,
                color: AppTheme.gray600,
                height: 1.4,
              ),
            ),
            const SizedBox(height: 12),
            TextButton.icon(
              onPressed: () {
                Navigator.of(sheetContext).pop();
                showPrivacyPolicyPage(context);
              },
              icon: const FaIcon(
                FontAwesomeIcons.shieldHalved,
                size: 14,
                color: AppTheme.primary700,
              ),
              label: Text(
                'นโยบายความเป็นส่วนตัว',
                style: GoogleFonts.prompt(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.primary700,
                ),
              ),
            ),
            const SizedBox(height: 4),
            Text(
              '© TES Group',
              textAlign: TextAlign.center,
              style: GoogleFonts.prompt(
                fontSize: 11,
                color: AppTheme.gray400,
              ),
            ),
          ],
        ),
      );
    },
  );
}

Widget _aboutRow(String label, String value) {
  if (value.trim().isEmpty) {
    return const SizedBox.shrink();
  }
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
