import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/factory/factorydtl/factorydtl_loader.dart';
import 'package:flutterapp/factory/factorydtl/factorydtl_ui.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

class FactoryDTLPage extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  const FactoryDTLPage({
    super.key,
    required this.parameters,
    required this.resultTransectionEMP,
  });

  @override
  State<FactoryDTLPage> createState() => _FactoryDTLPageState();
}

class _FactoryDTLPageState extends State<FactoryDTLPage> {
  List<HospTransectionModel> datas = <HospTransectionModel>[];
  final ScrollController scrollController = ScrollController();
  late ResultTransectionEMP resultTransectionEMP;
  double totalTankWeight = 0;
  double totalWasteWeight = 0;
  int tankcarError = 0;
  bool _isLoading = true;

  @override
  void initState() {
    resultTransectionEMP = widget.resultTransectionEMP;
    super.initState();
    Future.delayed(const Duration(milliseconds: 10), getData);
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการกำจัดมูลฝอย',
      actions: [
        IconButton(
          tooltip: 'โหลดใหม่',
          icon: const Icon(Icons.refresh),
          onPressed: () => unawaited(getData()),
        ),
      ],
      body: ListView(
        shrinkWrap: true,
        controller: scrollController,
        children: <Widget>[
          if (_isLoading) const FactoryDtlLoadingBanner(),
          const SizedBox(height: 20),
          Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Text(
                widget.parameters.hospitalname,
                style: GoogleFonts.prompt(
                  color: AppTheme.primary600,
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                ),
              ),
              const SizedBox(height: 3),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: <Widget>[
                  Text(
                    'น้ำหนักขยะทั้งหมด   ',
                    style: GoogleFonts.prompt(color: AppTheme.gray600),
                  ),
                  Text(
                    Services().fnnum(totalWasteWeight, 2),
                    style: GoogleFonts.prompt(
                      color: AppTheme.primary600,
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  Text(' กก.', style: GoogleFonts.prompt(color: AppTheme.gray600)),
                ],
              ),
              const SizedBox(height: 5),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: <Widget>[
                  Text(
                    'น้ำหนักถัง   ',
                    style: AppTheme.prompt(color: AppTheme.gray600, fontSize: 9),
                  ),
                  Text(
                    Services().fnnum(totalTankWeight, 2),
                    style: AppTheme.prompt(color: AppTheme.primary600, fontSize: 9),
                  ),
                  Text(
                    ' กก.',
                    style: AppTheme.prompt(color: AppTheme.gray600, fontSize: 9),
                  ),
                  const SizedBox(width: 5),
                  Text(
                    'น้ำหนักขยะ+ถัง   ',
                    style: AppTheme.prompt(color: AppTheme.gray600, fontSize: 9),
                  ),
                  Text(
                    Services().fnnum(totalTankWeight + totalWasteWeight, 2),
                    style: AppTheme.prompt(color: AppTheme.primary600, fontSize: 9),
                  ),
                  Text(
                    ' กก.',
                    style: AppTheme.prompt(color: AppTheme.gray600, fontSize: 9),
                  ),
                ],
              ),
              const SizedBox(height: 3),
              FactoryDtlWeightTable(datas: datas),
            ],
          ),
          const SizedBox(height: 80),
        ],
      ),
      bottomNavigationBar: FactoryDtlSignBar(
        parameters: widget.parameters,
        resultTransectionEMP: resultTransectionEMP,
        tankcarError: tankcarError,
        onAfterSign: () {
          if (!mounted) return;
          Navigator.of(context).pop('OK');
        },
      ),
    );
  }

  Future<void> getData() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      final snap = await FactoryDtlLoader().load(context, widget.parameters);
      if (!mounted || snap == null) return;
      setState(() {
        resultTransectionEMP = snap.resultTransectionEMP;
        datas = snap.datas;
        totalTankWeight = snap.totalTankWeight;
        totalWasteWeight = snap.totalWasteWeight;
        tankcarError = snap.tankcarError;
      });
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }
}
