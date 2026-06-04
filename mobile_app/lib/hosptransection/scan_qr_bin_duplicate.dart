import 'package:flutterapp/hosptransection/hosptransection.model.dart';

/// Duplicate QR detection against current lines and override list.
class ScanQrBinDuplicate {
  static bool existsInLines(String qrcode, List<HospTransectionModel> datas) {
    if (qrcode.isEmpty || qrcode == '01-0000000') {
      return false;
    }
    for (final item in datas) {
      if (item.qrcode == qrcode) {
        return true;
      }
    }
    return false;
  }

  static bool allowedByOverride(String qrcode, dynamic qrcodeCanOver) {
    if (qrcodeCanOver == null) {
      return false;
    }
    final overrides = qrcodeCanOver as List<dynamic>? ?? <dynamic>[];
    for (final item in overrides) {
      if (item is Map && item['qrcode']?.toString() == qrcode) {
        return true;
      }
    }
    return false;
  }

  /// Returns true when save should be blocked (duplicate and not overridable).
  static bool shouldBlockSave(
    String qrcode,
    List<HospTransectionModel> datas,
    dynamic qrcodeCanOver,
  ) {
    if (!existsInLines(qrcode, datas)) {
      return false;
    }
    return !allowedByOverride(qrcode, qrcodeCanOver);
  }
}
