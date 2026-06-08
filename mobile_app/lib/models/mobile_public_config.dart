/// Public remote config from `GET /api/mobile/config/public` (pre-login).
class MobilePublicConfig {
  const MobilePublicConfig({
    required this.maintenanceEnabled,
    required this.maintenanceMessage,
    required this.requireGps,
  });

  final bool maintenanceEnabled;
  final String maintenanceMessage;

  /// กฎภาคสนามจากหลังบ้าน — ใช้บนหน้า login ก่อนรู้ตัวตน user (ไม่ใช้ bypass รายบุคคล)
  final bool requireGps;

  factory MobilePublicConfig.defaults() {
    return const MobilePublicConfig(
      maintenanceEnabled: false,
      maintenanceMessage: '',
      requireGps: true,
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

    return MobilePublicConfig(
      maintenanceEnabled: maintenanceEnabled,
      maintenanceMessage: maintenanceMessage,
      requireGps: requireGps,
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
