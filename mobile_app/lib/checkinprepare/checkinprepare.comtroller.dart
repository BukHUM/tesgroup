import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_apply_results.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/services.dart';

export 'checkinprepare_tank_models.dart';

class CheckInPrepareController {
  List<MapDataLocalCheckIN> datas = <MapDataLocalCheckIN>[];
  TankChangeServiceResultGroupData dataBin = TankChangeServiceResultGroupData();
  List<SelectFactory> dtFac = <SelectFactory>[];
  List<HospitalsModel> tranSection = <HospitalsModel>[];
  String facID = '';
  String carID = '';
  String carNo = '';
  bool isNeedCheckIN = true;
  String newscan = '';
  String factorySourceLabel = '';
  String? primaryFactoryId;

  CheckInPrepareApplyResults get _results => CheckInPrepareApplyResults(this);

  Future<void> getdtFac(context, setState) async {
    List<SelectFactory> dt = <SelectFactory>[];
    var resSucc = false;
    String sourceLabel = '';
    String? autoFactoryId;

    dataBin.group1 = [];
    dataBin.group2 = [];

    final sv = Services();
    sv.apiUrl = 'api/mobile/start-work/factory-options';
    sv.showLoading = false;
    await sv.postData(<String, String>{}, context, null).then((res) async {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        if (body['fnsuccess'] == 'true' && body['data'] is Map) {
          final data = Map<String, dynamic>.from(body['data'] as Map);
          sourceLabel = data['source_label']?.toString() ?? '';
          autoFactoryId = data['primary_factory_id']?.toString();
          final factories = data['factories'];
          if (factories is List) {
            for (final item in factories) {
              if (item is! Map) continue;
              final row = Map<String, dynamic>.from(item);
              final d = SelectFactory();
              d.factoryid = row['id']?.toString() ?? '';
              d.factoryname = row['fac_name']?.toString() ?? '';
              d.latitude = row['latitude']?.toString();
              d.longitude = row['longitude']?.toString();
              d.hasCoordinates = row['has_coordinates'] == true;
              if (d.factoryid.isNotEmpty) {
                dt.add(d);
              }
            }
          }
          resSucc = true;
        }
      }
    }).catchError((onError) {
      appDebugLog(onError.toString());
    });

    if (!resSucc) {
      await _loadLegacyFactories(context, dt);
      resSucc = dt.isNotEmpty;
    }

    setState(() {
      dtFac = dt;
      factorySourceLabel = sourceLabel;
      primaryFactoryId = autoFactoryId;
      if (facID.isEmpty && autoFactoryId != null && autoFactoryId!.isNotEmpty) {
        facID = autoFactoryId!;
      }
    });

    if (resSucc) {
      await getTransection(context);
    }
  }

  Future<void> _loadLegacyFactories(context, List<SelectFactory> dt) async {
    final sv = Services();
    sv.apiUrl = 'api/mobiletransection/allfacAndCheckin';
    sv.showLoading = false;
    await sv.postData(<String, String>{'id': ''}, context, null).then((res) {
      if (res['statusCode'] != 200) return;
      final body = json.decode(res['body']);
      if (body['fnsuccess'] != 'true') return;
      final data = body['data'];
      if (data is! List) return;
      for (final item in data) {
        if (item is! Map) continue;
        final row = Map<String, dynamic>.from(item);
        final d = SelectFactory();
        d.factoryid = row['id']?.toString() ?? '';
        d.factoryname = row['fac_name']?.toString() ?? '';
        if (d.factoryid.isNotEmpty) dt.add(d);
      }
    }).catchError((_) {});
  }

  Future<void> getTransection(context) async {
    final sv1 = Services();
    List<HospitalsModel> listData = <HospitalsModel>[];
    final params = {'id': ''};
    sv1.showLoading = false;
    sv1.apiUrl = 'api/mobiletransection/hos';
    await sv1.postData(params, context, null).then((res) {
      if (res['statusCode'] == 200) {
        final body = jsonDecode(res['body']);
        if (body['fnsuccess'] == 'true') {
          final x = HospitalsModel();
          listData = x.toMyLIST(body['data'], null, 'hos');
        } else {
          appDebugLog(res['body']);
        }
      } else {
        appDebugLog(res['body']);
      }
    }).catchError((onError) {
      appDebugLog('err->HospitalService.getTransection():  $onError');
    });
    tranSection = listData;
  }

  void getDTchange(setState, context, String factoryID) {
    if (carID == '') {
      Services().alertOK(context, 'ทะเบียนรถ!!!', 'โปรดสแกนทะเบียนรถก่อน!!!');
      return;
    }
    facID = factoryID;
    final sv = Services();
    sv.showLoading = false;
    final datasGroup = TankChangeServiceResultGroupData();
    final params = {
      'group1': 'fac',
      'gid1': facID,
      'group2': 'car',
      'gid2': carID,
    };
    sv.apiUrl = 'api/mobiletankforchange';
    sv.postData(params, context, null).then((res) {
      if (res['statusCode'] == 200) {
        final body = jsonDecode(res['body']);
        if (body['fnsuccess'] == 'true') {
          final data = body['data'];
          datasGroup.group1 = TankChangeServiceModel.toMyLIST(data['group1'], null);
          datasGroup.group2 = TankChangeServiceModel.toMyLIST(data['group2'], null);
        } else {
          appDebugLog(res['body']);
        }
      } else {
        appDebugLog(res['body']);
      }
      setState(() {
        dataBin.group1 = datasGroup.group1;
        dataBin.group2 = datasGroup.group2;
      });
    }).catchError((onError) {
      appDebugLog('err1->CheckInPrepareController.getDTchange():  $onError');
    });
  }

  Future<void> scanQr(context, setState, String typeProcess) async {
    if (typeProcess == 'checkin' && facID == '') {
      Services().alertOK(context, 'เลือกโรงกำจัด!!!', 'โปรดเลือกโรงกำจัดก่อนสแกนเช็คอิน');
      return;
    }
    if (typeProcess == 'tanktocar') {
      if (facID == '') {
        Services().alertOK(context, 'เลือกโรงกำจัด!!!', 'โปรดเลือกโรงกำจัดก่อน !!!');
        return;
      }
      if (carID == '') {
        Services()
            .alertOK(context, 'ทะเบียนรถ!!!', 'โปรดสแกนคิวอาร์โค้ดทะเบียนรถก่อน !!!');
        return;
      }
    }
    var qrcode = '';
    try {
      final scanResult = await scanBarcodeOrQr(context as BuildContext);
      qrcode = scanResult ?? '';
      if (Services().runOnMobliePhone == false) {
        if (qrcode == '') {
          if (typeProcess == 'checkin') {
            qrcode = 'TESD039';
          }
          if (typeProcess == 'tanktocar') {
            qrcode = '01-0000003';
          }
        }
      }
    } catch (e) {
      qrcode = '';
      Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
    }

    if (qrcode != '') {
      var isSAVE = true;
      if (typeProcess == 'tanktocar') {
        isSAVE = checkInPrepareBinInFac(this, qrcode);
      }
      if (isSAVE) {
        saveDATA(qrcode, context, setState, typeProcess);
      } else {
        if (checkInPrepareBinInCar(this, qrcode) == false) {
          Services()
              .alertOK(context, 'คิวอาร์โค้ด!!!', 'ไม่พบคิวอาร์โค้ดนี้ในโรงกำจัด !!!');
        } else {
          Services().alertOK(
              context, 'คิวอาร์โค้ด!!!', 'คิวอาร์โค้ดนี้ถังนี้อยู่ในรถแล้ว !!!');
        }
      }
    }
  }

  Future<void> saveDATA(
    String qrcode,
    context,
    setState,
    String typeProcess,
  ) async {
    final pos = await GeoLocateServices().getPositionAndAddress();
    if (pos.position == null) {
      Services().alertOK(context, 'GPS', 'ไม่สามารถระบุพิกัดได้');
      return;
    }
    final latitude = pos.position!.latitude.toString();
    final longitude = pos.position!.longitude.toString();
    final chkaddress = pos.fullAddress;

    final sv = Services();
    sv.showLoading = false;
    var param = <String, dynamic>{};

    if (typeProcess == 'checkin') {
      sv.apiUrl = 'api/checkin';
      param = {
        'qrcode': qrcode,
        'factory_id': facID,
        'latitude': latitude,
        'longitude': longitude,
        'chk_address': chkaddress,
      };
    }

    if (typeProcess == 'tanktocar') {
      if (checkInPrepareBinOnSite(this, qrcode) == false) {
        Services().alertOK(
            context, 'คิวอาร์โค้ด!!!', 'คิวอาร์โค้ดนี้ไม่ตรงสาย ไม่สามารถนำขึ้นรถ !!!');
        return;
      }

      sv.apiUrl = 'api/savetanknoscanqrcode';
      param = {
        'id': '',
        'inactive': '0',
        'qr': qrcode,
        'tn_id': '-1',
        'dt_group': 'car',
        'group_id': carID,
        'lat': latitude,
        'lng': longitude,
        'fac_id': facID,
      };
    }

    sv.postData(param, context, null).then((res) {
      if (typeProcess == 'checkin') {
        if (res['statusCode'] == 200) {
          final body = jsonDecode(res['body']);
          if (body['fnsuccess']?.toString() != 'true') {
            final msg = body['message']?.toString() ?? 'เช็คอินไม่สำเร็จ';
            Services().alertOK(context, 'เช็คอินไม่สำเร็จ', msg);
            return;
          }
        }
        _results.applyCheckInList(res, context, setState);
      }
      if (typeProcess == 'tanktocar') {
        _results.applyTankSaveToBin(res, context, setState);
      }
    }).catchError((onError) {
      Services().alertOK(context, 'ผิดพลาด!!!', onError);
    });
  }

  void setResultTodatas(res, context, setState) =>
      _results.applyCheckInList(res, context, setState);

  void setResultSaveTodataBin(res, context, setState) =>
      _results.applyTankSaveToBin(res, context, setState);
}
