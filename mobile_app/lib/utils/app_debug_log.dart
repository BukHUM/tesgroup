import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutterapp/utils/app_file_logger.dart';

/// Redacts common sensitive patterns before writing logs.
String redactSensitiveLogText(String input) {
  if (input.isEmpty) return input;
  var s = input;
  s = s.replaceAllMapped(
    RegExp(r'bearer\s+\S+', caseSensitive: false),
    (_) => 'Bearer [redacted]',
  );
  s = s.replaceAllMapped(
    RegExp(r'authorization\s*:\s*bearer\s+\S+', caseSensitive: false),
    (_) => 'Authorization: Bearer [redacted]',
  );
  s = s.replaceAllMapped(
    RegExp(r'"original_token"\s*:\s*"[^"]*"', caseSensitive: false),
    (_) => '"original_token":"[redacted]"',
  );
  s = s.replaceAllMapped(
    RegExp(r'"tes_token"\s*:\s*"[^"]*"', caseSensitive: false),
    (_) => '"tes_token":"[redacted]"',
  );
  s = s.replaceAllMapped(
    RegExp(r'"secret"\s*:\s*"[^"]*"', caseSensitive: false),
    (_) => '"secret":"[redacted]"',
  );
  s = s.replaceAllMapped(
    RegExp(r'password=([^&\s#]+)', caseSensitive: false),
    (_) => 'password=[redacted]',
  );
  return s;
}

/// Debug / profile only: local file + console via [AppFileLogger].
/// Release: no-op. Does not enqueue to [MobileServerLogSink].
void appDebugLog(Object? message, {String level = 'D'}) {
  if (kReleaseMode) return;
  var s = redactSensitiveLogText(message?.toString() ?? '');
  if (s.length > 2000) s = '${s.substring(0, 2000)}…';
  unawaited(
    AppFileLogger.instance.log(s, level: level, enqueueRemote: false),
  );
}
