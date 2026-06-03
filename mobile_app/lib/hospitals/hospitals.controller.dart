import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/cache/hospital_list_cache.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/localdata.services.dart' as local_data_sv;
import 'package:flutterapp/utils/map_launch_util.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/hospitals/hospital_employee_list_filter.dart';
import 'package:flutterapp/hospitals/hospital_list_filter.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';
import 'package:flutterapp/services/mobile_qr_sync_service.dart';

/// Snapshot from [HospitalService.loadTransactions] (network-first; cache offline only).
class HospitalListSnapshot {
  HospitalListSnapshot({
    required this.items,
    required this.hosCode,
    required this.updatedAt,
    required this.fromCache,
    required this.isRefreshing,
    this.networkFailed = false,
    this.hasMore = false,
    this.isLoadingMore = false,
    this.serverToday = '',
    this.todayStats,
  });

  final List<HospitalsModel> items;
  final List<dynamic> hosCode;
  final DateTime? updatedAt;
  final bool fromCache;
  final bool isRefreshing;
  final bool networkFailed;
  final bool hasMore;
  final bool isLoadingMore;
  final String serverToday;
  final HubTodayStats? todayStats;
}

class HospitalService {
  dynamic hosCode = [];
  bool hasMore = false;
  bool _loadingMore = false;
  int _currentPage = 1;
  static const int _perPage = 40;

  static const Duration _gpsSortTimeout = Duration(seconds: 2);

  Future<Position?> _locationForSort() async {
    try {
      return await GeoLocateServices()
          .getUserLocation()
          .timeout(_gpsSortTimeout);
    } on TimeoutException {
      appDebugLog('HospitalService GPS: timeout');
      return null;
    } catch (e) {
      appDebugLog('HospitalService GPS: $e');
      return null;
    }
  }

  List<HospitalsModel> _parseAndOrder(
    Map<String, dynamic> body,
    double? userLat,
    double? userLng,
  ) {
    final x = HospitalsModel();
    var listData = x.toMyLIST(body['data'], null, 'hos');
    final serverToday = body['server_today']?.toString() ?? '';
    listData = filterHospitalCollectionByServerToday(listData, serverToday);
    return orderHospitalCollectionList(
      listData,
      userLat: userLat,
      userLng: userLng,
    );
  }

  bool _parseHasMore(Map<String, dynamic> body) {
    final p = body['pagination'];
    if (p is Map) {
      return p['has_more'] == true;
    }
    return false;
  }

  /// Reject unauthenticated legacy payloads (e.g. doc_date years behind server_today).
  bool _looksLikeLegacyUnscopedDump(Map<String, dynamic> body) {
    final today = body['server_today']?.toString() ?? deviceTodayYmd();
    if (today.length < 4) {
      return false;
    }
    final serverYear = int.tryParse(today.substring(0, 4)) ?? 0;
    final data = body['data'];
    if (data is! List) {
      return false;
    }
    for (final row in data) {
      if (row is! Map) {
        continue;
      }
      final doc = row['doc_date']?.toString() ?? '';
      if (doc.length < 4) {
        continue;
      }
      final docYear = int.tryParse(doc.substring(0, 4)) ?? 0;
      if (serverYear > 0 && docYear > 0 && serverYear - docYear >= 1) {
        return true;
      }
    }
    return false;
  }

  bool _responseTrusted(Map<String, dynamic> body, int expectedUserId) {
    final ok =
        body['fnsuccess'] == true || body['fnsuccess']?.toString() == 'true';
    if (!ok) {
      return false;
    }
    if (_looksLikeLegacyUnscopedDump(body)) {
      appDebugLog(
        'HospitalService: reject — API returned unscoped legacy rows (update server)',
      );
      return false;
    }
    final apiUserId = int.tryParse(body['user_id']?.toString() ?? '') ?? 0;
    final scoped = body['employee_scoped'] == true ||
        body['employee_scoped']?.toString() == 'true';
    final superUser = body['mobile_super_user'] == true ||
        body['mobile_super_user']?.toString() == 'true';
    if (apiUserId > 0 || scoped || superUser) {
      return true;
    }
    final data = body['data'];
    if (data is List && data.isEmpty) {
      return true;
    }
    if (data is List &&
        data.isNotEmpty &&
        data.first is Map &&
        (data.first as Map).containsKey('driver_id')) {
      return true;
    }
    if (expectedUserId > 0) {
      appDebugLog(
        'HospitalService: reject — missing user_id/employee_scoped on API',
      );
    }
    return expectedUserId <= 0;
  }

  List<int> _hospitalIdsFrom(List<HospitalsModel> items) {
    return items
        .map((e) => int.tryParse(e.hospitalid) ?? 0)
        .where((id) => id > 0)
        .toSet()
        .toList();
  }

  /// Stale-while-revalidate: แสดง cache ที่ตรวจ user แล้วทันที แล้วอัปเดตจาก API.
  Future<void> loadTransactions(
    BuildContext context, {
    required void Function(HospitalListSnapshot snap) onUpdate,
    bool forceRefresh = false,
    bool loadMore = false,
    List<HospitalsModel> existingItems = const [],
    String userCacheKey = '',
    int expectedUserId = 0,
    dynamic userinfo,
  }) async {
    if (loadMore) {
      if (!hasMore || _loadingMore) return;
      _loadingMore = true;
      onUpdate(
        HospitalListSnapshot(
          items: existingItems,
          hosCode: hosCode is List ? List<dynamic>.from(hosCode as List) : [],
          updatedAt: null,
          fromCache: false,
          isRefreshing: false,
          hasMore: hasMore,
          isLoadingMore: true,
        ),
      );
    }

    final cacheKey = userCacheKey.trim();

    if (!loadMore && forceRefresh && cacheKey.isNotEmpty) {
      await HospitalListCache.instance.clear(userKey: cacheKey);
    }

    HospitalListCachePayload? warmedCache;
    final locationFuture = _locationForSort();
    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/mobiletransection/hos';

    List<HospitalsModel> listData = <HospitalsModel>[];
    var networkOk = false;
    var serverToday = '';
    HubTodayStats? todayStats;

    final page = loadMore ? _currentPage + 1 : 1;
    final apiFuture = sv.postData(<String, String>{
      'id': '',
      'page': page.toString(),
      'per_page': _perPage.toString(),
    }, context, null);

    Future<HospitalListCachePayload?>? cacheFuture;
    if (!loadMore && cacheKey.isNotEmpty && !forceRefresh) {
      cacheFuture = HospitalListCache.instance.load(
        userKey: cacheKey,
        expectedUserId: expectedUserId,
      );
    }

    if (cacheFuture != null) {
      try {
        warmedCache = await cacheFuture;
        if (warmedCache != null && warmedCache.items.isNotEmpty) {
          final today = deviceTodayYmd();
          serverToday = warmedCache.serverToday.isNotEmpty
              ? warmedCache.serverToday
              : today;
          hosCode = warmedCache.hosCode;
          final cachedItems = filterHospitalListForLoggedInUser(
            warmedCache.items,
            userinfo: userinfo,
          );
          onUpdate(
            HospitalListSnapshot(
              items: cachedItems,
              hosCode: warmedCache.hosCode,
              updatedAt: warmedCache.updatedAt,
              fromCache: true,
              isRefreshing: true,
              serverToday: serverToday,
            ),
          );
        } else {
          warmedCache = null;
        }
      } catch (e) {
        appDebugLog('HospitalListCache warm: $e');
        warmedCache = null;
      }
    }

    try {
      final res = await apiFuture;
      final status = res['statusCode'];
      if (status == 200) {
        final body = jsonDecode(res['body']) as Map<String, dynamic>;
        if (_responseTrusted(body, expectedUserId)) {
          hasMore = _parseHasMore(body);
          _currentPage = page;
          hosCode = body['hoscode'] is List
              ? List<dynamic>.from(body['hoscode'] as List)
              : <dynamic>[];
          networkOk = true;
          final apiUserId = int.tryParse(body['user_id']?.toString() ?? '') ?? 0;
          final employeeScoped = body['employee_scoped'] == true ||
              body['employee_scoped']?.toString() == 'true';
          todayStats = HubTodayStats.fromJson(body['today_stats']);
          if (!loadMore) {
            serverToday = body['server_today']?.toString() ?? '';
          }

          var pageItems = _parseAndOrder(body, null, null);
          pageItems = filterHospitalListForLoggedInUser(
            pageItems,
            userinfo: userinfo,
          );
          listData = loadMore
              ? [...existingItems, ...pageItems]
              : pageItems;

          if (!loadMore && cacheKey.isNotEmpty) {
            unawaited(
              HospitalListCache.instance.save(
                items: listData,
                hosCode: hosCode,
                userKey: cacheKey,
                serverToday: serverToday,
                userId: apiUserId > 0
                    ? apiUserId
                    : (expectedUserId > 0 ? expectedUserId : 0),
                employeeScoped: employeeScoped,
                todayStats: todayStats,
              ),
            );
          }
          unawaited(
            MobileQrSyncService.instance.syncForHospitals(
              _hospitalIdsFrom(listData),
              context: context,
            ),
          );
          if (!loadMore) {
            final bodyForSort = body;
            final baseItems = listData;
            unawaited(() async {
              final pos = await locationFuture;
              if (pos == null) return;
              var sorted = _parseAndOrder(
                bodyForSort,
                pos.latitude,
                pos.longitude,
              );
              sorted = filterHospitalListForLoggedInUser(
                sorted,
                userinfo: userinfo,
              );
              if (sorted.length == baseItems.length) {
                onUpdate(
                  HospitalListSnapshot(
                    items: sorted,
                    hosCode: hosCode is List
                        ? List<dynamic>.from(hosCode as List)
                        : [],
                    updatedAt: DateTime.now(),
                    fromCache: false,
                    isRefreshing: false,
                    hasMore: hasMore,
                    serverToday: serverToday,
                    todayStats: todayStats,
                  ),
                );
              }
            }());
          }
        } else {
          appDebugLog('HospitalService: untrusted body ${res['body']}');
        }
      } else if (status == 401) {
        appDebugLog('HospitalService: 401 — re-login required');
      } else {
        appDebugLog(res['body']);
      }
    } catch (e) {
      appDebugLog('HospitalService.loadTransactions: $e');
    } finally {
      _loadingMore = false;
    }

    if (networkOk) {
      onUpdate(
        HospitalListSnapshot(
          items: listData,
          hosCode: hosCode is List ? List<dynamic>.from(hosCode as List) : [],
          updatedAt: DateTime.now(),
          fromCache: false,
          isRefreshing: false,
          hasMore: hasMore,
          isLoadingMore: false,
          serverToday: serverToday,
          todayStats: todayStats,
        ),
      );
      return;
    }

    if (!loadMore && cacheKey.isNotEmpty) {
      try {
        final cached = await HospitalListCache.instance.load(
          userKey: cacheKey,
          expectedUserId: expectedUserId,
          requireEmployeeScoped: expectedUserId > 0,
        );
        if (cached != null &&
            cached.items.isNotEmpty &&
            cached.serverToday == deviceTodayYmd()) {
          final offlineStats = cached.todayStats;
          onUpdate(
            HospitalListSnapshot(
              items: cached.items,
              hosCode: cached.hosCode,
              updatedAt: cached.updatedAt,
              fromCache: true,
              isRefreshing: false,
              networkFailed: true,
              serverToday: cached.serverToday,
              todayStats: offlineStats,
            ),
          );
          return;
        }
      } catch (e) {
        appDebugLog('HospitalListCache offline load: $e');
      }
    }

    onUpdate(
      HospitalListSnapshot(
        items: loadMore ? existingItems : const [],
        hosCode: const [],
        updatedAt: null,
        fromCache: false,
        isRefreshing: false,
        networkFailed: !loadMore,
        hasMore: hasMore,
        isLoadingMore: false,
        serverToday: serverToday,
      ),
    );
  }

  /// Legacy entry — prefer [loadTransactions].
  Future<List<HospitalsModel>> getTransection(dynamic context) async {
    var result = <HospitalsModel>[];
    await loadTransactions(
      context,
      onUpdate: (snap) {
        result = snap.items;
        hosCode = snap.hosCode;
      },
    );
    return result;
  }

  Future<String> scanQrCODE(BuildContext context) async {
    String qrcode = '';
    try {
      qrcode = (await scanBarcodeOrQr(context)) ?? '';
    } catch (e) {
      appDebugLog('Error scanQrCODE: $e');
    }
    return qrcode;
  }

  String formatOrderNo(String id) {
    final ordid = '000000000000000$id';
    const length = 9;
    final start = ordid.length - length;
    return ordid.substring(start, length + start);
  }

  void test() {
    final a = local_data_sv.LocalDataServices();
    a.getLocalCheckIN().then((value) => appDebugLog(value));
  }

  Future<void> openMapsSheet(
    dynamic context,
    String title,
    String description,
    String latitude,
    String longitude,
  ) async {
    if (context is! BuildContext) return;
    await tesOpenMapsPickerOrWeb(
      context,
      title: title,
      description: description,
      latitude: latitude,
      longitude: longitude,
    );
  }
}
