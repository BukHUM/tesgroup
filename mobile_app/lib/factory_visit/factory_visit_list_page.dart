import 'package:flutter/material.dart';
import 'package:flutterapp/factory_visit/factory_visit_api.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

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

  bool _isBacklog(Map<String, dynamic> row) {
    return row['is_backlog'] == true ||
        row['is_backlog']?.toString() == '1' ||
        row['is_backlog']?.toString() == 'true';
  }

  int _readInt(Map<String, dynamic> row, String key) {
    return int.tryParse('${row[key] ?? 0}') ?? 0;
  }

  double? _readDouble(Map<String, dynamic> row, String key) {
    final raw = row[key];
    if (raw == null) return null;
    return double.tryParse('$raw');
  }

  String _fmtKg(double? kg) {
    if (kg == null) return '—';
    final s = kg.toStringAsFixed(kg == kg.roundToDouble() ? 0 : 1);
    return '$s กก.';
  }

  Future<void> _openVisit(int id) async {
    await Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => FactoryVisitWizardPage(visitId: id),
      ),
    );
    if (mounted) _load();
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
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                FontAwesomeIcons.clipboardCheck.data,
                                size: 36,
                                color: AppTheme.gray300,
                              ),
                              const SizedBox(height: 12),
                              Text(
                                'ไม่มีรายการรออนุมัติ',
                                textAlign: TextAlign.center,
                                style: AppTheme.prompt(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w600,
                                  color: AppTheme.gray700,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                'แสดงเฉพาะรถที่ชั่งทั้งคันครบแล้ว\nรอเจ้าหน้าที่โรงอนุมัติรับมอบ',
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
                  : ListView.builder(
                      physics: tesRefreshScrollPhysics,
                      padding: const EdgeInsets.fromLTRB(0, 8, 0, 20),
                      itemCount: _items.length + 1,
                      itemBuilder: (context, i) {
                        if (i == 0) {
                          return Padding(
                            padding: const EdgeInsets.fromLTRB(
                              AppTheme.screenPaddingH,
                              0,
                              AppTheme.screenPaddingH,
                              8,
                            ),
                            child: Text(
                              'รถที่ชั่งทั้งคันแล้ว — อนุมัติทั้งคันหรือบางรายการได้',
                              style: AppTheme.prompt(
                                fontSize: 12,
                                color: AppTheme.gray600,
                              ),
                            ),
                          );
                        }
                        return _VisitApprovalCard(
                          row: _items[i - 1],
                          isBacklog: _isBacklog(_items[i - 1]),
                          total: _readInt(_items[i - 1], 'transactions_total'),
                          pending:
                              _readInt(_items[i - 1], 'transactions_pending'),
                          approved:
                              _readInt(_items[i - 1], 'transactions_approved'),
                          netKg: _readDouble(_items[i - 1], 'net_weight_kg'),
                          fmtKg: _fmtKg,
                          onTap: () {
                            final id =
                                int.tryParse('${_items[i - 1]['id']}') ?? 0;
                            if (id > 0) _openVisit(id);
                          },
                        );
                      },
                    ),
    );
  }
}

class _VisitApprovalCard extends StatelessWidget {
  const _VisitApprovalCard({
    required this.row,
    required this.isBacklog,
    required this.total,
    required this.pending,
    required this.approved,
    required this.netKg,
    required this.fmtKg,
    required this.onTap,
  });

  final Map<String, dynamic> row;
  final bool isBacklog;
  final int total;
  final int pending;
  final int approved;
  final double? netKg;
  final String Function(double?) fmtKg;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final car = '${row['car_no'] ?? row['car_label'] ?? '—'}'.trim();
    final factoryName = '${row['factory_name'] ?? ''}'.trim();
    final visitDate = '${row['visit_date'] ?? ''}'.trim();
    final driver = '${row['driver_name'] ?? ''}'.trim();

    return TesListCard(
      margin: const EdgeInsets.symmetric(
        horizontal: AppTheme.screenPaddingH,
        vertical: 5,
      ),
      padding: const EdgeInsets.fromLTRB(12, 12, 10, 12),
      onTap: onTap,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: AppGradients.homeMenuFactory,
              ),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(
              FontAwesomeIcons.truck.data,
              size: 18,
              color: Colors.white,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        car.isEmpty ? '—' : car,
                        style: AppTheme.prompt(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.gray900,
                        ),
                      ),
                    ),
                    _StatusChip(isBacklog: isBacklog),
                  ],
                ),
                if (factoryName.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Icon(
                        FontAwesomeIcons.industry.data,
                        size: 11,
                        color: AppTheme.gray500,
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          factoryName,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.prompt(
                            fontSize: 13,
                            color: AppTheme.gray700,
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    _MetaPill(
                      icon: FontAwesomeIcons.listUl.data,
                      label: total > 0 ? '$total รายการ' : '— รายการ',
                    ),
                    if (pending > 0)
                      _MetaPill(
                        icon: FontAwesomeIcons.clock.data,
                        label: 'รออนุมัติ $pending',
                        emphasize: true,
                      ),
                    if (approved > 0)
                      _MetaPill(
                        icon: FontAwesomeIcons.circleCheck.data,
                        label: 'อนุมัติแล้ว $approved',
                      ),
                    _MetaPill(
                      icon: FontAwesomeIcons.weightScale.data,
                      label: 'สุทธิ ${fmtKg(netKg)}',
                    ),
                  ],
                ),
                if (visitDate.isNotEmpty || driver.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    [
                      if (visitDate.isNotEmpty)
                        isBacklog
                            ? 'ค้างจาก ${ThaiDateFormat.formatDocDate(visitDate)}'
                            : ThaiDateFormat.formatDocDate(visitDate),
                      if (driver.isNotEmpty) driver,
                    ].join(' · '),
                    style: AppTheme.prompt(
                      fontSize: 12,
                      color: AppTheme.gray500,
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(width: 4),
          Padding(
            padding: const EdgeInsets.only(top: 10),
            child: Icon(
              Icons.chevron_right_rounded,
              color: AppTheme.gray400,
            ),
          ),
        ],
      ),
    );
  }
}

class _StatusChip extends StatelessWidget {
  const _StatusChip({required this.isBacklog});

  final bool isBacklog;

  @override
  Widget build(BuildContext context) {
    final label = isBacklog ? 'ค้าง · รออนุมัติ' : 'รออนุมัติ';
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF3E0),
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        border: Border.all(
          color: AppTheme.warningDark.withValues(alpha: 0.35),
        ),
      ),
      child: Text(
        label,
        style: AppTheme.prompt(
          fontSize: 11,
          fontWeight: FontWeight.w700,
          color: AppTheme.warningDark,
        ),
      ),
    );
  }
}

class _MetaPill extends StatelessWidget {
  const _MetaPill({
    required this.icon,
    required this.label,
    this.emphasize = false,
  });

  final IconData icon;
  final String label;
  final bool emphasize;

  @override
  Widget build(BuildContext context) {
    final color = emphasize ? AppTheme.warningDark : AppTheme.gray600;
    final bg = emphasize ? const Color(0xFFFFF8E1) : AppTheme.gray50;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(
          color: emphasize
              ? AppTheme.warningDark.withValues(alpha: 0.25)
              : AppTheme.gray200,
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 10, color: color),
          const SizedBox(width: 5),
          Text(
            label,
            style: AppTheme.prompt(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}
