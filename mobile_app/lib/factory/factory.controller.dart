import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/cache/factory_list_cache.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/map_launch_util.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class FactoryListSnapshot {
  FactoryListSnapshot({
    required this.items,
    required this.updatedAt,
    required this.fromCache,
    required this.isRefreshing,
    this.networkFailed = false,
    this.hasMore = false,
    this.isLoadingMore = false,
  });

  final List<HospitalsModel> items;
  final DateTime? updatedAt;
  final bool fromCache;
  final bool isRefreshing;
  final bool networkFailed;
  final bool hasMore;
  final bool isLoadingMore;
}

class FactoryServices {
  bool hasMore = false;
  bool _loadingMore = false;
  int _currentPage = 1;
  static const int _perPage = 40;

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

    final page = loadMore ? _currentPage + 1 : 1;
    try {
      final res = await sv.postData(<String, String>{
        'id': '',
        'page': page.toString(),
        'per_page': _perPage.toString(),
      }, context, null);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']) as Map<String, dynamic>;
        if (body['fnsuccess'] == 'true') {
          final x = HospitalsModel();
          final pageItems = x.toMyLIST(body['data'], null, 'fac');
          listData = loadMore ? [...existingItems, ...pageItems] : pageItems;
          hasMore = _parseHasMore(body);
          _currentPage = page;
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
