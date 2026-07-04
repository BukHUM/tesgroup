import 'dart:async';

import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/mobile_server_log_sink.dart';

/// Trace ขั้นตอนชั่งน้ำหนัก — ไฟล์ในเครื่อง + Laravel (`api/mobile/logs`)
void weighFlowLog(String step, [Object? detail]) {
  final extra = detail == null ? '' : ' | $detail';
  unawaited(
    AppFileLogger.instance.log(
      '[WEIGH] $step$extra',
      level: 'I',
      enqueueRemote: true,
    ),
  );
  unawaited(MobileServerLogSink.instance.flushPending());
}
