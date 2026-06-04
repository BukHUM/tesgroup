import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_save_result.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:geolocator/geolocator.dart';

/// Persists a transaction detail line (scan or manual entry).
class HosptransectionDtlApi {
  String lastErrorMessage = '';

  Future<SaveTransectionDTLModel?> save({
    required BuildContext context,
    required String qrcode,
    required String qtyWeight,
    required String moveTo,
    required bool isScan,
    required HospitalsModel parameters,
    required Position gps,
  }) async {
    final isscan = isScan ? 'Y' : 'N';
    SaveTransectionDTLModel? result = SaveTransectionDTLModel();
    final tmp = HospTransectionModel();
    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/transectiondtl/save';
    final lat = gps.latitude.toString();
    final lng = gps.longitude.toString();
    final param = {
      'qrcode': qrcode,
      'transection_id': parameters.id,
      'weight': qtyWeight,
      'waste_type_id': parameters.wastetypeid,
      'move_to': moveTo,
      'is_scan': isscan,
      'lat': lat,
      'lng': lng,
    };

    try {
      final res = await sv.postData(param, context, null);
      if (res['statusCode'].toString() != '200') {
        return null;
      }
      final body = json.decode(res['body']);
      if (body['fnsuccess'].toString() != 'true') {
        lastErrorMessage = body['msg'].toString();
        if (lastErrorMessage.length > 50) {
          lastErrorMessage = lastErrorMessage.substring(0, 50);
        }
        return null;
      }
      tmp.id = body['id'].toString();
      tmp.transectionid = body['transection_id'].toString();
      tmp.seq = body['seq'].toString();
      tmp.wastetypeid = body['waste_type_id'].toString();
      tmp.qrid = body['qr_id'].toString();
      tmp.tankweight = body['tank_weight'].toString();
      tmp.wasteweight = body['waste_weight'].toString();
      tmp.tankwasteweight = body['tank_waste_weight'].toString();
      tmp.qrcode = body['qrcode'].toString();
      tmp.idtanknoscan = body['id_tank_no_scan'].toString();
      result.newData = tmp;
      result.jsonData = json.decode(json.encode(body['data']));
      return result;
    } catch (e) {
      appDebugLog('err!!! saveTransectionDTL: $e');
      return null;
    }
  }
}
