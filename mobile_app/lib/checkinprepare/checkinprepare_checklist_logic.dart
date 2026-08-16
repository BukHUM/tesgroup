import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services_models.dart';

/// Checklist row kinds on the prepare-before-departure screen.
enum CheckInPrepareChecklistKind {
  employee,
  car,
  equipment,
  tank,
}

/// Visual / gate status for one checklist row.
enum CheckInPrepareRowStatus {
  /// Required and not yet scanned.
  missing,

  /// Scanned (required or optional).
  done,

  /// Not required by remote config and not scanned.
  optional,
}

class CheckInPrepareChecklistItem {
  const CheckInPrepareChecklistItem({
    required this.kind,
    required this.title,
    required this.status,
    required this.detail,
    required this.requiredByConfig,
  });

  final CheckInPrepareChecklistKind kind;
  final String title;
  final CheckInPrepareRowStatus status;
  final String detail;
  final bool requiredByConfig;

  bool get isDone => status == CheckInPrepareRowStatus.done;
  bool get isMissing => status == CheckInPrepareRowStatus.missing;

  String get statusLabel {
    switch (status) {
      case CheckInPrepareRowStatus.done:
        return 'สแกนแล้ว';
      case CheckInPrepareRowStatus.missing:
        return 'ยังไม่ได้สแกน';
      case CheckInPrepareRowStatus.optional:
        return 'ไม่บังคับ';
    }
  }
}

class CheckInPrepareChecklistSnapshot {
  const CheckInPrepareChecklistSnapshot({
    required this.items,
    required this.readyForCollection,
    required this.missingTitles,
  });

  final List<CheckInPrepareChecklistItem> items;
  final bool readyForCollection;
  final List<String> missingTitles;
}

/// Builds checklist state from local session + remote requirement flags.
class CheckInPrepareChecklistLogic {
  CheckInPrepareChecklistLogic._();

  static MobileDepartureRequirements requirementsFromConfig() {
    return MobileConfigService
        .instance
        .config
        .departurePrerequisites
        .requirements;
  }

  static CheckInPrepareChecklistSnapshot build({
    required CheckInPrepareController contrl,
    required dynamic userinfo,
    MobileDepartureRequirements? requirements,
  }) {
    final req = requirements ?? requirementsFromConfig();
    final employees =
        contrl.datas.where((d) => d.dataType == 'emp').toList(growable: false);
    final equipment =
        contrl.datas.where((d) => d.isEquipmentCheckin).toList(growable: false);
    final hasCar = contrl.hasActiveCarInSession;
    final tanks = contrl.prepareTanksOnCar;
    final pendingTanks = contrl.pendingTanksForDisplay;
    final tankDone = tanks.isNotEmpty || pendingTanks.isNotEmpty;
    final bypass = MobileAppPolicy.bypassDeparturePrerequisites(userinfo);

    final items = <CheckInPrepareChecklistItem>[
      _item(
        kind: CheckInPrepareChecklistKind.employee,
        title: 'บัตรพนักงาน',
        requiredByConfig: req.employee,
        done: employees.isNotEmpty,
        detailWhenDone: _employeeDetail(employees),
        bypass: bypass,
      ),
      _item(
        kind: CheckInPrepareChecklistKind.car,
        title: 'รถเก็บขน',
        requiredByConfig: req.car,
        done: hasCar,
        detailWhenDone: () {
          final plate = contrl.activeCarPlateLabel();
          return plate.isEmpty ? 'มีรถในงานแล้ว' : plate;
        }(),
        bypass: bypass,
      ),
      _item(
        kind: CheckInPrepareChecklistKind.equipment,
        title: 'อุปกรณ์ที่นำไป',
        requiredByConfig: req.equipment,
        done: equipment.isNotEmpty,
        detailWhenDone: '${equipment.length} รายการ',
        bypass: bypass,
      ),
      _item(
        kind: CheckInPrepareChecklistKind.tank,
        title: 'ถังมูลฝอยขึ้นรถ',
        requiredByConfig: req.tankOnTruck,
        done: tankDone,
        detailWhenDone: _tankDetail(tanks.length, pendingTanks.length),
        bypass: bypass,
      ),
    ];

    final missingTitles = items
        .where((e) => e.isMissing)
        .map((e) => e.title)
        .toList(growable: false);

    final ready = bypass || missingTitles.isEmpty;

    return CheckInPrepareChecklistSnapshot(
      items: items,
      readyForCollection: ready,
      missingTitles: missingTitles,
    );
  }

  static String _employeeDetail(List<MapDataLocalCheckIN> employees) {
    if (employees.isEmpty) {
      return '';
    }
    if (employees.length == 1) {
      return employees.first.fullname;
    }
    return '${employees.first.fullname} (+${employees.length - 1})';
  }

  static String _tankDetail(int onCarCount, int pendingCount) {
    if (onCarCount > 0 && pendingCount > 0) {
      return '$onCarCount ถัง · รอขึ้นรถ $pendingCount';
    }
    if (onCarCount > 0) {
      return '$onCarCount ถัง';
    }
    if (pendingCount > 0) {
      return 'รอขึ้นรถ $pendingCount ถัง';
    }
    return '';
  }

  static CheckInPrepareChecklistItem _item({
    required CheckInPrepareChecklistKind kind,
    required String title,
    required bool requiredByConfig,
    required bool done,
    required String detailWhenDone,
    required bool bypass,
  }) {
    final CheckInPrepareRowStatus status;
    if (done) {
      status = CheckInPrepareRowStatus.done;
    } else if (!requiredByConfig || bypass) {
      status = CheckInPrepareRowStatus.optional;
    } else {
      status = CheckInPrepareRowStatus.missing;
    }

    return CheckInPrepareChecklistItem(
      kind: kind,
      title: title,
      status: status,
      detail: done ? detailWhenDone : '',
      requiredByConfig: requiredByConfig,
    );
  }
}

/// Pop result: clear check-in gate and open collection list from home.
const Object kCheckInPrepareGoCollection = 'go_collection';
