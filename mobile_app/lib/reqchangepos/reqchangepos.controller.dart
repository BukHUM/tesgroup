import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.model.dart';
import 'package:flutterapp/reqchangepos/reqchangepos_labels.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/utils/services.dart';

class ReqChangePosController {
  final TextEditingController editingController = TextEditingController();
  final TextEditingController noteController = TextEditingController();
  final TextEditingController manualQrController = TextEditingController();

  List<ReqChangePosAllNameModel> allDestinations = <ReqChangePosAllNameModel>[];
  List<ReqChangePosAllNameModel> filteredDestinations = <ReqChangePosAllNameModel>[];
  List<ReqChangePosReqDataModel> reqData = <ReqChangePosReqDataModel>[];

  /// home | preview | destination | confirm
  String step = 'home';
  String destTab = 'hos';

  ReqChangePosTankModel? tank;
  String dataType = '';
  String dataId = '';
  String dataName = '';

  Future<void> loadMyRequests(BuildContext context, void Function(VoidCallback) setState) async {
    reqData = <ReqChangePosReqDataModel>[];
    final sv = Services()..showLoading = false;
    sv.apiUrl = 'api/requestchange/data/get';
    try {
      final res = await sv.postData({'id': ''}, context, null);
      if (res['statusCode'] != 200) return;
      final body = json.decode(res['body']);
      if (body['fnsuccess'] != 'true') return;
      final parsed = ReqChangePosReqDataModel().toMyLIST(body['data'], null);
      setState(() => reqData = parsed);
    } catch (e) {
      appDebugLog('loadMyRequests: $e');
    }
  }

  Future<bool> loadDestinations(BuildContext context, void Function(VoidCallback) setState) async {
    final sv = Services()..showLoading = false;
    sv.apiUrl = 'api/requestchange/allname/get';
    try {
      final res = await sv.postData({'name': ''}, context, null);
      if (res['statusCode'] != 200) {
        if (context.mounted) {
          Services().alertOK(context, 'โหลดไม่สำเร็จ', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
        }
        return false;
      }
      final body = json.decode(res['body']);
      if (body['fnsuccess'] != 'true') {
        if (context.mounted) {
          Services().alertOK(
            context,
            'โหลดไม่สำเร็จ',
            body['message']?.toString() ?? 'โหลดรายการปลายทางไม่สำเร็จ',
          );
        }
        return false;
      }
      final list = ReqChangePosAllNameModel().toMyLIST(body['data'], null);
      setState(() {
        allDestinations = list;
        _applyDestFilter();
      });
      return true;
    } catch (e) {
      appDebugLog('loadDestinations: $e');
      if (context.mounted) {
        Services().alertOK(context, 'โหลดไม่สำเร็จ', e.toString());
      }
      return false;
    }
  }

  void setDestTab(String tab, void Function(VoidCallback) setState) {
    setState(() {
      destTab = tab;
      editingController.clear();
      _applyDestFilter();
    });
  }

  void filterDestinations(String query, void Function(VoidCallback) setState) {
    setState(_applyDestFilter);
  }

  void _applyDestFilter() {
    final q = editingController.text.trim().toUpperCase();
    filteredDestinations = allDestinations.where((item) {
      if (item.type != destTab) return false;
      if (q.isEmpty) return true;
      return item.name.toUpperCase().contains(q);
    }).toList();
  }

  bool busy = false;

  Future<String> scanQr(BuildContext context) async {
    try {
      final scanResult = await scanBarcodeOrQrPreferringMock(
        context,
        mockCode: MobileTrainingMocks.tankChangeQr,
        toastLabel: 'ถังขยะ',
        fallbackWhenEmpty: MobileTrainingMocks.tankChangeQr,
      );
      return scanResult?.trim() ?? '';
    } catch (e) {
      if (context.mounted) {
        Services().alertOK(context, 'สแกนไม่สำเร็จ', e.toString());
      }
      return '';
    }
  }

  bool get _demoScanEnabled =>
      MobileAppPolicy.bypassHardwareScan() ||
      MobileAppPolicy.effectiveDemo(null);

  Future<bool> lookupTank(
    BuildContext context,
    void Function(VoidCallback) setState,
    String qrcode,
  ) async {
    if (busy) {
      return false;
    }

    final code = qrcode.trim();
    if (code.isEmpty) {
      if (context.mounted) {
        Services().alertOK(context, 'ระบุถัง', 'กรุณาสแกนหรือพิมพ์คิวอาร์โค้ด');
      }
      return false;
    }

    busy = true;
    final sv = Services()..showLoading = true;
    sv.apiUrl = 'api/requestchange/tank/lookup';
    try {
      final res = await sv.postData({'qrcode': code}, context, null);
      if (!context.mounted) return false;
      if (res['statusCode'] != 200) {
        if (_demoScanEnabled) {
          _applyDemoTank(setState, code);
          return true;
        }
        Services().alertOK(context, 'ค้นหาไม่สำเร็จ', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
        return false;
      }
      final body = json.decode(res['body']);
      final ok = body['fnsuccess'] == true || body['fnsuccess']?.toString() == 'true';
      if (!ok) {
        if (_demoScanEnabled) {
          _applyDemoTank(setState, code);
          return true;
        }
        Services().alertOK(
          context,
          'ไม่พบถัง',
          body['message']?.toString() ?? 'ไม่พบถัง #$code',
        );
        return false;
      }
      final data = body['data'];
      if (data is! List || data.isEmpty) {
        if (_demoScanEnabled) {
          _applyDemoTank(setState, code);
          return true;
        }
        Services().alertOK(context, 'ไม่พบถัง', 'ไม่พบถัง #$code');
        return false;
      }
      final tankModel = ReqChangePosTankModel.fromJson(data.first);
      setState(() {
        tank = tankModel;
        dataType = '';
        dataId = '';
        dataName = '';
        noteController.clear();
        step = 'preview';
      });
      return true;
    } catch (e) {
      appDebugLog('lookupTank: $e');
      if (!context.mounted) return false;
      if (_demoScanEnabled) {
        _applyDemoTank(setState, code);
        return true;
      }
      Services().alertOK(context, 'ค้นหาไม่สำเร็จ', e.toString());
      return false;
    } finally {
      busy = false;
    }
  }

  void _applyDemoTank(void Function(VoidCallback) setState, String code) {
    setState(() {
      tank = ReqChangePosTankModel.demoPlaceholder(code);
      dataType = '';
      dataId = '';
      dataName = '';
      noteController.clear();
      step = 'preview';
    });
  }

  Future<bool> submit(BuildContext context, void Function(VoidCallback) setState) async {
    if (tank == null) {
      Services().alertOK(context, 'ยังไม่พร้อม', 'ยังไม่ได้เลือกถัง');
      return false;
    }
    if (dataId.isEmpty || dataType.isEmpty || dataName.isEmpty) {
      Services().alertOK(context, 'ยังไม่พร้อม', 'โปรดเลือกปลายทาง');
      return false;
    }

    var submitDataId = dataId;
    if (dataType == 'zon') {
      submitDataId = dataId;
    }

    final displayName = reqChangePosSavedDestinationName(dataType, dataName);
    final sv = Services()..showLoading = true;
    sv.apiUrl = 'api/requestchange/data/save';
    final params = {
      'id': '',
      'data_id': submitDataId,
      'data_type': dataType,
      'data_name': displayName,
      'qrcode': tank!.qrcode,
      'note': noteController.text.trim(),
      'inactive': '0',
    };

    try {
      final res = await sv.postData(params, context, null);
      if (!context.mounted) return false;
      if (res['statusCode'] != 200) {
        Services().alertOK(context, 'ส่งไม่สำเร็จ', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
        return false;
      }
      final body = json.decode(res['body']);
      if (body['fnsuccess'] != 'true') {
        Services().alertOK(
          context,
          'ส่งไม่สำเร็จ',
          body['message']?.toString() ?? 'บันทึกไม่สำเร็จ',
        );
        return false;
      }

      final id = body['id']?.toString() ?? '';
      final row = ReqChangePosReqDataModel(
        id: id,
        datatype: dataType,
        dataid: submitDataId,
        dataname: displayName,
        qrcode: tank!.qrcode,
        status: 'pending',
        statusLabel: 'รออนุมัติ',
        note: noteController.text.trim(),
      );
      setState(() {
        reqData.insert(0, row);
        resetWizard();
        step = 'home';
      });
      if (context.mounted) {
        Services().alertOK(context, 'ส่งคำขอแล้ว', 'รอผู้ดูแลระบบอนุมัติ');
      }
      return true;
    } catch (e) {
      appDebugLog('submit: $e');
      if (context.mounted) {
        Services().alertOK(context, 'ส่งไม่สำเร็จ', e.toString());
      }
      return false;
    }
  }

  Future<bool> cancelRequest(
    BuildContext context,
    void Function(VoidCallback) setState,
    ReqChangePosReqDataModel row,
  ) async {
    final sv = Services()..showLoading = true;
    sv.apiUrl = 'api/requestchange/data/save';
    try {
      final res = await sv.postData({
        'id': row.id,
        'data_id': row.dataid,
        'data_type': row.datatype,
        'data_name': row.dataname,
        'qrcode': row.qrcode,
        'inactive': '1',
      }, context, null);
      if (!context.mounted) return false;
      if (res['statusCode'] != 200) {
        Services().alertOK(context, 'ยกเลิกไม่สำเร็จ', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
        return false;
      }
      final body = json.decode(res['body']);
      if (body['fnsuccess'] != 'true') {
        Services().alertOK(
          context,
          'ยกเลิกไม่สำเร็จ',
          body['message']?.toString() ?? 'ยกเลิกไม่สำเร็จ',
        );
        return false;
      }
      setState(() {
        final idx = reqData.indexWhere((e) => e.id == row.id);
        if (idx >= 0) {
          reqData[idx] = ReqChangePosReqDataModel(
            id: row.id,
            datatype: row.datatype,
            dataid: row.dataid,
            dataname: row.dataname,
            qrcode: row.qrcode,
            status: 'cancelled',
            statusLabel: 'ยกเลิก',
            note: row.note,
            rejectReason: row.rejectReason,
          );
        }
      });
      return true;
    } catch (e) {
      if (context.mounted) {
        Services().alertOK(context, 'ยกเลิกไม่สำเร็จ', e.toString());
      }
      return false;
    }
  }

  void resetWizard() {
    tank = null;
    dataType = '';
    dataId = '';
    dataName = '';
    destTab = 'hos';
    noteController.clear();
    manualQrController.clear();
    editingController.clear();
  }

  void selectDestination(ReqChangePosAllNameModel item, void Function(VoidCallback) setState) {
    setState(() {
      dataType = item.type;
      dataId = item.id;
      dataName = item.name;
      step = 'confirm';
    });
  }
}
