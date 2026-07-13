import 'package:flutter/material.dart';
import 'package:flutterapp/factory_visit/factory_visit_api.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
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
                        child: Text(
                          'ไม่มีรถรอรับวันนี้',
                          style: AppTheme.prompt(fontSize: 15),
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
                        final status = '${row['status_label'] ?? row['status'] ?? ''}';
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
                              Text(
                                car,
                                style: AppTheme.prompt(
                                  fontSize: 16,
                                  color: AppTheme.gray900,
                                ),
                              ),
                              Text(
                                status,
                                style: AppTheme.prompt(
                                  fontSize: 13,
                                  color: AppTheme.gray600,
                                ),
                              ),
                            ],
                          ),
                        );
                      },
                    ),
    );
  }
}
