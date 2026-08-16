import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.component.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_logic.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_ui.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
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

  Future<void> _scanAll() async {
    await contrl.scanAllPrepareContinuous(context, setState);
    if (!mounted) return;
    // ดึงสถานะจากเซิร์ฟเวอร์ + ถังบนรถ หลังปิดหน้าสแกน — กัน UI ค้างรายการเก่า
    await contrl.syncPendingShiftFromServer(
      context,
      setState,
      silentErrors: true,
    );
    if (!mounted) return;
    if (contrl.carID.isNotEmpty && contrl.facID.isNotEmpty) {
      await contrl.getDTchange(setState, context, contrl.facID, silentErrors: true);
    }
    if (!mounted) return;
    if (contrl.carID.isNotEmpty &&
        contrl.pendingTankQrsBeforeCar.isNotEmpty) {
      try {
        final pos = await GeoLocateServices().getPositionForCheckIn();
        final lat = pos.position?.latitude.toString() ?? '13.7563';
        final lng = pos.position?.longitude.toString() ?? '100.5018';
        await contrl.flushPendingTanksAfterCar(
          context,
          setState,
          latitude: lat,
          longitude: lng,
        );
      } catch (_) {
        // best-effort — คิวยังอยู่ใน session
      }
    }
    if (!mounted) return;
    final snap = _snapshot;
    final satisfied = <String>[];
    for (final row in snap.items) {
      if (row.isDone) {
        satisfied.add(_departureCodeFor(row.kind));
      }
    }
    if (satisfied.isNotEmpty) {
      MobileConfigService.instance.markDepartureItemsSatisfied(satisfied);
    }
    await MobileConfigService.instance.refreshFromServer(force: true);
    if (mounted) setState(() {});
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
    setState(() {
      _expandedKind = _expandedKind == item.kind ? null : item.kind;
    });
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
        );
      case CheckInPrepareChecklistKind.car:
        return _expandedSection(
          list: compnt.dataTableCheckINVehicle(
            contrl.datas,
            context,
            contrl: contrl,
            setState: setState,
          ),
        );
      case CheckInPrepareChecklistKind.equipment:
        return _expandedSection(
          list: compnt.dataTableCheckINEquipment(
            contrl.datas,
            context,
            contrl: contrl,
            setState: setState,
          ),
        );
      case CheckInPrepareChecklistKind.tank:
        return _expandedSection(
          list: compnt.dataTableBIN(contrl, setState, context),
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
    String? secondaryLabel,
    VoidCallback? onSecondary,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        list,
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

  Widget _scanAllButton() {
    final enabled = contrl.canRemovePrepareScans && contrl.facID.isNotEmpty;
    return SizedBox(
      width: double.infinity,
      child: FilledButton.icon(
        key: const Key('checkin_prepare_scan_all'),
        onPressed: enabled ? () => unawaited(_scanAll()) : null,
        icon: const Icon(Icons.qr_code_scanner_rounded, size: 22),
        label: Text(
          'สแกนทั้งหมด (บัตร / รถ / อุปกรณ์ / ถัง)',
          style: AppTheme.prompt(
            fontSize: 14,
            fontWeight: FontWeight.w700,
          ),
        ),
        style: FilledButton.styleFrom(
          backgroundColor: enabled ? AppTheme.primary700 : AppTheme.gray300,
          foregroundColor: enabled ? Colors.white : AppTheme.gray600,
          disabledBackgroundColor: AppTheme.gray300,
          disabledForegroundColor: AppTheme.gray600,
          padding: const EdgeInsets.symmetric(vertical: 14),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          ),
        ),
      ),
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
        title: 'เช็คอินเตรียมงาน',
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
                  _scanAllButton(),
                  const SizedBox(height: AppTheme.gapMd),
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
