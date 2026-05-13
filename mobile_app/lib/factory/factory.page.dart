import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.page.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/factory/factory.controller.dart';
import 'package:flutterapp/factory/factorydtl/factorydtl.page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

class FactoryPage extends StatefulWidget {
  const FactoryPage({super.key});

  @override
  State<FactoryPage> createState() => _FactoryPageState();
}

class _FactoryPageState extends State<FactoryPage> {
  List<HospitalsModel> data = <HospitalsModel>[];

  @override
  void initState() {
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
          onPressed: getData,
        ),
      ],
      body: data.isEmpty
            ? Center(
                child: Text(
                  'ไม่มีรายการ',
                  style: AppTheme.prompt(
                    fontSize: 15,
                    color: AppTheme.gray600,
                  ),
                ),
              )
            : ListView.builder(
                padding: const EdgeInsets.only(
                  top: AppTheme.gapMd,
                  bottom: AppTheme.gapXl,
                ),
                itemCount: data.length,
                itemBuilder: (context, index) {
                  final d = data[index];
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
                              Text(
                                'วันที่: ${d.docdate}   #${d.orderno}    Ref.${d.refno}',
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
              ),
    );
  }

  Widget expandScanQrCode(HospitalsModel d) {
    if (data.isEmpty) {
      return const SizedBox.shrink();
    }
    return Row(
      children: <Widget>[
        Expanded(
          child: TesGradientActionButton(
            label: 'แผนที่',
            gradientColors: const [
              Color(0xFF059669),
              Color(0xFF34D399),
            ],
            onPressed: () {
              FactoryServices().openMapsSheet(
                context,
                d.factoryname,
                d.factoryname,
                d.faclat,
                d.faclong,
              );
            },
          ),
        ),
        SizedBox(width: AppTheme.gapSm),
        Expanded(
          child: TesGradientActionButton(
            label: 'นำถังลง',
            gradientColors: const [
              Color(0xFFF59E0B),
              Color(0xFFFBBF24),
            ],
            onPressed: () => gotoChangePage(d),
          ),
        ),
        SizedBox(width: AppTheme.gapSm),
        Expanded(
          child: TesGradientActionButton(
            label: 'น้ำหนัก',
            subtitle: '${Services().fnnum(d.sumwg, 2)} กก',
            gradientColors: const [
              AppTheme.primary700,
              AppTheme.primary500,
            ],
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
    var pr = ProgressDialog(context);
    pr = ProgressDialog(
      context,
      type: ProgressDialogType.plain,
      isDismissible: true,
      showLogs: true,
    );
    await pr.show();
    if (!mounted) return;

    final emp = EmpSacnController();
    final transectionid = parameters.id.toString();
    emp.getData(transectionid, context).then((res) {
      if (!mounted) return;
      pr.hide();
      final ResultTransectionEMP resultTransectionEMP = res;
      final materialPageRoute = MaterialPageRoute<void>(
        builder: (BuildContext context) => FactoryDTLPage(
          parameters: parameters,
          resultTransectionEMP: resultTransectionEMP,
        ),
      );
      Navigator.of(context).push(materialPageRoute).then((value) {
        if (!mounted) return;
        Future.delayed(const Duration(milliseconds: 100), getData);
      });
    }).catchError((err) {
      if (!mounted) return;
      pr.hide();
      debugPrint('error4!!! getData(): $err');
    });
  }

  void getData() {
    setState(() {
      data = <HospitalsModel>[];
    });
    FactoryServices().getTransection(context).then((value) {
      if (!mounted) return;
      setState(() {
        data = value;
      });
    }).catchError((onError) {
      debugPrint('$onError');
    });
  }
}
