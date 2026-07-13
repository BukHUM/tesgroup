import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/cache/factory_list_cache.dart';
import 'package:flutterapp/factory/factory_weigh_scope.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/utils/map_launch_util.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class TruckLoadSummary {
  const TruckLoadSummary({
    this.carId = 0,
    this.carNo = '',
    this.binCount = 0,
    this.bagCount = 0,
    this.tankWeightKg = 0,
    this.wasteWeightKg = 0,
  });

  final int carId;
  final String carNo;
  final int binCount;
  final int bagCount;
  final double tankWeightKg;
  final double wasteWeightKg;

  int get cargoCount => binCount + bagCount;

  bool get hasData =>
      carId > 0 ||
      binCount > 0 ||
      bagCount > 0 ||
      wasteWeightKg > 0 ||
      tankWeightKg > 0;

  String get cargoLabel {
    if (bagCount > 0 && binCount > 0) return 'ถัง/ถุงบนรถ';
    if (bagCount > 0) return 'ถุงบนรถ';
    return 'ถังบนรถ';
  }

  String get cargoUnit {
    if (bagCount > 0 && binCount > 0) return 'ชิ้น';
    if (bagCount > 0) return 'ถุง';
    return 'ถัง';
  }

  static TruckLoadSummary fromJson(dynamic raw) {
    if (raw is! Map) {
      return const TruckLoadSummary();
    }
    final m = Map<String, dynamic>.from(raw);
    return TruckLoadSummary(
      carId: int.tryParse('${m['car_id'] ?? 0}') ?? 0,
      carNo: '${m['car_no'] ?? ''}'.trim(),
      binCount: int.tryParse('${m['bin_count'] ?? 0}') ?? 0,
      bagCount: int.tryParse('${m['bag_count'] ?? 0}') ?? 0,
      tankWeightKg: double.tryParse('${m['tank_weight_kg'] ?? 0}') ?? 0,
      wasteWeightKg: double.tryParse('${m['waste_weight_kg'] ?? 0}') ?? 0,
    );
  }
}

int _positiveInt(String raw) {
  final n = int.tryParse(raw.trim()) ?? 0;
  return n > 0 ? n : 0;
}

/// นับถัง/ถุงจากรายการใน scope (โหมด Demo เลือกโรง+รถ)
({int bins, int bags}) cargoCountsForItems(Iterable<HospitalsModel> items) {
  var bins = 0;
  var bags = 0;
  for (final d in items) {
    final weight = double.tryParse(d.sumwg.trim()) ?? 0;
    var n = _positiveInt(d.transactionQty);
    if (n <= 0) n = _positiveInt(d.qty);

    if (TransactionCollectionMode.isBagOnly(d.tankcar)) {
      // มีน้ำหนักแล้วแต่ยังไม่บันทึกจำนวนถุง — นับอย่างน้อย 1 ให้สรุปไม่ว่าง
      if (n <= 0 && weight > 0) n = 1;
      bags += n;
      continue;
    }

    if (n > 0) {
      bins += n;
      continue;
    }

    // มีน้ำหนักขยะแต่ไม่ระบุจำนวนถัง (คลินิก/คีย์น้ำหนักรวม) — นับเป็นถุง/ชิ้นบรรทุก
    if (weight > 0) {
      bags += 1;
    }
  }
  return (bins: bins, bags: bags);
}

/// สรุปบนรถที่แสดงผลตามรถ/โรงที่เลือก (Demo มักมีหลายคันในรายการเดียว)
TruckLoadSummary resolveDisplayTruckLoadSummary({
  required TruckLoadSummary api,
  required FactoryWeighScope? scope,
  required bool showScopeChooser,
}) {
  if (!showScopeChooser || scope == null) {
    return api;
  }

  var grossKg = 0.0;
  for (final d in scope.items) {
    grossKg += double.tryParse(d.sumwg.trim()) ?? 0;
  }

  final scopedCargo = cargoCountsForItems(scope.items);
  final sameCar = scope.carId > 0 && scope.carId == api.carId;

  if (sameCar) {
    final bags = scopedCargo.bags > 0 ? scopedCargo.bags : api.bagCount;
    final bins = api.binCount > 0 ? api.binCount : scopedCargo.bins;
    // กันเคส API ส่ง bin=0 ทั้งที่มีขยะบนรถจากรายการที่เลือก
    final fixedBags = (bins + bags) == 0 && grossKg > 0 ? 1 : bags;
    return TruckLoadSummary(
      carId: scope.carId,
      carNo: scope.carNo.isNotEmpty ? scope.carNo : api.carNo,
      binCount: bins,
      bagCount: fixedBags,
      tankWeightKg: api.tankWeightKg,
      wasteWeightKg: api.wasteWeightKg > 0 ? api.wasteWeightKg : grossKg,
    );
  }

  return TruckLoadSummary(
    carId: scope.carId,
    carNo: scope.carNo,
    binCount: scopedCargo.bins,
    bagCount: scopedCargo.bags,
    tankWeightKg: 0,
    wasteWeightKg: grossKg,
  );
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
