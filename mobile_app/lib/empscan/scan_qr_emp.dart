import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';

import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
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
  String scanResult = "...";
  // String _fullName = '';
  // String _checkin = '';
  // String _qrcode = '';

  @override
  void initState() {
    scanQr();
    super.initState();
  }

  Future scanQr() async {
    try {
      final result = await scanBarcodeOrQr(context);
      if (!mounted) return;
      var qrcode = result ?? '';
      appDebugLog(">>>>>>>>>>>>> scan: $qrcode");
      if (qrcode=='' && Services().runOnMobliePhone==true){
        Navigator.pop(context,null);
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

  void checkQrCode(String qrcode) async {
    ProgressDialog pr; // = new ProgressDialog();
    pr = ProgressDialog(context, type: ProgressDialogType.plain, isDismissible: true, showLogs: true);
    try {
      await pr.show();
    } catch (_) {
      // ProgressDialog may fail if context invalid.
    }
    if (!mounted) return;
    PositionAndAddress pos = await GeoLocateServices().getPositionAndAddress();
    if (!mounted) return;
    String latitude = pos.position!.latitude.toString();
    String longitude = pos.position!.longitude.toString();
    String chkaddress = pos.fullAddress;

    Services sv = Services();
    String dtgroup = widget.parameters2['dt_group'].toString();
    String transectionid =  widget.parameters2['transection_id'].toString();
    if(Services().runOnMobliePhone==false){
      if(dtgroup=='car_no'){qrcode='03-0000001';}
      if(dtgroup=='driver'){qrcode='02-0000001';}
      if(dtgroup=='worker'){qrcode='02-0000001';}
    }
    var param = {"qrcode": qrcode, "dt_group": dtgroup, "transection_id": transectionid,"latitude":latitude,"longitude":longitude,"chk_address":chkaddress};
    sv.apiUrl = 'api/addEmployeeToTransection';
    sv.postData(param,context,null)
    .then((res) {
      if (!mounted) return;
      pr.hide();
      //appDebugLog('checkQrcode: '+ res.toString());
      Navigator.pop(context,res);
    })
    .catchError((onError) {
      if (!mounted) return;
      pr.hide();
      showDialog(
        context: context,
        builder: (context) => AlertDialog(
          title: Text('Error in DateTime Server!!!'),
          content: Text(onError.toString()),
          actions: <Widget>[
            TextButton(
              onPressed: () => Navigator.of(context).pop(true),
              child: Text('OK'),
            ),
          ],
        ),
      );
    });
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'สแกนบัตรพนักงาน',
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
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
