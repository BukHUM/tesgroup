import 'package:flutter/material.dart';
import 'package:flutterapp/factory_visit/factory_visit_api.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class FactoryVisitListPage extends StatefulWidget {
  const FactoryVisitListPage({super.key});

  @override
  State<FactoryVisitListPage> createState() => _FactoryVisitListPageState();
}

class _FactoryVisitListPageState extends State<FactoryVisitListPage> {
  final FactoryVisitApi _api = FactoryVisitApi();
  bool _loading = true;
  bool _loadFailed = false;
  String _errorMessage = '';
  List<Map<String, dynamic>> _items = <Map<String, dynamic>>[];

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
      final result = await _api.listVisitsDetailed();
      if (!mounted) return;
      setState(() {
        _items = result.items;
        _loadFailed = !result.ok;
        _errorMessage = result.message;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _items = <Map<String, dynamic>>[];
        _loadFailed = true;
        _errorMessage = 'โหลดรายการไม่สำเร็จ';
      });
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  String _subtitleFor(Map<String, dynamic> row) {
    final status = '${row['status_label'] ?? row['status'] ?? ''}'.trim();
    final visitDate = '${row['visit_date'] ?? ''}'.trim();
    final isBacklog = row['is_backlog'] == true ||
        row['is_backlog']?.toString() == '1' ||
        row['is_backlog']?.toString() == 'true';
    final parts = <String>[];
    if (isBacklog && visitDate.isNotEmpty) {
      parts.add('ค้างจาก ${ThaiDateFormat.formatDocDate(visitDate)}');
    } else if (visitDate.isNotEmpty) {
      parts.add(ThaiDateFormat.formatDocDate(visitDate));
    }
    if (status.isNotEmpty) {
      parts.add(status);
    }
    return parts.join(' · ');
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการที่โรงกำจัด',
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
                          child: Text(
                            'ไม่มีรอบรอรับหรือรออนุมัติ',
                            textAlign: TextAlign.center,
                            style: AppTheme.prompt(fontSize: 15),
                          ),
                        ),
                      ),
                    )
                  : ListView.separated(
                      physics: tesRefreshScrollPhysics,
                      padding: const EdgeInsets.all(12),
                      itemCount: _items.length,
                      separatorBuilder: (_, __) => const SizedBox(height: 8),
                      itemBuilder: (context, i) {
                        final row = _items[i];
                        final id = int.tryParse('${row['id']}') ?? 0;
                        final car = '${row['car_no'] ?? row['car_label'] ?? '—'}';
                        final factoryName = '${row['factory_name'] ?? ''}'.trim();
                        final subtitle = _subtitleFor(row);
                        final isBacklog = row['is_backlog'] == true ||
                            row['is_backlog']?.toString() == '1' ||
                            row['is_backlog']?.toString() == 'true';
                        return TesListCard(
                          onTap: id > 0
                              ? () async {
                                  await Navigator.of(context).push(
                                    MaterialPageRoute(
                                      builder: (_) =>
                                          FactoryVisitWizardPage(visitId: id),
                                    ),
                                  );
                                  _load();
                                }
                              : null,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      car,
                                      style: AppTheme.prompt(
                                        fontSize: 16,
                                        fontWeight: FontWeight.w600,
                                        color: AppTheme.gray900,
                                      ),
                                    ),
                                  ),
                                  if (isBacklog)
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 8,
                                        vertical: 2,
                                      ),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFFFF3E0),
                                        borderRadius: BorderRadius.circular(
                                          AppTheme.radiusSm,
                                        ),
                                        border: Border.all(
                                          color: AppTheme.warningDark
                                              .withValues(alpha: 0.35),
                                        ),
                                      ),
                                      child: Text(
                                        'ค้าง',
                                        style: AppTheme.prompt(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w700,
                                          color: AppTheme.warningDark,
                                        ),
                                      ),
                                    ),
                                ],
                              ),
                              if (factoryName.isNotEmpty) ...[
                                const SizedBox(height: 2),
                                Text(
                                  factoryName,
                                  style: AppTheme.prompt(
                                    fontSize: 13,
                                    color: AppTheme.gray700,
                                  ),
                                ),
                              ],
                              if (subtitle.isNotEmpty) ...[
                                const SizedBox(height: 2),
                                Text(
                                  subtitle,
                                  style: AppTheme.prompt(
                                    fontSize: 13,
                                    color: AppTheme.gray600,
                                  ),
                                ),
                              ],
                            ],
                          ),
                        );
                      },
                    ),
    );
  }
}
