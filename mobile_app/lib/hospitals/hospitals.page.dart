import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/services/collection_status_service.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/hospital_proximity.dart';
import 'package:flutterapp/utils/mobile_super_user.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/utils/thai_date_format.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';

import 'hospitals.controller.dart';

class Hospitals extends StatefulWidget {
  const Hospitals({super.key, this.userinfo});

  final dynamic userinfo;

  @override
  State<Hospitals> createState() => _HospitalsState();
}

class _HospitalsState extends State<Hospitals> {
  List<HospitalsModel> data = <HospitalsModel>[];
  dynamic hosCode = [];
  bool _isRefreshing = true;
  DateTime? _listUpdatedAt;
  bool _networkFailed = false;
  bool _hasMore = false;
  bool _loadingMore = false;
  final ScrollController _scrollController = ScrollController();
  final HospitalService _hosServ = HospitalService();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    Future.delayed(const Duration(milliseconds: 10), getData);
    DriverLocationTrackService.instance.resumeIfStored();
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
    await _hosServ.loadTransactions(
      context,
      loadMore: true,
      existingItems: data,
      onUpdate: (snap) {
        if (!mounted) return;
        setState(() {
          data = snap.items;
          hosCode = snap.hosCode;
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
      title: 'รายการเก็บขน',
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
                  : 'ไม่มีรายการ',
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

    return ListView(
      controller: _scrollController,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(
        top: AppTheme.gapMd,
        bottom: AppTheme.gapXl,
      ),
      children: [
        if (_updateBanner() != null) _updateBanner()!,
        ..._buildGroupedListChildren(),
        if (_loadingMore)
          const Padding(
            padding: EdgeInsets.all(AppTheme.gapMd),
            child: Center(
              child: SizedBox(
                width: 22,
                height: 22,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            ),
          ),
      ],
    );
  }

  Widget? _updateBanner() {
    if (_isRefreshing) {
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
      final t = DateFormat('HH:mm').format(_listUpdatedAt!);
      return Padding(
        padding: const EdgeInsets.fromLTRB(
          AppTheme.screenPaddingH,
          0,
          AppTheme.screenPaddingH,
          AppTheme.gapSm,
        ),
        child: Text(
          'อัปเดตล่าสุด: $t น.',
          style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray500),
        ),
      );
    }
    return null;
  }

  List<HospitalsModel> get _scheduledItems =>
      data.where((d) => d.isScheduledGroup).toList();

  List<HospitalsModel> get _todayItems =>
      data.where((d) => d.listGroup == 'today').toList();

  List<Widget> _buildGroupedListChildren() {
    final scheduled = _scheduledItems;
    final today = _todayItems;
    return <Widget>[
      if (scheduled.isNotEmpty) ...[
        _sectionHeader(
          'ตามเวลาที่กำหนดวันนี้',
          icon: Icons.schedule,
        ),
        ...scheduled.map(_hospitalCard),
      ],
      if (today.isNotEmpty) ...[
        _sectionHeader('รายการวันนี้', icon: Icons.today_outlined),
        ...today.map(_hospitalCard),
      ],
    ];
  }

  Widget _sectionHeader(String title, {required IconData icon}) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
      ),
      child: Row(
        children: [
          Icon(icon, size: 18, color: AppTheme.primary700),
          const SizedBox(width: 6),
          Expanded(
            child: Text(
              title,
              style: GoogleFonts.prompt(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary700,
              ),
            ),
          ),
        ],
      ),
    );
  }

  String _transactionSubtitle(HospitalsModel d) {
    final scheduleLine = d.scheduleTimeLabel.trim().isNotEmpty
        ? 'เวลานัด: ${d.scheduleTimeLabel}\n'
        : '';
    final dateTh = ThaiDateFormat.formatDocDate(d.docdate);
    return '$scheduleLineวันที่: $dateTh   #${d.orderno}';
  }

  Widget _hospitalCard(HospitalsModel d) {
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
            padding: const EdgeInsets.only(top: 4),
            child: Text(
              _transactionSubtitle(d),
              style: GoogleFonts.prompt(
                fontSize: 12,
                color: AppTheme.gray600,
              ),
            ),
          ),
          children: <Widget>[
            _HospitalCollectionDetailActions(
              d: d,
              bypassProximity: MobileSuperUser.isActive(widget.userinfo),
              onStartDeparture: () => _onStartDeparture(d),
              onCheckIn: () => _onCheckIn(d),
              onCheckOut: () => _onCheckOut(d),
              onOpenMap: () {
                HospitalService().openMapsSheet(
                  context,
                  d.hospitalname,
                  d.hospitalname,
                  d.hosptlat,
                  d.hostlong,
                );
              },
              onUnload: () => gotoChangePage(d),
              onCollect: () => gotoEmpScanPage(d),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _onStartDeparture(HospitalsModel d) async {
    if (d.hasDeparted ||
        DriverLocationTrackService.instance.isTrackingTransaction(d.id)) {
      await Services().alertOK(
        context,
        'แจ้งการเดินไปยัง ${d.hospitalname}',
        'ระบบกำลังติดตามตำแหน่งสำหรับรายการนี้อยู่แล้ว',
      );
      return;
    }
    final track = DriverLocationTrackService.instance;
    final result = await track.startDepartureToHospital(
      context: context,
      transactionId: d.id,
      hospitalId: d.hospitalid,
      hospitalName: d.hospitalname,
      userinfo: widget.userinfo,
    );
    if (!mounted) return;

    if (!result.ok) {
      await Services().alertOK(
        context,
        'ไม่สามารถแจ้งการเดินทาง',
        result.errorMessage ?? 'เกิดข้อผิดพลาด',
      );
      return;
    }

    setState(() {});

    var detail = result.serverMessage;
    if (!result.lineSent) {
      detail += '\n\n(ลูกค้าอาจยังไม่ได้ผูก LINE หรือปิดการแจ้งเตือน)';
    } else if (result.trackUrl != null && result.trackUrl!.isNotEmpty) {
      detail += '\n\nลิงก์ติดตามถูกส่งใน LINE แล้ว';
    }

    final name = result.hospitalName.trim().isNotEmpty
        ? result.hospitalName
        : d.hospitalname;
    await Services().alertOK(
      context,
      'แจ้งการเดินไปยัง $name',
      detail.trim().isEmpty ? 'บันทึกการเดินทางแล้ว' : detail,
    );

    _refreshItemStatus(d.id, 'departing');
  }

  Future<void> _onCheckIn(HospitalsModel d) async {
    final result = await CollectionStatusService.instance.checkInAtHospital(
      context: context,
      transactionId: d.id,
      hospitalName: d.hospitalname,
      hospitalLat: d.hosptlat,
      hospitalLng: d.hostlong,
      userinfo: widget.userinfo,
    );
    if (!mounted) return;
    if (!result.ok) {
      await Services().alertOK(context, 'เช็คอินไม่สำเร็จ', result.errorMessage ?? '');
      return;
    }
    await Services().alertOK(context, result.title ?? 'สำเร็จ', result.message ?? '');
    _refreshItemStatus(d.id, 'in_progress');
  }

  Future<void> _onCheckOut(HospitalsModel d) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('ยืนยันเช็คเอาท์', style: AppTheme.prompt(fontWeight: FontWeight.w700)),
        content: Text(
          'จบงานที่ ${d.hospitalname} และส่ง LINE ประเมินให้ลูกค้า?',
          style: AppTheme.prompt(),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('ยกเลิก')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('ยืนยัน')),
        ],
      ),
    );
    if (confirm != true || !mounted) return;

    final result = await CollectionStatusService.instance.checkOutFromHospital(
      context: context,
      transactionId: d.id,
      hospitalName: d.hospitalname,
    );
    if (!mounted) return;
    if (!result.ok) {
      await Services().alertOK(context, 'เช็คเอาท์ไม่สำเร็จ', result.errorMessage ?? '');
      return;
    }
    await Services().alertOK(context, result.title ?? 'สำเร็จ', result.message ?? '');
    await getData(force: true);
  }

  void _refreshItemStatus(String id, String status) {
    setState(() {
      for (var i = 0; i < data.length; i++) {
        if (data[i].id == id) {
          data[i].status = status;
          break;
        }
      }
    });
  }

  void gotoChangePage(HospitalsModel parameters) {
    final materialPageRoute = MaterialPageRoute<void>(
      builder: (BuildContext context) => Change(parameters: parameters),
    );
    Navigator.of(context).push(materialPageRoute).then((value) {
      getData();
    });
  }

  void gotoEmpScanPage(HospitalsModel parameters) {
    if (int.parse(parameters.tankhos) < int.parse(parameters.qty)) {
      Services().alertOK(
        context,
        'ลงถังไม่ครบ!!!',
        'โปรดลงถังให้ครบก่อนเก็บขน (${parameters.tankhos}/${parameters.qty} ถัง)',
      );
      return;
    }
    final materialPageRoute = MaterialPageRoute<void>(
      builder: (BuildContext context) => EmpScan(parameters: parameters),
    );
    Navigator.of(context).push(materialPageRoute).then((value) {
      if (!mounted) return;
      final HospitalsModel res = value as HospitalsModel;
      final String id = res.id;
      for (var i = 0; i < data.length; i++) {
        if (id == data[i].id) {
          setState(() {
            data[i].sumwg = res.sumwg;
          });
          break;
        }
      }
    });
  }

  Future<void> getData({bool force = false}) async {
    await _hosServ.loadTransactions(
      context,
      forceRefresh: force,
      onUpdate: (snap) {
        if (!mounted) return;
        setState(() {
          data = snap.items;
          hosCode = snap.hosCode;
          _isRefreshing = snap.isRefreshing;
          _listUpdatedAt = snap.updatedAt;
          _networkFailed = snap.networkFailed;
          _hasMore = snap.hasMore;
          _loadingMore = snap.isLoadingMore;
        });
      },
    );
  }

  void scanQRCODE() {
    HospitalService().scanQrCODE(context).then((qr) {
      if (!mounted) return;
      if (qr == '') return;
      if (hosCode is! List || (hosCode as List).isEmpty) return;
      for (var d in hosCode as List) {
            final String hospitalcode = d['hospital_code'];
            if (qr == hospitalcode) {
              final String hosid = d['id'];
              var foundHos = 0;
              HospitalsModel? hos;
              for (final HospitalsModel dt in data) {
                final String dtHosid = dt.hospitalid;
                if (dtHosid == hosid) {
                  foundHos++;
                  hos = dt;
                }
              }
              if (foundHos == 1 && hos != null) {
                if (int.parse(hos.tankhos) < int.parse(hos.qty)) {
                  gotoChangePage(hos);
                } else {
                  gotoEmpScanPage(hos);
                }
              } else {
                if (foundHos == 0) {
                  Services().alertOK(context, qr, 'ไม่พบรายการสำหรับโรงพยาบาลนี้!!!');
                } else {
                  Services().alertOK(
                    context,
                    qr,
                    'พบโรงพยาบาลนี้มากกว่า 1 รายการ โปรดเลือกทำรายการด้วยตัวเอง',
                  );
                }
              }
              break;
            }
      }
    });
  }
}

/// Expanded actions: travel / check-in / map on one row; proximity for check-in.
class _HospitalCollectionDetailActions extends StatefulWidget {
  const _HospitalCollectionDetailActions({
    required this.d,
    this.bypassProximity = false,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
  });

  final HospitalsModel d;
  final bool bypassProximity;
  final Future<void> Function() onStartDeparture;
  final Future<void> Function() onCheckIn;
  final Future<void> Function() onCheckOut;
  final VoidCallback onOpenMap;
  final VoidCallback onUnload;
  final VoidCallback onCollect;

  @override
  State<_HospitalCollectionDetailActions> createState() =>
      _HospitalCollectionDetailActionsState();
}

class _HospitalCollectionDetailActionsState
    extends State<_HospitalCollectionDetailActions> {
  Timer? _proximityTimer;
  bool _checkingProximity = true;
  bool _withinCheckInRadius = false;
  double? _distanceKm;

  @override
  void initState() {
    super.initState();
    _refreshProximity();
    _proximityTimer = Timer.periodic(
      const Duration(seconds: 15),
      (_) => _refreshProximity(),
    );
  }

  @override
  void dispose() {
    _proximityTimer?.cancel();
    super.dispose();
  }

  Future<void> _refreshProximity() async {
    if (widget.bypassProximity) {
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = true;
        });
      }
      return;
    }
    if (widget.d.hasCheckedIn) {
      if (mounted) {
        setState(() {
          _checkingProximity = false;
          _withinCheckInRadius = false;
        });
      }
      return;
    }
    final result = await HospitalProximity.checkWithinKm(
      hosLat: widget.d.hosptlat,
      hosLng: widget.d.hostlong,
    );
    if (!mounted) return;
    setState(() {
      _checkingProximity = false;
      _withinCheckInRadius = result.within;
      _distanceKm = result.distanceKm;
    });
  }

  void _onDepartPressed() {
    final tracking =
        DriverLocationTrackService.instance.isTrackingTransaction(widget.d.id);
    if (tracking || widget.d.hasDeparted) {
      unawaited(
        Services().alertOK(
          context,
          tracking
              ? 'ติดตามอยู่'
              : 'แจ้งการเดินไปยัง ${widget.d.hospitalname}',
          tracking
              ? 'กำลังส่งตำแหน่งสำหรับรายการนี้อยู่แล้ว'
              : 'แจ้งการเดินทางไปยังสถานที่นี้แล้ว',
        ),
      );
      return;
    }
    unawaited(widget.onStartDeparture());
  }

  void _onCheckInPressed() {
    if (!widget.bypassProximity && !_withinCheckInRadius) {
      final msg = HospitalProximityResult(
        within: false,
        distanceKm: _distanceKm,
        errorMessage: _checkingProximity
            ? 'กำลังตรวจสอบตำแหน่ง…'
            : null,
      ).userMessage;
      unawaited(Services().alertOK(context, 'ไม่สามารถเช็คอินได้', msg));
      if (!_checkingProximity) {
        unawaited(_refreshProximity());
      }
      return;
    }
    unawaited(widget.onCheckIn());
  }

  @override
  Widget build(BuildContext context) {
    final d = widget.d;
    final tracking =
        DriverLocationTrackService.instance.isTrackingTransaction(d.id);
    final canDepart = !d.hasCheckedIn;
    final canCheckIn = !d.hasCheckedIn;
    final canCheckOut = d.hasCheckedIn && !d.isCompleted;
    final departDone = d.hasDeparted || tracking;
    const rowHeight = 52.0;
    const rowFont = 12.0;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (canDepart || canCheckIn) ...[
          Row(
            children: [
              if (canDepart)
                Expanded(
                  child: TesGradientActionButton(
                    label: tracking
                        ? 'ส่งตำแหน่ง…'
                        : 'กำลังเดินทาง',
                    gradientColors: AppGradients.departure,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    enabled: !departDone,
                    onPressed: _onDepartPressed,
                  ),
                ),
              if (canDepart && canCheckIn) const SizedBox(width: AppTheme.gapSm),
              if (canCheckIn)
                Expanded(
                  child: TesGradientActionButton(
                    label: 'ถึงแล้ว',
                    gradientColors: AppGradients.arrived,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    enabled: _withinCheckInRadius && !_checkingProximity,
                    onPressed: _onCheckInPressed,
                  ),
                ),
              if (canCheckIn) const SizedBox(width: AppTheme.gapSm),
              if (canCheckIn)
                Expanded(
                  child: TesGradientActionButton(
                    label: 'แผนที่',
                    gradientColors: AppGradients.mapNav,
                    height: rowHeight,
                    labelFontSize: rowFont,
                    onPressed: widget.onOpenMap,
                  ),
                ),
            ],
          ),
          const SizedBox(height: AppTheme.gapSm),
        ],
        if (canCheckOut) ...[
          TesGradientActionButton(
            label: 'เสร็จสิ้น — เช็คเอาท์',
            subtitle: 'แจ้ง LINE ประเมิน',
            gradientColors: AppGradients.checkout,
            onPressed: () => unawaited(widget.onCheckOut()),
          ),
          const SizedBox(height: AppTheme.gapSm),
        ],
        Row(
          children: [
            if (!canCheckIn)
              Expanded(
                child: TesGradientActionButton(
                  label: 'แผนที่',
                  gradientColors: AppGradients.mapNav,
                  height: rowHeight,
                  labelFontSize: rowFont,
                  onPressed: widget.onOpenMap,
                ),
              ),
            if (!canCheckIn) const SizedBox(width: AppTheme.gapSm),
            Expanded(
              child: TesGradientActionButton(
                label: 'นำถังลง',
                subtitle: '${d.tankhos}/${d.qty} ถัง',
                gradientColors: AppGradients.unload,
                height: rowHeight,
                labelFontSize: rowFont,
                onPressed: widget.onUnload,
              ),
            ),
            const SizedBox(width: AppTheme.gapSm),
            Expanded(
              child: TesGradientActionButton(
                label: 'เก็บขน',
                subtitle: '${Services().fnnum(d.sumwg, 2)} กก',
                gradientColors: AppGradients.factory,
                height: rowHeight,
                labelFontSize: rowFont,
                onPressed: widget.onCollect,
              ),
            ),
          ],
        ),
      ],
    );
  }
}
