import 'package:flutter/material.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/gps_requirement.dart';

/// กฎ `require_gps` จาก public config — ไม่อิง bypass ของ admin ใน cache session เก่า
bool loginFieldRequireGps() {
  return MobileConfigService.instance.publicConfig.requireGps;
}

/// ขอสิทธิ์/เปิด GPS เฉพาะเมื่อยังไม่พร้อม — ถ้าอนุญาตแล้วไม่แสดงเตือนเพิ่ม
Future<bool> loginEnsureGpsEnabled(
  BuildContext context, {
  bool reuseRecentOk = false,
}) async {
  if (!context.mounted) return false;
  if (!loginFieldRequireGps()) {
    return true;
  }
  return GpsRequirement.ensureEnabled(context, reuseRecentOk: reuseRecentOk);
}

/// พิกัดตอน login (best-effort) — ไม่บล็อกการส่ง login นานเกิน 1.5 วินาที
Future<Map<String, String>> loginLocationParams() async {
  final pos = await GpsRequirement.bestEffortPosition(
    maxWait: const Duration(milliseconds: 1500),
  );
  if (pos == null) return {};
  return {
    'latitude': pos.latitude.toString(),
    'longitude': pos.longitude.toString(),
  };
}
