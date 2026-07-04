import 'package:flutterapp/hosptransection/bluetooth.controller.dart';

/// Parse scale weight from Bluetooth buffer.
class ScanQrBinBluetooth {
  static String readWeight(BluetoothServices btServices) {
    if (!btServices.isConnectedBluetooth) {
      return '0.00';
    }
    var qtyWeight = btServices.stringData
        .toString()
        .replaceAll('+', '')
        .replaceAll('kg', '')
        .trim();
    if (qtyWeight.isEmpty) {
      return '0.00';
    }
    final parsed = double.tryParse(qtyWeight) ?? 0;
    if (parsed < 0) {
      return '0.00';
    }
    return qtyWeight;
  }

  /// รอค่าน้ำหนักจากเครื่องชั่งสั้นๆ หลังเชื่อมต่อแล้ว
  static Future<String> waitForWeight(
    BluetoothServices btServices, {
    Duration timeout = const Duration(seconds: 4),
    Duration interval = const Duration(milliseconds: 250),
  }) async {
    final deadline = DateTime.now().add(timeout);
    while (DateTime.now().isBefore(deadline)) {
      final weight = readWeight(btServices);
      if ((double.tryParse(weight) ?? 0) > 0) {
        return weight;
      }
      await Future<void>.delayed(interval);
    }
    return readWeight(btServices);
  }
}
