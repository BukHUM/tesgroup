import 'package:flutter/material.dart';
import 'package:flutterapp/cache/mobile_outbox_store.dart';
import 'package:flutterapp/login/login_session.dart';
import 'package:flutterapp/offline/offline_transaction_draft_store.dart';
import 'package:flutterapp/offline/offline_sync_feedback.dart';
import 'package:flutterapp/offline/offline_transaction_outbox_producer.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

/// Lists local offline drafts and outbox queue with manual retry.
class OfflinePendingPage extends StatefulWidget {
  const OfflinePendingPage({super.key});

  @override
  State<OfflinePendingPage> createState() => _OfflinePendingPageState();
}

class _OfflinePendingPageState extends State<OfflinePendingPage> {
  List<_PendingRow> _rows = [];
  bool _loading = true;
  bool _syncing = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    if (!MobileAppPolicy.showOfflinePendingQueue()) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) Navigator.of(context).maybePop();
      });
      return;
    }
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    final drafts = await OfflineTransactionDraftStore.instance.listActive();
    final outboxPending = await MobileOutboxStore.instance.pendingCount();
    final rows = <_PendingRow>[
      for (final draft in drafts)
        _PendingRow(
          title: draft.hospitalName.isNotEmpty
              ? draft.hospitalName
              : 'รพ. #${draft.hospitalId}',
          subtitle:
              '${draft.lines.length} ถัง/ถุง · ${draft.status} · ${draft.clientTxnId.substring(0, 8)}…',
        ),
      if (outboxPending > 0)
        _PendingRow(
          title: 'คิวส่งเซิร์ฟเวอร์',
          subtitle: '$outboxPending คำขอรอส่ง',
        ),
    ];

    if (!mounted) return;
    setState(() {
      _rows = rows;
      _loading = false;
    });
  }

  Future<void> _retrySync() async {
    setState(() {
      _syncing = true;
      _error = null;
    });

    final userinfo = await loginLoadCachedUserinfo();
    if (userinfo == null) {
      if (!mounted) return;
      setState(() {
        _syncing = false;
        _error = 'กรุณาเข้าสู่ระบบก่อนส่งข้อมูล';
      });
      return;
    }

    final result = await OfflineTransactionOutboxProducer.retryAll(userinfo);
    await _load();
    if (!mounted) return;
    setState(() => _syncing = false);
    OfflineSyncFeedback.showSyncSuccessFromResult(context, result);
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการรอส่ง',
      onRefresh: _load,
      body: _loading
          ? const TesScrollableForRefresh(
              child: SizedBox(
                height: 200,
                child: Center(child: CircularProgressIndicator()),
              ),
            )
          : ListView(
              physics: tesRefreshScrollPhysics,
              padding: const EdgeInsets.all(AppTheme.screenPaddingH),
              children: [
                  if (_error != null) ...[
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppTheme.error.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                      ),
                      child: Text(
                        _error!,
                        style: GoogleFonts.prompt(color: AppTheme.error),
                      ),
                    ),
                    const SizedBox(height: 12),
                  ],
                  if (_rows.isEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 48),
                      child: Center(
                        child: Text(
                          'ไม่มีรายการรอส่ง',
                          style: GoogleFonts.prompt(
                            color: AppTheme.gray600,
                          ),
                        ),
                      ),
                    )
                  else
                    ..._rows.map(
                      (row) => Card(
                        margin: const EdgeInsets.only(bottom: 10),
                        child: ListTile(
                          title: Text(
                            row.title,
                            style: GoogleFonts.prompt(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          subtitle: Text(
                            row.subtitle,
                            style: GoogleFonts.prompt(fontSize: 13),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
      bottomNavigationBar: TesBottomBar(
        child: FilledButton.icon(
          onPressed: _syncing ? null : _retrySync,
          icon: _syncing
              ? const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : const Icon(Icons.sync_rounded),
          label: Text(_syncing ? 'กำลังส่ง…' : 'ลองส่งอีกครั้ง'),
        ),
      ),
    );
  }
}

class _PendingRow {
  _PendingRow({required this.title, required this.subtitle});

  final String title;
  final String subtitle;
}
