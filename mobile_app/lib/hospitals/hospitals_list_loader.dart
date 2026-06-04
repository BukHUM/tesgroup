import 'package:flutter/material.dart';
import 'package:flutterapp/cache/hospital_list_cache.dart';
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
  });

  final HospitalService service;
  final String cacheUserKey;
  final int expectedUserId;
  final dynamic userinfo;
  final bool isCollectionHub;
  final void Function(HospitalListSnapshot snap) onSnapshot;
  final void Function()? onRequestFallbackStats;

  Future<void> purgeCache() async {
    await HospitalListCache.dropLegacySharedCaches(userKey: cacheUserKey);
    if (cacheUserKey.isNotEmpty) {
      await HospitalListCache.instance.clear(userKey: cacheUserKey);
    }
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
