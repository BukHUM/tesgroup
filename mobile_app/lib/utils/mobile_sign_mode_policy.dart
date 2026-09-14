import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

enum SignSection { tes, customer, fac }

class MobileSignModePolicy {
  MobileSignModePolicy._();

  static MobileSignModes get _modes =>
      MobileConfigService.instance.config.signModes;

  static String modeFor(SignSection section, {ResultTransectionEMP? emp}) {
    if (MobileAppPolicy.forceSignModesNone()) {
      return MobileSignModes.modeNone;
    }
    if (section == SignSection.customer) {
      return customerModeFor(emp);
    }
    final modes = _modes;
    return switch (section) {
      SignSection.tes => modes.tes,
      SignSection.fac => modes.fac,
      SignSection.customer => modes.customer,
    };
  }

  static String customerModeFor(ResultTransectionEMP? emp) {
    if (MobileAppPolicy.forceSignModesNone()) {
      return MobileSignModes.modeNone;
    }
    final override = emp?.customerSignMode.trim() ?? '';
    if (override.isNotEmpty) {
      return override;
    }
    return _modes.customer;
  }

  static bool requiresSignaturePad(
    SignSection section, {
    ResultTransectionEMP? emp,
  }) =>
      modeFor(section, emp: emp) == MobileSignModes.modeSignature;

  static bool requiresPin(SignSection section, {ResultTransectionEMP? emp}) =>
      modeFor(section, emp: emp) == MobileSignModes.modePin;

  static bool isAutoConfirm(SignSection section, {ResultTransectionEMP? emp}) =>
      modeFor(section, emp: emp) == MobileSignModes.modeNone;

  static bool customerStepComplete(ResultTransectionEMP emp) {
    if (emp.customerConfirmed || emp.portalDeferred) {
      return true;
    }
    final hos = emp.hossign.trim();
    return hos == 'Y' || (hos.isNotEmpty && hos != '-');
  }

  static bool tesStepComplete(ResultTransectionEMP emp) {
    final t = emp.tessign.trim();
    return t.isNotEmpty && t != '-';
  }

  static bool facStepComplete(ResultTransectionEMP emp) {
    final f = emp.facsign.trim();
    if (f.isNotEmpty && f != '-') {
      return true;
    }
    return false;
  }

  static String customerActionLabel({
    required bool complete,
    ResultTransectionEMP? emp,
    String? customerSignMode,
  }) {
    if (complete) {
      if (emp != null && emp.portalDeferred && !emp.customerConfirmed) {
        return 'รอพอร์ทัล';
      }
      return 'ยืนยันแล้ว';
    }
    final mode = customerSignMode?.trim().isNotEmpty == true
        ? customerSignMode!.trim()
        : customerModeFor(emp);
    return switch (mode) {
      MobileSignModes.modeSignature => 'ลงชื่อ รพ.',
      MobileSignModes.modeNone => 'ยืนยันลูกค้า',
      _ => 'ลูกค้า PIN',
    };
  }

  static String tesActionLabel({required bool complete}) {
    if (complete) return 'TES แล้ว';
    return isAutoConfirm(SignSection.tes)
        ? 'ยืนยัน TES'
        : 'ลายเซ็น TES';
  }

  static String facActionLabel({required bool complete}) {
    if (complete) return 'ยืนยันแล้ว';
    return isAutoConfirm(SignSection.fac)
        ? 'ยืนยันโรงกำจัด'
        : 'ลงลายเซ็น';
  }
}
