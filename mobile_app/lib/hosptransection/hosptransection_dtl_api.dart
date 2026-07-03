import 'package:flutter/material.dart';
import 'package:flutterapp/api/mobile_api_envelope.dart';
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
      final envelope = await sv.postEnvelope(param, context);
      if (!envelope.ok) {
        lastErrorMessage = envelope.userMessage;
        if (lastErrorMessage.length > 80) {
          lastErrorMessage = lastErrorMessage.substring(0, 80);
        }
        return null;
      }
      if (!envelope.success) {
        lastErrorMessage = envelope.userMessage;
        if (lastErrorMessage.length > 80) {
          lastErrorMessage = lastErrorMessage.substring(0, 80);
        }
        return null;
      }

      final body = envelope.raw;
      tmp.id = body['id'].toString();
      tmp.transectionid = body['transection_id']?.toString() ??
          body['transaction_id']?.toString() ??
          '';
      tmp.seq = body['seq'].toString();
      tmp.wastetypeid = body['waste_type_id'].toString();
      tmp.qrid = body['qr_id'].toString();
      tmp.tankweight = body['tank_weight'].toString();
      tmp.wasteweight = body['waste_weight'].toString();
      tmp.tankwasteweight = body['tank_waste_weight'].toString();
      tmp.qrcode = body['qrcode'].toString();
      tmp.idtanknoscan = body['id_tank_no_scan'].toString();
      result.newData = tmp;
      result.jsonData = body['data'];
      return result;
    } catch (e) {
      appDebugLog('err!!! saveTransectionDTL: $e');
      lastErrorMessage = MobileApiEnvelope.userMessageForHttpStatus(-1, transportError: true);
      return null;
    }
  }
}
