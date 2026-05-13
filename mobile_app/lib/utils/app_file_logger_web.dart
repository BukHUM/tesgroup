import 'package:flutter/foundation.dart';
import 'package:flutterapp/utils/mobile_server_log_sink.dart';

/// Web: no `dart:io` — keep a bounded in-memory log + [debugPrint].
class AppFileLogger {
  AppFileLogger._();

  static final AppFileLogger instance = AppFileLogger._();

  static const int _maxChars = 350000;

  final StringBuffer _buf = StringBuffer();

  void _trim() {
    final s = _buf.toString();
    if (s.length <= _maxChars) return;
    _buf
      ..clear()
      ..write('--- trimmed (older lines removed) ---\n')
      ..write(s.substring(s.length - (_maxChars ~/ 2)));
  }

  Future<void> log(String message, {String level = 'I', bool enqueueRemote = true}) async {
    final ts = DateTime.now().toIso8601String();
    final line = '[$ts][$level] $message\n';
    debugPrint(line.trimRight());
    if (enqueueRemote) {
      MobileServerLogSink.instance.enqueue(message, level: level);
    }
    _buf.write(line);
    _trim();
  }

  Future<String> readAsString() async {
    final s = _buf.toString();
    if (s.isEmpty) return '(ยังไม่มีข้อความในล็อกหน่วยความจำ)';
    return s;
  }

  Future<void> clear() async {
    _buf.clear();
  }

  Future<String> filePathForDisplay() async {
    return '(เว็บ — ล็อกอยู่ในหน่วยความจำเท่านั้น; ดูเพิ่มใน DevTools Console)';
  }
}
