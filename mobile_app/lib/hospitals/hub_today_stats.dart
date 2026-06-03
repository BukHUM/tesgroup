/// สถิติวันนี้จาก API (gethomecollectionstats หรือ today_stats ใน hos)
class HubTodayStats {
  const HubTodayStats({
    required this.total,
    required this.completed,
    required this.inProgress,
    required this.remaining,
    required this.scheduledDue,
    required this.pendingBacklog,
  });

  final int total;
  final int completed;
  final int inProgress;
  final int remaining;
  final int scheduledDue;
  final int pendingBacklog;

  static HubTodayStats? fromJson(dynamic raw) {
    if (raw is! Map) {
      return null;
    }
    int read(String key) => int.tryParse(raw[key]?.toString() ?? '') ?? 0;
    return HubTodayStats(
      total: read('total'),
      completed: read('completed'),
      inProgress: read('in_progress'),
      remaining: read('remaining'),
      scheduledDue: read('scheduled_due'),
      pendingBacklog: read('pending_backlog'),
    );
  }

  Map<String, dynamic> toMap() => {
        'total': total,
        'completed': completed,
        'in_progress': inProgress,
        'remaining': remaining,
        'scheduled_due': scheduledDue,
        'pending_backlog': pendingBacklog,
      };
}
