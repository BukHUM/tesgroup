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
  List<Map<String, dynamic>> _items = <Map<String, dynamic>>[];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      _items = await _api.listVisits();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รับมอบที่โรงกำจัด',
      onRefresh: _load,
      body: _loading
          ? const TesScrollableForRefresh(
              child: InlineLoadingBanner(message: 'กำลังโหลด…'),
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
                                  builder: (_) => FactoryVisitWizardPage(visitId: id),
                                ),
                              );
                              _load();
                            }
                          : null,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(car, style: AppTheme.prompt(fontSize: 16, color: AppTheme.gray900)),
                          Text(status, style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600)),
                        ],
                      ),
                    );
                  },
                ),
    );
  }
}
