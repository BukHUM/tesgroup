import 'package:flutter/material.dart';
import 'package:flutterapp/models/executive_overview.dart';
import 'package:flutterapp/utils/services.dart';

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

  return ExecutiveOverviewSnapshot.fromApiRow(
    Map<dynamic, dynamic>.from(data.first as Map),
  );
}
