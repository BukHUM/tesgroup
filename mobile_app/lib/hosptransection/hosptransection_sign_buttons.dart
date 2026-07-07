import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_photos_page.dart';
import 'package:flutterapp/collection/sign_confirm_flow.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';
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
    final complete = MobileSignModePolicy.tesStepComplete(resultTransectionEMP);
    final flow = SignConfirmFlow();
    return TesGradientActionButton(
      label: MobileSignModePolicy.tesActionLabel(complete: complete),
      subtitle: 'พนักงาน TES.GROUP',
      height: 50,
      enabled: !complete,
      gradientColors: const [Color(0xFF2962FF), Color(0xFF64B5F6)],
      onPressed: () async {
        if (!_validateTankCarCount(context)) return;
        final ok = await flow.openTesConfirm(
          context,
          parameters: parameters,
          emp: resultTransectionEMP,
        );
        if (!context.mounted || !ok) return;
        var sign = 0;
        if (resultTransectionEMP.tessign != '-') sign++;
        if (resultTransectionEMP.hossign != '-') sign++;
        onSignatureResult(resultTransectionEMP, sign);
      },
    );
  }

  Widget _btnHospital(BuildContext context) {
    final txnId = int.tryParse(parameters.id) ?? 0;
    final confirmed = MobileSignModePolicy.customerStepComplete(resultTransectionEMP);
    final flow = SignConfirmFlow();
    return TesGradientActionButton(
      label: MobileSignModePolicy.customerActionLabel(
        complete: confirmed,
        emp: resultTransectionEMP,
      ),
      subtitle: 'ลูกค้ายืนยัน',
      height: 50,
      enabled: !confirmed,
      gradientColors: const [Color(0xFFF57F17), Color(0xFFFDD835)],
      onPressed: () async {
        if (!_validateTankCarCount(context)) return;
        if (txnId <= 0) return;

        if (MobileSignModePolicy.requiresPin(
              SignSection.customer,
              emp: resultTransectionEMP,
            ) ||
            MobileSignModePolicy.requiresSignaturePad(
              SignSection.customer,
              emp: resultTransectionEMP,
            )) {
          final value = await Navigator.of(context).push(
            MaterialPageRoute(
              builder: (_) => CollectionPhotosPage(
                parameters: parameters,
                transactionId: txnId,
              ),
            ),
          );
          if (value == true) {
            resultTransectionEMP.hossign = 'Y';
            resultTransectionEMP.customerConfirmed = true;
            var sign = 0;
            if (resultTransectionEMP.tessign != '-') sign++;
            if (resultTransectionEMP.hossign != '-') sign++;
            onSignatureResult(resultTransectionEMP, sign);
          }
          return;
        }

        final ok = await flow.openCustomerConfirm(
          context,
          parameters: parameters,
          transactionId: txnId,
          emp: resultTransectionEMP,
        );
        if (!context.mounted || !ok) return;
        resultTransectionEMP.hossign = 'Y';
        resultTransectionEMP.customerConfirmed = true;
        var sign = 0;
        if (resultTransectionEMP.tessign != '-') sign++;
        if (resultTransectionEMP.hossign != '-') sign++;
        onSignatureResult(resultTransectionEMP, sign);
      },
    );
  }
}
