import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_session.dart';

/// Result of loading transaction detail lines for the weight screen.
class HosptransectionLoadResult {
  HosptransectionLoadResult({
    required this.data,
    required this.sign,
    required this.qrcodeCanOver,
    required this.tankHos,
  });

  final List<HospTransectionModel> data;
  final int sign;
  final dynamic qrcodeCanOver;
  final List<dynamic> tankHos;
}

/// Loads list + tank_hos metadata via [HospTransctionCtrl].
class HosptransectionListLoader {
  Future<HosptransectionLoadResult?> load(
    BuildContext context,
    HospitalsModel parameters,
  ) async {
    final res = await HospTransctionCtrl().getData(context, parameters);
    if (res == null) {
      return null;
    }
    final list = res['data'] as List<HospTransectionModel>;
    return HosptransectionLoadResult(
      data: list,
      sign: res['sign'] as int,
      qrcodeCanOver: res['qrcode_can_over'],
      tankHos: (res['tank_hos'] as List<dynamic>?) ?? <dynamic>[],
    );
  }

  void applyToSession(
    HosptransectionSession session,
    HosptransectionLoadResult result,
  ) {
    session.tankhos = result.tankHos;
    session.sign = result.sign;
    session.qrcodecanover = result.qrcodeCanOver;
    session.applyList(result.data);
  }
}
