class ExecutiveOverviewSummary {
  const ExecutiveOverviewSummary({
    required this.completionRate,
    required this.completed,
    required this.inProgress,
    required this.pending,
    required this.overdue,
    required this.totalJobs,
    required this.totalWeightKg,
    required this.hospitalCount,
    required this.complaintCount,
    required this.hasComplaints,
  });

  final int completionRate;
  final int completed;
  final int inProgress;
  final int pending;
  final int overdue;
  final int totalJobs;
  final double totalWeightKg;
  final int hospitalCount;
  final int complaintCount;
  final bool hasComplaints;

  factory ExecutiveOverviewSummary.fromJson(Map<dynamic, dynamic> json) {
    double readDouble(dynamic v) =>
        double.tryParse(v?.toString() ?? '') ?? 0;

    int readInt(dynamic v) => int.tryParse(v?.toString() ?? '') ?? 0;

    bool readBool(dynamic v) {
      if (v is bool) return v;
      final s = v?.toString().trim().toLowerCase();
      return s == '1' || s == 'true' || s == 'yes';
    }

    return ExecutiveOverviewSummary(
      completionRate: readInt(json['completion_rate']),
      completed: readInt(json['completed']),
      inProgress: readInt(json['in_progress']),
      pending: readInt(json['pending']),
      overdue: readInt(json['overdue']),
      totalJobs: readInt(json['total_jobs']),
      totalWeightKg: readDouble(json['total_weight_kg']),
      hospitalCount: readInt(json['hospital_count']),
      complaintCount: readInt(json['complaint_count']),
      hasComplaints: readBool(json['has_complaints']),
    );
  }
}

class ExecutiveOverviewRevenue {
  const ExecutiveOverviewRevenue({
    required this.gross,
    required this.deductions,
    required this.lowCsatDeductions,
    required this.net,
  });

  final double gross;
  final double deductions;
  final double lowCsatDeductions;
  final double net;

  factory ExecutiveOverviewRevenue.fromJson(Map<dynamic, dynamic> json) {
    double readDouble(dynamic v) =>
        double.tryParse(v?.toString() ?? '') ?? 0;

    return ExecutiveOverviewRevenue(
      gross: readDouble(json['gross']),
      deductions: readDouble(json['deductions']),
      lowCsatDeductions: readDouble(json['low_csat_deductions']),
      net: readDouble(json['net']),
    );
  }
}

class ExecutiveStatusSegment {
  const ExecutiveStatusSegment({
    required this.key,
    required this.label,
    required this.value,
  });

  final String key;
  final String label;
  final int value;

  factory ExecutiveStatusSegment.fromJson(Map<dynamic, dynamic> json) {
    return ExecutiveStatusSegment(
      key: json['key']?.toString() ?? '',
      label: json['label']?.toString() ?? '',
      value: int.tryParse(json['value']?.toString() ?? '') ?? 0,
    );
  }
}

class ExecutiveWeightTrendPoint {
  const ExecutiveWeightTrendPoint({
    required this.date,
    required this.kg,
  });

  final String date;
  final double kg;

  factory ExecutiveWeightTrendPoint.fromJson(Map<dynamic, dynamic> json) {
    return ExecutiveWeightTrendPoint(
      date: json['date']?.toString() ?? '',
      kg: double.tryParse(json['kg']?.toString() ?? '') ?? 0,
    );
  }
}

class ExecutiveRevenueTrendPoint {
  const ExecutiveRevenueTrendPoint({
    required this.date,
    required this.net,
    required this.gross,
  });

  final String date;
  final double net;
  final double gross;

  factory ExecutiveRevenueTrendPoint.fromJson(Map<dynamic, dynamic> json) {
    double readDouble(dynamic v) =>
        double.tryParse(v?.toString() ?? '') ?? 0;

    return ExecutiveRevenueTrendPoint(
      date: json['date']?.toString() ?? '',
      net: readDouble(json['net']),
      gross: readDouble(json['gross']),
    );
  }
}

class ExecutiveTopHospital {
  const ExecutiveTopHospital({
    required this.hospitalId,
    required this.name,
    required this.kg,
  });

  final int hospitalId;
  final String name;
  final double kg;

  factory ExecutiveTopHospital.fromJson(Map<dynamic, dynamic> json) {
    return ExecutiveTopHospital(
      hospitalId: int.tryParse(json['hospital_id']?.toString() ?? '') ?? 0,
      name: json['name']?.toString() ?? '',
      kg: double.tryParse(json['kg']?.toString() ?? '') ?? 0,
    );
  }
}

class ExecutiveOverviewSnapshot {
  const ExecutiveOverviewSnapshot({
    required this.statDate,
    required this.statsScope,
    required this.period,
    required this.periodLabel,
    required this.startDate,
    required this.endDate,
    required this.trendGranularity,
    required this.summary,
    required this.revenue,
    required this.statusBreakdown,
    required this.weightTrend,
    required this.revenueTrend,
    required this.topHospitals,
  });

  final String statDate;
  final String statsScope;
  final String period;
  final String periodLabel;
  final String startDate;
  final String endDate;
  final String trendGranularity;
  final ExecutiveOverviewSummary summary;
  final ExecutiveOverviewRevenue revenue;
  final List<ExecutiveStatusSegment> statusBreakdown;
  final List<ExecutiveWeightTrendPoint> weightTrend;
  final List<ExecutiveRevenueTrendPoint> revenueTrend;
  final List<ExecutiveTopHospital> topHospitals;

  factory ExecutiveOverviewSnapshot.fromApiRow(Map<dynamic, dynamic> json) {
    final summaryRaw = json['summary'];
    final revenueRaw = json['revenue'];
    final breakdownRaw = json['status_breakdown'];
    final trendRaw = json['weight_trend'];
    final revenueTrendRaw = json['revenue_trend'];
    final topRaw = json['top_hospitals'];

    return ExecutiveOverviewSnapshot(
      statDate: json['stat_date']?.toString() ?? '',
      statsScope: json['stats_scope']?.toString() ?? '',
      period: json['period']?.toString() ?? 'today',
      periodLabel: json['period_label']?.toString() ?? 'วันนี้',
      startDate: json['start_date']?.toString() ?? '',
      endDate: json['end_date']?.toString() ?? '',
      trendGranularity: json['trend_granularity']?.toString() ?? 'daily',
      summary: summaryRaw is Map
          ? ExecutiveOverviewSummary.fromJson(summaryRaw)
          : const ExecutiveOverviewSummary(
              completionRate: 0,
              completed: 0,
              inProgress: 0,
              pending: 0,
              overdue: 0,
              totalJobs: 0,
              totalWeightKg: 0,
              hospitalCount: 0,
              complaintCount: 0,
              hasComplaints: false,
            ),
      revenue: revenueRaw is Map
          ? ExecutiveOverviewRevenue.fromJson(revenueRaw)
          : const ExecutiveOverviewRevenue(
              gross: 0,
              deductions: 0,
              lowCsatDeductions: 0,
              net: 0,
            ),
      statusBreakdown: breakdownRaw is List
          ? breakdownRaw
              .whereType<Map>()
              .map((row) => ExecutiveStatusSegment.fromJson(row))
              .toList()
          : const [],
      weightTrend: trendRaw is List
          ? trendRaw
              .whereType<Map>()
              .map((row) => ExecutiveWeightTrendPoint.fromJson(row))
              .toList()
          : const [],
      revenueTrend: revenueTrendRaw is List
          ? revenueTrendRaw
              .whereType<Map>()
              .map((row) => ExecutiveRevenueTrendPoint.fromJson(row))
              .toList()
          : const [],
      topHospitals: topRaw is List
          ? topRaw
              .whereType<Map>()
              .map((row) => ExecutiveTopHospital.fromJson(row))
              .toList()
          : const [],
    );
  }
}
