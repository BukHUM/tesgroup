import 'dart:async';
import 'dart:convert';

import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/mobile_server_log_sink.dart';

/// Trace พิมพ์สลิป Bluetooth — ไฟล์ในเครื่อง + Laravel (`api/mobile/logs`)
void printFlowLog(
  String step, [
  Object? detail,
  String level = 'I',
  Map<String, dynamic>? extra,
]) {
  final suffix = detail == null ? '' : ' | $detail';
  final payloadExtra = extra == null || extra.isEmpty
      ? null
      : Map<String, dynamic>.from(extra);
  final message = payloadExtra == null
      ? '[PRINT] $step$suffix'
      : '[PRINT] $step$suffix | ${jsonEncode(payloadExtra)}';

  unawaited(
    AppFileLogger.instance.log(
      message,
      level: level,
      enqueueRemote: false,
    ),
  );
  MobileServerLogSink.instance.enqueue(
    message,
    level: level,
    extra: payloadExtra,
  );
  unawaited(MobileServerLogSink.instance.flushPending());
}

void printFlowWarn(
  String step,
  String detail, {
  Map<String, dynamic>? extra,
}) {
  printFlowLog(step, detail, 'W', extra);
}

void printFlowError(
  String step,
  String detail, {
  Map<String, dynamic>? extra,
}) {
  printFlowLog(step, detail, 'E', extra);
}
