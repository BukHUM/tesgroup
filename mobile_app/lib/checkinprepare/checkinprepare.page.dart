import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.component.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_logic.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_ui.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/utils/services_models.dart';
import 'package:flutterapp/widgets/employee_profile_card.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

class CheckInPrepare extends StatefulWidget {
  const CheckInPrepare({super.key, this.userinfo});

  final dynamic userinfo;

  @override
  State<CheckInPrepare> createState() => _CheckInPrepareState();
}

class _CheckInPrepareState extends State<CheckInPrepare> {
  CheckInPrepareComponent compnt = CheckInPrepareComponent();
  CheckInPrepareController contrl = CheckInPrepareController();
  bool _isLoading = true;
  CheckInPrepareChecklistKind? _expandedKind;
  int _loadGeneration = 0;

  bool _isActiveLoad(int generation) => mounted && generation == _loadGeneration;

  void _safeSetState(VoidCallback fn) {
    if (!mounted) return;
    setState(fn);
  }

  /// ส่ง `false` เมื่อมีความคืบหน้า check-in แล้ว — `null` เมื่อยังไม่สแกนอะไร
  Object? _exitResultForParent() {
    final hasProgress = contrl.datas.isNotEmpty ||
        contrl.carID.isNotEmpty ||
        contrl.tanksScannedOntoCarThisSession.isNotEmpty;
    if (!contrl.isNeedCheckIN || hasProgress) {
      return false;
    }
    return null;
  }

  @override
  void initState() {
    super.initState();
    setState(() {
      contrl.dataBin.group1 = <TankChangeServiceModel>[];
      contrl.dataBin.group2 = <TankChangeServiceModel>[];
      contrl.datas = <MapDataLocalCheckIN>[];
      contrl.dtFac = <SelectFactory>[];
    });
    Future.delayed(const Duration(milliseconds: 10), () {
      if (mounted) {
        unawaited(getData());
      }
    });
  }

  @override
  void dispose() {
    _loadGeneration++;
    super.dispose();
  }

  Future<void> getData() async {
    if (!mounted) return;
    final generation = ++_loadGeneration;
    _safeSetState(() => _isLoading = true);
    try {
      contrl.sessionUserKey = MobileCacheUserKey.fromUserinfo(widget.userinfo);
      contrl.userinfo = widget.userinfo;
      await MobileConfigService.instance.loadCached();
      if (!_isActiveLoad(generation)) return;
      await MobileConfigService.instance.refreshFromServer();
      if (!_isActiveLoad(generation)) return;
      await contrl.restoreFacIdFromStorage();
      if (!_isActiveLoad(generation)) return;
      await contrl.restoreLocalSession(_safeSetState);
      if (!_isActiveLoad(generation)) return;
      await contrl.syncPendingShiftFromServer(
        null,
        _safeSetState,
        silentErrors: true,
      );
      if (!_isActiveLoad(generation)) return;
      await contrl.getdtFac(null, _safeSetState, silentErrors: true);
      if (!_isActiveLoad(generation)) return;
      contrl.ensureFactoryInDropdownList();
      if (contrl.carID.isEmpty) {
        await contrl.restoreCarFromStorage(_safeSetState);
      }
      if (!_isActiveLoad(generation)) return;
      contrl.syncCarNoFromDatas();
      await contrl.syncFactorySelectionFromStorage();
      if (!_isActiveLoad(generation)) return;
      if (contrl.carID.isNotEmpty && contrl.facID.isNotEmpty) {
        await contrl.getDTchange(
          _safeSetState,
          null,
          contrl.facID,
          silentErrors: true,
        );
      }
      if (_isActiveLoad(generation)) {
        _safeSetState(() {});
      }
    } finally {
      if (_isActiveLoad(generation)) {
        _safeSetState(() => _isLoading = false);
      }
    }
  }

  CheckInPrepareChecklistSnapshot get _snapshot =>
      CheckInPrepareChecklistLogic.build(
        contrl: contrl,
        userinfo: widget.userinfo,
      );

  String _scanTypeFor(CheckInPrepareChecklistKind kind) {
    switch (kind) {
      case CheckInPrepareChecklistKind.employee:
        return 'checkin_emp';
      case CheckInPrepareChecklistKind.car:
        return 'checkin_car';
      case CheckInPrepareChecklistKind.equipment:
        return 'checkin_equip';
      case CheckInPrepareChecklistKind.tank:
        return 'tanktocar';
    }
  }

  Future<void> _scan(CheckInPrepareChecklistKind kind) async {
    await contrl.scanQr(context, setState, _scanTypeFor(kind));
    if (!mounted) return;
    CheckInPrepareChecklistItem? item;
    for (final row in _snapshot.items) {
      if (row.kind == kind) {
        item = row;
        break;
      }
    }
    if (item != null && item.isDone) {
      MobileConfigService.instance.markDepartureItemsSatisfied(
        [_departureCodeFor(kind)],
      );
    }
    await MobileConfigService.instance.refreshFromServer(force: true);
    if (mounted) {
      setState(() => _expandedKind = kind);
    }
  }

  String _departureCodeFor(CheckInPrepareChecklistKind kind) {
    switch (kind) {
      case CheckInPrepareChecklistKind.employee:
        return 'employee';
      case CheckInPrepareChecklistKind.car:
        return 'car';
      case CheckInPrepareChecklistKind.equipment:
        return 'equipment';
      case CheckInPrepareChecklistKind.tank:
        return 'tank_on_truck';
    }
  }

  void _onRowPrimaryAction(CheckInPrepareChecklistItem item) {
    if (item.isDone) {
      setState(() {
        _expandedKind =
            _expandedKind == item.kind ? null : item.kind;
      });
      return;
    }
    // Optional or missing → open scan (car blocked if already have one).
    if (item.kind == CheckInPrepareChecklistKind.car &&
        contrl.hasActiveCarInSession) {
      setState(() => _expandedKind = item.kind);
      return;
    }
    if (item.kind == CheckInPrepareChecklistKind.tank &&
        contrl.carID.isEmpty) {
      setState(() => _expandedKind = item.kind);
      return;
    }
    if (!contrl.canRemovePrepareScans) {
      setState(() => _expandedKind = item.kind);
      return;
    }
    unawaited(_scan(item.kind));
  }

  Widget _detailFor(CheckInPrepareChecklistKind kind) {
    switch (kind) {
      case CheckInPrepareChecklistKind.employee:
        return _expandedSection(
          list: compnt.dataTableCheckINEmployees(
            contrl.datas,
            context,
            contrl: contrl,
            setState: setState,
          ),
          scanLabel: 'สแกนบัตรพนักงาน',
          scanIcon: Icons.badge_outlined,
          scanColor: const Color(0xFFE65100),
          scanEnabled: contrl.canRemovePrepareScans,
          onScan: () => _scan(kind),
        );
      case CheckInPrepareChecklistKind.car:
        return _expandedSection(
          list: compnt.dataTableCheckINVehicle(
            contrl.datas,
            context,
            contrl: contrl,
            setState: setState,
          ),
          scanLabel: contrl.hasActiveCarInSession
              ? () {
                  final plate = contrl.activeCarPlateLabel();
                  return plate.isEmpty ? 'มีรถในงานแล้ว' : 'รถ $plate';
                }()
              : 'สแกนทะเบียนรถ',
          scanIcon: Icons.local_shipping_outlined,
          scanColor: AppTheme.primary700,
          scanEnabled: contrl.canRemovePrepareScans &&
              !contrl.hasActiveCarInSession,
          onScan: () => _scan(kind),
        );
      case CheckInPrepareChecklistKind.equipment:
        return _expandedSection(
          list: compnt.dataTableCheckINEquipment(
            contrl.datas,
            context,
            contrl: contrl,
            setState: setState,
          ),
          scanLabel: 'สแกนอุปกรณ์ (UPS / ชั่ง / พิมพ์)',
          scanIcon: Icons.precision_manufacturing_outlined,
          scanColor: const Color(0xFF00695C),
          scanEnabled: contrl.canRemovePrepareScans,
          onScan: () => _scan(kind),
        );
      case CheckInPrepareChecklistKind.tank:
        return _expandedSection(
          list: compnt.dataTableBIN(contrl, setState, context),
          scanLabel: contrl.carID.isEmpty
              ? 'สแกนถังขึ้นรถ (สแกนรถก่อน)'
              : () {
                  final plate = compnt.carLabelForTank(contrl);
                  return plate.isEmpty
                      ? 'สแกนถังขึ้นรถ'
                      : 'สแกนถังขึ้นรถ $plate';
                }(),
          scanIcon: Icons.inventory_2_outlined,
          scanColor: AppTheme.successDark,
          scanEnabled:
              contrl.canRemovePrepareScans && contrl.carID.isNotEmpty,
          onScan: () => _scan(kind),
          secondaryLabel: contrl.carID.isNotEmpty &&
                  contrl.canRemovePrepareScans
              ? 'ลบถังทั้งหมดบนรถ'
              : null,
          onSecondary: contrl.carID.isNotEmpty &&
                  contrl.canRemovePrepareScans
              ? () => contrl.clearAllPrepareTanks(context, setState)
              : null,
        );
    }
  }

  Widget _expandedSection({
    required Widget list,
    required String scanLabel,
    required IconData scanIcon,
    required Color scanColor,
    required bool scanEnabled,
    required VoidCallback onScan,
    String? secondaryLabel,
    VoidCallback? onSecondary,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        list,
        const SizedBox(height: AppTheme.gapMd),
        SizedBox(
          width: double.infinity,
          child: FilledButton.icon(
            onPressed: scanEnabled ? onScan : null,
            icon: Icon(scanIcon, size: 18),
            label: Text(
              scanLabel,
              style: AppTheme.prompt(
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
            style: FilledButton.styleFrom(
              backgroundColor: scanEnabled ? scanColor : AppTheme.gray400,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 10),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(AppTheme.radiusSm),
              ),
            ),
          ),
        ),
        if (secondaryLabel != null && onSecondary != null) ...[
          const SizedBox(height: AppTheme.gapSm),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              key: const Key('checkin_prepare_clear_all_tanks'),
              onPressed: onSecondary,
              icon: const Icon(Icons.delete_outline_rounded, size: 18),
              label: Text(
                secondaryLabel,
                style: AppTheme.prompt(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                ),
              ),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppTheme.error,
                side: const BorderSide(color: AppTheme.error),
                padding: const EdgeInsets.symmetric(vertical: 10),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                ),
              ),
            ),
          ),
        ],
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final showFactorySelector = MobileConfigService
        .instance
        .config
        .flags
        .showCheckinPrepareFactorySelector;
    final snapshot = _snapshot;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(_exitResultForParent());
      },
      child: TesScreenScaffold(
        title: 'สแกนบัตรพนักงานและอุปกรณ์',
        onRefresh: getData,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.of(context).pop(_exitResultForParent()),
        ),
        body: SingleChildScrollView(
          physics: tesRefreshScrollPhysics,
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapLg,
            AppTheme.screenPaddingH,
            AppTheme.gapLg,
          ),
          child: Align(
            alignment: Alignment.topCenter,
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 720),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  if (_isLoading)
                    const InlineLoadingBanner(
                      message: 'กำลังโหลดข้อมูล…',
                    ),
                  if (widget.userinfo != null)
                    EmployeeProfileCard(
                      userinfo: widget.userinfo,
                      outerPadding: EdgeInsets.zero,
                    ),
                  if (widget.userinfo != null)
                    const SizedBox(height: AppTheme.gapMd),
                  if (showFactorySelector) ...[
                    _sectionCard(
                      title: 'โรงกำจัดเริ่มงาน',
                      titleColor: AppTheme.primary600,
                      children: <Widget>[
                        const SizedBox(height: AppTheme.gapSm),
                        compnt.selectFactory(
                          contrl,
                          setState,
                          context,
                        ),
                        const SizedBox(height: AppTheme.gapSm),
                      ],
                    ),
                    const SizedBox(height: AppTheme.gapMd),
                  ],
                  CheckInPrepareChecklistPanel(
                    snapshot: snapshot,
                    expandedKind: _expandedKind,
                    onToggleExpand: (kind) {
                      setState(() {
                        _expandedKind =
                            _expandedKind == kind ? null : kind;
                      });
                    },
                    onRowPrimaryAction: _onRowPrimaryAction,
                    detailBuilder: _detailFor,
                  ),
                ],
              ),
            ),
          ),
        ),
        bottomNavigationBar: CheckInPrepareGoCollectionBar(
          enabled: snapshot.readyForCollection,
          onPressed: () =>
              Navigator.of(context).pop(kCheckInPrepareGoCollection),
        ),
      ),
    );
  }

  Widget _sectionCard({
    required String title,
    required Color titleColor,
    required List<Widget> children,
  }) {
    return Material(
      color: Colors.white,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        side: const BorderSide(color: AppTheme.gray200),
      ),
      child: Padding(
        padding: const EdgeInsets.all(AppTheme.screenPaddingH),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            Text(
              title,
              textAlign: TextAlign.center,
              style: GoogleFonts.prompt(
                fontSize: 16,
                fontWeight: FontWeight.w600,
                color: titleColor,
              ),
            ),
            ...children,
          ],
        ),
      ),
    );
  }
}
