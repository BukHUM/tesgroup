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
    if (raw is! Map || raw.isEmpty) {
      return null;
    }
    int read(String key) => int.tryParse(raw[key]?.toString() ?? '') ?? 0;
    final total = read('total');
    final completed = read('completed');
    final inProgress = read('in_progress');
    final remaining = read('remaining');
    final scheduledDue = read('scheduled_due');
    final pendingBacklog = read('pending_backlog');
    // API มักส่ง {} เมื่อ include_stats=0 — อย่าทับสถิติเดิมด้วยศูนย์
    if (total == 0 &&
        completed == 0 &&
        inProgress == 0 &&
        remaining == 0 &&
        scheduledDue == 0 &&
        pendingBacklog == 0 &&
        !raw.containsKey('total') &&
        !raw.containsKey('pending_backlog')) {
      return null;
    }
    return HubTodayStats(
      total: total,
      completed: completed,
      inProgress: inProgress,
      remaining: remaining,
      scheduledDue: scheduledDue,
      pendingBacklog: pendingBacklog,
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
