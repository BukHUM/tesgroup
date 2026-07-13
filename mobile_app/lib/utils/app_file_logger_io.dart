import 'dart:convert';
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

  /// Corrupt / non-UTF-8 bytes (old truncated writes) must not break logging.
  Future<String> _readUtf8Lenient(File f) async {
    final bytes = await f.readAsBytes();
    if (bytes.isEmpty) return '';
    return utf8.decode(bytes, allowMalformed: true);
  }

  Future<void> _rotateIfNeeded(File f) async {
    final len = await f.length();
    if (len <= _maxBytes) return;
    try {
      final content = await _readUtf8Lenient(f);
      final keepFrom =
          content.length > (_maxBytes ~/ 2) ? content.length - (_maxBytes ~/ 2) : 0;
      final keep = content.substring(keepFrom);
      await f.writeAsBytes(
        utf8.encode('--- trimmed (older lines removed) ---\n$keep'),
        flush: true,
      );
    } catch (e) {
      debugPrint('AppFileLogger rotate failed, resetting log: $e');
      await f.writeAsBytes(
        utf8.encode('--- log reset after rotate error ---\n'),
        flush: true,
      );
    }
  }

  /// [level] single letter e.g. I, W, E
  Future<void> log(
    String message, {
    String level = 'I',
    bool enqueueRemote = true,
  }) async {
    final ts = DateTime.now().toIso8601String();
    final line = '[$ts][$level] $message\n';
    debugPrint(line.trimRight());
    if (enqueueRemote) {
      MobileServerLogSink.instance.enqueue(message, level: level);
    }
    try {
      final f = await _ensureFile();
      await f.writeAsBytes(utf8.encode(line), mode: FileMode.append, flush: true);
      await _rotateIfNeeded(f);
    } catch (e) {
      debugPrint('AppFileLogger write failed: $e');
      // Recover once if the existing file is unreadable UTF-8 garbage.
      try {
        final f = await _ensureFile();
        await f.writeAsBytes(
          utf8.encode('--- log reset after write error ---\n$line'),
          flush: true,
        );
      } catch (e2) {
        debugPrint('AppFileLogger reset failed: $e2');
      }
    }
  }

  Future<String> readAsString() async {
    try {
      final f = await _ensureFile();
      if (await f.exists()) {
        return await _readUtf8Lenient(f);
      }
    } catch (_) {}
    return '(ยังไม่มีข้อความในไฟล์ล็อก)';
  }

  Future<void> clear() async {
    try {
      final f = await _ensureFile();
      await f.writeAsBytes(utf8.encode(''), flush: true);
    } catch (_) {}
  }

  Future<String> filePathForDisplay() async {
    final f = await _ensureFile();
    return f.path;
  }
}
