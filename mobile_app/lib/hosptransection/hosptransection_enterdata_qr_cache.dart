import 'dart:convert';

import 'package:flutterapp/manual/manual.model.dart';
import 'package:flutterapp/utils/services.dart';

/// QR master list from local storage (synced at login).
class HosptransectionEnterDataQrCache {
  List<ManualQrCodeModel> codes = <ManualQrCodeModel>[];

  Future<void> load() async {
    final raw = await Services().getGlobalVariable(Services().keyQRCODE);
    codes = <ManualQrCodeModel>[];
    if (raw.isEmpty) return;
    final decoded = json.decode(raw);
    codes = ManualQrCodeModel().toMyLIST(decoded, null);
  }

  String qrIdForCode(String qrcode) {
    for (final d in codes) {
      if (d.qrcode == qrcode) {
        return d.id;
      }
    }
    return '';
  }
}
