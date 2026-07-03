import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_photos_page.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/signature/signature.page.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// Bottom bar: hospital + TES signature entry.
class HosptransectionSignButtons extends StatelessWidget {
  const HosptransectionSignButtons({
    super.key,
    required this.parameters,
    required this.datas,
    required this.resultTransectionEMP,
    required this.onSignatureResult,
  });

  final HospitalsModel parameters;
  final List<HospTransectionModel> datas;
  final ResultTransectionEMP resultTransectionEMP;
  final void Function(ResultTransectionEMP updated, int signCount) onSignatureResult;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: <Widget>[
        const SizedBox(width: 2),
        Expanded(child: _btnHospital(context)),
        const SizedBox(width: 2),
        Expanded(child: _btnTes(context)),
        const SizedBox(width: 2),
      ],
    );
  }

  bool _validateTankCarCount(BuildContext context) {
    if (datas.isEmpty) {
      Services().flushBarAlert(
        context,
        'ผิดพลาด!!!',
        'ไม่พบน้ำหนักมูลฝอยในรายการ!!!',
        10,
        true,
      );
      return false;
    }
    var tankCar = 0;
    for (final row in datas) {
      if (row.moveto == 'car') {
        tankCar++;
      }
    }
    final required = int.parse(parameters.tankhos);
    if (tankCar < required) {
      Services().alertOK(
        context,
        'จำนวนถังขึ้นรถ!!!',
        'จำนวนถังขึ้นรถไม่ถูกต้อง ($tankCar/$required ถัง)!!!',
      );
      return false;
    }
    return true;
  }

  Widget _btnTes(BuildContext context) {
    return TesGradientActionButton(
      label: 'ลายเซ็นต์',
      subtitle: 'พนักงาน TES.GROUP',
      height: 50,
      gradientColors: const [Color(0xFF2962FF), Color(0xFF64B5F6)],
      onPressed: () {
        if (!_validateTankCarCount(context)) return;
        Navigator.of(context)
            .push(
          MaterialPageRoute(
            builder: (_) => SignaturePage(
              parameters: parameters,
              signatueType: 'tes',
              resultTransectionEMP: resultTransectionEMP,
            ),
          ),
        )
            .then((value) {
          if (value is! SignaturePage) return;
          final emp = value.resultTransectionEMP;
          var sign = 0;
          if (emp.tessign != '-') sign++;
          if (emp.hossign != '-') sign++;
          onSignatureResult(emp, sign);
        });
      },
    );
  }

  Widget _btnHospital(BuildContext context) {
    final txnId = int.tryParse(parameters.id) ?? 0;
    final confirmed = resultTransectionEMP.hossign == 'Y' ||
        (resultTransectionEMP.customerConfirmed);
    return TesGradientActionButton(
      label: confirmed ? 'ยืนยันแล้ว' : 'รูป + PIN',
      subtitle: 'ลูกค้ายืนยัน',
      height: 50,
      enabled: !confirmed,
      gradientColors: const [Color(0xFFF57F17), Color(0xFFFDD835)],
      onPressed: () {
        if (!_validateTankCarCount(context)) return;
        if (txnId <= 0) return;
        Navigator.of(context)
            .push(
          MaterialPageRoute(
            builder: (_) => CollectionPhotosPage(
              parameters: parameters,
              transactionId: txnId,
            ),
          ),
        )
            .then((value) {
          if (value == true) {
            resultTransectionEMP.hossign = 'Y';
            resultTransectionEMP.customerConfirmed = true;
            var sign = 0;
            if (resultTransectionEMP.tessign != '-') sign++;
            if (resultTransectionEMP.hossign != '-') sign++;
            onSignatureResult(resultTransectionEMP, sign);
          }
        });
      },
    );
  }
}
