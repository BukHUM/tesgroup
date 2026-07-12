import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';

import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/mobile_training_mocks.dart';
import 'package:flutterapp/utils/qr_scan.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';



class ScanQrEmp extends StatefulWidget {
  final HospitalsModel parameters;
  final dynamic parameters2;
  const ScanQrEmp({super.key, required this.parameters, required this.parameters2});
  @override
  State<ScanQrEmp> createState() => _ScanQrEmpState();
}

class _ScanQrEmpState extends State<ScanQrEmp> {
  String scanResult = 'กำลังเปิดสแกนเนอร์…';
  bool _isSubmitting = false;
  // String _fullName = '';
  // String _checkin = '';
  // String _qrcode = '';

  @override
  void initState() {
    scanQr();
    super.initState();
  }

  String _mockForDtGroup(String dtgroup) {
    if (dtgroup == 'car_no') {
      return MobileTrainingMocks.defaultCarQr;
    }
    if (dtgroup == 'driver' || dtgroup == 'worker') {
      return MobileTrainingMocks.employeeQr(null);
    }
    return MobileTrainingMocks.weighBinQr;
  }

  Future scanQr() async {
    try {
      final dtgroup = widget.parameters2['dt_group']?.toString() ?? '';
      final mock = _mockForDtGroup(dtgroup);
      final result = await scanBarcodeOrQrPreferringMock(
        context,
        mockCode: mock,
        toastLabel: dtgroup == 'car_no' ? 'รถ' : 'บัตรพนักงาน',
        fallbackWhenEmpty: mock,
      );
      if (!mounted) return;
      var qrcode = result ?? '';
      appDebugLog(">>>>>>>>>>>>> scan: $qrcode");
      if (qrcode == '' &&
          Services().runOnMobliePhone == true &&
          !MobileAppPolicy.bypassHardwareScan()) {
        Navigator.pop(context, null);
        return false;
      }
      setState(() => scanResult = 'กำลังตรวจสอบ: $qrcode');
      checkQrCode(qrcode);
    } catch (e) {
      setState(() {
        scanResult = 'Unknown error: $e';
      });
    }
  }

  Future<void> checkQrCode(String qrcode) async {
    if (_isSubmitting) return;
    setState(() {
      _isSubmitting = true;
      scanResult = 'กำลังตรวจสอบ: $qrcode';
    });
    try {
      final pos = await GeoLocateServices().getPositionAndAddress();
      if (!mounted) return;
      final latitude = pos.position!.latitude.toString();
      final longitude = pos.position!.longitude.toString();
      final chkaddress = pos.fullAddress;

      final sv = Services();
      sv.showLoading = false;
      var dtgroup = widget.parameters2['dt_group'].toString();
      final transectionid = widget.parameters2['transection_id'].toString();
      if (Services().runOnMobliePhone == false) {
        if (dtgroup == 'car_no') {
          qrcode = '03-0000001';
        }
        if (dtgroup == 'driver' || dtgroup == 'worker') {
          qrcode = '02-0000001';
        }
      }
      final param = {
        'qrcode': qrcode,
        'dt_group': dtgroup,
        'transection_id': transectionid,
        'latitude': latitude,
        'longitude': longitude,
        'chk_address': chkaddress,
      };
      sv.apiUrl = 'api/addEmployeeToTransection';
      final res = await sv.postData(param, context, null);
      if (!mounted) return;
      Navigator.pop(context, res);
    } catch (onError) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
        scanResult = 'เกิดข้อผิดพลาด — กดกลับเพื่อลองใหม่';
      });
      await showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Error in DateTime Server!!!'),
          content: Text(onError.toString()),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('OK'),
            ),
          ],
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'สแกนบัตรพนักงาน',
      onRefresh: () async => setState(() {}),
      body: TesScrollableForRefresh(
        padding: const EdgeInsets.all(16),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
                if (_isSubmitting) ...[
                  const SizedBox(
                    width: 28,
                    height: 28,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  ),
                  const SizedBox(height: 16),
                ],
                Text(
                  scanResult,
                  textAlign: TextAlign.center,
                  style: AppTheme.prompt(fontSize: 16),
                ),
                const SizedBox(height: 24),
                btnOK(),
              ],
            ),
      ),
    );
  }

  Widget btnOK() {
    return SizedBox(
      width: 280,
      child: FilledButton(
        onPressed: () => Navigator.pop(context),
        child: const Text('กลับ'),
      ),
    );
  }


}
