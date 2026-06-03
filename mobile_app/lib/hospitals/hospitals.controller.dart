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
import 'package:flutterapp/hospitals/hospital_list_order.dart';

/// Snapshot while loading hospital collection list (cache + network).
class HospitalListSnapshot {
  HospitalListSnapshot({
    required this.items,
    required this.hosCode,
    required this.updatedAt,
    required this.fromCache,
    required this.isRefreshing,
    this.networkFailed = false,
  });

  final List<HospitalsModel> items;
  final List<dynamic> hosCode;
  final DateTime? updatedAt;
  final bool fromCache;
  final bool isRefreshing;
  final bool networkFailed;
}

class HospitalService {
  dynamic hosCode = [];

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
    final rawList = body['data'];
    final apiHasListGroups = rawList is List &&
        rawList.isNotEmpty &&
        rawList.first is Map &&
        (rawList.first as Map).containsKey('list_group');
    if (!apiHasListGroups && serverToday.length >= 10) {
      listData = listData
          .where(
            (e) =>
                e.docdate.length >= 10 &&
                e.docdate.substring(0, 10) == serverToday,
          )
          .toList();
    }
    return orderHospitalCollectionList(
      listData,
      userLat: userLat,
      userLng: userLng,
    );
  }

  /// Stale-while-revalidate: cache immediately, then network.
  Future<void> loadTransactions(
    BuildContext context, {
    required void Function(HospitalListSnapshot snap) onUpdate,
    bool forceRefresh = false,
  }) async {
    hosCode = [];
    HospitalListCachePayload? cached;
    try {
      cached = await HospitalListCache.instance.load();
    } catch (e) {
      appDebugLog('HospitalListCache.load: $e');
    }

    if (cached != null && cached.items.isNotEmpty) {
      hosCode = cached.hosCode;
      onUpdate(
        HospitalListSnapshot(
          items: cached.items,
          hosCode: cached.hosCode,
          updatedAt: cached.updatedAt,
          fromCache: true,
          isRefreshing: true,
        ),
      );
    } else if (!forceRefresh) {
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

    try {
      final res = await sv.postData(<String, String>{'id': ''}, context, null);
      if (res['statusCode'] == 200) {
        final body = jsonDecode(res['body']) as Map<String, dynamic>;
        if (body['fnsuccess'] == 'true') {
          final pos = await locationFuture;
          listData = _parseAndOrder(
            body,
            pos?.latitude,
            pos?.longitude,
          );
          hosCode = body['hoscode'] is List
              ? List<dynamic>.from(body['hoscode'] as List)
              : <dynamic>[];
          networkOk = true;
          await HospitalListCache.instance.save(
            items: listData,
            hosCode: hosCode,
          );
        } else {
          appDebugLog(res['body']);
        }
      } else {
        appDebugLog(res['body']);
      }
    } catch (e) {
      appDebugLog('HospitalService.loadTransactions: $e');
    }

    if (networkOk) {
      onUpdate(
        HospitalListSnapshot(
          items: listData,
          hosCode: hosCode is List ? List<dynamic>.from(hosCode as List) : [],
          updatedAt: DateTime.now(),
          fromCache: false,
          isRefreshing: false,
        ),
      );
      return;
    }

    if (cached != null && cached.items.isNotEmpty) {
      onUpdate(
        HospitalListSnapshot(
          items: cached.items,
          hosCode: cached.hosCode,
          updatedAt: cached.updatedAt,
          fromCache: true,
          isRefreshing: false,
          networkFailed: true,
        ),
      );
      return;
    }

    onUpdate(
      HospitalListSnapshot(
        items: const [],
        hosCode: const [],
        updatedAt: null,
        fromCache: false,
        isRefreshing: false,
        networkFailed: true,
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
