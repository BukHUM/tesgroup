import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.component.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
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

  /// ส่งค่า [CheckInPrepareController.isNeedCheckIN] กลับหน้าแรกเฉพาะเมื่อมีข้อมูล check-in
  /// หรือสถานะเปลี่ยนจากค่าเริ่มต้น — ถ้าแค่กดย้อนกลับโดยไม่สแกน ส่ง null เพื่อไม่ให้เมนูหน้าแรกถูกซ่อน
  Object? _exitResultForParent() {
    if (contrl.datas.isNotEmpty || !contrl.isNeedCheckIN) {
      return contrl.isNeedCheckIN;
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
      await MobileConfigService.instance.loadCached();
      await contrl.getdtFac(context, setState);
      if (mounted && contrl.facID.isNotEmpty) {
        setState(() => compnt.selectfacID = contrl.facID);
      }
      await contrl.restoreCarFromStorage(context, setState);
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(_exitResultForParent());
      },
      child: TesScreenScaffold(
        title: 'สแกนเข้างาน / อุปกรณ์ขึ้นรถ',
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.of(context).pop(_exitResultForParent()),
        ),
        body: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            Expanded(
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(
                  AppTheme.screenPaddingH,
                  AppTheme.gapLg,
                  AppTheme.screenPaddingH,
                  AppTheme.gapMd,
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
                        if (MobileConfigService
                            .instance.config.flags.allowOutsideFactoryCheckin)
                          _outsideFactoryPolicyBanner(),
                        if (widget.userinfo != null)
                          EmployeeProfileCard(
                            userinfo: widget.userinfo,
                            outerPadding: EdgeInsets.zero,
                          ),
                        if (widget.userinfo != null)
                          const SizedBox(height: AppTheme.gapMd),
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
                            if (contrl.factorySourceLabel.isNotEmpty)
                              Padding(
                                padding: const EdgeInsets.only(top: AppTheme.gapSm),
                                child: Text(
                                  'อ้างอิง: ${contrl.factorySourceLabel}',
                                  style: AppTheme.prompt(
                                    fontSize: 12,
                                    color: AppTheme.gray600,
                                  ),
                                ),
                              ),
                            const SizedBox(height: AppTheme.gapMd),
                          ],
                        ),
                        const SizedBox(height: AppTheme.gapMd),
                        _sectionCard(
                          title: 'รายการสแกนเข้างาน / อุปกรณ์ขึ้นรถ',
                          titleColor: AppTheme.primary600,
                          children: <Widget>[
                            const SizedBox(height: AppTheme.gapMd),
                            compnt.dataTableCheckIN(contrl.datas, context),
                            const SizedBox(height: AppTheme.gapMd),
                          ],
                        ),
                        const SizedBox(height: AppTheme.gapXl),
                        _sectionCard(
                          title:
                              'รายการสแกนถังมูลฝอย ขึ้นรถแล้ว ${contrl.newscan} ถัง',
                          titleColor: AppTheme.success,
                          children: <Widget>[
                            const SizedBox(height: AppTheme.gapMd),
                            compnt.dataTableBIN(contrl, setState, context),
                            const SizedBox(height: AppTheme.gapMd),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
            Material(
              elevation: 8,
              color: Colors.white,
              child: SafeArea(
                top: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(
                    AppTheme.screenPaddingH,
                    AppTheme.gapSm,
                    AppTheme.screenPaddingH,
                    AppTheme.gapSm,
                  ),
                  child: SizedBox(
                    height: CheckInPrepareComponent.scanActionBarHeight,
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: <Widget>[
                        Expanded(
                          child: compnt.btnScanQrCheckIN(
                            context,
                            contrl,
                            setState,
                          ),
                        ),
                        const SizedBox(width: AppTheme.gapSm),
                        Expanded(
                          child: compnt.btnScanQrBIN(
                            context,
                            contrl,
                            setState,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _outsideFactoryPolicyBanner() {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppTheme.gapMd),
      child: Material(
        color: const Color(0xFFFFF7ED),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          side: const BorderSide(color: Color(0xFFFDBA74)),
        ),
        child: Padding(
          padding: const EdgeInsets.all(AppTheme.gapMd),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.warning_amber_rounded, color: Color(0xFFC2410C)),
              const SizedBox(width: AppTheme.gapSm),
              Expanded(
                child: Text(
                  'บัญชีนี้อนุญาตเช็คอินนอกพื้นที่โรงกำจัด — หากอยู่นอกรัศมี ระบบจะแจ้งเตือนชัดเจนหลังบันทึก',
                  style: AppTheme.prompt(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF9A3412),
                    height: 1.35,
                  ),
                ),
              ),
            ],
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
