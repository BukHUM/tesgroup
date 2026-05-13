import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutterapp/utils/mobile_server_log_sink.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

/// Append-only app log on disk (support dir) + [debugPrint]. Rotates when too large.
class AppFileLogger {
  AppFileLogger._();

  static final AppFileLogger instance = AppFileLogger._();

  static const int _maxBytes = 400 * 1024;

  File? _file;

  Future<File> _ensureFile() async {
    if (_file != null) return _file!;
    final dir = await getApplicationSupportDirectory();
    final path = p.join(dir.path, 'tes_mobile_app.log');
    _file = File(path);
    if (!await _file!.exists()) {
      await _file!.create(recursive: true);
    }
    return _file!;
  }

  Future<void> _rotateIfNeeded(File f) async {
    final len = await f.length();
    if (len <= _maxBytes) return;
    final content = await f.readAsString();
    final keep = content.substring(content.length - (_maxBytes ~/ 2));
    await f.writeAsString('--- trimmed (older lines removed) ---\n$keep');
  }

  /// [level] single letter e.g. I, W, E
  Future<void> log(String message, {String level = 'I', bool enqueueRemote = true}) async {
    final ts = DateTime.now().toIso8601String();
    final line = '[$ts][$level] $message\n';
    debugPrint(line.trimRight());
    if (enqueueRemote) {
      MobileServerLogSink.instance.enqueue(message, level: level);
    }
    try {
      final f = await _ensureFile();
      await f.writeAsString(line, mode: FileMode.append);
      await _rotateIfNeeded(f);
    } catch (e) {
      debugPrint('AppFileLogger write failed: $e');
    }
  }

  Future<String> readAsString() async {
    try {
      final f = await _ensureFile();
      if (await f.exists()) return await f.readAsString();
    } catch (_) {}
    return '(ยังไม่มีข้อความในไฟล์ล็อก)';
  }

  Future<void> clear() async {
    try {
      final f = await _ensureFile();
      await f.writeAsString('');
    } catch (_) {}
  }

  Future<String> filePathForDisplay() async {
    final f = await _ensureFile();
    return f.path;
  }
}
