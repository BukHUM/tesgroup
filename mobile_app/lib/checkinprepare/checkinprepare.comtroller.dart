import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_apply_results.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_tank_models.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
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

  /// โหลดรถที่สแกนไว้จาก session ก่อนหน้า (SharedPreferences) แล้วดึงรายการถังถ้ามีโรงกำจัด
  Future<void> restoreCarFromStorage(dynamic context, void Function(void Function()) setState) async {
    final storedCarId = await Services().getGlobalVariable(Services().keyCarID);
    if (storedCarId.trim().isEmpty) {
      return;
    }
    carID = storedCarId.trim();
    if (facID.isNotEmpty) {
      getDTchange(setState, context, facID);
    }
    setState(() {});
  }

  Future<void> _scanLog(String message, {String level = 'I'}) async {
    appDebugLog('checkin-prepare: $message', level: level);
    await AppFileLogger.instance.log(
      'checkin-prepare: $message',
      level: level,
      enqueueRemote: false,
    );
  }

  Future<void> _showMessage(dynamic context, String title, String content) async {
    if (context is! BuildContext || !context.mounted) {
      return;
    }
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('$title — $content')),
    );
    await Services().alertOK(context, title, content);
  }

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

  Future<void> scanQr(
    dynamic context,
    void Function(void Function()) setState,
    String typeProcess,
  ) async {
    if (context is! BuildContext || !context.mounted) {
      return;
    }
    final ctx = context;

    await _scanLog('scanQr start type=$typeProcess facID=$facID carID=$carID');

    if (typeProcess == 'checkin' && facID == '') {
      await _showMessage(ctx, 'เลือกโรงกำจัด', 'โปรดเลือกโรงกำจัดก่อนสแกนเช็คอิน');
      return;
    }
    if (typeProcess == 'tanktocar') {
      if (facID == '') {
        await _showMessage(ctx, 'เลือกโรงกำจัด', 'โปรดเลือกโรงกำจัดก่อน');
        return;
      }
      if (carID == '') {
        await _showMessage(
          ctx,
          'ทะเบียนรถ',
          'โปรดสแกนคิวอาร์โค้ดทะเบียนรถที่ปุ่มซ้ายก่อน แล้วค่อยสแกนถังขึ้นรถ',
        );
        return;
      }
      if (dataBin.group1.isEmpty) {
        getDTchange(setState, ctx, facID);
      }
    }

    var qrcode = '';
    try {
      final scanResult = await scanBarcodeOrQr(ctx);
      qrcode = scanResult?.trim() ?? '';
      if (Services().runOnMobliePhone == false && qrcode.isEmpty) {
        if (typeProcess == 'checkin') {
          qrcode = 'TESD039';
        } else if (typeProcess == 'tanktocar') {
          qrcode = '01-0000003';
        }
      }
    } catch (e, st) {
      qrcode = '';
      await _scanLog('scanQr camera error: $e\n$st', level: 'E');
      await _showMessage(ctx, 'สแกนไม่สำเร็จ', '$e');
      return;
    }

    if (qrcode.isEmpty) {
      await _scanLog('scanQr cancelled (empty)');
      await _showMessage(ctx, 'ยกเลิกสแกน', 'ไม่ได้รับคิวอาร์โค้ด — ลองใหม่หรือตรวจสอบสิทธิ์กล้อง');
      return;
    }

    await _scanLog('scanQr got code=$qrcode');

    var isSAVE = true;
    if (typeProcess == 'tanktocar') {
      isSAVE = checkInPrepareBinInFac(this, qrcode);
    }
    if (isSAVE) {
      await saveDATA(qrcode, ctx, setState, typeProcess);
    } else {
        if (checkInPrepareBinInCar(this, qrcode) == false) {
          await _showMessage(
            ctx,
            'คิวอาร์โค้ด',
            'ไม่พบถังนี้ในรายการที่โรงกำจัด — รอโหลดรายการหรือสแกนรถก่อน',
          );
        } else {
          await _showMessage(ctx, 'คิวอาร์โค้ด', 'ถังนี้อยู่ในรถแล้ว');
      }
    }
  }

  Future<void> saveDATA(
    String qrcode,
    context,
    setState,
    String typeProcess,
  ) async {
    PositionAndAddress pos;
    try {
      pos = await GeoLocateServices().getPositionAndAddress();
    } catch (e, st) {
      await _scanLog('GPS error: $e\n$st', level: 'E');
      await _showMessage(
        context,
        'GPS',
        'ไม่สามารถอ่านพิกัดได้ — เปิด GPS และอนุญาตตำแหน่งให้แอปแล้วลองใหม่\n($e)',
      );
      return;
    }
    if (pos.position == null) {
      await _showMessage(context, 'GPS', 'ไม่สามารถระบุพิกัดได้ — เปิด GPS แล้วลองใหม่');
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
        await _showMessage(
          context,
          'คิวอาร์โค้ด',
          'ถังนี้ไม่ตรงสายงานโรงพยาบาลวันนี้ — ไม่สามารถนำขึ้นรถ',
        );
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

    try {
      final res = await sv.postData(param, context, null);
      await _scanLog(
        'saveDATA $typeProcess qr=$qrcode status=${res['statusCode']}',
      );
      if (typeProcess == 'checkin') {
        if (res['statusCode'] == 200) {
          final body = jsonDecode(res['body']);
          if (body['fnsuccess']?.toString() != 'true') {
            final msg = body['message']?.toString() ?? 'เช็คอินไม่สำเร็จ';
            await _scanLog('checkin rejected: $msg', level: 'W');
            await _showMessage(context, 'เช็คอินไม่สำเร็จ', msg);
            return;
          }
        } else {
          await _showMessage(
            context,
            'เช็คอินไม่สำเร็จ',
            'เซิร์ฟเวอร์ตอบ ${res['statusCode']} — ตรวจสอบเน็ตหรือ API',
          );
          return;
        }
        _results.applyCheckInList(res, context, setState);
      }
      if (typeProcess == 'tanktocar') {
        await _results.applyTankSaveToBin(res, context, setState);
      }
    } catch (onError, st) {
      await _scanLog('saveDATA error: $onError\n$st', level: 'E');
      await _showMessage(context, 'ผิดพลาด', onError.toString());
    }
  }

  void setResultTodatas(res, context, setState) =>
      _results.applyCheckInList(res, context, setState);

  void setResultSaveTodataBin(res, context, setState) =>
      _results.applyTankSaveToBin(res, context, setState);
}
