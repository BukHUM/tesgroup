import 'dart:async';

import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/models/executive_overview.dart';
import 'package:flutterapp/theme/app_theme.dart';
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
  bool _error = false;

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
    setState(() {
      _loading = _data == null;
      _error = false;
    });

    try {
      final snap = await fetchExecutiveOverviewFromServer(context);
      if (!mounted) return;
      setState(() {
        _data = snap;
        _loading = false;
        _error = snap == null;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = _data == null;
      });
    }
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
    final segments = data.statusBreakdown.where((s) => s.value > 0).toList();
    final totalStatus = segments.fold<int>(0, (sum, s) => sum + s.value);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _ExecutiveCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  'ภาพรวมวันนี้',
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
                        subtitle: 'งานเสร็จวันนี้',
                        accent: AppTheme.primary700,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _MetricTile(
                        label: 'ลูกค้า (รพ.)',
                        value: '${summary.hospitalCount}',
                        subtitle: 'มีงานในช่วง',
                        accent: AppTheme.gray700,
                      ),
                    ),
                  ],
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
                            'ยังไม่มีงานในวันนี้',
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
                  'น้ำหนัก 7 วัน (กก.)',
                  style: AppTheme.prompt(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.gray900,
                  ),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  height: 160,
                  child: _WeightTrendChart(points: data.weightTrend),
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
                    'Top โรงพยาบาล (น้ำหนักวันนี้)',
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
    );
  }

  String _formatKg(double kg) {
    if (kg == kg.roundToDouble()) {
      return NumberFormat('#,##0').format(kg.round());
    }
    return NumberFormat('#,##0.#').format(kg);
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
  });

  final String label;
  final String value;
  final String subtitle;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    return Container(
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
            maxLines: 1,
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

class _WeightTrendChart extends StatelessWidget {
  const _WeightTrendChart({required this.points});

  final List<ExecutiveWeightTrendPoint> points;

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

    final maxKg = points.fold<double>(
      0,
      (max, point) => point.kg > max ? point.kg : max,
    );
    final maxY = maxKg <= 0 ? 1.0 : maxKg * 1.2;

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
              reservedSize: 34,
              getTitlesWidget: (value, meta) {
                if (value == meta.max || value == meta.min) {
                  return const SizedBox.shrink();
                }
                return Text(
                  value.toInt().toString(),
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
                final label = date == null
                    ? ''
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
                  toY: points[i].kg,
                  width: 12,
                  color: AppTheme.primary600,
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
