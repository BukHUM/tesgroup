import 'dart:async';
import 'dart:convert';
import 'dart:math' as math;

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
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/hospitals/hospital_employee_list_filter.dart';
import 'package:flutterapp/hospitals/hospital_list_filter.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hospitals_list_snapshot.dart';
import 'package:flutterapp/hospitals/hub_today_stats.dart';
import 'package:flutterapp/services/mobile_qr_sync_service.dart';

export 'hospitals_list_snapshot.dart';

class HospitalService {
  dynamic hosCode = [];
  bool hasMore = false;
  bool _loadingMore = false;
  int _currentPage = 1;
  int _sortEpoch = 0;

  static const int defaultPerPage = 40;
  static const int maxPerPage = 500;
  static const Duration _gpsSortTimeout = Duration(milliseconds: 800);

  /// พิกัดสำหรับเรียงระยะทาง — ใช้พิกัดที่มีแล้ว / Demo / last-known ก่อน แล้วค่อย GPS จริง
  Future<Position?> _locationForSort({
    dynamic userinfo,
    double? knownLat,
    double? knownLng,
  }) async {
    if (knownLat != null && knownLng != null) {
      return Position(
        latitude: knownLat,
        longitude: knownLng,
        timestamp: DateTime.now(),
        accuracy: 50,
        altitude: 0,
        altitudeAccuracy: 0,
        heading: 0,
        headingAccuracy: 0,
        speed: 0,
        speedAccuracy: 0,
      );
    }
    if (MobileAppPolicy.useSimulatedGpsLocation(userinfo)) {
      return GeoLocateServices.demoBangkokPosition();
    }
    try {
      final last = await Geolocator.getLastKnownPosition();
      if (last != null) {
        return last;
      }
    } catch (_) {}
    try {
      return await GeoLocateServices()
          .getUserLocation()
          .timeout(_gpsSortTimeout);
    } on TimeoutException {
      // background sort only — list already shown
      return null;
    } catch (e) {
      appDebugLog('HospitalService GPS: $e');
      return null;
    }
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
    double? userLat,
    double? userLng,
    int? perPage,
  }) async {
    if (loadMore) {
      if (!hasMore || _loadingMore) return;
      _loadingMore = true;
      _sortEpoch++;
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
    final pageSize = math.min(
      maxPerPage,
      math.max(10, perPage ?? defaultPerPage),
    );

    if (!loadMore && forceRefresh && cacheKey.isNotEmpty) {
      await HospitalListCache.instance.clear(userKey: cacheKey);
    }

    HospitalListCachePayload? warmedCache;
    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/mobiletransection/hos';

    List<HospitalsModel> listData = <HospitalsModel>[];
    var networkOk = false;
    var serverToday = '';
    HubTodayStats? todayStats;

    if (!loadMore && cacheKey.isNotEmpty && !forceRefresh) {
      try {
        warmedCache = await HospitalListCache.instance.load(
          userKey: cacheKey,
          expectedUserId: expectedUserId,
        );
      } catch (e) {
        appDebugLog('HospitalListCache warm: $e');
        warmedCache = null;
      }
    }

    final page = loadMore ? _currentPage + 1 : 1;
    final postBody = <String, String>{
      'id': '',
      'page': page.toString(),
      'per_page': pageSize.toString(),
    };
    if (forceRefresh) {
      postBody['refresh'] = '1';
    }
    if (loadMore) {
      postBody['include_hoscode'] = '0';
      postBody['include_stats'] = '0';
    } else if (warmedCache != null && warmedCache.hosCode.isNotEmpty) {
      // ข้าม hoscode ได้ แต่ยังดึง today_stats เสมอ — ถูกและกันสถิติค้าง
      postBody['include_hoscode'] = '0';
    }

    // เริ่มหาพิกัดขนานกับ API — แต่ไม่บล็อกการโชว์ list
    final locationFuture = _locationForSort(
      userinfo: userinfo,
      knownLat: userLat,
      knownLng: userLng,
    );
    final apiFuture = sv.postData(postBody, context, null);

    if (!loadMore && warmedCache != null) {
      try {
        if (warmedCache.items.isNotEmpty) {
          final today = deviceTodayYmd();
          serverToday = warmedCache.serverToday.isNotEmpty
              ? warmedCache.serverToday
              : today;
          hosCode = warmedCache.hosCode;
          var cachedItems = filterHospitalListForLoggedInUser(
            warmedCache.items,
            userinfo: userinfo,
            apiEmployeeScoped:
                warmedCache.employeeScoped || warmedCache.userId > 0,
          );
          if (userLat != null && userLng != null) {
            cachedItems = orderHospitalCollectionList(
              cachedItems,
              userLat: userLat,
              userLng: userLng,
            );
          }
          onUpdate(
            HospitalListSnapshot(
              items: cachedItems,
              hosCode: warmedCache.hosCode,
              updatedAt: warmedCache.updatedAt,
              fromCache: true,
              isRefreshing: true,
              serverToday: serverToday,
              todayStats: warmedCache.todayStats,
            ),
          );
        } else {
          warmedCache = null;
        }
      } catch (e) {
        appDebugLog('HospitalListCache display: $e');
      }
    }

    try {
      final res = await apiFuture;
      final status = res['statusCode'];
      if (status == 200) {
        final body = jsonDecode(res['body']) as Map<String, dynamic>;
        final trusted =
            HospitalListParser.responseTrusted(body, expectedUserId);
        if (!trusted) {
          final raw = body['data'] is List ? (body['data'] as List).length : -1;
          appDebugLog(
            'HospitalService hos: NOT trusted raw=$raw '
            'user_id=${body['user_id']} scoped=${body['employee_scoped']}',
            level: 'W',
          );
        }
        if (trusted) {
          hasMore = HospitalListParser.parseHasMore(body);
          _currentPage = page;
          hosCode = body['hoscode'] is List
              ? List<dynamic>.from(body['hoscode'] as List)
              : <dynamic>[];
          networkOk = true;
          final apiUserId = int.tryParse(body['user_id']?.toString() ?? '') ?? 0;
          final employeeScoped = body['employee_scoped'] == true ||
              body['employee_scoped']?.toString() == 'true';
          final trustServerScope =
              HospitalListParser.hasServerEmployeeScope(body);
          todayStats = HubTodayStats.fromJson(body['today_stats']);
          // เมื่อ include_stats=0 API ส่ง {} — คงสถิติจาก cache อุ่นไว้
          todayStats ??= warmedCache?.todayStats;
          if (!loadMore) {
            serverToday = body['server_today']?.toString() ?? '';
          }

          final rawCount = body['data'] is List
              ? (body['data'] as List).length
              : 0;
          var pageItems = HospitalListParser.parseAndOrder(body, null, null);
          final afterDateFilter = pageItems.length;
          pageItems = filterHospitalListForLoggedInUser(
            pageItems,
            userinfo: userinfo,
            apiEmployeeScoped: trustServerScope,
          );
          final diag = body['list_diag'];
          var diagText = '';
          if (diag is Map) {
            diagText =
                ' fetch_sql=${diag['fetch_rows']} built=${diag['built_rows']}'
                ' cache_hit=${diag['cache_hit']}'
                ' backlog_live=${diag['backlog_live']} fetch_live=${diag['fetch_live']}'
                ' rev=${diag['query_rev']}';
          }
          final bypassRoute = MobileAppPolicy.bypassWorkRouteScope(userinfo);
          appDebugLog(
            'HospitalService hos: ok raw=$rawCount after_date=$afterDateFilter '
            'list=${pageItems.length} server_today=$serverToday '
            'scoped=$trustServerScope bypass_route=$bypassRoute '
            'stats_backlog=${todayStats?.pendingBacklog} per_page=$pageSize'
            '$diagText',
            level: 'I',
          );
          if (rawCount > 0 && pageItems.isEmpty) {
            appDebugLog(
              'HospitalService hos: rows dropped by client filters — '
              'check doc_date / list_group / employee filter',
              level: 'W',
            );
          }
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
              HospitalListParser.hospitalIdsFrom(listData),
              context: context,
            ),
          );

          // โชว์ list ทันที — อย่ารอ GPS
          final sortEpoch = ++_sortEpoch;
          if (userLat != null && userLng != null) {
            listData = orderHospitalCollectionList(
              listData,
              userLat: userLat,
              userLng: userLng,
            );
          }
          onUpdate(
            HospitalListSnapshot(
              items: listData,
              hosCode:
                  hosCode is List ? List<dynamic>.from(hosCode as List) : [],
              updatedAt: DateTime.now(),
              fromCache: false,
              isRefreshing: false,
              hasMore: hasMore,
              isLoadingMore: false,
              serverToday: serverToday,
              todayStats: todayStats,
            ),
          );

          // เรียงระยะทางทีหลังเมื่อได้พิกัด (ข้ามถ้ามีพิกัดแล้ว / โหลดหน้าถัดไป)
          if (!loadMore && userLat == null && userLng == null) {
            unawaited(
              _applyDistanceSortWhenReady(
                sortEpoch: sortEpoch,
                locationFuture: locationFuture,
                listData: listData,
                serverToday: serverToday,
                todayStats: todayStats,
                onUpdate: onUpdate,
              ),
            );
          }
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

  Future<void> _applyDistanceSortWhenReady({
    required int sortEpoch,
    required Future<Position?> locationFuture,
    required List<HospitalsModel> listData,
    required String serverToday,
    required HubTodayStats? todayStats,
    required void Function(HospitalListSnapshot snap) onUpdate,
  }) async {
    try {
      final pos = await locationFuture;
      if (pos == null || listData.isEmpty || sortEpoch != _sortEpoch) {
        return;
      }
      final sorted = orderHospitalCollectionList(
        listData,
        userLat: pos.latitude,
        userLng: pos.longitude,
      );
      if (sortEpoch != _sortEpoch) {
        return;
      }
      onUpdate(
        HospitalListSnapshot(
          items: sorted,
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
    } catch (e) {
      appDebugLog('HospitalService distance sort: $e');
    }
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
