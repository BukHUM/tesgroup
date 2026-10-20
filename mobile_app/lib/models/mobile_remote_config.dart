/// Remote mobile config from `GET /api/mobile/config`.
class MobileRemoteConfig {
  const MobileRemoteConfig({
    required this.configVersion,
    required this.flags,
    required this.features,
    required this.messages,
    required this.userOverrides,
    required this.homeLayout,
    required this.departurePrerequisites,
    required this.signModes,
  });

  final int configVersion;
  final MobileRemoteConfigFlags flags;
  final MobileRemoteConfigFeatures features;
  final MobileRemoteConfigMessages messages;
  final MobileRemoteConfigUserOverrides userOverrides;
  final MobileHomeLayout homeLayout;
  final MobileDeparturePrerequisites departurePrerequisites;
  final MobileSignModes signModes;

  factory MobileRemoteConfig.defaults() {
    return MobileRemoteConfig(
      configVersion: 0,
      flags: MobileRemoteConfigFlags.defaults(),
      features: MobileRemoteConfigFeatures.defaults(),
      messages: MobileRemoteConfigMessages.defaults(),
      userOverrides: MobileRemoteConfigUserOverrides.defaults(),
      homeLayout: MobileHomeLayout.defaults(),
      departurePrerequisites: MobileDeparturePrerequisites.defaults(),
      signModes: MobileSignModes.defaults(),
    );
  }

  factory MobileRemoteConfig.fromJson(Map<String, dynamic> json) {
    final flagsRaw = json['flags'];
    final featuresRaw = json['features'];
    final messagesRaw = json['messages'];
    final overridesRaw = json['user_overrides'];
    final homeLayoutRaw = json['home_layout'];
    final departureRaw = json['departure_prerequisites'];
    final signModesRaw = json['sign_modes'];

    return MobileRemoteConfig(
      configVersion: _parseInt(json['config_version'], 0),
      flags: flagsRaw is Map
          ? MobileRemoteConfigFlags.fromJson(
              Map<String, dynamic>.from(flagsRaw),
            )
          : MobileRemoteConfigFlags.defaults(),
      features: featuresRaw is Map
          ? MobileRemoteConfigFeatures.fromJson(
              Map<String, dynamic>.from(featuresRaw),
            )
          : MobileRemoteConfigFeatures.defaults(),
      messages: messagesRaw is Map
          ? MobileRemoteConfigMessages.fromJson(
              Map<String, dynamic>.from(messagesRaw),
            )
          : MobileRemoteConfigMessages.defaults(),
      userOverrides: overridesRaw is Map
          ? MobileRemoteConfigUserOverrides.fromJson(
              Map<String, dynamic>.from(overridesRaw),
            )
          : MobileRemoteConfigUserOverrides.defaults(),
      homeLayout: homeLayoutRaw is Map
          ? MobileHomeLayout.fromJson(
              Map<String, dynamic>.from(homeLayoutRaw),
            )
          : MobileHomeLayout.defaults(),
      departurePrerequisites: departureRaw is Map
          ? MobileDeparturePrerequisites.fromJson(
              Map<String, dynamic>.from(departureRaw),
            )
          : MobileDeparturePrerequisites.defaults(),
      signModes: signModesRaw is Map
          ? MobileSignModes.fromJson(
              Map<String, dynamic>.from(signModesRaw),
            )
          : MobileSignModes.defaults(),
    );
  }

  Map<String, dynamic> toJson() => {
        'config_version': configVersion,
        'flags': flags.toJson(),
        'features': features.toJson(),
        'messages': messages.toJson(),
        'user_overrides': userOverrides.toJson(),
        'home_layout': homeLayout.toJson(),
        'departure_prerequisites': departurePrerequisites.toJson(),
        'sign_modes': signModes.toJson(),
      };

  /// Banner visibility follows backend `show_environment_banner` only.
  /// Unchecking "แสดง banner บนแอป" must hide it even when demo/training/admin is active.
  bool get shouldShowBanner {
    if (!flags.showEnvironmentBanner) {
      return false;
    }
    return bannerText.isNotEmpty;
  }

  String get bannerText {
    if (!flags.showEnvironmentBanner) {
      return '';
    }
    final text = messages.environmentBanner.trim();
    if (text.isNotEmpty) {
      return text;
    }
    return 'โหมดทดสอบ';
  }
}

class MobileRemoteConfigFlags {
  const MobileRemoteConfigFlags({
    required this.demoModeActive,
    required this.maintenanceEnabled,
    required this.requireGps,
    required this.hospitalCheckinRadiusKm,
    required this.factoryCheckinRadiusKm,
    required this.checkinStaleHours,
    required this.checkinGateMode,
    required this.showEnvironmentBanner,
    required this.bypassGps,
    required this.bypassProximity,
    required this.allowOutsideFactoryCheckin,
    this.allowOutsideHospitalCheckin = false,
    required this.showAllStartWorkFactories,
    required this.bypassCheckinGate,
    required this.bypassBacklogGate,
    required this.bypassScheduledDueGate,
    required this.bypassWorkRouteScope,
    required this.blockTodayWhenBacklogPending,
    required this.blockTodayWhenScheduledDuePending,
    required this.skipHospitalTankQrCheck,
    required this.requireEquipmentReturnBeforeEndDay,
    required this.showCheckinPrepareFactorySelector,
    required this.clientLoggingEnabled,
    this.showLineCustomerNotices = false,
    this.bypassHardwareScan = false,
    this.bypassManualWeight = false,
    this.bypassDeparturePrereqs = false,
    this.bypassTankQr = false,
    this.forceSignModesNone = false,
    this.bypassEndDayEquipment = false,
    this.factoryOpsRequireEmployeeCheckin = false,
  });

  final bool demoModeActive;
  final bool maintenanceEnabled;
  final bool requireGps;
  final double hospitalCheckinRadiusKm;
  final double factoryCheckinRadiusKm;
  final int checkinStaleHours;
  final String checkinGateMode;
  final bool showEnvironmentBanner;
  final bool bypassGps;
  final bool bypassProximity;
  final bool allowOutsideFactoryCheckin;
  final bool allowOutsideHospitalCheckin;
  final bool showAllStartWorkFactories;
  final bool bypassCheckinGate;
  final bool bypassBacklogGate;
  final bool bypassScheduledDueGate;
  final bool bypassWorkRouteScope;
  final bool blockTodayWhenBacklogPending;
  final bool blockTodayWhenScheduledDuePending;
  final bool skipHospitalTankQrCheck;
  final bool requireEquipmentReturnBeforeEndDay;
  final bool showCheckinPrepareFactorySelector;
  final bool clientLoggingEnabled;
  final bool showLineCustomerNotices;
  final bool bypassHardwareScan;
  final bool bypassManualWeight;
  final bool bypassDeparturePrereqs;
  final bool bypassTankQr;
  final bool forceSignModesNone;
  final bool bypassEndDayEquipment;
  final bool factoryOpsRequireEmployeeCheckin;

  factory MobileRemoteConfigFlags.defaults() {
    return const MobileRemoteConfigFlags(
      demoModeActive: false,
      maintenanceEnabled: false,
      requireGps: true,
      hospitalCheckinRadiusKm: 1.0,
      factoryCheckinRadiusKm: 1.0,
      checkinStaleHours: 15,
      checkinGateMode: 'last_active_hours',
      showEnvironmentBanner: false,
      bypassGps: false,
      bypassProximity: false,
      allowOutsideFactoryCheckin: false,
      allowOutsideHospitalCheckin: false,
      showAllStartWorkFactories: false,
      bypassCheckinGate: false,
      bypassBacklogGate: false,
      bypassScheduledDueGate: false,
      bypassWorkRouteScope: false,
      blockTodayWhenBacklogPending: true,
      blockTodayWhenScheduledDuePending: true,
      skipHospitalTankQrCheck: false,
      requireEquipmentReturnBeforeEndDay: false,
      showCheckinPrepareFactorySelector: true,
      clientLoggingEnabled: true,
      showLineCustomerNotices: false,
    );
  }

  factory MobileRemoteConfigFlags.fromJson(Map<String, dynamic> json) {
    return MobileRemoteConfigFlags(
      demoModeActive: _parseBool(json['demo_mode_active']),
      maintenanceEnabled: _parseBool(json['maintenance_enabled']),
      requireGps: _parseBool(json['require_gps'], defaultValue: true),
      hospitalCheckinRadiusKm:
          _parseDouble(json['hospital_checkin_radius_km'], 1.0),
      factoryCheckinRadiusKm:
          _parseDouble(json['factory_checkin_radius_km'], 1.0),
      checkinStaleHours: _parseInt(json['checkin_stale_hours'], 15),
      checkinGateMode: _parseCheckinGateMode(json['checkin_gate_mode']),
      factoryOpsRequireEmployeeCheckin: _parseBool(
        json['factory_ops_require_employee_checkin'],
      ),
      showEnvironmentBanner: _parseBool(json['show_environment_banner']),
      bypassGps: _parseBool(json['bypass_gps']),
      bypassProximity: _parseBool(json['bypass_proximity']),
      allowOutsideFactoryCheckin: _parseBool(
        json['allow_outside_factory_checkin'],
        defaultValue: _parseBool(json['bypass_proximity']),
      ),
      allowOutsideHospitalCheckin: _parseBool(
        json['allow_outside_hospital_checkin'],
      ),
      showAllStartWorkFactories: _parseBool(
        json['show_all_start_work_factories'],
      ),
      bypassCheckinGate: _parseBool(json['bypass_checkin_gate']),
      bypassBacklogGate: _parseBool(json['bypass_backlog_gate']),
      bypassScheduledDueGate: _parseBool(json['bypass_scheduled_due_gate']),
      bypassWorkRouteScope: _parseBool(json['bypass_work_route_scope']),
      blockTodayWhenBacklogPending: _parseBool(
        json['block_today_when_backlog_pending'],
        defaultValue: true,
      ),
      blockTodayWhenScheduledDuePending: _parseBool(
        json['block_today_when_scheduled_due_pending'],
        defaultValue: true,
      ),
      skipHospitalTankQrCheck: _parseBool(
        json['skip_hospital_tank_qr_check'],
      ),
      requireEquipmentReturnBeforeEndDay: _parseBool(
        json['require_equipment_return_before_end_day'],
      ),
      showCheckinPrepareFactorySelector: _parseBool(
        json['show_checkin_prepare_factory_selector'],
        defaultValue: true,
      ),
      clientLoggingEnabled: _parseBool(
        json['client_logging_enabled'],
        defaultValue: true,
      ),
      showLineCustomerNotices: _parseBool(
        json['show_line_customer_notices'],
      ),
      bypassHardwareScan: _parseBool(json['bypass_hardware_scan']),
      bypassManualWeight: _parseBool(json['bypass_manual_weight']),
      bypassDeparturePrereqs: _parseBool(json['bypass_departure_prereqs']),
      bypassTankQr: _parseBool(json['bypass_tank_qr']),
      forceSignModesNone: _parseBool(json['force_sign_modes_none']),
      bypassEndDayEquipment: _parseBool(json['bypass_end_day_equipment']),
    );
  }

  Map<String, dynamic> toJson() => {
        'demo_mode_active': demoModeActive,
        'maintenance_enabled': maintenanceEnabled,
        'require_gps': requireGps,
        'hospital_checkin_radius_km': hospitalCheckinRadiusKm,
        'factory_checkin_radius_km': factoryCheckinRadiusKm,
        'checkin_stale_hours': checkinStaleHours,
        'checkin_gate_mode': checkinGateMode,
        'factory_ops_require_employee_checkin':
            factoryOpsRequireEmployeeCheckin,
        'show_environment_banner': showEnvironmentBanner,
        'bypass_gps': bypassGps,
        'bypass_proximity': bypassProximity,
        'allow_outside_factory_checkin': allowOutsideFactoryCheckin,
        'allow_outside_hospital_checkin': allowOutsideHospitalCheckin,
        'show_all_start_work_factories': showAllStartWorkFactories,
        'bypass_checkin_gate': bypassCheckinGate,
        'bypass_backlog_gate': bypassBacklogGate,
        'bypass_scheduled_due_gate': bypassScheduledDueGate,
        'bypass_work_route_scope': bypassWorkRouteScope,
        'block_today_when_backlog_pending': blockTodayWhenBacklogPending,
        'block_today_when_scheduled_due_pending':
            blockTodayWhenScheduledDuePending,
        'skip_hospital_tank_qr_check': skipHospitalTankQrCheck,
        'require_equipment_return_before_end_day':
            requireEquipmentReturnBeforeEndDay,
        'show_checkin_prepare_factory_selector':
            showCheckinPrepareFactorySelector,
        'client_logging_enabled': clientLoggingEnabled,
        'show_line_customer_notices': showLineCustomerNotices,
        'bypass_hardware_scan': bypassHardwareScan,
        'bypass_manual_weight': bypassManualWeight,
        'bypass_departure_prereqs': bypassDeparturePrereqs,
        'bypass_tank_qr': bypassTankQr,
        'force_sign_modes_none': forceSignModesNone,
        'bypass_end_day_equipment': bypassEndDayEquipment,
      };
}

class MobileRemoteConfigMessages {
  const MobileRemoteConfigMessages({
    required this.environmentBanner,
    required this.maintenance,
  });

  final String environmentBanner;
  final String maintenance;

  factory MobileRemoteConfigMessages.defaults() {
    return const MobileRemoteConfigMessages(
      environmentBanner: '',
      maintenance: '',
    );
  }

  factory MobileRemoteConfigMessages.fromJson(Map<String, dynamic> json) {
    return MobileRemoteConfigMessages(
      environmentBanner: json['environment_banner']?.toString() ?? '',
      maintenance: json['maintenance']?.toString() ?? '',
    );
  }

  Map<String, dynamic> toJson() => {
        'environment_banner': environmentBanner,
        'maintenance': maintenance,
      };
}

class MobileRemoteConfigFeatures {
  const MobileRemoteConfigFeatures({
    required this.menuCollection,
    required this.menuFactory,
    required this.menuFactoryVisit,
    required this.menuTransferHub,
    required this.menuTransferHaul,
    required this.menuCheckinPrepare,
    required this.menuTankChange,
    required this.menuFirstWeight,
    required this.menuEndOfDay,
    required this.homeEmployeeProfile,
  });

  final bool menuCollection;
  final bool menuFactory;
  final bool menuFactoryVisit;
  final bool menuTransferHub;
  final bool menuTransferHaul;
  final bool menuCheckinPrepare;
  final bool menuTankChange;
  final bool menuFirstWeight;
  final bool menuEndOfDay;
  final bool homeEmployeeProfile;

  factory MobileRemoteConfigFeatures.defaults() {
    return const MobileRemoteConfigFeatures(
      menuCollection: true,
      menuFactory: true,
      menuFactoryVisit: true,
      menuTransferHub: true,
      menuTransferHaul: true,
      menuCheckinPrepare: true,
      menuTankChange: true,
      menuFirstWeight: true,
      menuEndOfDay: true,
      homeEmployeeProfile: true,
    );
  }

  factory MobileRemoteConfigFeatures.fromJson(Map<String, dynamic> json) {
    return MobileRemoteConfigFeatures(
      menuCollection: _parseBool(json['menu_collection'], defaultValue: true),
      menuFactory: _parseBool(json['menu_factory'], defaultValue: true),
      menuFactoryVisit:
          _parseBool(json['menu_factory_visit'], defaultValue: true),
      menuTransferHub:
          _parseBool(json['menu_transfer_hub'], defaultValue: true),
      menuTransferHaul:
          _parseBool(json['menu_transfer_haul'], defaultValue: true),
      menuCheckinPrepare:
          _parseBool(json['menu_checkin_prepare'], defaultValue: true),
      menuTankChange: _parseBool(json['menu_tank_change'], defaultValue: true),
      menuFirstWeight:
          _parseBool(json['menu_first_weight'], defaultValue: true),
      menuEndOfDay: _parseBool(json['menu_end_of_day'], defaultValue: true),
      homeEmployeeProfile:
          _parseBool(json['home_employee_profile'], defaultValue: true),
    );
  }

  Map<String, dynamic> toJson() => {
        'menu_collection': menuCollection,
        'menu_factory': menuFactory,
        'menu_factory_visit': menuFactoryVisit,
        'menu_transfer_hub': menuTransferHub,
        'menu_transfer_haul': menuTransferHaul,
        'menu_checkin_prepare': menuCheckinPrepare,
        'menu_tank_change': menuTankChange,
        'menu_first_weight': menuFirstWeight,
        'menu_end_of_day': menuEndOfDay,
        'home_employee_profile': homeEmployeeProfile,
      };
}

class MobileHomeLayout {
  const MobileHomeLayout({
    required this.code,
    required this.name,
    required this.widgets,
    required this.menus,
  });

  final String code;
  final String name;
  final List<String> widgets;
  final Map<String, bool> menus;

  factory MobileHomeLayout.defaults() {
    return MobileHomeLayout(
      code: 'default',
      name: 'แดชบอร์ดทั่วไป',
      widgets: const [
        'server_clock',
        'employee_profile',
        'collection_stats',
        'menu_tiles',
      ],
      menus: const {
        'collection': true,
        'factory': true,
        'factory_visit': true,
        'transfer_hub': true,
        'transfer_haul': true,
        'checkin_prepare': true,
        'tank_change': true,
        'first_weight': true,
        'end_of_day': true,
      },
    );
  }

  factory MobileHomeLayout.fromJson(Map<String, dynamic> json) {
    final widgetsRaw = json['widgets'];
    final widgets = <String>[];
    if (widgetsRaw is List) {
      for (final item in widgetsRaw) {
        final key = item?.toString().trim() ?? '';
        if (key.isNotEmpty) {
          widgets.add(key);
        }
      }
    }

    final menusRaw = json['menus'];
    final menus = <String, bool>{};
    if (menusRaw is Map) {
      for (final entry in menusRaw.entries) {
        menus[entry.key.toString()] = _parseBool(entry.value, defaultValue: true);
      }
    }

    return MobileHomeLayout(
      code: json['code']?.toString() ?? 'default',
      name: json['name']?.toString() ?? '',
      widgets: widgets.isNotEmpty ? widgets : MobileHomeLayout.defaults().widgets,
      menus: menus.isNotEmpty ? menus : MobileHomeLayout.defaults().menus,
    );
  }

  Map<String, dynamic> toJson() => {
        'code': code,
        'name': name,
        'widgets': widgets,
        'menus': menus,
      };

  bool hasWidget(String widgetKey) => widgets.contains(widgetKey);

  bool isMenuAllowed(String menuKey) => menus[menuKey] ?? true;
}

class MobileDeparturePrerequisites {
  const MobileDeparturePrerequisites({
    required this.canDepart,
    required this.missing,
    required this.requirements,
  });

  final bool canDepart;
  final List<MobileDepartureMissingItem> missing;
  final MobileDepartureRequirements requirements;

  factory MobileDeparturePrerequisites.defaults() {
    return const MobileDeparturePrerequisites(
      canDepart: true,
      missing: [],
      requirements: MobileDepartureRequirements.defaults(),
    );
  }

  factory MobileDeparturePrerequisites.fromJson(Map<String, dynamic> json) {
    final missingRaw = json['missing'];
    final items = <MobileDepartureMissingItem>[];
    if (missingRaw is List) {
      for (final row in missingRaw) {
        if (row is Map) {
          items.add(MobileDepartureMissingItem.fromJson(
            Map<String, dynamic>.from(row),
          ));
        }
      }
    }

    final reqRaw = json['requirements'];
    final requirements = reqRaw is Map
        ? MobileDepartureRequirements.fromJson(
            Map<String, dynamic>.from(reqRaw),
          )
        : MobileDepartureRequirements.defaults();

    return MobileDeparturePrerequisites(
      canDepart: _parseBool(json['can_depart'], defaultValue: true),
      missing: items,
      requirements: requirements,
    );
  }

  List<String> get missingLabels =>
      missing.map((e) => e.label).where((s) => s.isNotEmpty).toList();

  Map<String, dynamic> toJson() => {
        'can_depart': canDepart,
        'missing': missing.map((e) => e.toJson()).toList(),
        'requirements': requirements.toJson(),
      };
}

/// Which prepare-scan kinds are required before departure (from remote config).
class MobileDepartureRequirements {
  const MobileDepartureRequirements({
    required this.employee,
    required this.car,
    required this.equipment,
    required this.tankOnTruck,
  });

  final bool employee;
  final bool car;
  final bool equipment;
  final bool tankOnTruck;

  /// Matches Laravel defaults: emp+car on, equipment+tank off.
  const MobileDepartureRequirements.defaults()
      : employee = true,
        car = true,
        equipment = false,
        tankOnTruck = false;

  factory MobileDepartureRequirements.fromJson(Map<String, dynamic> json) {
    return MobileDepartureRequirements(
      employee: _parseBool(json['employee'], defaultValue: true),
      car: _parseBool(json['car'], defaultValue: true),
      equipment: _parseBool(json['equipment']),
      tankOnTruck: _parseBool(json['tank_on_truck']),
    );
  }

  Map<String, dynamic> toJson() => {
        'employee': employee,
        'car': car,
        'equipment': equipment,
        'tank_on_truck': tankOnTruck,
      };
}

class MobileDepartureMissingItem {
  const MobileDepartureMissingItem({
    required this.code,
    required this.label,
  });

  final String code;
  final String label;

  factory MobileDepartureMissingItem.fromJson(Map<String, dynamic> json) {
    return MobileDepartureMissingItem(
      code: json['code']?.toString() ?? '',
      label: json['label']?.toString() ?? '',
    );
  }

  Map<String, dynamic> toJson() => {
        'code': code,
        'label': label,
      };
}

class MobileRemoteConfigUserOverrides {
  const MobileRemoteConfigUserOverrides({
    required this.trainingMode,
    required this.effectiveDemo,
    required this.mobileSuperUser,
    required this.canResolveBacklog,
    required this.allowOutsideFactoryCheckin,
    required this.showAllStartWorkFactories,
  });

  final bool trainingMode;
  final bool effectiveDemo;
  final bool mobileSuperUser;
  final bool canResolveBacklog;
  final String allowOutsideFactoryCheckin;
  final String showAllStartWorkFactories;

  factory MobileRemoteConfigUserOverrides.defaults() {
    return const MobileRemoteConfigUserOverrides(
      trainingMode: false,
      effectiveDemo: false,
      mobileSuperUser: false,
      canResolveBacklog: false,
      allowOutsideFactoryCheckin: 'inherit',
      showAllStartWorkFactories: 'inherit',
    );
  }

  factory MobileRemoteConfigUserOverrides.fromJson(Map<String, dynamic> json) {
    return MobileRemoteConfigUserOverrides(
      trainingMode: _parseBool(json['training_mode']),
      effectiveDemo: _parseBool(json['effective_demo']),
      mobileSuperUser: _parseBool(json['mobile_super_user']),
      canResolveBacklog: _parseBool(json['can_resolve_backlog']),
      allowOutsideFactoryCheckin:
          json['allow_outside_factory_checkin']?.toString() ?? 'inherit',
      showAllStartWorkFactories:
          json['show_all_start_work_factories']?.toString() ?? 'inherit',
    );
  }

  Map<String, dynamic> toJson() => {
        'training_mode': trainingMode,
        'effective_demo': effectiveDemo,
        'mobile_super_user': mobileSuperUser,
        'can_resolve_backlog': canResolveBacklog,
        'allow_outside_factory_checkin': allowOutsideFactoryCheckin,
        'show_all_start_work_factories': showAllStartWorkFactories,
      };
}

class MobileSignModes {
  const MobileSignModes({
    required this.tes,
    required this.customer,
    required this.fac,
  });

  static const modeSignature = 'signature';
  static const modePin = 'pin';
  static const modeNone = 'none';

  final String tes;
  final String customer;
  final String fac;

  factory MobileSignModes.defaults() => const MobileSignModes(
        tes: modeSignature,
        customer: modePin,
        fac: modeSignature,
      );

  factory MobileSignModes.fromJson(Map<String, dynamic> json) {
    return MobileSignModes(
      tes: _parseSignMode(json['tes'], modeSignature),
      customer: _parseSignMode(json['customer'], modePin),
      fac: _parseSignMode(json['fac'], modeSignature),
    );
  }

  Map<String, dynamic> toJson() => {
        'tes': tes,
        'customer': customer,
        'fac': fac,
      };
}

String _parseSignMode(dynamic value, String fallback) {
  final raw = value?.toString().trim().toLowerCase() ?? '';
  if (raw == MobileSignModes.modeSignature ||
      raw == MobileSignModes.modePin ||
      raw == MobileSignModes.modeNone) {
    return raw;
  }
  return fallback;
}

String _parseCheckinGateMode(dynamic value) {
  final raw = value?.toString().trim() ?? '';
  if (raw == 'first_checkin_today') {
    return 'first_checkin_today';
  }
  return 'last_active_hours';
}

bool _parseBool(dynamic value, {bool defaultValue = false}) {
  if (value == null) return defaultValue;
  if (value is bool) return value;
  final s = value.toString().trim().toLowerCase();
  if (s == '1' || s == 'true' || s == 'yes') return true;
  if (s == '0' || s == 'false' || s == 'no') return false;
  return defaultValue;
}

int _parseInt(dynamic value, int defaultValue) {
  if (value == null) return defaultValue;
  return int.tryParse(value.toString()) ?? defaultValue;
}

double _parseDouble(dynamic value, double defaultValue) {
  if (value == null) return defaultValue;
  return double.tryParse(value.toString()) ?? defaultValue;
}
