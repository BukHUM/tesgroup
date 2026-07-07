import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:geolocator/geolocator.dart';
import 'firstweight.model.dart';
import 'firstweight_setup_ui.dart';
import 'hospitals/firstweight.hospital.controller.dart';
import 'hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class FirstWeightController {
  String paramsdatatype = '';
  late Position gps;
  FirstWeightHospitalModel host = FirstWeightHospitalModel();
  List<FirstWeightModel> datas = <FirstWeightModel>[];
  BluetoothServices btSevices = BluetoothServices();
  TextEditingController fieldBinNumber = TextEditingController();
  String txtTitle = 'เก็บน้ำหนักถังครั้งแรก';
  String txtOnSite = 'หน่วยงาน(เจ้าของถัง)';

  final FirstWeightHospitalController _hospitalLoader =
      FirstWeightHospitalController();

  bool get isSetPosition => paramsdatatype == 'setposition';

  bool get isSetupComplete {
    if (isSetPosition) {
      return host.hospitalname.trim().isNotEmpty && host.id.isNotEmpty;
    }
    return host.onsiteid.trim().isNotEmpty &&
        host.hospitalname.trim().isNotEmpty &&
        host.id.isNotEmpty;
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
    datas = <FirstWeightModel>[];
    fieldBinNumber.clear();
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
    if (!isSetPosition && host.onsiteid.isEmpty) {
      Services().alertOK(context, 'เลือกสายงาน', 'โปรดเลือกสายงานก่อนเลือกโรงพยาบาล');
      return;
    }

    final picked = await showFirstWeightPickerSheet(
      context: context,
      dataType: 'hos',
      title: isSetPosition ? 'เลือกสถานที่เก็บถัง' : 'เลือกโรงพยาบาลเจ้าของถัง',
      loadItems: () => _fetchPickerItems(
        context,
        'hos',
        routeId: isSetPosition ? '' : host.onsiteid,
      ),
    );
    if (picked == null || !context.mounted) {
      return;
    }
    applyHospitalSelection(context, setState, picked);
  }

  void applyRouteSelection(
    BuildContext context,
    void Function(VoidCallback fn) setState,
    FirstWeightHospitalModel route,
  ) {
    setState(() {
      host.onsiteid = route.id;
      host.onsitename = route.hospitalname;
      host.zoneid = route.zoneid;
      host.id = '';
      host.hospitalname = '';
      datas = <FirstWeightModel>[];
      fieldBinNumber.clear();
    });
  }

  void applyHospitalSelection(
    BuildContext context,
    void Function(VoidCallback fn) setState,
    FirstWeightHospitalModel hospital,
  ) {
    setState(() {
      host.id = hospital.id;
      host.hospitalname = hospital.hospitalname;
      if (host.zoneid.isEmpty && hospital.zoneid.isNotEmpty) {
        host.zoneid = hospital.zoneid;
      }
      datas = <FirstWeightModel>[];
      fieldBinNumber.clear();
    });

    if (isSetupComplete) {
      getBinFirstWeightByHospital(context, setState);
    }
  }

  Future scanQr(context, setState) async {
    if (isSetPosition) {
      host.onsiteid = host.zoneid;
    } else {
      if (host.id == '') {
        Services().alertOK(
          context,
          'เลือกโรงพยาบาล',
          'โปรดเลือกโรงพยาบาลเจ้าของถังมูลฝอย !!!',
        );
        return;
      }

      if (host.onsiteid.replaceAll('null', '') == '') {
        Services().alertOK(
          context,
          'เลือกสายงาน',
          'โปรดเลือกสายงานที่ใช้ถังกลุ่มนี้ !!!',
        );
        return;
      }

      if (fieldBinNumber.text.replaceAll('null', '') == '') {
        Services().alertOK(
          context,
          'เบอร์ถัง',
          'โปรดกรอกเบอร์ถังก่อนสแกนโค้ด !!!',
        );
        return;
      }

      if (Services().runOnMobliePhone == true) {
        if (btSevices.isConnectedBluetooth == false) {
          Services().alertOK(
            context,
            'บลูทูธ!!!',
            'โปรดตรวจสอบการเชื่อมต่อบลูทูธ!!!',
          );
          return;
        }
      }
    }

    var qrcode = '';
    try {
      final scanResult = await scanBarcodeOrQr(context as BuildContext);
      qrcode = scanResult ?? '';
      if (Services().runOnMobliePhone == false) {
        if (qrcode == '') {
          qrcode = '01-0000003';
        }
      }
    } catch (e) {
      qrcode = '';
      Services().alertOK(context, 'Unknown error', 'Unknown error: $e');
    }

    if (qrcode != '') {
      String tankweight = '0.00';
      if (isSetPosition) {
        saveBinPositionHosFac(context, setState, qrcode, tankweight);
      } else {
        if (Services().runOnMobliePhone == true) {
          if (btSevices.isConnectedBluetooth) {
            tankweight = btSevices.stringData
                .toString()
                .replaceAll('+', '')
                .replaceAll('kg', '')
                .trim();
            saveBinFirstWeightByHospital(context, setState, qrcode, tankweight);
          } else {
            Services().alertOK(
              context,
              'บลูทูธ!!!',
              'โปรดตรวจสอบการเชื่อมต่อบลูทูธ!!!',
            );
          }
        } else {
          tankweight = '99.99';
          saveBinFirstWeightByHospital(context, setState, qrcode, tankweight);
        }
      }
    } else {
      Services().alertOK(context, 'คิวอาร์โค้ด!!!', 'ไม่พบคิวอาร์โค้ดนี้ !!!');
    }
  }

  void saveBinFirstWeightByHospital(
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
      'tankweight': tankweight,
      'onsite': host.onsiteid,
      'number': fieldBinNumber.text,
    };
    sv.apiUrl = 'api/firstweight/binsbyhospital/save';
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
            Services().alertOK(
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
      'onsite': host.onsiteid,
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

  void getBinFirstWeightByHospital(context, setState) async {
    final sv = Services();
    sv.showLoading = false;
    String onsiteid = host.onsiteid;
    if (isSetPosition) {
      onsiteid = paramsdatatype;
    }
    final params = {'hosid': host.id, 'onsiteid': onsiteid};
    appDebugLog(params);
    sv.apiUrl = 'api/firstweight/binsbyhospital/get';
    await sv.postData(params, context, null).then((res) {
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
      appDebugLog('Error1!!! getTransection():  $onError');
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
          'hosid': host.id,
          'onsite': host.onsiteid,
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
