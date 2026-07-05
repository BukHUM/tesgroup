import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/factory/factory.controller.dart';
import 'package:flutterapp/factory/factorydtl/factorydtl.page.dart';
import 'package:flutterapp/factory_visit/factory_visit_api.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_page.dart';
import 'package:flutterapp/hospitals/hospital_collection_status_visual.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';

class FactoryPage extends StatefulWidget {
  const FactoryPage({super.key});

  @override
  State<FactoryPage> createState() => _FactoryPageState();
}

class _FactoryPageState extends State<FactoryPage> {
  List<HospitalsModel> data = <HospitalsModel>[];
  TruckLoadSummary _truckSummary = const TruckLoadSummary();
  bool _isRefreshing = true;
  bool _openingWeighWizard = false;
  DateTime? _listUpdatedAt;
  bool _networkFailed = false;
  bool _hasMore = false;
  bool _loadingMore = false;
  bool _isPreparingDtl = false;
  final ScrollController _scrollController = ScrollController();
  final FactoryServices _facServ = FactoryServices();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    Future.delayed(const Duration(milliseconds: 10), getData);
  }

  void _onScroll() {
    if (!_hasMore || _loadingMore || _isRefreshing) return;
    if (!_scrollController.hasClients) return;
    final pos = _scrollController.position;
    if (pos.pixels >= pos.maxScrollExtent - 280) {
      _loadMore();
    }
  }

  Future<void> _loadMore() async {
    await _facServ.loadTransactions(
      context,
      loadMore: true,
      existingItems: data,
      existingSummary: _truckSummary,
      onUpdate: (snap) {
        if (!mounted) return;
        setState(() {
          data = snap.items;
          _truckSummary = snap.truckLoadSummary;
          _hasMore = snap.hasMore;
          _loadingMore = snap.isLoadingMore;
        });
      },
    );
  }

  @override
  void dispose() {
    _scrollController.dispose();
    ProgressDialog.dismissAll();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการกำจัดมูลฝอย',
      actions: [
        IconButton(
          tooltip: 'โหลดใหม่',
          icon: const Icon(Icons.refresh),
          onPressed: () => getData(force: true),
        ),
      ],
      body: RefreshIndicator(
        color: AppTheme.primary600,
        onRefresh: () async => getData(force: true),
        child: _buildBody(),
      ),
    );
  }

  Widget _buildBody() {
    if (data.isEmpty && _isRefreshing) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          const SizedBox(height: 120),
          const Center(child: CircularProgressIndicator()),
          const SizedBox(height: 12),
          Center(
            child: Text(
              'กำลังโหลดรายการ…',
              style: AppTheme.prompt(color: AppTheme.gray600),
            ),
          ),
        ],
      );
    }

    if (data.isEmpty) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(AppTheme.screenPaddingH),
        children: [
          const SizedBox(height: 80),
          Center(
            child: Text(
              _networkFailed
                  ? 'ไม่สามารถโหลดรายการได้ — ดึงลงเพื่อลองใหม่'
                  : 'ไม่มีรายการที่กำลังส่งไปโรงกำจัด — เช็คเอาท์จากโรงพยาบาลก่อน',
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 15,
                color: _networkFailed ? AppTheme.error : AppTheme.gray600,
              ),
            ),
          ),
        ],
      );
    }

    return ListView.builder(
      controller: _scrollController,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(
        top: AppTheme.gapMd,
        bottom: AppTheme.gapXl,
      ),
      itemCount: data.length + (_headerExtraItems()) + (_loadingMore ? 1 : 0),
      itemBuilder: (context, index) {
        final header = _headerWidgetAt(index);
        if (header != null) {
          return header;
        }
        final headerOffset = _headerExtraItems();
        if (_loadingMore && index == data.length + headerOffset) {
          return const Padding(
            padding: EdgeInsets.all(AppTheme.gapMd),
            child: Center(
              child: SizedBox(
                width: 22,
                height: 22,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            ),
          );
        }
        final dataIndex = index - headerOffset;
        final d = data[dataIndex];
        final visual = HospitalCollectionStatusVisual.forModel(d);
        return TesListCard(
          margin: const EdgeInsets.symmetric(
            horizontal: AppTheme.screenPaddingH,
            vertical: AppTheme.gapSm,
          ),
          padding: EdgeInsets.zero,
          child: Theme(
            data: Theme.of(context).copyWith(
              dividerColor: Colors.transparent,
            ),
            child: ExpansionTile(
              tilePadding: const EdgeInsets.symmetric(
                horizontal: AppTheme.screenPaddingH,
                vertical: AppTheme.gapSm,
              ),
              childrenPadding: const EdgeInsets.fromLTRB(
                AppTheme.gapMd,
                0,
                AppTheme.gapMd,
                AppTheme.gapMd,
              ),
              title: Text(
                d.hospitalname,
                style: GoogleFonts.prompt(
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.gray800,
                ),
              ),
              subtitle: Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    if (visual.showStatusChip)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 6),
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: visual.backgroundColor,
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(color: visual.borderColor),
                          ),
                          child: Text(
                            visual.label,
                            style: GoogleFonts.prompt(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: visual.accentColor,
                            ),
                          ),
                        ),
                      ),
                    Text(
                      'วันที่: ${ThaiDateFormat.formatDocDate(d.docdate)}   ${d.orderno}',
                      style: GoogleFonts.prompt(
                        fontSize: 12,
                        color: AppTheme.gray600,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      d.factoryname,
                      style: GoogleFonts.prompt(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.primary600,
                      ),
                    ),
                    Text(
                      'ตำแหน่ง: ${d.faclat},${d.faclong}',
                      style: GoogleFonts.prompt(
                        fontSize: 13,
                        color: AppTheme.primary500,
                      ),
                    ),
                  ],
                ),
              ),
              children: <Widget>[expandScanQrCode(d)],
            ),
          ),
        );
      },
    );
  }

  int _headerExtraItems() => _headerWidgets().length;

  List<Widget> _headerWidgets() {
    final items = <Widget>[];
    final summary = _truckSummaryCard();
    if (summary != null) items.add(summary);
    final weigh = _weighAllButton();
    if (weigh != null) items.add(weigh);
    final banner = _statusBanner();
    if (banner != null) items.add(banner);
    return items;
  }

  Widget? _headerWidgetAt(int index) {
    final headers = _headerWidgets();
    if (index < headers.length) {
      return headers[index];
    }
    return null;
  }

  Widget? _truckSummaryCard() {
    if (!_truckSummary.hasData && data.isEmpty) {
      return null;
    }
    final sv = Services();
    final carLabel = _truckSummary.carNo.isNotEmpty
        ? _truckSummary.carNo
        : (data.isNotEmpty ? data.first.carno : '');
    final bins = _truckSummary.binCount;
    final tankKg = sv.fnnum(_truckSummary.tankWeightKg, 1);
    final wasteKg = sv.fnnum(_truckSummary.wasteWeightKg, 1);
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: TesListCard(
        padding: const EdgeInsets.all(AppTheme.gapMd),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: AppTheme.primary50,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(
                    FontAwesomeIcons.truck,
                    size: 18,
                    color: AppTheme.primary600,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'สรุปบนรถ',
                        style: AppTheme.prompt(
                          fontSize: 15,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.gray800,
                        ),
                      ),
                      if (carLabel.isNotEmpty)
                        Text(
                          carLabel,
                          style: AppTheme.prompt(
                            fontSize: 12,
                            color: AppTheme.gray600,
                          ),
                        ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: _truckSummaryStatTile(
                    icon: FontAwesomeIcons.dumpster,
                    iconColor: AppTheme.primary700,
                    iconBg: AppTheme.primary50,
                    label: 'ถังบนรถ',
                    value: '$bins',
                    unit: 'ถัง',
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _truckSummaryStatTile(
                    icon: FontAwesomeIcons.weightScale,
                    iconColor: AppTheme.warningDark,
                    iconBg: const Color(0xFFFFF3E0),
                    label: 'น้ำหนักถัง',
                    value: tankKg,
                    unit: 'กก.',
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _truckSummaryStatTile(
                    icon: FontAwesomeIcons.biohazard,
                    iconColor: AppTheme.error,
                    iconBg: const Color(0xFFFFEBEE),
                    label: 'น้ำหนักขยะ',
                    value: wasteKg,
                    unit: 'กก.',
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              'ถังนับจากรายการสแกนขึ้นรถ · น้ำหนักรวมจากรายการที่กำลังส่ง',
              style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
            ),
          ],
        ),
      ),
    );
  }

  Widget _truckSummaryStatTile({
    required IconData icon,
    required Color iconColor,
    required Color iconBg,
    required String label,
    required String value,
    required String unit,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 10),
      decoration: BoxDecoration(
        color: AppTheme.gray50,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppTheme.gray200),
      ),
      child: Column(
        children: [
          Container(
            width: 30,
            height: 30,
            decoration: BoxDecoration(
              color: iconBg,
              shape: BoxShape.circle,
            ),
            child: Icon(icon, size: 14, color: iconColor),
          ),
          const SizedBox(height: 6),
          Text(
            label,
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray600),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: AppTheme.prompt(
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: AppTheme.gray900,
            ),
          ),
          Text(
            unit,
            style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray500),
          ),
        ],
      ),
    );
  }

  Widget? _weighAllButton() {
    if (data.isEmpty) return null;
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        0,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: TesGradientActionButton(
        label: _openingWeighWizard ? 'กำลังเปิดชั่งทั้งคัน…' : 'ชั่งทั้งคัน',
        gradientColors: AppGradients.homeMenuFactory,
        enabled: !_openingWeighWizard,
        onPressed: () => _startWeighAll(),
      ),
    );
  }

  Future<void> _startWeighAll() async {
    if (data.isEmpty || _openingWeighWizard) return;

    final carId = _truckSummary.carId > 0
        ? _truckSummary.carId
        : (int.tryParse(data.first.carid) ?? 0);
    final factoryId = int.tryParse(data.first.factoryid) ?? 0;
    if (carId <= 0 || factoryId <= 0) {
      await Services().alertOK(
        context,
        'ชั่งทั้งคัน',
        'ไม่พบข้อมูลรถหรือโรงกำจัด — โหลดรายการใหม่',
      );
      return;
    }

    final txnIds = data
        .map((d) => int.tryParse(d.id) ?? 0)
        .where((id) => id > 0)
        .toList();
    if (txnIds.isEmpty) {
      await Services().alertOK(context, 'ชั่งทั้งคัน', 'ไม่มีรายการที่พร้อมชั่ง');
      return;
    }

    setState(() => _openingWeighWizard = true);
    try {
      final api = FactoryVisitApi();
      final openEnvelope = await api.openVisit(
        carId: carId,
        factoryId: factoryId,
        transactionIds: txnIds,
      );
      if (!mounted) return;

      var visitId = 0;
      if (openEnvelope.data is Map) {
        visitId = int.tryParse(
              '${(openEnvelope.data as Map)['id']}',
            ) ??
            0;
      }

      if (!openEnvelope.success) {
        if (visitId <= 0) {
          await Services().alertOK(
            context,
            'ชั่งทั้งคัน',
            openEnvelope.userMessage,
          );
          return;
        }
      }

      if (visitId <= 0) {
        await Services().alertOK(
          context,
          'ชั่งทั้งคัน',
          'ไม่พบรหัสรอบชั่ง — ลองใหม่อีกครั้ง',
        );
        return;
      }
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(
          builder: (_) => FactoryVisitWizardPage(
            visitId: visitId,
            driverMode: true,
          ),
        ),
      );
      if (!mounted) return;
      await getData(force: true);
    } finally {
      if (mounted) setState(() => _openingWeighWizard = false);
    }
  }

  Widget? _statusBanner() {
    if (_isPreparingDtl) {
      return Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppTheme.screenPaddingH,
          vertical: AppTheme.gapSm,
        ),
        child: Row(
          children: [
            const SizedBox(
              width: 14,
              height: 14,
              child: CircularProgressIndicator(strokeWidth: 2),
            ),
            const SizedBox(width: 8),
            Text(
              'กำลังเปิดรายการน้ำหนัก…',
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
            ),
          ],
        ),
      );
    }
    return _updateBanner();
  }

  Widget? _updateBanner() {
    if (_isRefreshing && data.isNotEmpty) {
      return Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppTheme.screenPaddingH,
          vertical: AppTheme.gapSm,
        ),
        child: Row(
          children: [
            const SizedBox(
              width: 14,
              height: 14,
              child: CircularProgressIndicator(strokeWidth: 2),
            ),
            const SizedBox(width: 8),
            Text(
              'กำลังอัปเดต…',
              style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
            ),
          ],
        ),
      );
    }
    if (_networkFailed) {
      return Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppTheme.screenPaddingH,
          vertical: AppTheme.gapSm,
        ),
        child: Text(
          'อัปเดตไม่สำเร็จ — แสดงข้อมูลล่าสุดในเครื่อง',
          style: AppTheme.prompt(fontSize: 12, color: AppTheme.warning),
        ),
      );
    }
    if (_listUpdatedAt != null) {
      final t = ThaiDateFormat.formatLastUpdated(_listUpdatedAt!);
      return Padding(
        padding: const EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          0,
          AppTheme.screenPaddingH,
          AppTheme.gapSm,
        ),
        child: Text(
          'อัปเดตล่าสุด: $t',
          style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
        ),
      );
    }
    return null;
  }

  Widget expandScanQrCode(HospitalsModel d) {
    return Row(
      children: <Widget>[
        Expanded(
          child: TesGradientActionButton(
            label: 'แผนที่',
            gradientColors: AppGradients.mapNav,
            onPressed: () {
              FactoryServices().openMapsSheet(
                context,
                d.hospitalname,
                d.hospitalname,
                d.hosptlat,
                d.hostlong,
              );
            },
          ),
        ),
        const SizedBox(width: AppTheme.gapSm),
        Expanded(
          child: TesGradientActionButton(
            label: 'นำถังลง',
            gradientColors: AppGradients.unload,
            onPressed: () => gotoChangePage(d),
          ),
        ),
        const SizedBox(width: AppTheme.gapSm),
        Expanded(
          child: TesGradientActionButton(
            label: 'น้ำหนัก',
            subtitle: '${Services().fnnum(d.sumwg, 2)} กก',
            gradientColors: AppGradients.factory,
            onPressed: () => gotoFacoryDTLPage(d),
          ),
        ),
      ],
    );
  }

  void gotoChangePage(HospitalsModel parameters) {
    final materialPageRoute = MaterialPageRoute<void>(
      builder: (BuildContext context) => Change(parameters: parameters),
    );
    Navigator.of(context).push(materialPageRoute);
  }

  Future<void> gotoFacoryDTLPage(HospitalsModel parameters) async {
    if (_isPreparingDtl) return;
    setState(() => _isPreparingDtl = true);
    try {
      final res = await EmpSacnController()
          .getData(parameters.id.toString(), context);
      if (!mounted) return;
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(
          builder: (BuildContext ctx) => FactoryDTLPage(
            parameters: parameters,
            resultTransectionEMP: res,
          ),
        ),
      );
      if (!mounted) return;
      await getData(force: true);
    } catch (err) {
      debugPrint('gotoFacoryDTLPage: $err');
    } finally {
      if (mounted) {
        setState(() => _isPreparingDtl = false);
      }
    }
  }

  Future<void> getData({bool force = false}) async {
    await _facServ.loadTransactions(
      context,
      forceRefresh: force,
      onUpdate: (snap) {
        if (!mounted) return;
        setState(() {
          data = snap.items;
          _truckSummary = snap.truckLoadSummary;
          _isRefreshing = snap.isRefreshing;
          _listUpdatedAt = snap.updatedAt;
          _networkFailed = snap.networkFailed;
          _hasMore = snap.hasMore;
          _loadingMore = snap.isLoadingMore;
        });
      },
    );
  }
}
