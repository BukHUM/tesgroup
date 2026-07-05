import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/cache/factory_list_cache.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/map_launch_util.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class TruckLoadSummary {
  const TruckLoadSummary({
    this.carId = 0,
    this.carNo = '',
    this.binCount = 0,
    this.tankWeightKg = 0,
    this.wasteWeightKg = 0,
  });

  final int carId;
  final String carNo;
  final int binCount;
  final double tankWeightKg;
  final double wasteWeightKg;

  bool get hasData => carId > 0 || binCount > 0 || wasteWeightKg > 0;

  static TruckLoadSummary fromJson(dynamic raw) {
    if (raw is! Map) {
      return const TruckLoadSummary();
    }
    final m = Map<String, dynamic>.from(raw);
    return TruckLoadSummary(
      carId: int.tryParse('${m['car_id'] ?? 0}') ?? 0,
      carNo: '${m['car_no'] ?? ''}'.trim(),
      binCount: int.tryParse('${m['bin_count'] ?? 0}') ?? 0,
      tankWeightKg: double.tryParse('${m['tank_weight_kg'] ?? 0}') ?? 0,
      wasteWeightKg: double.tryParse('${m['waste_weight_kg'] ?? 0}') ?? 0,
    );
  }
}

class FactoryListSnapshot {
  FactoryListSnapshot({
    required this.items,
    required this.updatedAt,
    required this.fromCache,
    required this.isRefreshing,
    this.truckLoadSummary = const TruckLoadSummary(),
    this.networkFailed = false,
    this.hasMore = false,
    this.isLoadingMore = false,
  });

  final List<HospitalsModel> items;
  final DateTime? updatedAt;
  final bool fromCache;
  final bool isRefreshing;
  final TruckLoadSummary truckLoadSummary;
  final bool networkFailed;
  final bool hasMore;
  final bool isLoadingMore;
}

class FactoryServices {
  bool hasMore = false;
  bool _loadingMore = false;
  int _currentPage = 1;
  static const int _perPage = 40;
  TruckLoadSummary truckLoadSummary = const TruckLoadSummary();

  bool _parseHasMore(Map<String, dynamic> body) {
    final p = body['pagination'];
    if (p is Map) {
      return p['has_more'] == true;
    }
    return false;
  }

  Future<void> loadTransactions(
    BuildContext context, {
    required void Function(FactoryListSnapshot snap) onUpdate,
    bool forceRefresh = false,
    bool loadMore = false,
    List<HospitalsModel> existingItems = const [],
    TruckLoadSummary existingSummary = const TruckLoadSummary(),
  }) async {
    if (loadMore) {
      if (!hasMore || _loadingMore) return;
      _loadingMore = true;
      onUpdate(
        FactoryListSnapshot(
          items: existingItems,
          updatedAt: null,
          fromCache: false,
          isRefreshing: false,
          truckLoadSummary: existingSummary,
          hasMore: hasMore,
          isLoadingMore: true,
        ),
      );
    }
    FactoryListCachePayload? cached;
    try {
      cached = await FactoryListCache.instance.load();
    } catch (e) {
      appDebugLog('FactoryListCache.load: $e');
    }

    if (!loadMore && cached != null && cached.items.isNotEmpty) {
      onUpdate(
        FactoryListSnapshot(
          items: cached.items,
          updatedAt: cached.updatedAt,
          fromCache: true,
          isRefreshing: true,
          truckLoadSummary: existingSummary,
        ),
      );
    } else if (!loadMore && !forceRefresh) {
      onUpdate(
        FactoryListSnapshot(
          items: const [],
          updatedAt: null,
          fromCache: false,
          isRefreshing: true,
        ),
      );
    }

    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/mobiletransection/fac';

    List<HospitalsModel> listData = <HospitalsModel>[];
    var networkOk = false;
    var summary = existingSummary;

    final page = loadMore ? _currentPage + 1 : 1;
    try {
      final res = await sv.postData(<String, String>{
        'id': '',
        'page': page.toString(),
        'per_page': _perPage.toString(),
        if (forceRefresh) 'refresh': '1',
      }, context, null);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']) as Map<String, dynamic>;
        if (body['fnsuccess'] == 'true') {
          final x = HospitalsModel();
          final pageItems = x.toMyLIST(body['data'], null, 'fac');
          listData = loadMore ? [...existingItems, ...pageItems] : pageItems;
          hasMore = _parseHasMore(body);
          _currentPage = page;
          summary = TruckLoadSummary.fromJson(body['truck_load_summary']);
          truckLoadSummary = summary;
          networkOk = true;
          if (!loadMore) {
            await FactoryListCache.instance.save(listData);
          }
        } else {
          appDebugLog('FactoryServices: ${res['body']}');
        }
      } else {
        appDebugLog('FactoryServices: ${res['body']}');
      }
    } catch (e) {
      appDebugLog('FactoryServices.loadTransactions: $e');
    } finally {
      _loadingMore = false;
    }

    if (networkOk) {
      onUpdate(
        FactoryListSnapshot(
          items: listData,
          updatedAt: DateTime.now(),
          fromCache: false,
          isRefreshing: false,
          truckLoadSummary: summary,
          hasMore: hasMore,
          isLoadingMore: false,
        ),
      );
      return;
    }

    if (!loadMore && cached != null && cached.items.isNotEmpty) {
      onUpdate(
        FactoryListSnapshot(
          items: cached.items,
          updatedAt: cached.updatedAt,
          fromCache: true,
          isRefreshing: false,
          truckLoadSummary: existingSummary,
          networkFailed: true,
          hasMore: false,
          isLoadingMore: false,
        ),
      );
      return;
    }

    onUpdate(
      FactoryListSnapshot(
        items: loadMore ? existingItems : const [],
        updatedAt: null,
        fromCache: false,
        isRefreshing: false,
        truckLoadSummary: existingSummary,
        networkFailed: !loadMore,
        hasMore: hasMore,
        isLoadingMore: false,
      ),
    );
  }

  Future<List<HospitalsModel>> getTransection(dynamic context) async {
    var result = <HospitalsModel>[];
    await loadTransactions(
      context,
      onUpdate: (snap) => result = snap.items,
    );
    return result;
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
