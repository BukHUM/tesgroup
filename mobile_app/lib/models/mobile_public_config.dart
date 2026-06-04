/// Public remote config from `GET /api/mobile/config/public` (pre-login).
class MobilePublicConfig {
  const MobilePublicConfig({
    required this.maintenanceEnabled,
    required this.maintenanceMessage,
  });

  final bool maintenanceEnabled;
  final String maintenanceMessage;

  factory MobilePublicConfig.defaults() {
    return const MobilePublicConfig(
      maintenanceEnabled: false,
      maintenanceMessage: '',
    );
  }

  factory MobilePublicConfig.fromJson(Map<String, dynamic> json) {
    final maintenanceRaw = json['maintenance'];
    if (maintenanceRaw is Map) {
      final m = Map<String, dynamic>.from(maintenanceRaw);
      return MobilePublicConfig(
        maintenanceEnabled: _parseBool(m['enabled']),
        maintenanceMessage: m['message']?.toString() ?? '',
      );
    }
    return MobilePublicConfig.defaults();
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
