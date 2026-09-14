import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/signature/signature.page.dart';
import 'package:flutterapp/collection/customer_confirm_page.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';
import 'package:flutterapp/utils/services.dart';

/// Routes customer / TES / factory confirmation based on remote sign modes.
class SignConfirmFlow {
  SignConfirmFlow({CollectionFlowApi? api})
      : _api = api ?? CollectionFlowApi();

  final CollectionFlowApi _api;

  Future<bool> openCustomerConfirm(
    BuildContext context, {
    required HospitalsModel parameters,
    required int transactionId,
    ResultTransectionEMP? emp,
    String? customerSignMode,
  }) async {
    final mode = customerSignMode?.trim().isNotEmpty == true
        ? customerSignMode!.trim()
        : MobileSignModePolicy.customerModeFor(emp);

    if (mode == MobileSignModes.modePin) {
      final ok = await Navigator.of(context).push<bool>(
        MaterialPageRoute(
          builder: (_) => CustomerConfirmPage(
            parameters: parameters,
            transactionId: transactionId,
          ),
        ),
      );
      return ok == true;
    }

    if (mode == MobileSignModes.modeSignature) {
      final pinOk = await Navigator.of(context).push<bool>(
        MaterialPageRoute(
          builder: (_) => CustomerConfirmPage(
            parameters: parameters,
            transactionId: transactionId,
            purpose: CustomerConfirmPurpose.unlockSignature,
          ),
        ),
      );
      if (pinOk != true || !context.mounted) {
        return false;
      }

      // ยืนยันพอร์ทัลแล้ว หรือ mark ยืนยันทีหลังแล้ว — ไม่ต้องเปิดแผ่นเซ็น
      if (await _isCustomerStepDoneWithoutSignature(transactionId)) {
        return true;
      }
      if (!context.mounted) {
        return false;
      }

      final value = await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => SignaturePage(
            parameters: parameters,
            signatueType: 'hos',
            resultTransectionEMP: emp ?? ResultTransectionEMP(),
          ),
        ),
      );
      return value is SignaturePage;
    }

    return _autoConfirmCustomer(context, transactionId);
  }

  Future<bool> _isCustomerStepDoneWithoutSignature(int transactionId) async {
    try {
      final envelope = await _api.fetchStatus(transactionId);
      if (!envelope.success) return false;
      final data = envelope.data;
      if (data is! Map) return false;
      return data['confirmed'] == true || data['portal_deferred'] == true;
    } catch (_) {
      return false;
    }
  }

  Future<bool> openTesConfirm(
    BuildContext context, {
    required HospitalsModel parameters,
    required ResultTransectionEMP emp,
  }) async {
    final txnId = int.tryParse(parameters.id) ?? 0;
    if (txnId <= 0) return false;

    if (MobileSignModePolicy.requiresSignaturePad(SignSection.tes)) {
      final value = await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => SignaturePage(
            parameters: parameters,
            signatueType: 'tes',
            resultTransectionEMP: emp,
          ),
        ),
      );
      return value is SignaturePage;
    }

    return _autoConfirmSignature(context, txnId, 'tes');
  }

  Future<bool> openFacConfirm(
    BuildContext context, {
    required HospitalsModel parameters,
    required ResultTransectionEMP emp,
  }) async {
    final txnId = int.tryParse(parameters.id) ?? 0;
    if (txnId <= 0) return false;

    if (MobileSignModePolicy.requiresSignaturePad(SignSection.fac)) {
      final value = await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => SignaturePage(
            parameters: parameters,
            signatueType: 'fac',
            resultTransectionEMP: emp,
          ),
        ),
      );
      return value is SignaturePage;
    }

    return _autoConfirmSignature(context, txnId, 'fac');
  }

  Future<bool> _autoConfirmCustomer(
    BuildContext context,
    int transactionId,
  ) async {
    try {
      final envelope = await _api.confirmCustomerAuto(transactionId);
      if (!envelope.success) {
        if (context.mounted) {
          await Services().alertOK(
            context,
            'ยืนยันไม่สำเร็จ',
            envelope.message.isNotEmpty
                ? envelope.message
                : 'ไม่สามารถยืนยันลูกค้าได้',
          );
        }
        return false;
      }
      if (context.mounted) {
        Services().flushBarAlert(
          context,
          'ยืนยันแล้ว',
          'บันทึกผู้ใช้ที่ login แทนการลงชื่อลูกค้า',
          4,
          false,
        );
      }
      return true;
    } catch (e) {
      if (context.mounted) {
        await Services().alertOK(context, 'ข้อผิดพลาด', e.toString());
      }
      return false;
    }
  }

  Future<bool> _autoConfirmSignature(
    BuildContext context,
    int transactionId,
    String signType,
  ) async {
    try {
      final envelope = await _api.autoConfirmSignature(
        transactionId,
        signType: signType,
      );
      if (!envelope.success) {
        if (context.mounted) {
          await Services().alertOK(
            context,
            'ยืนยันไม่สำเร็จ',
            envelope.message.isNotEmpty
                ? envelope.message
                : 'ไม่สามารถยืนยันได้',
          );
        }
        return false;
      }
      if (context.mounted) {
        Services().flushBarAlert(
          context,
          'ยืนยันแล้ว',
          'บันทึกผู้ใช้ที่ login แทนการลงลายเซ็น',
          4,
          false,
        );
      }
      return true;
    } catch (e) {
      if (context.mounted) {
        await Services().alertOK(context, 'ข้อผิดพลาด', e.toString());
      }
      return false;
    }
  }
}
