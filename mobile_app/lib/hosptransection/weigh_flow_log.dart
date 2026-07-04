import 'package:flutterapp/utils/app_file_logger.dart';

/// Trace ขั้นตอนชั่งน้ำหนัก — ไฟล์ในเครื่อง + Laravel (`api/mobile/logs`)
void weighFlowLog(String step, [Object? detail]) {
  final extra = detail == null ? '' : ' | $detail';
  AppFileLogger.instance.log(
    '[WEIGH] $step$extra',
    level: 'I',
    enqueueRemote: true,
  );
}
