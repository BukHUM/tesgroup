import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/bluetooth_services.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_bluetooth.dart';

void main() {
  test('readWeight parses scale buffer when link flag is set', () {
    final bt = BluetoothServices()
      ..isConnectedBluetooth = true
      ..stringData = '+12.34kg';

    expect(ScanQrBinBluetooth.readWeight(bt), '12.34');
  });

  test('readWeight returns zero when not connected', () {
    final bt = BluetoothServices()..stringData = '99.00';

    expect(ScanQrBinBluetooth.readWeight(bt), '0.00');
  });
}
