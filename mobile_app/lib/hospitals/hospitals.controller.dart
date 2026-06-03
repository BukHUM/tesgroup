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
import 'package:flutterapp/hospitals/hospital_list_filter.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/services/mobile_qr_sync_service.dart';

/// Snapshot while loading hospital collection list (cache + network).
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
}

class HospitalService {
  dynamic hosCode = [];
  bool hasMore = false;
  bool _loadingMore = false;
  int _currentPage = 1;
  static const int _perPage = 40;

  Future<Position?> _locationForSort() async {
    try {
      return await GeoLocateServices()
          .getUserLocation()
          .timeout(const Duration(seconds: 10));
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

  List<int> _hospitalIdsFrom(List<HospitalsModel> items) {
    return items
        .map((e) => int.tryParse(e.hospitalid) ?? 0)
        .where((id) => id > 0)
        .toSet()
        .toList();
  }

  /// Stale-while-revalidate: cache immediately, then network.
  Future<void> loadTransactions(
    BuildContext context, {
    required void Function(HospitalListSnapshot snap) onUpdate,
    bool forceRefresh = false,
    bool loadMore = false,
    List<HospitalsModel> existingItems = const [],
    String userCacheKey = '',
    int expectedUserId = 0,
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
    hosCode = [];
    final cacheKey = userCacheKey.trim();
    HospitalListCachePayload? cached;
    try {
      if (!loadMore && !forceRefresh && cacheKey.isNotEmpty) {
        cached = await HospitalListCache.instance.load(
          userKey: cacheKey,
          expectedUserId: expectedUserId,
        );
        if (cached != null &&
            cached.serverToday.isNotEmpty &&
            cached.serverToday != deviceTodayYmd()) {
          await HospitalListCache.instance.clear(userKey: cacheKey);
          cached = null;
        }
      }
    } catch (e) {
      appDebugLog('HospitalListCache.load: $e');
    }

    if (!loadMore && cached != null && cached.items.isNotEmpty) {
      hosCode = cached.hosCode;
      onUpdate(
        HospitalListSnapshot(
          items: cached.items,
          hosCode: cached.hosCode,
          updatedAt: cached.updatedAt,
          fromCache: true,
          isRefreshing: true,
          serverToday: cached.serverToday,
        ),
      );
    } else if (!loadMore && !forceRefresh) {
      onUpdate(
        HospitalListSnapshot(
          items: const [],
          hosCode: const [],
          updatedAt: null,
          fromCache: false,
          isRefreshing: true,
        ),
      );
    }

    final locationFuture = _locationForSort();
    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/mobiletransection/hos';

    List<HospitalsModel> listData = <HospitalsModel>[];
    var networkOk = false;
    var serverToday = cached?.serverToday ?? '';
    var apiUserId = 0;
    var employeeScoped = false;

    final page = loadMore ? _currentPage + 1 : 1;
    try {
      final res = await sv.postData(<String, String>{
        'id': '',
        'page': page.toString(),
        'per_page': _perPage.toString(),
      }, context, null);
      if (res['statusCode'] == 200) {
        final body = jsonDecode(res['body']) as Map<String, dynamic>;
        if (body['fnsuccess'] == 'true') {
          final pos = await locationFuture;
          final pageItems = _parseAndOrder(
            body,
            pos?.latitude,
            pos?.longitude,
          );
          listData = loadMore
              ? [...existingItems, ...pageItems]
              : pageItems;
          hasMore = _parseHasMore(body);
          _currentPage = page;
          hosCode = body['hoscode'] is List
              ? List<dynamic>.from(body['hoscode'] as List)
              : <dynamic>[];
          networkOk = true;
          apiUserId = int.tryParse(body['user_id']?.toString() ?? '') ?? 0;
          employeeScoped = body['employee_scoped'] == true ||
              body['employee_scoped']?.toString() == 'true';
          if (!loadMore) {
            serverToday = body['server_today']?.toString() ?? '';
            if (cacheKey.isNotEmpty) {
              await HospitalListCache.instance.save(
                items: listData,
                hosCode: hosCode,
                userKey: cacheKey,
                serverToday: serverToday,
                userId: apiUserId > 0 ? apiUserId : expectedUserId,
                employeeScoped: employeeScoped,
              );
            }
          }
          unawaited(
            MobileQrSyncService.instance.syncForHospitals(
              _hospitalIdsFrom(listData),
              context: context,
            ),
          );
        } else {
          appDebugLog(res['body']);
        }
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
        ),
      );
      return;
    }

    if (!loadMore && cached != null && cached.items.isNotEmpty) {
      onUpdate(
        HospitalListSnapshot(
          items: cached.items,
          hosCode: cached.hosCode,
          updatedAt: cached.updatedAt,
          fromCache: true,
          isRefreshing: false,
          networkFailed: true,
          hasMore: false,
          isLoadingMore: false,
          serverToday: cached.serverToday,
        ),
      );
      return;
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
