import 'package:connectivity_plus/connectivity_plus.dart';
import 'dart:io';

class ConnectivityServices {
  final Connectivity _connectivity = Connectivity();

  // Check internet connectivity
  Future<bool> isConnected() async {
    try {
      final List<ConnectivityResult> connectivityResults = 
          await _connectivity.checkConnectivity();
      
      for (ConnectivityResult result in connectivityResults) {
        if (result != ConnectivityResult.none) {
          return true;
        }
      }
      return false;
    } catch (e) {
      return false;
    }
  }

  // Check specific connection type
  Future<String> getConnectionType() async {
    try {
      final List<ConnectivityResult> connectivityResults = 
          await _connectivity.checkConnectivity();
      
      if (connectivityResults.contains(ConnectivityResult.wifi)) {
        return 'wifi';
      } else if (connectivityResults.contains(ConnectivityResult.mobile)) {
        return 'cellular';
      } else if (connectivityResults.contains(ConnectivityResult.ethernet)) {
        return 'ethernet';
      } else {
        return 'none';
      }
    } catch (e) {
      return 'none';
    }
  }

  // Check if connected to specific WiFi network
  Future<bool> isConnectedToWifi(String? expectedSSID) async {
    try {
      final connectionType = await getConnectionType();
      if (connectionType != 'wifi') return false;
      
      if (expectedSSID == null) return true;
      
      // Note: Getting WiFi SSID requires platform-specific implementation
      // This is a simplified version
      return true;
    } catch (e) {
      return false;
    }
  }

  // Get local IP address
  Future<String?> getLocalIP() async {
    try {
      for (var interface in await NetworkInterface.list()) {
        for (var addr in interface.addresses) {
          if (addr.type == InternetAddressType.IPv4 && !addr.isLoopback) {
            return addr.address;
          }
        }
      }
      return null;
    } catch (e) {
      return null;
    }
  }

  // Check if device can reach a specific IP
  Future<bool> canReachIP(String ip, {int port = 80, int timeoutSeconds = 5}) async {
    try {
      final socket = await Socket.connect(ip, port, timeout: Duration(seconds: timeoutSeconds));
      socket.destroy();
      return true;
    } catch (e) {
      return false;
    }
  }

  // Check printer connectivity
  Future<String> checkPrinterConnectivity(String printerIP) async {
    try {
      final connectionType = await getConnectionType();
      
      if (connectionType == 'wifi') {
        final localIP = await getLocalIP();
        if (localIP != null && localIP != printerIP) {
          return 'different_network';
        }
        
        final canReach = await canReachIP(printerIP);
        if (canReach) {
          return 'connected';
        } else {
          return 'unreachable';
        }
      } else if (connectionType == 'cellular') {
        return 'cellular';
      } else {
        return 'no_connection';
      }
    } catch (e) {
      return 'error';
    }
  }

  // Listen to connectivity changes
  Stream<List<ConnectivityResult>> get connectivityStream => 
      _connectivity.onConnectivityChanged;

  // Check if connected to internet (with actual internet test)
  Future<bool> hasInternetAccess() async {
    try {
      final result = await InternetAddress.lookup('google.com');
      return result.isNotEmpty && result[0].rawAddress.isNotEmpty;
    } catch (e) {
      return false;
    }
  }
}