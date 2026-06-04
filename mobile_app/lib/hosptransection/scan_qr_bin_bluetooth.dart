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
}
