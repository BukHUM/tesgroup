import 'package:flutterapp/cache/mobile_cache_store.dart';

class HomeCollectionStatsSnapshot {
  HomeCollectionStatsSnapshot({
    required this.statDate,
    required this.total,
    required this.completed,
    required this.inProgress,
    required this.remaining,
    required this.overdue,
    required this.hospitalsDue,
    required this.updatedAt,
  });

  final String statDate;
  final int total;
  final int completed;
  final int inProgress;
  final int remaining;
  final int overdue;
  final int hospitalsDue;
  final DateTime updatedAt;

  bool get isStale =>
      DateTime.now().difference(updatedAt) > MobileCacheStore.homeStatsTtl;

  Map<String, dynamic> toMap() => {
        'stat_date': statDate,
        'total': total,
        'completed': completed,
        'in_progress': inProgress,
        'remaining': remaining,
        'overdue': overdue,
        'hospitals_due': hospitalsDue,
      };

  factory HomeCollectionStatsSnapshot.fromMap(
    Map<String, dynamic> m,
    DateTime updatedAt,
  ) {
    int i(String k) => int.tryParse(m[k]?.toString() ?? '') ?? 0;
    return HomeCollectionStatsSnapshot(
      statDate: m['stat_date']?.toString() ?? '',
      total: i('total'),
      completed: i('completed'),
      inProgress: i('in_progress'),
      remaining: i('remaining'),
      overdue: i('overdue'),
      hospitalsDue: i('hospitals_due'),
      updatedAt: updatedAt,
    );
  }
}

class HomeStatsCache {
  HomeStatsCache._();
  static final HomeStatsCache instance = HomeStatsCache._();

  Future<HomeCollectionStatsSnapshot?> load() async {
    final entry = await MobileCacheStore.instance.read(
      MobileCacheStore.keyHomeStats,
    );
    if (entry == null) {
      return null;
    }
    return HomeCollectionStatsSnapshot.fromMap(entry.data, entry.updatedAt);
  }

  Future<void> save(HomeCollectionStatsSnapshot snap) async {
    await MobileCacheStore.instance.write(
      MobileCacheStore.keyHomeStats,
      snap.toMap(),
    );
  }
}
