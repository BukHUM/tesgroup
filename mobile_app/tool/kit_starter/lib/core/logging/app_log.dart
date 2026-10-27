import 'dart:developer' as developer;

import 'package:flutter/foundation.dart';

/// Central logging (no `print`). Never pass tokens, passwords or personal data.
abstract final class AppLog {
  /// Optional hook for the crash-reporting SDK chosen by ADR (set in bootstrap).
  static void Function(Object error, StackTrace stack, {required bool fatal})? reportError;

  static void info(String message, {String name = 'app'}) {
    if (!kReleaseMode) developer.log(message, name: name);
  }

  static void warning(String message, {String name = 'app'}) {
    developer.log(message, name: name, level: 900);
  }

  static void error(String message, Object error, StackTrace stack, {String name = 'app'}) {
    developer.log(message, name: name, level: 1000, error: error, stackTrace: stack);
    reportError?.call(error, stack, fatal: false);
  }

  /// Security events (login, logout, 403, session expiry) — ids only, no personal data.
  static void security(String event, {String? userPublicId}) {
    developer.log('$event user=${userPublicId ?? '-'}', name: 'security', level: 800);
  }

  /// `FlutterError.onError` handler: never swallow framework errors.
  static void flutterError(FlutterErrorDetails details) {
    FlutterError.presentError(details);
    reportError?.call(details.exception, details.stack ?? StackTrace.current, fatal: false);
  }

  /// `PlatformDispatcher.instance.onError` handler for uncaught async errors.
  static bool uncaught(Object error, StackTrace stack) {
    developer.log('Uncaught error', name: 'app', level: 1200, error: error, stackTrace: stack);
    reportError?.call(error, stack, fatal: true);
    return true;
  }
}
