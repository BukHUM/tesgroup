import 'dart:async';

import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/models/executive_overview.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:flutterapp/widgets/home_executive_overview_loader.dart';
import 'package:intl/intl.dart';

class HomeExecutiveOverviewPanel extends StatefulWidget {
  const HomeExecutiveOverviewPanel({
    super.key,
    this.refreshToken = 0,
  });

  final int refreshToken;

  @override
  State<HomeExecutiveOverviewPanel> createState() =>
      _HomeExecutiveOverviewPanelState();
}

class _HomeExecutiveOverviewPanelState extends State<HomeExecutiveOverviewPanel> {
  ExecutiveOverviewSnapshot? _data;
  bool _loading = true;
  bool _refreshing = false;
  bool _error = false;

  String _period = 'today';
  String? _customStart;
  String? _customEnd;

  static const _quickPeriods = <String, String>{
    'today': 'วันนี้',
    'week': 'สัปดาห์นี้',
    'month': 'เดือนนี้',
    'year': 'ปีนี้',
  };

  static const _statusColors = <String, Color>{
    'completed': AppTheme.success,
    'in_progress': AppTheme.warning,
    'pending': AppTheme.primary600,
    'overdue': AppTheme.error,
  };

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      unawaited(_load());
    });
  }

  @override
  void didUpdateWidget(HomeExecutiveOverviewPanel oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.refreshToken != oldWidget.refreshToken) {
      unawaited(_load());
    }
  }

  Future<void> _load() async {
    if (!mounted) return;
    final hadData = _data != null;
    if (!hadData) {
      final cached = await loadExecutiveOverviewCache(
        period: _period,
        startDate: _customStart,
        endDate: _customEnd,
      );
      if (!mounted) return;
      if (cached != null) {
        setState(() {
          _data = cached;
          _loading = false;
          _refreshing = true;
          _error = false;
        });
      } else {
        setState(() {
          _loading = true;
          _refreshing = false;
          _error = false;
        });
      }
    } else {
      setState(() {
        _refreshing = true;
        _error = false;
      });
    }

    try {
      final snap = await fetchExecutiveOverviewFromServer(
        context,
        period: _period,
        startDate: _customStart,
        endDate: _customEnd,
      );
      if (!mounted) return;
      setState(() {
        _data = snap ?? _data;
        _loading = false;
        _refreshing = false;
        _error = snap == null && _data == null;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _refreshing = false;
        _error = _data == null;
      });
    }
  }

  Future<void> _pickCustomRange() async {
    final now = DateTime.now();
    final initialStart = _parseDate(_customStart) ?? now;
    final initialEnd = _parseDate(_customEnd) ?? now;
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(2020),
      lastDate: now,
      initialDateRange: DateTimeRange(
        start: initialStart.isAfter(now) ? now : initialStart,
        end: initialEnd.isAfter(now) ? now : initialEnd,
      ),
      helpText: 'เลือกช่วงวันที่',
      cancelText: 'ยกเลิก',
      confirmText: 'ตกลง',
      saveText: 'ตกลง',
      fieldStartHintText: 'วันเริ่ม',
      fieldEndHintText: 'วันสิ้นสุด',
    );
    if (picked == null || !mounted) return;

    setState(() {
      _period = 'custom';
      _customStart = _formatApiDate(picked.start);
      _customEnd = _formatApiDate(picked.end);
    });
    unawaited(_load());
  }

  void _selectQuickPeriod(String period) {
    setState(() {
      _period = period;
      _customStart = null;
      _customEnd = null;
    });
    unawaited(_load());
  }

  DateTime? _parseDate(String? value) {
    if (value == null || value.length < 10) return null;
    return DateTime.tryParse(value.substring(0, 10));
  }

  String _formatApiDate(DateTime date) =>
      DateFormat('yyyy-MM-dd').format(date);

  String _rangeCaption(ExecutiveOverviewSnapshot data) {
    if (_period != 'custom') {
      return data.periodLabel;
    }
    return '${ThaiDateFormat.formatDocDate(data.startDate)} – ${ThaiDateFormat.formatDocDate(data.endDate)}';
  }

  String _weightChartTitle(ExecutiveOverviewSnapshot data) {
    return data.trendGranularity == 'monthly'
        ? 'น้ำหนักรายเดือน (กก.)'
        : 'น้ำหนักรายวัน (กก.)';
  }

  String _revenueChartTitle(ExecutiveOverviewSnapshot data) {
    return data.trendGranularity == 'monthly'
        ? 'รายได้สุทธิรายเดือน (บาท)'
        : 'รายได้สุทธิรายวัน (บาท)';
  }

  @override
  Widget build(BuildContext context) {
    if (_loading && _data == null) {
      return const Padding(
        padding: EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
        child: _ExecutiveCard(
          child: SizedBox(
            height: 180,
            child: Center(child: CircularProgressIndicator()),
          ),
        ),
      );
    }

    if (_error && _data == null) {
      return Padding(
        padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
        child: _ExecutiveCard(
          child: Text(
            'ไม่สามารถโหลดภาพรวมผู้บริหารได้ — ดึงลงเพื่อลองใหม่',
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.error),
          ),
        ),
      );
    }

    final data = _data!;
    final summary = data.summary;
    final revenue = data.revenue;
    final segments = data.statusBreakdown.where((s) => s.value > 0).toList();
    final totalStatus = segments.fold<int>(0, (sum, s) => sum + s.value);

    return Opacity(
      opacity: _refreshing ? 0.72 : 1,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _ExecutiveCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    children: _quickPeriods.entries
                        .map(
                          (entry) => _PeriodChip(
                            label: entry.value,
                            selected:
                                _period == entry.key && _customStart == null,
                            onTap: () => _selectQuickPeriod(entry.key),
                          ),
                        )
                        .toList(),
                  ),
                  const SizedBox(height: 8),
                  OutlinedButton.icon(
                    onPressed: _pickCustomRange,
                    icon: const Icon(Icons.date_range_rounded, size: 18),
                    label: Text(
                      _period == 'custom' &&
                              _customStart != null &&
                              _customEnd != null
                          ? '${ThaiDateFormat.formatDocDate(_customStart!)} – ${ThaiDateFormat.formatDocDate(_customEnd!)}'
                          : 'เลือกช่วงวันที่',
                      style: AppTheme.prompt(fontSize: 12),
                    ),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppTheme.primary700,
                      side: BorderSide(
                        color: _period == 'custom'
                            ? AppTheme.primary600
                            : AppTheme.gray300,
                      ),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 10,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 8),
            _ExecutiveCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'ภาพรวม ${_rangeCaption(data)}',
                    style: AppTheme.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.gray900,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: _MetricTile(
                          label: 'เสร็จแล้ว',
                          value: '${summary.completionRate}%',
                          subtitle: '${summary.completed}/${summary.totalJobs} งาน',
                          accent: AppTheme.success,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: _MetricTile(
                          label: 'งานค้าง',
                          value: '${summary.overdue}',
                          subtitle: 'รายการ',
                          accent: AppTheme.error,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: _MetricTile(
                          label: 'น้ำหนัก (กก.)',
                          value: _formatKg(summary.totalWeightKg),
                          subtitle: 'งานเสร็จในช่วง',
                          accent: AppTheme.primary700,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: _MetricTile(
                          label: 'ลูกค้า (รพ.)',
                          value: '${summary.hospitalCount}',
                          subtitle: 'ราย',
                          accent: AppTheme.gray700,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  _MetricTile(
                    label: 'ร้องเรียน (คะแนน ≤2)',
                    value: '${summary.complaintCount}',
                    subtitle: summary.hasComplaints
                        ? 'มีรายการในช่วงนี้'
                        : 'ไม่มีรายการในช่วงนี้',
                    accent: summary.hasComplaints
                        ? AppTheme.warningDark
                        : AppTheme.success,
                    fullWidth: true,
                  ),
                ],
              ),
            ),
            const SizedBox(height: 8),
            _ExecutiveCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'รายได้สุทธิ (บาท)',
                    style: AppTheme.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.gray900,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    _formatBaht(revenue.net),
                    style: AppTheme.prompt(
                      fontSize: 24,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.successDark,
                    ),
                  ),
                  if (revenue.gross > 0) ...[
                    const SizedBox(height: 2),
                    Text(
                      'ก่อนหัก ${_formatBaht(revenue.gross)}'
                      '${revenue.deductions > 0 ? ' · หัก ${_formatBaht(revenue.deductions)}' : ''}',
                      style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
                    ),
                  ] else
                    Text(
                      'คำนวณจากน้ำหนักงานเสร็จ × อัตรา/กฎคิดเงินในระบบ',
                      style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
                    ),
                  const SizedBox(height: 10),
                  Text(
                    _revenueChartTitle(data),
                    style: AppTheme.prompt(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.gray700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  SizedBox(
                    height: 160,
                    child: _TrendBarChart(
                      points: data.revenueTrend
                          .map((p) => _TrendPoint(p.date, p.net))
                          .toList(),
                      barColor: AppTheme.success,
                      valueFormatter: _formatBahtCompact,
                      monthly: data.trendGranularity == 'monthly',
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 8),
            _ExecutiveCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'สถานะงาน',
                    style: AppTheme.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.gray900,
                    ),
                  ),
                  const SizedBox(height: 8),
                  SizedBox(
                    height: 180,
                    child: totalStatus == 0
                        ? Center(
                            child: Text(
                              'ยังไม่มีงานในช่วงที่เลือก',
                              style: AppTheme.prompt(
                                fontSize: 12,
                                color: AppTheme.gray500,
                              ),
                            ),
                          )
                        : Row(
                            children: [
                              Expanded(
                                flex: 3,
                                child: PieChart(
                                  PieChartData(
                                    sectionsSpace: 2,
                                    centerSpaceRadius: 34,
                                    sections: segments
                                        .map(
                                          (segment) => PieChartSectionData(
                                            value: segment.value.toDouble(),
                                            color: _statusColors[segment.key] ??
                                                AppTheme.gray400,
                                            radius: 42,
                                            title: segment.value.toString(),
                                            titleStyle: AppTheme.prompt(
                                              fontSize: 11,
                                              color: Colors.white,
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                        )
                                        .toList(),
                                  ),
                                ),
                              ),
                              Expanded(
                                flex: 2,
                                child: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: segments
                                      .map(
                                        (segment) => Padding(
                                          padding:
                                              const EdgeInsets.only(bottom: 6),
                                          child: _LegendRow(
                                            color: _statusColors[segment.key] ??
                                                AppTheme.gray400,
                                            label: segment.label,
                                            value: segment.value,
                                          ),
                                        ),
                                      )
                                      .toList(),
                                ),
                              ),
                            ],
                          ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 8),
            _ExecutiveCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    _weightChartTitle(data),
                    style: AppTheme.prompt(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.gray900,
                    ),
                  ),
                  const SizedBox(height: 8),
                  SizedBox(
                    height: 160,
                    child: _TrendBarChart(
                      points: data.weightTrend
                          .map((p) => _TrendPoint(p.date, p.kg))
                          .toList(),
                      barColor: AppTheme.primary600,
                      valueFormatter: _formatKgCompact,
                      monthly: data.trendGranularity == 'monthly',
                    ),
                  ),
                ],
              ),
            ),
            if (data.topHospitals.isNotEmpty) ...[
              const SizedBox(height: 8),
              _ExecutiveCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      'Top โรงพยาบาล (น้ำหนักในช่วง)',
                      style: AppTheme.prompt(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.gray900,
                      ),
                    ),
                    const SizedBox(height: 8),
                    ...data.topHospitals.map(
                      (row) => Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                row.name,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: AppTheme.prompt(
                                  fontSize: 13,
                                  color: AppTheme.gray800,
                                ),
                              ),
                            ),
                            Text(
                              '${_formatKg(row.kg)} กก.',
                              style: AppTheme.prompt(
                                fontSize: 13,
                                color: AppTheme.gray900,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  String _formatKg(double kg) {
    if (kg == kg.roundToDouble()) {
      return NumberFormat('#,##0').format(kg.round());
    }
    return NumberFormat('#,##0.#').format(kg);
  }

  String _formatKgCompact(double value) {
    if (value >= 1000) {
      return NumberFormat('#,##0').format(value.round());
    }
    if (value == value.roundToDouble()) {
      return value.round().toString();
    }
    return NumberFormat('#,##0.#').format(value);
  }

  String _formatBaht(double amount) => NumberFormat('#,##0.00').format(amount);

  String _formatBahtCompact(double value) {
    if (value >= 1000000) {
      return NumberFormat.compact(locale: 'en').format(value);
    }
    if (value == value.roundToDouble()) {
      return NumberFormat('#,##0').format(value.round());
    }
    return NumberFormat('#,##0.#').format(value);
  }
}

class _TrendPoint {
  const _TrendPoint(this.date, this.value);

  final String date;
  final double value;
}

class _PeriodChip extends StatelessWidget {
  const _PeriodChip({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? AppTheme.primary100 : AppTheme.gray100,
      borderRadius: BorderRadius.circular(999),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(999),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(999),
            border: Border.all(
              color: selected ? AppTheme.primary600 : AppTheme.gray300,
            ),
          ),
          child: Text(
            label,
            style: AppTheme.prompt(
              fontSize: 12,
              fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
              color: selected ? AppTheme.primary800 : AppTheme.gray700,
            ),
          ),
        ),
      ),
    );
  }
}

class _ExecutiveCard extends StatelessWidget {
  const _ExecutiveCard({required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.fromLTRB(12, 12, 12, 12),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.gray200),
          boxShadow: AppTheme.cardShadow,
        ),
        child: child,
      ),
    );
  }
}

class _MetricTile extends StatelessWidget {
  const _MetricTile({
    required this.label,
    required this.value,
    required this.subtitle,
    required this.accent,
    this.fullWidth = false,
  });

  final String label;
  final String value;
  final String subtitle;
  final Color accent;
  final bool fullWidth;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: fullWidth ? double.infinity : null,
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
      decoration: BoxDecoration(
        color: accent.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        border: Border.all(color: accent.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray600),
          ),
          const SizedBox(height: 2),
          Text(
            value,
            style: AppTheme.prompt(
              fontSize: 22,
              fontWeight: FontWeight.w700,
              color: accent,
            ),
          ),
          Text(
            subtitle,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray500),
          ),
        ],
      ),
    );
  }
}

class _LegendRow extends StatelessWidget {
  const _LegendRow({
    required this.color,
    required this.label,
    required this.value,
  });

  final Color color;
  final String label;
  final int value;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(
          width: 10,
          height: 10,
          decoration: BoxDecoration(
            color: color,
            borderRadius: BorderRadius.circular(2),
          ),
        ),
        const SizedBox(width: 6),
        Expanded(
          child: Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray700),
          ),
        ),
        Text(
          '$value',
          style: AppTheme.prompt(
            fontSize: 11,
            color: AppTheme.gray900,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }
}

class _TrendBarChart extends StatelessWidget {
  const _TrendBarChart({
    required this.points,
    required this.barColor,
    required this.valueFormatter,
    required this.monthly,
  });

  final List<_TrendPoint> points;
  final Color barColor;
  final String Function(double value) valueFormatter;
  final bool monthly;

  @override
  Widget build(BuildContext context) {
    if (points.isEmpty) {
      return Center(
        child: Text(
          'ไม่มีข้อมูล',
          style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
        ),
      );
    }

    final maxValue = points.fold<double>(
      0,
      (max, point) => point.value > max ? point.value : max,
    );
    final maxY = maxValue <= 0 ? 1.0 : maxValue * 1.2;

    return BarChart(
      BarChartData(
        maxY: maxY,
        gridData: FlGridData(
          show: true,
          drawVerticalLine: false,
          horizontalInterval: maxY / 4,
          getDrawingHorizontalLine: (value) => FlLine(
            color: AppTheme.gray200,
            strokeWidth: 1,
          ),
        ),
        borderData: FlBorderData(show: false),
        titlesData: FlTitlesData(
          topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          rightTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          leftTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              reservedSize: 38,
              getTitlesWidget: (value, meta) {
                if (value == meta.max || value == meta.min) {
                  return const SizedBox.shrink();
                }
                return Text(
                  valueFormatter(value),
                  style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray500),
                );
              },
            ),
          ),
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              reservedSize: 22,
              getTitlesWidget: (value, meta) {
                final index = value.toInt();
                if (index < 0 || index >= points.length) {
                  return const SizedBox.shrink();
                }
                final date = DateTime.tryParse(points[index].date);
                if (date == null) {
                  return const SizedBox.shrink();
                }
                final label = monthly
                    ? DateFormat('M/yy').format(date)
                    : DateFormat('d/M').format(date);
                return Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(
                    label,
                    style: AppTheme.prompt(fontSize: 9, color: AppTheme.gray600),
                  ),
                );
              },
            ),
          ),
        ),
        barGroups: [
          for (var i = 0; i < points.length; i++)
            BarChartGroupData(
              x: i,
              barRods: [
                BarChartRodData(
                  toY: points[i].value,
                  width: points.length > 20 ? 8 : 12,
                  color: barColor,
                  borderRadius: const BorderRadius.vertical(
                    top: Radius.circular(4),
                  ),
                ),
              ],
            ),
        ],
      ),
    );
  }
}
