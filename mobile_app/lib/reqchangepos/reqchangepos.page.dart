import 'package:flutter/material.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.controller.dart';
import 'package:flutterapp/reqchangepos/reqchangepos_labels.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

class ReqChangePosPage extends StatefulWidget {
  const ReqChangePosPage({super.key});

  @override
  State<ReqChangePosPage> createState() => _ReqChangePosPageState();
}

class _ReqChangePosPageState extends State<ReqChangePosPage> {
  final ReqChangePosController contrl = ReqChangePosController();
  bool _loadingHome = true;
  bool _loadingDest = false;

  @override
  void initState() {
    super.initState();
    Future.microtask(_refreshHome);
  }

  @override
  void dispose() {
    contrl.editingController.dispose();
    contrl.noteController.dispose();
    contrl.manualQrController.dispose();
    super.dispose();
  }

  Future<void> _refreshHome() async {
    if (!mounted) return;
    setState(() => _loadingHome = true);
    try {
      await contrl.loadMyRequests(context, setState);
    } finally {
      if (mounted) setState(() => _loadingHome = false);
    }
  }

  Future<void> _startScan() async {
    if (contrl.busy) return;
    FocusScope.of(context).unfocus();
    final qr = await contrl.scanQr(context);
    if (!mounted || qr.isEmpty) return;
    await contrl.lookupTank(context, setState, qr);
  }

  Future<void> _lookupManual() async {
    if (contrl.busy) return;
    FocusScope.of(context).unfocus();
    await contrl.lookupTank(context, setState, contrl.manualQrController.text);
  }

  Future<void> _goDestination() async {
    setState(() {
      contrl.step = 'destination';
      _loadingDest = true;
    });
    try {
      if (contrl.allDestinations.isEmpty) {
        await contrl.loadDestinations(context, setState);
      } else {
        contrl.filterDestinations(contrl.editingController.text, setState);
      }
    } finally {
      if (mounted) setState(() => _loadingDest = false);
    }
  }

  void _back() {
    FocusScope.of(context).unfocus();
    if (contrl.step == 'confirm') {
      setState(() => contrl.step = 'destination');
      return;
    }
    if (contrl.step == 'destination') {
      setState(() => contrl.step = 'preview');
      return;
    }
    if (contrl.step == 'preview') {
      setState(() {
        contrl.resetWizard();
        contrl.step = 'home';
      });
      return;
    }
    Navigator.pop(context, null);
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: contrl.step == 'home' && !contrl.busy,
      onPopInvokedWithResult: (didPop, result) {
        if (didPop) return;
        _back();
      },
      child: TesScreenScaffold(
        title: 'ร้องขอเปลี่ยนข้อมูลถัง',
        onRefresh: contrl.step == 'home' ? _refreshHome : null,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: contrl.busy ? null : _back,
        ),
        body: switch (contrl.step) {
          'preview' => _previewStep(),
          'destination' => _destinationStep(),
          'confirm' => _confirmStep(),
          _ => _homeStep(),
        },
      ),
    );
  }

  Widget _homeStep() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (_loadingHome) const InlineLoadingBanner(message: 'กำลังโหลดคำขอ…'),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapLg,
            AppTheme.screenPaddingH,
            AppTheme.gapSm,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                'เจอถังที่ข้อมูลไม่ตรงหน้างาน? สแกนถังก่อน แล้วเลือกปลายทางที่ถูกต้อง',
                style: GoogleFonts.prompt(fontSize: 13, color: AppTheme.gray600),
              ),
              const SizedBox(height: AppTheme.gapLg),
              FilledButton.icon(
                onPressed: _startScan,
                style: FilledButton.styleFrom(
                  backgroundColor: AppTheme.primary700,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                ),
                icon: const Icon(Icons.qr_code_scanner),
                label: Text(
                  'สแกนถังเพื่อร้องขอ',
                  style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
                ),
              ),
              const SizedBox(height: AppTheme.gapMd),
              TextField(
                controller: contrl.manualQrController,
                decoration: InputDecoration(
                  labelText: 'หรือพิมพ์คิวอาร์ / รหัสถัง',
                  suffixIcon: IconButton(
                    icon: const Icon(Icons.search),
                    onPressed: _lookupManual,
                  ),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                  ),
                ),
                textInputAction: TextInputAction.search,
                onSubmitted: (_) => _lookupManual(),
              ),
              const SizedBox(height: AppTheme.gapXl),
              Text(
                'คำขอของฉัน',
                style: GoogleFonts.prompt(
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.gray800,
                ),
              ),
            ],
          ),
        ),
        Expanded(
          child: !_loadingHome && contrl.reqData.isEmpty
              ? Center(
                  child: Text(
                    'ยังไม่มีคำขอ',
                    style: GoogleFonts.prompt(color: AppTheme.gray500),
                  ),
                )
              : ListView.builder(
                  physics: tesRefreshScrollPhysics,
                  padding: const EdgeInsets.fromLTRB(
                    AppTheme.screenPaddingH,
                    0,
                    AppTheme.screenPaddingH,
                    88,
                  ),
                  itemCount: contrl.reqData.length,
                  itemBuilder: (context, index) => _requestCard(contrl.reqData[index]),
                ),
        ),
      ],
    );
  }

  Widget _requestCard(ReqChangePosReqDataModel row) {
    final tone = switch (row.status) {
      'approved' => (AppTheme.successContainer, AppTheme.successDark),
      'rejected' => (AppTheme.errorContainer, AppTheme.errorDark),
      'cancelled' => (AppTheme.gray100, AppTheme.gray600),
      _ => (AppTheme.warningContainer, AppTheme.warningDark),
    };

    return TesListCard(
      margin: const EdgeInsets.only(bottom: AppTheme.gapMd),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  row.qrcode,
                  style: GoogleFonts.prompt(
                    fontWeight: FontWeight.w700,
                    fontSize: 15,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: tone.$1,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Text(
                  row.statusLabel,
                  style: GoogleFonts.prompt(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: tone.$2,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            'ไปที่: ${row.dataname}',
            style: GoogleFonts.prompt(fontSize: 13, color: AppTheme.gray700),
          ),
          if (row.createdAt.isNotEmpty)
            Text(
              row.createdAt,
              style: GoogleFonts.prompt(fontSize: 11, color: AppTheme.gray500),
            ),
          if (row.rejectReason.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(
                'เหตุผลปฏิเสธ: ${row.rejectReason}',
                style: GoogleFonts.prompt(fontSize: 12, color: AppTheme.errorDark),
              ),
            ),
          if (row.isPending)
            Align(
              alignment: Alignment.centerRight,
              child: TextButton(
                onPressed: () async {
                  final ok = await Services().alertYesNo(
                    context,
                    'ยกเลิกคำขอ',
                    'ยืนยันยกเลิกคำขอถัง #${row.qrcode}?',
                  );
                  if (ok == true && mounted) {
                    await contrl.cancelRequest(context, setState, row);
                  }
                },
                child: Text(
                  'ยกเลิก',
                  style: GoogleFonts.prompt(color: AppTheme.error, fontWeight: FontWeight.w600),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _previewStep() {
    final tank = contrl.tank!;
    return ListView(
      padding: const EdgeInsets.all(AppTheme.screenPaddingH),
      children: [
        Text(
          'ข้อมูลถังปัจจุบัน',
          style: GoogleFonts.prompt(fontSize: 16, fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: AppTheme.gapLg),
        TesListCard(
          margin: EdgeInsets.zero,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _infoRow('คิวอาร์', tank.qrcode),
              _infoRow('รหัสถัง', tank.tankCode.isEmpty ? '—' : tank.tankCode),
              _infoRow('ตำแหน่งปัจจุบัน', tank.currentLocationLabel),
              if (tank.routes.isNotEmpty) _infoRow('สาย', tank.routes.join(', ')),
            ],
          ),
        ),
        const SizedBox(height: AppTheme.gapXl),
        FilledButton(
          onPressed: _goDestination,
          style: FilledButton.styleFrom(
            backgroundColor: AppTheme.primary700,
            foregroundColor: Colors.white,
            padding: const EdgeInsets.symmetric(vertical: 14),
          ),
          child: Text(
            'เลือกปลายทางใหม่',
            style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
          ),
        ),
        TextButton(
          onPressed: _startScan,
          child: Text('สแกนถังอื่น', style: GoogleFonts.prompt()),
        ),
      ],
    );
  }

  Widget _destinationStep() {
    const tabs = [
      ('hos', 'รพ.'),
      ('car', 'รถ'),
      ('fac', 'ศูนย์'),
      ('zon', 'สาย'),
    ];

    return Column(
      children: [
        if (_loadingDest) const InlineLoadingBanner(message: 'กำลังโหลดปลายทาง…'),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapLg,
            AppTheme.screenPaddingH,
            AppTheme.gapSm,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                'ถัง ${contrl.tank?.qrcode ?? ''} ควรอยู่ที่ไหน?',
                style: GoogleFonts.prompt(fontWeight: FontWeight.w600, fontSize: 15),
              ),
              const SizedBox(height: AppTheme.gapMd),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    for (final tab in tabs)
                      Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: _DestTypeChip(
                          icon: reqChangePosDestinationIcon(tab.$1),
                          label: tab.$2,
                          selected: contrl.destTab == tab.$1,
                          onTap: () => contrl.setDestTab(tab.$1, setState),
                        ),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: AppTheme.gapMd),
              TextField(
                controller: contrl.editingController,
                onChanged: (v) => contrl.filterDestinations(v, setState),
                decoration: InputDecoration(
                  labelText: 'ค้นหา',
                  prefixIcon: const Icon(Icons.search),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                  ),
                ),
              ),
            ],
          ),
        ),
        Expanded(
          child: contrl.filteredDestinations.isEmpty
              ? Center(
                  child: Text(
                    'ไม่พบปลายทาง',
                    style: GoogleFonts.prompt(color: AppTheme.gray500),
                  ),
                )
              : ListView.builder(
                  padding: const EdgeInsets.fromLTRB(
                    AppTheme.screenPaddingH,
                    0,
                    AppTheme.screenPaddingH,
                    24,
                  ),
                  itemCount: contrl.filteredDestinations.length,
                  itemBuilder: (context, index) {
                    final item = contrl.filteredDestinations[index];
                    return TesListCard(
                      onTap: () => contrl.selectDestination(item, setState),
                      margin: const EdgeInsets.only(bottom: AppTheme.gapMd),
                      child: Row(
                        children: [
                          Container(
                            width: 40,
                            height: 40,
                            decoration: BoxDecoration(
                              color: AppTheme.primary100,
                              borderRadius:
                                  BorderRadius.circular(AppTheme.radiusSm),
                            ),
                            child: Icon(
                              reqChangePosDestinationIcon(item.type),
                              color: AppTheme.primary700,
                              size: 22,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Text(
                              reqChangePosDestinationLabel(item.type, item.name),
                              style: AppTheme.prompt(
                                fontSize: 15,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                          const Icon(
                            Icons.chevron_right_rounded,
                            color: AppTheme.gray400,
                          ),
                        ],
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }

  Widget _confirmStep() {
    final tank = contrl.tank!;
    final destLabel = reqChangePosDestinationLabel(contrl.dataType, contrl.dataName);

    return ListView(
      padding: const EdgeInsets.all(AppTheme.screenPaddingH),
      children: [
        Text(
          'ยืนยันคำขอ',
          style: GoogleFonts.prompt(fontSize: 16, fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: AppTheme.gapLg),
        TesListCard(
          margin: EdgeInsets.zero,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _infoRow('ถัง', tank.qrcode),
              _infoRow('จาก', tank.currentLocationLabel),
              _infoRow('ไป', destLabel),
            ],
          ),
        ),
        const SizedBox(height: AppTheme.gapLg),
        TextField(
          controller: contrl.noteController,
          maxLines: 3,
          maxLength: 500,
          decoration: InputDecoration(
            labelText: 'หมายเหตุ (ไม่บังคับ)',
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            ),
          ),
        ),
        const SizedBox(height: AppTheme.gapXl),
        FilledButton(
          onPressed: () => contrl.submit(context, setState),
          style: FilledButton.styleFrom(
            backgroundColor: AppTheme.primary700,
            foregroundColor: Colors.white,
            padding: const EdgeInsets.symmetric(vertical: 14),
          ),
          child: Text(
            'ส่งคำขอ',
            style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
          ),
        ),
      ],
    );
  }

  Widget _infoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
            child: Text(
              label,
              style: GoogleFonts.prompt(fontSize: 13, color: AppTheme.gray500),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: GoogleFonts.prompt(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: AppTheme.gray800,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _DestTypeChip extends StatelessWidget {
  const _DestTypeChip({
    required this.icon,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? AppTheme.primary100 : Colors.white,
      borderRadius: BorderRadius.circular(AppTheme.radiusMd),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(
              color: selected ? AppTheme.primary200 : AppTheme.gray200,
            ),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                icon,
                size: 18,
                color: selected ? AppTheme.primary700 : AppTheme.gray500,
              ),
              const SizedBox(width: 6),
              Text(
                label,
                style: AppTheme.prompt(
                  fontSize: 13,
                  fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                  color: selected ? AppTheme.primary800 : AppTheme.gray700,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
