import 'package:flutter_blue_plus/flutter_blue_plus.dart';

class BluetoothServices {
  // Check if Bluetooth is available
  static Future<bool> isBluetoothAvailable() async {
    try {
      return await FlutterBluePlus.isSupported;
    } catch (e) {
      print('Error checking Bluetooth availability: $e');
      return false;
    }
  }

  // Check if Bluetooth is enabled
  static Future<bool> isBluetoothEnabled() async {
    try {
      return await FlutterBluePlus.adapterState.first == BluetoothAdapterState.on;
    } catch (e) {
      print('Error checking Bluetooth status: $e');
      return false;
    }
  }

  // Enable Bluetooth
  static Future<bool> enableBluetooth() async {
    try {
      await FlutterBluePlus.turnOn();
      return true;
    } catch (e) {
      print('Error enabling Bluetooth: $e');
      return false;
    }
  }

  // Get paired devices
  static Future<List<BluetoothDevice>> getPairedDevices() async {
    try {
      return await FlutterBluePlus.bondedDevices;
    } catch (e) {
      print('Error getting paired devices: $e');
      return [];
    }
  }

  // Connect to device
  static Future<BluetoothDevice?> connectToDevice(BluetoothDevice device) async {
    try {
      await device.connect(license: License.free);
      return device;
    } catch (e) {
      print('Error connecting to device: $e');
      return null;
    }
  }

  // Disconnect from device
  static Future<void> disconnectFromDevice(BluetoothDevice device) async {
    try {
      await device.disconnect();
    } catch (e) {
      print('Error disconnecting from device: $e');
    }
  }

  // Send data to device
  static Future<bool> sendData(BluetoothDevice device, String data) async {
    try {
      // Find the service and characteristic for printing
      List<BluetoothService> services = await device.discoverServices();
      for (BluetoothService service in services) {
        for (BluetoothCharacteristic characteristic in service.characteristics) {
          if (characteristic.properties.write) {
            await characteristic.write(data.codeUnits);
            return true;
          }
        }
      }
      return false;
    } catch (e) {
      print('Error sending data: $e');
      return false;
    }
  }

  // Print to Bluetooth printer
  static Future<bool> printToBluetooth({
    required BluetoothDevice device,
    required String content,
  }) async {
    try {
      var connection = await connectToDevice(device);
      if (connection == null) return false;

      var success = await sendData(device, content);
      await disconnectFromDevice(device);
      return success;
    } catch (e) {
      print('Error printing to Bluetooth: $e');
      return false;
    }
  }

  // Print transaction receipt
  static Future<bool> printTransactionReceipt({
    required BluetoothDevice device,
    required Map<String, dynamic> transaction,
  }) async {
    try {
      var receipt = _buildReceiptContent(transaction);
      return await printToBluetooth(device: device, content: receipt);
    } catch (e) {
      print('Error printing transaction receipt: $e');
      return false;
    }
  }

  // Build receipt content
  static String _buildReceiptContent(Map<String, dynamic> transaction) {
    var content = StringBuffer();
    
    // Header
    content.writeln('================================');
    content.writeln('    TES GROUP HOSPITAL TRANSACTION');
    content.writeln('================================');
    content.writeln();
    
    // Transaction details
    content.writeln('Transaction ID: ${transaction['transactionid'] ?? 'N/A'}');
    content.writeln('QR Code: ${transaction['qrcode'] ?? 'N/A'}');
    content.writeln('Waste Type: ${transaction['wastetypeid'] ?? 'N/A'}');
    content.writeln('Tank: ${transaction['tankid'] ?? 'N/A'}');
    content.writeln();
    
    // Weights
    content.writeln('Tank Weight: ${transaction['tankweight'] ?? 'N/A'} kg');
    content.writeln('Waste Weight: ${transaction['wasteweight'] ?? 'N/A'} kg');
    content.writeln('Total Weight: ${transaction['tankwasteweight'] ?? 'N/A'} kg');
    content.writeln();
    
    // Additional info
    if (transaction['moveto'] != null) {
      content.writeln('Move To: ${transaction['moveto']}');
    }
    if (transaction['tankcar'] != null) {
      content.writeln('Tank Car: ${transaction['tankcar']}');
    }
    content.writeln();
    
    // Footer
    content.writeln('Date: ${DateTime.now().toString().split(' ')[0]}');
    content.writeln('Time: ${DateTime.now().toString().split(' ')[1].split('.')[0]}');
    content.writeln('================================');
    content.writeln();
    content.writeln();
    
    return content.toString();
  }

  // Search for devices
  static Future<List<BluetoothDevice>> searchForDevices() async {
    try {
      await FlutterBluePlus.startScan(timeout: Duration(seconds: 10));
      List<BluetoothDevice> devices = [];
      FlutterBluePlus.scanResults.listen((results) {
        for (ScanResult result in results) {
          devices.add(result.device);
        }
      });
      return devices;
    } catch (e) {
      print('Error searching for devices: $e');
      return [];
    }
  }

  // Stop device discovery
  static Future<void> stopDiscovery() async {
    try {
      await FlutterBluePlus.stopScan();
    } catch (e) {
      print('Error stopping discovery: $e');
    }
  }

  // Get device info
  static Map<String, dynamic> getDeviceInfo(BluetoothDevice device) {
    return {
      'name': device.platformName.isNotEmpty ? device.platformName : 'Unknown Device',
      'address': device.remoteId.toString(),
      'bondState': device.bondState.toString(),
      'isConnected': device.connectionState == BluetoothConnectionState.connected,
    };
  }

  // Check if device is connected
  static Future<bool> isDeviceConnected(BluetoothDevice device) async {
    try {
      return device.connectionState == BluetoothConnectionState.connected;
    } catch (e) {
      print('Error checking device connection: $e');
      return false;
    }
  }
}