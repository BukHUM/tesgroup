import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/utils/app_user_alert.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:share_plus/share_plus.dart';

/// In-app viewer for [AppFileLogger] file (เปิดจากหน้า Login: กดค้างที่ URL API).
class DebugLogPage extends StatefulWidget {
  const DebugLogPage({super.key});

  @override
  State<DebugLogPage> createState() => _DebugLogPageState();
}

class _DebugLogPageState extends State<DebugLogPage> {
  String _text = '';
  String _path = '';
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    final path = await AppFileLogger.instance.filePathForDisplay();
    final body = await AppFileLogger.instance.readAsString();
    if (!mounted) return;
    setState(() {
      _path = path;
      _text = body;
      _loading = false;
    });
  }

  Future<void> _clear() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('ล้างล็อก'),
        content: const Text('ต้องการลบเนื้อหาในไฟล์ล็อกทั้งหมดหรือไม่?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(c, false),
            child: const Text('ยกเลิก'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(c, true),
            child: const Text('ล้าง'),
          ),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    await AppFileLogger.instance.clear();
    await AppFileLogger.instance.log('log cleared from DebugLogPage', level: 'I');
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ล็อกแอป',
      onRefresh: _load,
      actions: [
        IconButton(
          tooltip: 'คัดลอกทั้งหมด',
          onPressed: _text.isEmpty
              ? null
              : () async {
                  await Clipboard.setData(ClipboardData(text: _text));
                  if (context.mounted) {
                    AppUserAlert.toast(
                      context,
                      'คัดลอกแล้ว',
                      title: 'คัดลอก',
                      tone: AppUserAlertTone.success,
                      durationSeconds: 2,
                    );
                  }
                },
          icon: const Icon(Icons.copy),
        ),
        IconButton(
          tooltip: 'แชร์',
          onPressed: _text.isEmpty
              ? null
              : () => SharePlus.instance.share(
                  ShareParams(text: _text, subject: 'TES mobile log'),
                ),
          icon: const Icon(Icons.share),
        ),
        IconButton(
          tooltip: 'ล้างไฟล์',
          onPressed: _loading ? null : _clear,
          icon: const Icon(Icons.delete_outline),
        ),
      ],
      body: _loading
          ? const TesScrollableForRefresh(
              child: SizedBox(
                height: 200,
                child: Center(child: CircularProgressIndicator()),
              ),
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
                  child: Text(
                    _path,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ),
                const Divider(height: 1),
                Expanded(
                  child: SingleChildScrollView(
                    physics: tesRefreshScrollPhysics,
                    padding: const EdgeInsets.all(12),
                    child: SelectableText(
                      _text.isEmpty ? '(ว่าง)' : _text,
                      style: const TextStyle(
                        fontFamily: 'monospace',
                        fontSize: 11,
                        height: 1.35,
                      ),
                    ),
                  ),
                ),
              ],
            ),
    );
  }
}
