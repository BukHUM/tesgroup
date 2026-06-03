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
  });

  final List<HospitalsModel> items;
  final DateTime? updatedAt;
  final bool fromCache;
  final bool isRefreshing;
  final bool networkFailed;
}

class FactoryServices {
  Future<void> loadTransactions(
    BuildContext context, {
    required void Function(FactoryListSnapshot snap) onUpdate,
    bool forceRefresh = false,
  }) async {
    FactoryListCachePayload? cached;
    try {
      cached = await FactoryListCache.instance.load();
    } catch (e) {
      appDebugLog('FactoryListCache.load: $e');
    }

    if (cached != null && cached.items.isNotEmpty) {
      onUpdate(
        FactoryListSnapshot(
          items: cached.items,
          updatedAt: cached.updatedAt,
          fromCache: true,
          isRefreshing: true,
        ),
      );
    } else if (!forceRefresh) {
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

    try {
      final res = await sv.postData(<String, String>{'id': ''}, context, null);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']) as Map<String, dynamic>;
        if (body['fnsuccess'] == 'true') {
          final x = HospitalsModel();
          listData = x.toMyLIST(body['data'], null, 'fac');
          networkOk = true;
          await FactoryListCache.instance.save(listData);
        } else {
          appDebugLog('FactoryServices: ${res['body']}');
        }
      } else {
        appDebugLog('FactoryServices: ${res['body']}');
      }
    } catch (e) {
      appDebugLog('FactoryServices.loadTransactions: $e');
    }

    if (networkOk) {
      onUpdate(
        FactoryListSnapshot(
          items: listData,
          updatedAt: DateTime.now(),
          fromCache: false,
          isRefreshing: false,
        ),
      );
      return;
    }

    if (cached != null && cached.items.isNotEmpty) {
      onUpdate(
        FactoryListSnapshot(
          items: cached.items,
          updatedAt: cached.updatedAt,
          fromCache: true,
          isRefreshing: false,
          networkFailed: true,
        ),
      );
      return;
    }

    onUpdate(
      FactoryListSnapshot(
        items: const [],
        updatedAt: null,
        fromCache: false,
        isRefreshing: false,
        networkFailed: true,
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
