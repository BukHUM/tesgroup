import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/login/login_imei.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';

class DeviceRegistrationFormData {
  const DeviceRegistrationFormData({
    required this.userCode,
    this.deviceNote,
  });

  final String userCode;
  final String? deviceNote;
}

Future<bool> submitDeviceRegistrationRequest({
  required BuildContext context,
  required String userCode,
  required MobileDeviceIdentity identity,
  String? deviceNote,
}) async {
  final sv = Services();
  sv.showLoading = false;
  sv.apiUrl = 'api/auth/device-registration-request';
  final res = await sv.postData(<String, String>{
    'user_code': userCode.trim(),
    'device_id': identity.deviceId,
    'device_platform': identity.platform,
    if (deviceNote != null && deviceNote.trim().isNotEmpty)
      'device_note': deviceNote.trim(),
  }, context, null);

  if (!context.mounted) {
    return false;
  }

  if (res['statusCode'].toString() != '200') {
    throw Exception('เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ (${res['statusCode']})');
  }

  final body = json.decode(res['body'].toString());
  final message = body['message']?.toString() ?? 'ไม่ทราบผลลัพธ์';
  final ok = body['fnsuccess'] == true || body['fnsuccess']?.toString() == 'true';

  if (!ok) {
    throw Exception(message);
  }

  ScaffoldMessenger.of(context).showSnackBar(
    SnackBar(
      content: Text(
        message,
        style: GoogleFonts.prompt(fontWeight: FontWeight.w500),
      ),
      behavior: SnackBarBehavior.floating,
      duration: const Duration(seconds: 4),
    ),
  );

  return true;
}

Future<DeviceRegistrationFormData?> showDeviceRegistrationDialog({
  required BuildContext context,
  required String deviceId,
}) async {
  final userCodeController = TextEditingController();
  final noteController = TextEditingController();
  final formKey = GlobalKey<FormState>();

  try {
    return await showDialog<DeviceRegistrationFormData>(
      context: context,
      builder: (dialogContext) {
        return AlertDialog(
          title: Text(
            'ส่งคำขอลงทะเบียนเครื่อง',
            style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
          ),
          content: Form(
            key: formKey,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'รหัสเครื่องนี้จะส่งให้ผู้ดูแลระบบผูกกับบัญชีของคุณ',
                    style: GoogleFonts.prompt(
                      fontSize: 13,
                      color: AppTheme.gray600,
                      height: 1.35,
                    ),
                  ),
                  const SizedBox(height: 10),
                  SelectableText(
                    deviceId,
                    style: GoogleFonts.prompt(
                      fontSize: 12,
                      color: AppTheme.gray800,
                    ).copyWith(fontFamily: 'monospace'),
                  ),
                  const SizedBox(height: 16),
                  TextFormField(
                    controller: userCodeController,
                    textInputAction: TextInputAction.next,
                    autofocus: true,
                    decoration: InputDecoration(
                      labelText: 'รหัสพนักงาน',
                      border: OutlineInputBorder(
                        borderRadius:
                            BorderRadius.circular(AppTheme.radiusMd),
                      ),
                    ),
                    validator: (value) {
                      if (value == null || value.trim().isEmpty) {
                        return 'กรุณากรอกรหัสพนักงาน';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: noteController,
                    textInputAction: TextInputAction.done,
                    decoration: InputDecoration(
                      labelText: 'หมายเหตุเครื่อง (ไม่บังคับ)',
                      hintText: 'เช่น Samsung A54 รถสาย 3',
                      border: OutlineInputBorder(
                        borderRadius:
                            BorderRadius.circular(AppTheme.radiusMd),
                      ),
                    ),
                    onFieldSubmitted: (_) {
                      if (formKey.currentState?.validate() ?? false) {
                        Navigator.of(dialogContext).pop(
                          DeviceRegistrationFormData(
                            userCode: userCodeController.text.trim(),
                            deviceNote: noteController.text.trim(),
                          ),
                        );
                      }
                    },
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(),
              child: Text(
                'ยกเลิก',
                style: GoogleFonts.prompt(color: AppTheme.gray700),
              ),
            ),
            FilledButton.icon(
              onPressed: () {
                if (!(formKey.currentState?.validate() ?? false)) {
                  return;
                }
                Navigator.of(dialogContext).pop(
                  DeviceRegistrationFormData(
                    userCode: userCodeController.text.trim(),
                    deviceNote: noteController.text.trim(),
                  ),
                );
              },
              icon: const FaIcon(FontAwesomeIcons.paperPlane, size: 14),
              label: Text(
                'ส่งคำขอ',
                style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
              ),
            ),
          ],
        );
      },
    );
  } finally {
    userCodeController.dispose();
    noteController.dispose();
  }
}
