import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class FactoryDtlLoadSnapshot {
  FactoryDtlLoadSnapshot({
    required this.resultTransectionEMP,
    required this.datas,
    required this.totalTankWeight,
    required this.totalWasteWeight,
    required this.tankcarError,
  });

  final ResultTransectionEMP resultTransectionEMP;
  final List<HospTransectionModel> datas;
  final double totalTankWeight;
  final double totalWasteWeight;
  final int tankcarError;
}

class FactoryDtlLoader {
  Future<FactoryDtlLoadSnapshot?> load(
    BuildContext context,
    HospitalsModel parameters,
  ) async {
    try {
      final transectionid = parameters.id.toString();
      final res = await EmpSacnController().getData(transectionid, context);
      if (!context.mounted) return null;

      final hosRes = await HospTransctionCtrl().getData(context, parameters);
      if (!context.mounted) return null;
      if (hosRes == null) {
        Navigator.of(context).pop();
        return null;
      }

      var totalTankWeight = 0.0;
      var totalWasteWeight = 0.0;
      var tankcarError = 0;
      final list = hosRes['data'] as List<HospTransectionModel>;
      for (final item in list) {
        tankcarError += int.parse(item.tankcar);
        totalTankWeight += double.parse(item.tankweight);
        totalWasteWeight += double.parse(item.wasteweight);
      }

      return FactoryDtlLoadSnapshot(
        resultTransectionEMP: res,
        datas: list,
        totalTankWeight: totalTankWeight,
        totalWasteWeight: totalWasteWeight,
        tankcarError: tankcarError,
      );
    } catch (err) {
      appDebugLog('FactoryDtlLoader.load: $err');
      return null;
    }
  }
}
