import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutterapp/cache/hospital_list_cache.dart';
import 'package:flutterapp/hospitals/hospital_stats_filter.dart';
import 'package:flutterapp/hospitals/hospitals.controller.dart';

/// โหลดรายการเก็บขน (cache SWR + API) — แยกจาก [Hospitals] page
class HospitalsListLoader {
  HospitalsListLoader({
    required this.service,
    required this.cacheUserKey,
    required this.expectedUserId,
    required this.userinfo,
    required this.isCollectionHub,
    required this.onSnapshot,
    this.onRequestFallbackStats,
    this.userLat,
    this.userLng,
    this.statsFilter,
    this.expectedFilteredCount = 0,
  });

  final HospitalService service;
  final String cacheUserKey;
  final int expectedUserId;
  final dynamic userinfo;
  final bool isCollectionHub;
  final void Function(HospitalListSnapshot snap) onSnapshot;
  final void Function()? onRequestFallbackStats;
  final double? userLat;
  final double? userLng;
  final HospitalStatsFilter? statsFilter;
  final int expectedFilteredCount;

  Future<void> purgeCache() async {
    await HospitalListCache.dropLegacySharedCaches(userKey: cacheUserKey);
    if (cacheUserKey.isNotEmpty) {
      await HospitalListCache.instance.clear(userKey: cacheUserKey);
    }
  }

  int get _preferredPerPage {
    final filter = statsFilter;
    if (filter == HospitalStatsFilter.pendingBacklog ||
        filter == HospitalStatsFilter.scheduledDue ||
        filter == HospitalStatsFilter.inProgress) {
      final want = expectedFilteredCount > 0
          ? expectedFilteredCount
          : HospitalService.maxPerPage;
      return math.min(
        HospitalService.maxPerPage,
        math.max(HospitalService.defaultPerPage, want),
      );
    }
    return HospitalService.defaultPerPage;
  }

  Future<void> load({
    required BuildContext context,
    bool force = false,
  }) async {
    if (force) {
      await purgeCache();
    }
    await service.loadTransactions(
      context,
      forceRefresh: force,
      userCacheKey: cacheUserKey,
      expectedUserId: expectedUserId,
      userinfo: userinfo,
      userLat: userLat,
      userLng: userLng,
      perPage: _preferredPerPage,
      onUpdate: (snap) {
        onSnapshot(snap);
        if (isCollectionHub &&
            onRequestFallbackStats != null &&
            !snap.fromCache &&
            !snap.isRefreshing &&
            snap.todayStats == null) {
          onRequestFallbackStats!();
        }
      },
    );
  }
}
