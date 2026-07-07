import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.component.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_cache_user_key.dart';
import 'package:flutterapp/utils/services.dart';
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
    Future.delayed(const Duration(milliseconds: 10), getData);
  }

  Future<void> getData() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      contrl.sessionUserKey = MobileCacheUserKey.fromUserinfo(widget.userinfo);
      await MobileConfigService.instance.loadCached();
      await contrl.restoreFacIdFromStorage();
      await contrl.restoreLocalSession(setState);
      await contrl.syncPendingShiftFromServer(context, setState);
      await contrl.getdtFac(context, setState);
      contrl.ensureFactoryInDropdownList();
      // โหลด pending-shift จากเซิร์ฟเวอร์แล้ว (ด้านบน) — แสดงรถ/อุปกรณ์ที่เช็คอินค้างแม้ session บนเครื่องหาย
      if (contrl.carID.isEmpty) {
        await contrl.restoreCarFromStorage(context, setState);
      }
      contrl.syncCarNoFromDatas();
      await contrl.syncFactorySelectionFromStorage();
      if (mounted) {
        setState(() {});
      }
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final showFactorySelector = MobileConfigService
        .instance
        .config
        .flags
        .showCheckinPrepareFactorySelector;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(_exitResultForParent());
      },
      child: TesScreenScaffold(
        title: 'สแกนเข้างาน / อุปกรณ์ขึ้นรถ',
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
            AppTheme.gapXl,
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
                  _sectionCard(
                    title: 'พนักงาน',
                    titleColor: AppTheme.primary600,
                    children: <Widget>[
                      const SizedBox(height: AppTheme.gapMd),
                      compnt.dataTableCheckINEmployees(contrl.datas, context),
                      const SizedBox(height: AppTheme.gapMd),
                      compnt.sectionScanButton(
                        context: context,
                        contrl: contrl,
                        setState: setState,
                        scanType: 'checkin_emp',
                        label: 'สแกนบัตรพนักงาน',
                        icon: Icons.badge_outlined,
                        background: const Color(0xFFE65100),
                      ),
                    ],
                  ),
                  const SizedBox(height: AppTheme.gapMd),
                  _sectionCard(
                    title: 'รถเก็บขน',
                    titleColor: AppTheme.primary700,
                    children: <Widget>[
                      const SizedBox(height: AppTheme.gapMd),
                      compnt.dataTableCheckINVehicle(contrl.datas, context),
                      const SizedBox(height: AppTheme.gapMd),
                      compnt.sectionScanButton(
                        context: context,
                        contrl: contrl,
                        setState: setState,
                        scanType: 'checkin_car',
                        label: contrl.hasActiveCarInSession
                            ? () {
                                final plate = contrl.activeCarPlateLabel();
                                return plate.isEmpty
                                    ? 'มีรถในงานแล้ว'
                                    : 'รถ $plate (สแกนได้ทีละคัน)';
                              }()
                            : 'สแกนทะเบียนรถ',
                        icon: Icons.local_shipping_outlined,
                        background: AppTheme.primary700,
                        enabled: !contrl.hasActiveCarInSession,
                      ),
                    ],
                  ),
                  const SizedBox(height: AppTheme.gapMd),
                  _sectionCard(
                    title: 'อุปกรณ์',
                    titleColor: AppTheme.gray700,
                    children: <Widget>[
                      const SizedBox(height: AppTheme.gapMd),
                      compnt.dataTableCheckINEquipment(contrl.datas, context),
                      const SizedBox(height: AppTheme.gapMd),
                      compnt.sectionScanButton(
                        context: context,
                        contrl: contrl,
                        setState: setState,
                        scanType: 'checkin_equip',
                        label: 'สแกนอุปกรณ์ (UPS / ชั่ง / พิมพ์)',
                        icon: Icons.precision_manufacturing_outlined,
                        background: const Color(0xFF00695C),
                      ),
                    ],
                  ),
                  const SizedBox(height: AppTheme.gapMd),
                  _sectionCard(
                    title:
                        'รายการสแกนถังมูลฝอย ขึ้นรถแล้ว ${contrl.tanksScannedOntoCarThisSession.length} ถัง',
                    titleColor: AppTheme.success,
                    children: <Widget>[
                      const SizedBox(height: AppTheme.gapMd),
                      compnt.dataTableBIN(contrl, setState, context),
                      const SizedBox(height: AppTheme.gapMd),
                      compnt.sectionScanButton(
                        context: context,
                        contrl: contrl,
                        setState: setState,
                        scanType: 'tanktocar',
                        label: contrl.carID.isEmpty
                            ? 'สแกนถังขึ้นรถ (สแกนรถก่อน)'
                            : () {
                                final plate = compnt.carLabelForTank(contrl);
                                return plate.isEmpty
                                    ? 'สแกนถังขึ้นรถ'
                                    : 'สแกนถังขึ้นรถ $plate';
                              }(),
                        icon: Icons.inventory_2_outlined,
                        background: AppTheme.successDark,
                        enabled: contrl.carID.isNotEmpty,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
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
