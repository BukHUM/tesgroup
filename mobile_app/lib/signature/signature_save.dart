import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';

/// Persists a signature PNG and optionally prefetches A5 documents.
class SignatureSaveService {
  Future<bool> save({
    required BuildContext context,
    required bool mounted,
    required void Function(void Function()) setState,
    required Uint8List dataImage,
    required HospitalsModel parameters,
    required String signatueType,
    required ResultTransectionEMP resultTransectionEMP,
    required TextEditingController fieldSignName,
    required void Function(int signCount) onSignCount,
    required void Function(Uint8List tes, Uint8List hos, Uint8List fac) onImages,
    required void Function() onClearCanvas,
    required Uint8List dataImageTES,
    required Uint8List dataImageHOS,
    required Uint8List dataImageFAC,
  }) async {
    if (!mounted) return false;
    setState(() {});
    var success = false;
    try {
      final png64 = base64Encode(dataImage);
      final pos = await GeoLocateServices().getPositionAndAddress();
      if (!mounted) return false;
      final p = pos.position;
      final latitude = (p?.latitude ?? 0).toString();
      final longitude = (p?.longitude ?? 0).toString();
      final chkaddress = pos.fullAddress;
      final transectionid = parameters.id;
      final sv = Services();
      sv.showLoading = false;
      final param = {
        'transection_id': transectionid,
        'sign_type': signatueType,
        'base64': png64,
        'latitude': latitude,
        'longitude': longitude,
        'chk_address': chkaddress,
        'sign_name': fieldSignName.text,
      };
      sv.apiUrl = 'api/transectiondtl/signature/save';
      final res = await sv.postData(param, context, null);
      if (!mounted) return false;
      if (res['statusCode'].toString() == '200') {
        final body = json.decode(res['body']);
        if (body['fnsuccess'].toString() == 'true') {
          var tes = dataImageTES;
          var hos = dataImageHOS;
          var fac = dataImageFAC;
          if (signatueType == 'tes') {
            tes = dataImage;
            resultTransectionEMP.tessign = png64;
            resultTransectionEMP.tessignname = fieldSignName.text.trim();
          }
          if (signatueType == 'hos') {
            hos = dataImage;
            resultTransectionEMP.hossign = png64;
            resultTransectionEMP.hossignname = fieldSignName.text.trim();
          }
          if (signatueType == 'fac') {
            fac = dataImage;
            resultTransectionEMP.facsign = png64;
            resultTransectionEMP.facsignname = fieldSignName.text.trim();
          }

          var signCount = 0;
          var tmp = 0;
          if (tes.isNotEmpty) {
            signCount++;
            tmp++;
          }
          if (hos.isNotEmpty) {
            signCount++;
            tmp++;
          }
          if (fac.isNotEmpty) {
            signCount++;
            tmp++;
          }
          if (tmp == 2 || tmp == 3) {
            if (!mounted) return false;
            final docParam =
                tmp == 2 ? 'doc011,doc012' : 'doc02,doc03,doc04,doc05';
            sv.showLoading = false;
            sv.apiUrl =
                'api/mobile/documents/a5?no=${Uri.encodeQueryComponent(transectionid)}&doc=${Uri.encodeQueryComponent(docParam)}';
            await sv.getData(null, context, null);
            if (!mounted) return false;
          }

          onSignCount(signCount);
          onImages(tes, hos, fac);
          onClearCanvas();
          success = true;
        } else {
          appDebugLog('Error3!!! saveSignature():  ${res['msg']}');
        }
      } else {
        appDebugLog('Error2!!! saveSignature():  ${res['statusCode']}');
      }
    } catch (onError) {
      if (mounted) {
        appDebugLog('Error!!! saveSignature():  $onError');
      }
    }
    return success;
  }
}
