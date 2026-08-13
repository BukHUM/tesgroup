import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_cancel_request.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class CollectionCancelOpsListPage extends StatefulWidget {
  const CollectionCancelOpsListPage({super.key});

  @override
  State<CollectionCancelOpsListPage> createState() =>
      _CollectionCancelOpsListPageState();
}

class _CollectionCancelOpsListPageState
    extends State<CollectionCancelOpsListPage> {
  final CollectionCancelApi _api = CollectionCancelApi();
  bool _loading = true;
  bool _loadFailed = false;
  String _errorMessage = '';
  List<CollectionCancelRequestInfo> _items = <CollectionCancelRequestInfo>[];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _loadFailed = false;
      _errorMessage = '';
    });
    try {
      final result = await _api.list();
      if (!mounted) return;
      setState(() {
        _items = result.items;
        _loadFailed = !result.ok;
        _errorMessage = result.message;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _items = <CollectionCancelRequestInfo>[];
        _loadFailed = true;
        _errorMessage = 'โหลดรายการไม่สำเร็จ';
      });
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _open(CollectionCancelRequestInfo row) async {
    final changed = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => CollectionCancelOpsDetailPage(request: row),
      ),
    );
    if (changed == true && mounted) {
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ขอยกเลิกเก็บขน',
      onRefresh: _load,
      body: _loading
          ? const TesScrollableForRefresh(
              child: InlineLoadingBanner(message: 'กำลังโหลด…'),
            )
          : _loadFailed
              ? TesScrollableForRefresh(
                  child: Center(
                    child: Padding(
                      padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                      child: Text(
                        _errorMessage.isNotEmpty
                            ? _errorMessage
                            : 'โหลดรายการไม่สำเร็จ — ดึงลงเพื่อลองใหม่',
                        textAlign: TextAlign.center,
                        style: AppTheme.prompt(
                          fontSize: 15,
                          color: AppTheme.error,
                        ),
                      ),
                    ),
                  ),
                )
              : _items.isEmpty
                  ? TesScrollableForRefresh(
                      child: Center(
                        child: Padding(
                          padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                Icons.block,
                                size: 36,
                                color: AppTheme.gray300,
                              ),
                              const SizedBox(height: 12),
                              Text(
                                'ไม่มีคำขอยกเลิกค้าง',
                                style: AppTheme.prompt(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w600,
                                  color: AppTheme.gray700,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                'เมื่อพนักงานถึงหน้างานแล้วขอยกเลิก\nรายการสายงานคุณจะแสดงที่นี่',
                                textAlign: TextAlign.center,
                                style: AppTheme.prompt(
                                  fontSize: 13,
                                  color: AppTheme.gray500,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    )
                  : ListView.separated(
                      physics: tesRefreshScrollPhysics,
                      padding: const EdgeInsets.fromLTRB(
                        AppTheme.screenPaddingH,
                        8,
                        AppTheme.screenPaddingH,
                        20,
                      ),
                      itemCount: _items.length,
                      separatorBuilder: (_, __) => const SizedBox(height: 8),
                      itemBuilder: (context, i) {
                        final row = _items[i];
                        return Material(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                          child: InkWell(
                            onTap: () => _open(row),
                            borderRadius:
                                BorderRadius.circular(AppTheme.radiusMd),
                            child: Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                borderRadius:
                                    BorderRadius.circular(AppTheme.radiusMd),
                                border: Border.all(color: AppTheme.gray200),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    row.hospitalName.isNotEmpty
                                        ? row.hospitalName
                                        : 'รายการ #${row.transactionId}',
                                    style: AppTheme.prompt(
                                      fontSize: 15,
                                      fontWeight: FontWeight.w700,
                                      color: AppTheme.gray900,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    [
                                      if (row.refNo.isNotEmpty) row.refNo,
                                      if (row.requesterName.isNotEmpty)
                                        row.requesterName,
                                      row.reasonLabel,
                                    ].join(' · '),
                                    style: AppTheme.prompt(
                                      fontSize: 13,
                                      color: AppTheme.gray600,
                                    ),
                                  ),
                                  if (row.reasonNote.isNotEmpty) ...[
                                    const SizedBox(height: 4),
                                    Text(
                                      row.reasonNote,
                                      style: AppTheme.prompt(
                                        fontSize: 12,
                                        color: AppTheme.gray500,
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          ),
                        );
                      },
                    ),
    );
  }
}

class CollectionCancelOpsDetailPage extends StatefulWidget {
  const CollectionCancelOpsDetailPage({super.key, required this.request});

  final CollectionCancelRequestInfo request;

  @override
  State<CollectionCancelOpsDetailPage> createState() =>
      _CollectionCancelOpsDetailPageState();
}

class _CollectionCancelOpsDetailPageState
    extends State<CollectionCancelOpsDetailPage> {
  final CollectionCancelApi _api = CollectionCancelApi();
  final _rejectReason = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    _rejectReason.dispose();
    super.dispose();
  }

  Future<void> _approve() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('อนุมัติยกเลิก?'),
        content: const Text('รายการเก็บขนจะถูกยกเลิก (inactive)'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('ยกเลิก'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('อนุมัติ'),
          ),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    setState(() => _busy = true);
    final result = await _api.approve(widget.request.id);
    if (!mounted) return;
    setState(() => _busy = false);
    await Services().alertOK(
      context,
      result.ok ? 'สำเร็จ' : 'ไม่สำเร็จ',
      result.message,
    );
    if (result.ok && mounted) {
      Navigator.pop(context, true);
    }
  }

  Future<void> _reject() async {
    setState(() => _busy = true);
    final result = await _api.reject(
      widget.request.id,
      reason: _rejectReason.text.trim(),
    );
    if (!mounted) return;
    setState(() => _busy = false);
    await Services().alertOK(
      context,
      result.ok ? 'สำเร็จ' : 'ไม่สำเร็จ',
      result.message,
    );
    if (result.ok && mounted) {
      Navigator.pop(context, true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final row = widget.request;
    return TesScreenScaffold(
      title: 'อนุมัติขอยกเลิก',
      body: TesScrollableForRefresh(
        padding: const EdgeInsets.all(AppTheme.screenPaddingH),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              row.hospitalName.isNotEmpty
                  ? row.hospitalName
                  : 'รายการ #${row.transactionId}',
              style: AppTheme.prompt(
                fontSize: 18,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              [
                if (row.refNo.isNotEmpty) 'เลขที่ ${row.refNo}',
                if (row.requesterName.isNotEmpty) 'ผู้ขอ ${row.requesterName}',
                'เหตุผล ${row.reasonLabel}',
              ].join('\n'),
              style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray700),
            ),
            if (row.reasonNote.isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(
                row.reasonNote,
                style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
              ),
            ],
            const SizedBox(height: 20),
            TextField(
              controller: _rejectReason,
              maxLength: 500,
              maxLines: 3,
              enabled: !_busy,
              decoration: InputDecoration(
                labelText: 'เหตุผลปฏิเสธ (ถ้ามี)',
                labelStyle: AppTheme.prompt(fontSize: 13),
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: _busy ? null : _approve,
              style: FilledButton.styleFrom(
                backgroundColor: AppTheme.successDark,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
              child: Text(
                'อนุมัติ — ยกเลิกรายการ',
                style: AppTheme.prompt(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: Colors.white,
                ),
              ),
            ),
            const SizedBox(height: 8),
            OutlinedButton(
              onPressed: _busy ? null : _reject,
              style: OutlinedButton.styleFrom(
                foregroundColor: const Color(0xFFC62828),
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
              child: Text(
                'ปฏิเสธ — ให้พนักงานทำต่อ',
                style: AppTheme.prompt(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
