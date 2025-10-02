import 'package:flutter/foundation.dart';

class DebugHelper {
  static void log(String message, {String? tag}) {
    if (kDebugMode) {
      final timestamp = DateTime.now().toIso8601String();
      final logTag = tag != null ? '[$tag]' : '[DEBUG]';
      print('$timestamp $logTag $message');
    }
  }

  static void logError(String message, {dynamic error, String? tag}) {
    if (kDebugMode) {
      final timestamp = DateTime.now().toIso8601String();
      final logTag = tag != null ? '[$tag]' : '[ERROR]';
      print('$timestamp $logTag $message');
      if (error != null) {
        print('$timestamp $logTag Error Details: $error');
      }
    }
  }

  static void logUserAction(String action, {Map<String, dynamic>? data, String? tag}) {
    if (kDebugMode) {
      final timestamp = DateTime.now().toIso8601String();
      final logTag = tag != null ? '[$tag]' : '[USER_ACTION]';
      print('$timestamp $logTag $action');
      if (data != null) {
        print('$timestamp $logTag Data: $data');
      }
    }
  }

  static void logNavigation(String from, String to, {String? tag}) {
    if (kDebugMode) {
      final timestamp = DateTime.now().toIso8601String();
      final logTag = tag != null ? '[$tag]' : '[NAVIGATION]';
      print('$timestamp $logTag $from -> $to');
    }
  }

  static void logApi(String method, String url, {Map<String, dynamic>? data, Map<String, String>? headers}) {
    if (kDebugMode) {
      final timestamp = DateTime.now().toIso8601String();
      print('$timestamp [API] $method $url');
      if (headers != null) {
        print('$timestamp [API] Headers: $headers');
      }
      if (data != null) {
        print('$timestamp [API] Data: $data');
      }
    }
  }

  static void logApiResponse(String method, String url, int statusCode, String body) {
    if (kDebugMode) {
      final timestamp = DateTime.now().toIso8601String();
      print('$timestamp [API_RESPONSE] $method $url');
      print('$timestamp [API_RESPONSE] Status: $statusCode');
      print('$timestamp [API_RESPONSE] Body: $body');
    }
  }

  static void logState(String state, {Map<String, dynamic>? data, String? tag}) {
    if (kDebugMode) {
      final timestamp = DateTime.now().toIso8601String();
      final logTag = tag != null ? '[$tag]' : '[STATE]';
      print('$timestamp $logTag $state');
      if (data != null) {
        print('$timestamp $logTag Data: $data');
      }
    }
  }
}
