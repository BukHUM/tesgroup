import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';

/// Central policy for mobile gates (GPS, proximity, check-in, scope).
class MobileAppPolicy {
  MobileAppPolicy._();

  static bool isProfileSuper(dynamic userinfo) =>
      MobileSuperUser.isActive(userinfo);

  static bool isTrainingMode(dynamic userinfo) {
    final v = userinfo?['mobile_training_mode'];
    if (v == null) {
      return MobileConfigService.instance.config.userOverrides.trainingMode;
    }
    if (v is bool) return v;
    final s = v.toString().trim().toLowerCase();
    return s == '1' || s == 'true' || s == 'yes';
  }

  /// Global Demo Mode จากหลังบ้าน (`flags.demo_mode_active`)
  static bool isDemoModeActive() =>
      MobileConfigService.instance.config.flags.demoModeActive;

  /// Demo / ฝึกอบรม — ข้ามเงื่อนไขบังคับภาคสนามเพื่อทดสอบ flow
  static bool isDemoOrTraining([dynamic userinfo]) =>
      isDemoModeActive() || isTrainingMode(userinfo);

  /// ข้ามบังคับลงถังครบก่อนเก็บขน
  static bool bypassHospitalUnloadRequirement([dynamic userinfo]) =>
      isDemoOrTraining(userinfo) || isProfileSuper(userinfo);

  static bool _bypassFromConfig(String flagName, dynamic userinfo) {
    // สายงาน: ไม่ขยายรายการเพราะ Demo ทั้งระบบ / ฝึกอบรมรายคน
    // (Super Admin ไม่ถูกกรองฝั่ง API อยู่แล้วผ่าน bypassesMobileEmployeeScope)
    if (flagName == 'work_route_scope') {
      return false;
    }

    if (isDemoOrTraining(userinfo)) {
      return true;
    }

    final flags = MobileConfigService.instance.config.flags;

    // Proximity: backend config only (not Admin auto-bypass).
    if (flagName == 'proximity') {
      return flags.bypassProximity;
    }

    if (isProfileSuper(userinfo)) {
      return true;
    }

    return switch (flagName) {
      'gps' => flags.bypassGps,
      'checkin_gate' => flags.bypassCheckinGate,
      'backlog_gate' => flags.bypassBacklogGate,
      'scheduled_due_gate' => flags.bypassScheduledDueGate,
      _ => false,
    };
  }

  /// ข้ามตรวจระยะ รพ. — demo bypass หรือตั้งค่า「อนุญาตนอกรัศมี รพ.」
  static bool bypassHospitalProximity([dynamic userinfo]) =>
      bypassProximity(userinfo) ||
      MobileConfigService.instance.config.flags.allowOutsideHospitalCheckin;

  static bool allowOutsideHospitalCheckin() =>
      MobileConfigService.instance.config.flags.allowOutsideHospitalCheckin;

  static bool bypassGps([dynamic userinfo]) => _bypassFromConfig('gps', userinfo);

  /// พิกัดจำลองตอนอ่าน GPS — bypass หรือโหมด Demo (กัน emulator ค้างหาตำแหน่ง)
  static bool useSimulatedGpsLocation([dynamic userinfo]) {
    if (bypassGps(userinfo)) {
      return true;
    }
    return isDemoModeActive();
  }

  static bool bypassProximity([dynamic userinfo]) =>
      _bypassFromConfig('proximity', userinfo);

  static bool bypassCheckinGate([dynamic userinfo]) =>
      _bypassFromConfig('checkin_gate', userinfo) ||
      _factoryOpsExemptFromCheckinGate(userinfo);

  static bool factoryOpsRequireEmployeeCheckin() =>
      MobileConfigService.instance.config.flags.factoryOpsRequireEmployeeCheckin;

  static bool _factoryOpsExemptFromCheckinGate(dynamic userinfo) {
    if (!_parseBoolish(userinfo?['is_factory_ops_user'])) {
      return false;
    }
    return !factoryOpsRequireEmployeeCheckin();
  }

  static bool _parseBoolish(dynamic value) {
    if (value is bool) {
      return value;
    }
    final s = value?.toString().trim().toLowerCase() ?? '';
    return s == '1' || s == 'true' || s == 'yes';
  }

  /// พนักงานขับรถ / พนักงานเก็บขน — บังคับสแกนบัตรใหม่ทุกเที่ยวหลังปิดงาน
  static bool requiresTripCheckinGate([dynamic userinfo]) =>
      _parseBoolish(userinfo?['requires_trip_checkin_gate']);

  static bool isFactoryOpsUser(dynamic userinfo) =>
      _parseBoolish(userinfo?['is_factory_ops_user']);

  /// พนักงานโรงกำจัด — ดูรายการเก็บขนแบบ read-only (ยกเว้นแท็บงานค้าง)
  static bool isCollectionMonitorReadOnly(dynamic userinfo) =>
      isFactoryOpsUser(userinfo);

  /// Super Admin / Demo / ฝึก — ดูรายการเก็บขนและพิมพ์สลิปหลังจบขาได้
  static bool allowFinishedCollectionReview([dynamic userinfo]) =>
      isProfileSuper(userinfo) || isDemoOrTraining(userinfo);

  static bool bypassBacklogGate([dynamic userinfo]) =>
      _bypassFromConfig('backlog_gate', userinfo);

  static bool bypassScheduledDueGate([dynamic userinfo]) =>
      _bypassFromConfig('scheduled_due_gate', userinfo);

  /// บังคับเคลียร์งานเก็บขนค้างก่อนเห็นรายการวันนี้ (ตามตั้งค่าหลังบ้าน)
  static bool enforceBacklogGate(dynamic userinfo) {
    if (bypassBacklogGate(userinfo)) {
      return false;
    }
    return MobileConfigService.instance.config.flags.blockTodayWhenBacklogPending;
  }

  /// บังคับเคลียร์งานต้องเข้าตามกำหนดก่อนเห็นรายการวันนี้
  static bool enforceScheduledDueGate(dynamic userinfo) {
    if (bypassScheduledDueGate(userinfo)) {
      return false;
    }
    return MobileConfigService
        .instance
        .config
        .flags
        .blockTodayWhenScheduledDuePending;
  }

  /// ข้ามตรวจ QR ถังกับรายการโรงพยาบาล (กฎการใช้งาน หรือ demo override)
  static bool skipHospitalTankQrCheck() {
    if (isDemoModeActive()) {
      return true;
    }
    final flags = MobileConfigService.instance.config.flags;
    return flags.skipHospitalTankQrCheck || flags.bypassTankQr;
  }

  static bool bypassWorkRouteScope([dynamic userinfo]) =>
      _bypassFromConfig('work_route_scope', userinfo);

  /// โหมดฝึกอบรม — ข้ามกล้องเสมอ · Demo ใช้ติ๊ก `bypass_hardware_scan` จากหลังบ้าน
  static bool bypassHardwareScan([dynamic userinfo]) {
    if (isTrainingMode(userinfo)) {
      return true;
    }
    return MobileConfigService.instance.config.flags.bypassHardwareScan;
  }

  /// โหมดฝึกอบรม — กรอกมือเสมอ · Demo ใช้ติ๊ก `bypass_manual_weight` จากหลังบ้าน
  /// (ปิดติ๊ก = ใช้เครื่องชั่ง Bluetooth)
  static bool useManualWeightEntry([dynamic userinfo]) {
    if (isTrainingMode(userinfo)) {
      return true;
    }
    return MobileConfigService.instance.config.flags.bypassManualWeight;
  }

  /// แสดงข้อความในแอปว่าส่ง/จะส่ง LINE ถึงลูกค้า (เริ่มงาน/เช็คอิน/เช็คเอาท์)
  static bool showLineCustomerNotices() =>
      MobileConfigService.instance.config.flags.showLineCustomerNotices;

  /// Whether the app should block until GPS is enabled.
  static bool shouldEnforceGps(dynamic userinfo) {
    if (bypassGps(userinfo)) {
      return false;
    }
    return MobileConfigService.instance.config.flags.requireGps;
  }

  static double hospitalCheckinRadiusKm() =>
      MobileConfigService.instance.config.flags.hospitalCheckinRadiusKm;

  static int checkinStaleHours() =>
      MobileConfigService.instance.config.flags.checkinStaleHours;

  static String checkinGateMode() =>
      MobileConfigService.instance.config.flags.checkinGateMode;

  static bool effectiveDemo(dynamic userinfo) {
    if (isProfileSuper(userinfo) || isDemoOrTraining(userinfo)) {
      return true;
    }
    return MobileConfigService.instance.config.userOverrides.effectiveDemo;
  }

  static bool isMaintenanceMode() =>
      MobileConfigService.instance.publicConfig.maintenanceEnabled;

  static String maintenanceMessage() {
    if (!isMaintenanceMode()) {
      return '';
    }
    final public = MobileConfigService.instance.publicConfig.maintenanceMessage
        .trim();
    if (public.isNotEmpty) {
      return public;
    }
    final auth = MobileConfigService.instance.config.messages.maintenance.trim();
    if (auth.isNotEmpty) {
      return auth;
    }
    return 'ระบบปิดปรับปรุงชั่วคราว กรุณาลองใหม่ภายหลัง';
  }

  /// ปุ่ม「ทำรายการฉุกเฉิน」บนหน้า login — จาก public config ก่อนเข้าสู่ระบบ
  static bool showLoginEmergencyManual() =>
      MobileConfigService.instance.publicConfig.loginEmergencyEnabled;

  /// คิวรอส่งออฟไลน์ (แบนเนอร์ + เมนู drawer) — ผูกกับโหมดทำรายการฉุกเฉิน
  static bool showOfflinePendingQueue() => showLoginEmergencyManual();

  static bool isMenuEnabled(String menuKey) {
    final features = MobileConfigService.instance.config.features;
    final layout = MobileConfigService.instance.config.homeLayout;
    final global = switch (menuKey) {
      'collection' => features.menuCollection,
      'factory' => features.menuFactory,
      'factory_visit' => features.menuFactoryVisit,
      'transfer_hub' => features.menuTransferHub,
      'transfer_haul' => features.menuTransferHaul,
      'checkin_prepare' => features.menuCheckinPrepare,
      'tank_change' => features.menuTankChange,
      'first_weight' => features.menuFirstWeight,
      'end_of_day' => features.menuEndOfDay,
      _ => true,
    };
    if (!global) {
      return false;
    }
    return layout.isMenuAllowed(menuKey);
  }

  static bool showHomeEmployeeProfile() {
    if (!MobileConfigService.instance.config.features.homeEmployeeProfile) {
      return false;
    }
    return MobileConfigService.instance.config.homeLayout
        .hasWidget('employee_profile');
  }

  static bool showHomeWidget(String widgetKey) =>
      MobileConfigService.instance.config.homeLayout.hasWidget(widgetKey);

  /// จัดการงานเก็บขนค้าง (ยกเลิก/รวมวัน) — จากสิทธิ์บทบาทหลังบ้าน
  static bool canResolveBacklog(dynamic userinfo) {
    if (isProfileSuper(userinfo) || isDemoOrTraining(userinfo)) {
      return true;
    }
    if (isFactoryOpsUser(userinfo)) {
      return true;
    }
    return MobileConfigService.instance.config.userOverrides.canResolveBacklog;
  }

  static bool bypassDeparturePrerequisites(dynamic userinfo) {
    if (isProfileSuper(userinfo) || isDemoOrTraining(userinfo)) {
      return true;
    }
    if (isCollectionMonitorReadOnly(userinfo)) {
      return true;
    }
    return MobileConfigService.instance.config.flags.bypassDeparturePrereqs;
  }

  /// Demo/training may force require_equipment_return off via remote config.
  static bool requireEquipmentReturnBeforeEndDay() {
    final flags = MobileConfigService.instance.config.flags;
    if (flags.bypassEndDayEquipment) {
      return false;
    }
    return flags.requireEquipmentReturnBeforeEndDay;
  }

  static bool forceSignModesNone() =>
      MobileConfigService.instance.config.flags.forceSignModesNone;

  static bool canStartDeparture(dynamic userinfo) {
    if (bypassDeparturePrerequisites(userinfo)) {
      return true;
    }
    return MobileConfigService.instance.config.departurePrerequisites.canDepart;
  }

  static String? departureBlockMessage(dynamic userinfo) {
    if (canStartDeparture(userinfo)) {
      return null;
    }
    final missing = departureMissingItems();
    if (missing.isEmpty) {
      return 'ยังสแกนไม่ครบก่อนเดินทาง — ไปที่หน้า「สแกนบัตรพนักงานและอุปกรณ์」';
    }

    final lines = missing.map((item) => '• ${item.label}').join('\n');

    return 'ก่อนกด「กำลังเดินทาง」ต้องทำให้ครบ:\n\n'
        '$lines\n\n'
        'ไปที่เมนู「สแกนบัตรพนักงานและอุปกรณ์」';
  }

  static List<MobileDepartureMissingItem> departureMissingItems() {
    return MobileConfigService
        .instance
        .config
        .departurePrerequisites
        .missing
        .where((item) => item.label.trim().isNotEmpty)
        .toList();
  }

  /// ข้อความสั้นบนปุ่ม — รายการแรกที่ยังขาด
  static String? departureMissingButtonSubtitle() {
    final missing = departureMissingItems();
    if (missing.isEmpty) {
      return 'ไปหน้าเช็คอินเตรียมงาน';
    }
    if (missing.length == 1) {
      return missing.first.label;
    }
    return 'ขาด ${missing.length} รายการ — แตะดู';
  }
}
