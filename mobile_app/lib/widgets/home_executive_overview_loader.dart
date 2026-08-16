import 'package:flutter/material.dart';
import 'package:flutterapp/cache/executive_overview_cache.dart';
import 'package:flutterapp/login/login_session.dart';
import 'package:flutterapp/models/executive_overview.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/utils/services.dart';

Future<String> _executiveCacheUserKey() async {
  final userinfo = await loginLoadCachedUserinfo();
  return MobileCacheUserKey.fromUserinfo(userinfo);
}

/// Load cached executive overview immediately (stale-while-revalidate).
Future<ExecutiveOverviewSnapshot?> loadExecutiveOverviewCache({
  String period = 'today',
  String? startDate,
  String? endDate,
}) async {
  final userKey = await _executiveCacheUserKey();
  return ExecutiveOverviewCache.instance.load(
    userKey: userKey,
    period: period,
    startDate: startDate,
    endDate: endDate,
  );
}

Future<ExecutiveOverviewSnapshot?> fetchExecutiveOverviewFromServer(
  BuildContext context, {
  String period = 'today',
  String? startDate,
  String? endDate,
}) async {
  final query = <String, String>{};
  if (startDate != null &&
      endDate != null &&
      startDate.isNotEmpty &&
      endDate.isNotEmpty) {
    query['start_date'] = startDate;
    query['end_date'] = endDate;
  } else {
    query['period'] = period;
  }

  final sv = Services();
  sv.showLoading = false;
  sv.apiUrl =
      'api/mobile/dashboard/executive?${Uri(queryParameters: query).query}';
  final value = await sv.getData(null, context, null);
  if (!context.mounted) return null;

  final sc = value['statusCode'];
  final ok = sc == 200 || sc == '200';
  if (!ok) return null;

  final res = MapHTTP.fromJson(value as Map<String, dynamic>);
  if (res.statusCode != '200' || res.body.fnsuccess != 'true') {
    return null;
  }

  final data = res.body.data;
  if (data is! List || data.isEmpty || data.first is! Map) {
    return null;
  }

  final row = Map<String, dynamic>.from(data.first as Map);
  final snap = ExecutiveOverviewSnapshot.fromApiRow(row);
  final userKey = await _executiveCacheUserKey();
  await ExecutiveOverviewCache.instance.save(
    row,
    userKey: userKey,
    period: period,
    startDate: startDate,
    endDate: endDate,
  );
  return snap;
}
