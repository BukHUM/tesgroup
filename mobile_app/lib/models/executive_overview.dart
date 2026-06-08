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
  });

  final int completionRate;
  final int completed;
  final int inProgress;
  final int pending;
  final int overdue;
  final int totalJobs;
  final double totalWeightKg;
  final int hospitalCount;

  factory ExecutiveOverviewSummary.fromJson(Map<dynamic, dynamic> json) {
    double readDouble(dynamic v) =>
        double.tryParse(v?.toString() ?? '') ?? 0;

    int readInt(dynamic v) => int.tryParse(v?.toString() ?? '') ?? 0;

    return ExecutiveOverviewSummary(
      completionRate: readInt(json['completion_rate']),
      completed: readInt(json['completed']),
      inProgress: readInt(json['in_progress']),
      pending: readInt(json['pending']),
      overdue: readInt(json['overdue']),
      totalJobs: readInt(json['total_jobs']),
      totalWeightKg: readDouble(json['total_weight_kg']),
      hospitalCount: readInt(json['hospital_count']),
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
    required this.summary,
    required this.statusBreakdown,
    required this.weightTrend,
    required this.topHospitals,
  });

  final String statDate;
  final String statsScope;
  final ExecutiveOverviewSummary summary;
  final List<ExecutiveStatusSegment> statusBreakdown;
  final List<ExecutiveWeightTrendPoint> weightTrend;
  final List<ExecutiveTopHospital> topHospitals;

  factory ExecutiveOverviewSnapshot.fromApiRow(Map<dynamic, dynamic> json) {
    final summaryRaw = json['summary'];
    final breakdownRaw = json['status_breakdown'];
    final trendRaw = json['weight_trend'];
    final topRaw = json['top_hospitals'];

    return ExecutiveOverviewSnapshot(
      statDate: json['stat_date']?.toString() ?? '',
      statsScope: json['stats_scope']?.toString() ?? '',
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
      topHospitals: topRaw is List
          ? topRaw
              .whereType<Map>()
              .map((row) => ExecutiveTopHospital.fromJson(row))
              .toList()
          : const [],
    );
  }
}
