import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection_weigh_live_screen.dart';
import 'package:flutterapp/utils/app_user_alert.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:geolocator/geolocator.dart';
import 'firstweight.model.dart';
import 'firstweight_setup_ui.dart';
import 'firstweight_tank_lookup.dart';
import 'firstweight_tank_preview_sheet.dart';
import 'hospitals/firstweight.hospital.controller.dart';
import 'hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class FirstWeightController {
  String paramsdatatype = '';
  late Position gps;
  FirstWeightHospitalModel host = FirstWeightHospitalModel();
  List<FirstWeightModel> datas = <FirstWeightModel>[];
  BluetoothServices btSevices = BluetoothServices();
  String txtTitle = 'เก็บน้ำหนักถังครั้งแรก';
  String txtOnSite = 'หน่วยงาน(เจ้าของถัง)';
  bool hospitalSkipped = false;
  bool routeSkipped = false;

  static const String unboundRouteOnsiteId = '0';

  final FirstWeightHospitalController _hospitalLoader =
      FirstWeightHospitalController();

  bool get isSetPosition => paramsdatatype == 'setposition';

  bool get routeSelected =>
      host.onsiteid.trim().isNotEmpty && !routeSkipped;

  bool get routeStepDone => routeSelected || routeSkipped;

  String get effectiveOnsiteId =>
      routeSkipped ? unboundRouteOnsiteId : host.onsiteid;

  bool get hospitalStepDone =>
      isSetPosition ? host.id.isNotEmpty : (host.id.isNotEmpty || hospitalSkipped);

  bool get isSetupComplete {
    if (isSetPosition) {
      return host.hospitalname.trim().isNotEmpty && host.id.isNotEmpty;
    }
    return routeStepDone && hospitalStepDone;
  }

  int get effectiveHospitalId {
    final selected = int.tryParse(host.id) ?? 0;
    return selected > 0 ? selected : 0;
  }

  Future<void> _log(String message, {String level = 'I'}) {
    return AppFileLogger.instance.log(
      'first-weight: $message',
      level: level,
    );
  }

  Future<void> _alert(
    BuildContext context,
    String title,
    String message,
  ) async {
    if (!context.mounted) return;
    await AppUserAlert.showAlert(
      context,
      title,
      message,
    );
  }

  void setParamsDataType(String paramsdatatype, context, setState) {
    GeoLocateServices().getUserLocation().then((value) {
      gps = value;
      appDebugLog(gps);
    });
    this.paramsdatatype = paramsdatatype;
    if (paramsdatatype == 'setposition') {
      txtTitle = 'ระบุสถานที่เก็บถัง';
      txtOnSite = 'เลือกสถานที่เก็บถัง';
    }
  }

  void resetHostSelection() {
    host.id = '';
    host.onsiteid = '';
    host.onsitename = '';
    host.hospitalname = '';
    host.zoneid = '';
    hospitalSkipped = false;
    routeSkipped = false;
    datas = <FirstWeightModel>[];
  }

  Future<List<FirstWeightHospitalModel>> _fetchPickerItems(
    BuildContext context,
    String dataType, {
    String routeId = '',
  }) async {
    _hospitalLoader.host = <FirstWeightHospitalModel>[];
    _hospitalLoader.duplicatehost = <FirstWeightHospitalModel>[];
    _hospitalLoader.editingController.clear();

    if (dataType == 'route' || dataType == 'onsite') {
      await _hospitalLoader.getDataOnSite(context, (_) {}, '', '');
    } else if (routeId.isNotEmpty) {
      await _hospitalLoader.getHospitalALL(context, (_) {}, '', routeId);
    } else {
      await _hospitalLoader.getHospitalALL(context, (_) {}, '', '');
    }

    return List<FirstWeightHospitalModel>.from(_hospitalLoader.duplicatehost);
  }

  Future<void> openRoutePicker(
    BuildContext context,
    void Function(VoidCallback fn) setState,
  ) async {
    final picked = await showFirstWeightPickerSheet(
      context: context,
      dataType: 'route',
      title: 'เลือกสายงานที่ใช้ถัง',
      loadItems: () => _fetchPickerItems(context, 'route'),
    );
    if (picked == null || !context.mounted) {
      return;
    }
    applyRouteSelection(context, setState, picked);
  }

  Future<void> openHospitalPicker(
    BuildContext context,
    void Function(VoidCallback fn) setState,
  ) async {
    if (!isSetPosition && !routeStepDone) {
      Services().alertOK(
        context,
        'เลือกสายงาน',
        'โปรดเลือกสายงานหรือกดข้ามก่อนเลือกโรงพยาบาล',
      );
      return;
    }

    final picked = await showFirstWeightPickerSheet(
      context: context,
      dataType: 'hos',
      title: isSetPosition ? 'เลือกสถานที่เก็บถัง' : 'เลือกโรงพยาบาลเจ้าของถัง',
      loadItems: () => _fetchPickerItems(
        context,
        'hos',
        routeId: isSetPosition || routeSkipped ? '' : host.onsiteid,
      ),
    );
    if (picked == null || !context.mounted) {
      return;
    }
    applyHospitalSelection(context, setState, picked);
  }

  void skipHospitalSelection(void Function(VoidCallback fn) setState) {
    setState(() {
      hospitalSkipped = true;
      host.id = '';
      host.hospitalname = 'ไม่ผูกโรงพยาบาล';
      datas = <FirstWeightModel>[];
    });
    getBinFirstWeightByHospital(setState);
  }

  void skipRouteSelection(void Function(VoidCallback fn) setState) {
    setState(() {
      routeSkipped = true;
      hospitalSkipped = false;
      host.onsiteid = unboundRouteOnsiteId;
      host.onsitename = 'ไม่ผูกสายงาน';
      host.zoneid = '';
      host.id = '';
      host.hospitalname = '';
      datas = <FirstWeightModel>[];
    });
  }

  void applyRouteSelection(
    BuildContext context,
    void Function(VoidCallback fn) setState,
    FirstWeightHospitalModel route,
  ) {
    setState(() {
      routeSkipped = false;
      host.onsiteid = route.id;
      host.onsitename = route.hospitalname;
      host.zoneid = route.zoneid;
      host.id = '';
      host.hospitalname = '';
      hospitalSkipped = false;
      datas = <FirstWeightModel>[];
    });
  }

  void applyHospitalSelection(
    BuildContext context,
    void Function(VoidCallback fn) setState,
    FirstWeightHospitalModel hospital,
  ) {
    setState(() {
      hospitalSkipped = false;
      host.id = hospital.id;
      host.hospitalname = hospital.hospitalname;
      if (host.zoneid.isEmpty && hospital.zoneid.isNotEmpty) {
        host.zoneid = hospital.zoneid;
      }
      datas = <FirstWeightModel>[];
    });

    if (isSetupComplete) {
      getBinFirstWeightByHospital(setState);
    }
  }

  Future<FirstWeightTankLookup?> lookupTank(
    BuildContext context,
    String qrcode,
  ) async {
    final sv = Services();
    sv.showLoading = true;
    sv.apiUrl = 'api/firstweight/tank/lookup';
    try {
      final res = await sv.postData({'qrcode': qrcode}, context, null);
      if (res['statusCode'] != 200) {
        return null;
      }
      final body = json.decode(res['body']);
      if (body['fnsuccess'] != 'true') {
        final msg = body['message']?.toString() ?? 'ไม่พบถัง';
        if (context.mounted) {
          await _alert(context, 'ไม่พบถัง', msg);
        }
        return null;
      }
      final data = body['data'];
      if (data is Map<String, dynamic>) {
        return FirstWeightTankLookup.fromJson(data);
      }
      if (data is Map) {
        return FirstWeightTankLookup.fromJson(
          Map<String, dynamic>.from(data),
        );
      }
      return null;
    } catch (e) {
      await _log('lookup error: $e', level: 'E');
      return null;
    }
  }

  Future<void> scanQr(BuildContext context, void Function(VoidCallback) setState) async {
    await _log(
      'scan tap route=$effectiveOnsiteId hos=${host.id} routeSkipped=$routeSkipped skipped=$hospitalSkipped',
    );

    if (!context.mounted) return;

    if (isSetPosition) {
      host.onsiteid = host.zoneid;
      if (host.id.isEmpty) {
        await _alert(context, 'เลือกโรงพยาบาล', 'โปรดเลือกโรงพยาบาลก่อนสแกนโค้ด');
        return;
      }
    } else {
      if (!routeStepDone) {
        await _alert(
          context,
          'เลือกสายงาน',
          'โปรดเลือกสายงานหรือกดข้ามก่อนสแกนโค้ด',
        );
        return;
      }
      if (!hospitalStepDone) {
        await _alert(
          context,
          'เลือกโรงพยาบาล',
          'โปรดเลือกโรงพยาบาล หรือกดข้ามถ้าถังไม่ผูกรพ.',
        );
        return;
      }
    }

    if (!context.mounted) return;

    var qrcode = '';
    try {
      await _log('opening qr scanner');
      if (!context.mounted) return;
      final scanResult = await scanBarcodeOrQrPreferringMock(
        context,
        mockCode: MobileTrainingMocks.weighBinQr,
        toastLabel: 'ถังขยะ',
        fallbackWhenEmpty: '01-0000003',
      );
      qrcode = scanResult?.trim() ?? '';
    } catch (e, st) {
      await _log('qr scanner error: $e\n$st', level: 'E');
      if (context.mounted) {
        await _alert(context, 'สแกนไม่สำเร็จ', 'ไม่สามารถเปิดกล้องสแกนได้: $e');
      }
      return;
    }

    if (qrcode.isEmpty) {
      await _log('scan cancelled (empty qr)');
      return;
    }

    await _log('scan ok qr=$qrcode');
    if (!context.mounted) return;

    if (isSetPosition) {
      saveBinPositionHosFac(context, setState, qrcode, '0.00');
      return;
    }

    final tank = await lookupTank(context, qrcode);
    if (tank == null || !context.mounted) {
      return;
    }

    final proceed = await showFirstWeightTankPreviewSheet(
      context: context,
      tank: tank,
    );
    if (!proceed || !context.mounted) {
      return;
    }

    if (Services().runOnMobliePhone &&
        !MobileAppPolicy.useManualWeightEntry()) {
      final connected = await btSevices.ensureConnected(context);
      if (!connected) {
        if (context.mounted) {
          final retry = await Services().showDialogConfirm(
            context,
            'เชื่อมต่อเครื่องชั่งไม่สำเร็จ',
            'ลองเชื่อมต่อ Bluetooth อีกครั้งหรือไม่?',
          );
          if (retry == true && context.mounted) {
            final again = await btSevices.ensureConnected(context);
            if (!again) {
              if (context.mounted) {
                await _alert(
                  context,
                  'บลูทูธ',
                  'เชื่อมต่อเครื่องชั่งไม่สำเร็จ — ตรวจสอบ HC-05',
                );
              }
              return;
            }
          } else {
            return;
          }
        } else {
          return;
        }
      }
    }

    if (!context.mounted) return;

    final weight = await showWeighLiveScreen(
      context,
      qrCode: qrcode,
      btServices: btSevices,
      useLiveBluetooth: Services().runOnMobliePhone &&
          !MobileAppPolicy.useManualWeightEntry(),
      mockWeightKg: MobileAppPolicy.useManualWeightEntry()
          ? MobileTrainingMocks.defaultManualWeightKg
          : (Services().runOnMobliePhone ? null : '99.99'),
      manualEntry: MobileAppPolicy.useManualWeightEntry(),
      title: 'ชั่งน้ำหนักถังเปล่า',
    );

    if (!context.mounted) return;
    if (weight == null || weight.trim().isEmpty) {
      await _log('weigh cancelled');
      return;
    }

    if ((double.tryParse(weight) ?? 0) <= 0) {
      await _alert(context, 'น้ำหนักไม่ถูกต้อง', 'น้ำหนักต้องมากกว่า 0 กก.');
      return;
    }

    await _log('weigh ok weight=$weight');
    if (!context.mounted) return;
    saveBinFirstWeightByHospital(
      context,
      setState,
      qrcode,
      weight,
      tankCode: tank.tankCode,
    );
  }

  void saveBinFirstWeightByHospital(
    context,
    setState,
    String qrcode,
    String tankweight, {
    String tankCode = '',
  }) async {
    final sv = Services();
    sv.showLoading = false;
    final params = {
      'hosid': effectiveHospitalId > 0 ? effectiveHospitalId.toString() : '',
      'qrcode': qrcode,
      'tankweight': tankweight,
      'onsite': effectiveOnsiteId,
      'number': tankCode.trim(),
    };
    await _log('api save start params=$params');
    sv.apiUrl = 'api/firstweight/binsbyhospital/save';
    await sv.postData(params, context, null).then((res) async {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          await _log('api save ok qr=$qrcode');
          setState(() {
            datas = FirstWeightModel().toMyLIST(body['data']);
          });
          if (context.mounted) {
            Services().flushBarAlert(
              context,
              'บันทึกแล้ว',
              'น้ำหนักถังเปล่า $tankweight กก.',
              6,
              false,
            );
          }
        } else {
          final msg = body['message']?.toString().trim() ?? 'บันทึกไม่สำเร็จ';
          await _log('api save fail qr=$qrcode msg=$msg', level: 'W');
          if (context.mounted) {
            await _alert(context, 'ผิดพลาด #$qrcode', msg);
          }
        }
      } else {
        await _log(
          'api save http ${res['statusCode']}: ${res['body']}',
          level: 'E',
        );
        if (context.mounted) {
          await _alert(
            context,
            'ผิดพลาด',
            'บันทึกไม่สำเร็จ (HTTP ${res['statusCode']})',
          );
        }
      }
    }).catchError((onError) async {
      await _log('api save error: $onError', level: 'E');
      if (context.mounted) {
        await _alert(context, 'ผิดพลาด', 'ไม่สามารถบันทึกได้: $onError');
      }
    });
  }

  void saveBinPositionHosFac(
    context,
    setState,
    String qrcode,
    String tankweight,
  ) async {
    final sv = Services();
    sv.showLoading = false;
    final params = {
      'hosid': host.id,
      'qrcode': qrcode,
      'onsite': effectiveOnsiteId,
      'lat': gps.latitude.toString(),
      'lng': gps.longitude.toString(),
    };
    sv.apiUrl = 'api/firstweight/binsbyhospital/position_hos_fac/save';
    await sv.postData(params, context, null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          setState(() {
            datas = FirstWeightModel().toMyLIST(body['data']);
          });
        } else {
          appDebugLog('Error3!!! ${res['body']}');
          String err = body['err'].toString().trim();
          if (err != '') {
            sv.alertOK(
              context,
              'ผิดพลาด!!! #$qrcode',
              body['message'].toString(),
            );
          }
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getTransection():  $onError');
    });
  }

  void getBinFirstWeightByHospital(void Function(VoidCallback) setState) async {
    final sv = Services();
    sv.showLoading = false;
    String onsiteid = effectiveOnsiteId;
    if (isSetPosition) {
      onsiteid = paramsdatatype;
    }
    final params = {
      'hosid': effectiveHospitalId > 0 ? effectiveHospitalId.toString() : '0',
      'onsiteid': onsiteid,
    };
    appDebugLog(params);
    sv.apiUrl = 'api/firstweight/binsbyhospital/get';
    await sv.postData(params, null, null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        if (body['fnsuccess'] == 'true') {
          setState(() {
            datas = FirstWeightModel().toMyLIST(body['data']);
          });
        } else {
          appDebugLog('Error3!!! ${res['body']}');
        }
      } else {
        appDebugLog('Error2!!! ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getBinFirstWeightByHospital():  $onError');
    });
  }

  void deleteQrCodeScan(context, FirstWeightModel data, setState) async {
    final sv = Services();
    sv.showLoading = false;
    if (isSetPosition) {
      sv.alertOK(context, 'ผิดพลาด!!!', 'ไม่อนุญาตให้ลบข้อมูล!!!');
      return;
    }
    sv.alertYesNo(
      context,
      'ลบรายการน้ำหนักถัง',
      'ลบน้ำหนักถัง #${data.qrcode} ยืนยันลบหรือไม่?',
    ).then((conf) async {
      if (conf == true) {
        final params = {
          'qrid': data.qrid,
          'hosid': effectiveHospitalId > 0 ? effectiveHospitalId.toString() : '0',
          'onsite': effectiveOnsiteId,
        };
        appDebugLog(params);
        sv.apiUrl = 'api/firstweight/binsbyhospital/delete';
        await sv.postData(params, context, null).then((res) {
          if (res['statusCode'] == 200) {
            final body = json.decode(res['body']);
            if (body['fnsuccess'] == 'true') {
              sv.flushBarAlert(
                context,
                'ลบรายการ',
                'ลบรายการน้ำหนักถัง #${data.qrcode} เรียบร้อยแล้ว.',
                10,
                true,
              );
              setState(() {
                datas = FirstWeightModel().toMyLIST(body['data']);
              });
            } else {
              appDebugLog('Error3!!! ${res['body']}');
            }
          } else {
            appDebugLog('Error2!!! ${res['body']}');
          }
        }).catchError((onError) {
          appDebugLog('Error1!!! deleteQrCodeScan():  $onError');
        });
      }
    });
  }
}
