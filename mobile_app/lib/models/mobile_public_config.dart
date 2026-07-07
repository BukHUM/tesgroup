/// Public remote config from `GET /api/mobile/config/public` (pre-login).
class MobilePublicConfig {
  const MobilePublicConfig({
    required this.maintenanceEnabled,
    required this.maintenanceMessage,
    required this.requireGps,
    required this.loginEmergencyEnabled,
  });

  final bool maintenanceEnabled;
  final String maintenanceMessage;

  /// กฎภาคสนามจากหลังบ้าน — ใช้บนหน้า login ก่อนรู้ตัวตน user (ไม่ใช้ bypass รายบุคคล)
  final bool requireGps;

  /// แสดงปุ่ม「ทำรายการฉุกเฉิน」บนหน้า login
  final bool loginEmergencyEnabled;

  factory MobilePublicConfig.defaults() {
    return const MobilePublicConfig(
      maintenanceEnabled: false,
      maintenanceMessage: '',
      requireGps: true,
      loginEmergencyEnabled: true,
    );
  }

  factory MobilePublicConfig.fromJson(Map<String, dynamic> json) {
    var maintenanceEnabled = false;
    var maintenanceMessage = '';
    final maintenanceRaw = json['maintenance'];
    if (maintenanceRaw is Map) {
      final m = Map<String, dynamic>.from(maintenanceRaw);
      maintenanceEnabled = _parseBool(m['enabled']);
      maintenanceMessage = m['message']?.toString() ?? '';
    }

    var requireGps = true;
    final fieldRulesRaw = json['field_rules'];
    if (fieldRulesRaw is Map) {
      final rules = Map<String, dynamic>.from(fieldRulesRaw);
      requireGps = _parseBool(rules['require_gps'], defaultValue: true);
    }

    var loginEmergencyEnabled = true;
    final loginRaw = json['login'];
    if (loginRaw is Map) {
      final login = Map<String, dynamic>.from(loginRaw);
      loginEmergencyEnabled = _parseBool(
        login['emergency_manual_enabled'],
        defaultValue: true,
      );
    }

    return MobilePublicConfig(
      maintenanceEnabled: maintenanceEnabled,
      maintenanceMessage: maintenanceMessage,
      requireGps: requireGps,
      loginEmergencyEnabled: loginEmergencyEnabled,
    );
  }
}

bool _parseBool(dynamic value, {bool defaultValue = false}) {
  if (value == null) return defaultValue;
  if (value is bool) return value;
  final s = value.toString().trim().toLowerCase();
  if (s == '1' || s == 'true' || s == 'yes') return true;
  if (s == '0' || s == 'false' || s == 'no') return false;
  return defaultValue;
}
