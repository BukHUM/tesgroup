import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';
import 'package:google_fonts/google_fonts.dart';

import 'manual.controller.dart';
import 'manual.model.dart';

class ManualPage extends StatefulWidget {
  const ManualPage({super.key});

  @override
  State<ManualPage> createState() => _ManualPageState();
}

class _ManualPageState extends State<ManualPage> {
  ManualController contrl = ManualController();

  @override
  void initState() {
    super.initState();
    contrl.dataid = '';
    contrl.dataType = '';
    contrl.dataName = '';
    contrl.rowid = '';
    contrl.inactive = '0';
    contrl.scanQrBin.initStateBluetooth(context);
    Future.delayed(const Duration(milliseconds: 10), getDATA);
  }

  @override
  void dispose() {
    if (contrl.scanQrBin.btSevices.isConnectedBluetooth) {
      contrl.scanQrBin.btSevices.connection?.dispose();
    }
    super.dispose();
  }

  Widget detectBluetooth() {
    final connected = contrl.scanQrBin.btSevices.isConnectedBluetooth;
    return IconButton(
      icon: Icon(
        Icons.bluetooth,
        size: 28,
        color: connected ? AppTheme.primary600 : AppTheme.error,
      ),
      tooltip: connected ? 'บลูทูธเชื่อมต่อแล้ว' : 'บลูทูธไม่ได้เชื่อมต่อ',
      onPressed: () {},
    );
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(null);
      },
      child: TesScreenScaffold(
        title: 'ทำรายการฉุกเฉิน',
        actions: [detectBluetooth()],
        body: searchData(),
        bottomNavigationBar: btnScanQrCode(),
      ),
    );
  }

  Widget? btnScanQrCode() {
    if (contrl.dataid == '' ||
        contrl.dataName == contrl.txtClickSelectData) {
      return null;
    }
    return TesBottomBar(
      child: Row(
        children: [
          Expanded(
            child: FilledButton.icon(
              onPressed: () {
                contrl.scanQR(context, setState).then((qrcode) {
                  if (!mounted) return;
                  if (qrcode != '') {
                    contrl.addQrCodeScanToLocalStorage(
                      context,
                      setState,
                      qrcode,
                      '',
                    );
                  }
                });
              },
              icon: const FaIcon(FontAwesomeIcons.qrcode, size: 16),
              label: const Text('สแกน+BT'),
            ),
          ),
          const SizedBox(width: AppTheme.gapMd),
          Expanded(
            child: OutlinedButton.icon(
              style: OutlinedButton.styleFrom(
                backgroundColor: AppTheme.warningContainer,
                foregroundColor: AppTheme.warningDark,
                side: BorderSide(color: AppTheme.warning.withValues(alpha: 0.5)),
              ),
              onPressed: () {
                Services()
                    .showDialogEnterData(
                      context,
                      'ไม่มีคิวอาร์',
                      'กรอกน้ำหนักขยะ(กก.)',
                    )
                    .then((weight) {
                  if (!mounted) return;
                  if (weight == '') return;
                  contrl.addQrCodeScanToLocalStorage(
                    context,
                    setState,
                    '01-0000000',
                    weight,
                  );
                });
              },
              icon: const FaIcon(FontAwesomeIcons.keyboard, size: 16),
              label: const Text('ไม่มีคิวอาร์'),
            ),
          ),
        ],
      ),
    );
  }

  Widget searchData() {
    if (contrl.dataid != '') {
      return Column(
        children: [
          Material(
            color: AppTheme.successContainer,
            child: InkWell(
              onTap: () {
                contrl.filterSearchResults(
                  context,
                  setState,
                  contrl.editingController.text,
                );
                setState(() {
                  contrl.dataid = '';
                  contrl.dataType = '';
                  contrl.dataName = '';
                });
              },
              child: Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: AppTheme.screenPaddingH,
                  vertical: 12,
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.arrow_back_rounded,
                      size: 20,
                      color: AppTheme.successDark,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        'สำหรับ : ${contrl.dataName}',
                        style: AppTheme.prompt(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.successDark,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppTheme.screenPaddingH,
              AppTheme.gapLg,
              AppTheme.screenPaddingH,
              AppTheme.gapSm,
            ),
            child: Text(
              'คิวอาร์โค้ดที่ต้องการเปลี่ยนข้อมูล (${contrl.datas.length} ถัง)',
              style: AppTheme.prompt(
                fontSize: 15,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary700,
              ),
            ),
          ),
          _tableHeader(),
          const SizedBox(height: 4),
          Expanded(child: listTank()),
        ],
      );
    }

    return Column(
      children: <Widget>[
        _emergencyInfoBox(),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
          ),
          child: TextField(
            onChanged: (value) {
              contrl.filterSearchResults(context, setState, value);
            },
            controller: contrl.editingController,
            style: GoogleFonts.prompt(fontSize: 15),
            decoration: InputDecoration(
              labelText: 'ค้นหา',
              hintText: 'ทะเบียนรถ / รพ. / ศูนย์ / สาย',
              prefixIcon: const Icon(Icons.search_rounded),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              ),
            ),
          ),
        ),
        Expanded(
          child: ListView.builder(
            padding: const EdgeInsets.only(bottom: AppTheme.gapXl),
            itemCount: contrl.allPOS.length,
            itemBuilder: (context, index) {
              return TesListCard(
                onTap: () {
                  setState(() {
                    contrl.dataid = contrl.allPOS[index].id;
                    contrl.dataType = contrl.allPOS[index].type;
                    contrl.dataName = contrl.allPOS[index].name;
                  });
                  contrl.getAddQrCodeLocalStorage().then((value) {
                    contrl.datas = <ManualDataModel>[];
                    setState(() {
                      contrl.datas.addAll(value);
                    });
                  });
                },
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
                      child: const Icon(
                        Icons.local_shipping_outlined,
                        color: AppTheme.primary700,
                        size: 22,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        dispName(index),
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

  Widget _emergencyInfoBox() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapLg,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: const Color(0xFFFEE2E2),
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.error.withValues(alpha: 0.45)),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(
              Icons.info_outline_rounded,
              size: 20,
              color: AppTheme.error,
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                'รอให้แม๊ก + อาร์ม เช็คขั้นตอนการทำงานหน้างาน',
                style: AppTheme.prompt(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: const Color(0xFF991B1B),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _tableHeader() {
    TextStyle hdr = AppTheme.prompt(
      fontSize: 11,
      fontWeight: FontWeight.w600,
      color: AppTheme.gray600,
    );
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Row(
        children: [
          SizedBox(width: 28, child: Text('#', style: hdr, textAlign: TextAlign.center)),
          const SizedBox(width: 4),
          Expanded(flex: 3, child: Text('คิวอาร์โค้ด', style: hdr)),
          Expanded(flex: 2, child: Text('นน.ถัง', style: hdr, textAlign: TextAlign.right)),
          Expanded(flex: 2, child: Text('นน.ขยะ', style: hdr, textAlign: TextAlign.right)),
          Expanded(flex: 2, child: Text('รวม', style: hdr, textAlign: TextAlign.right)),
          SizedBox(width: 44, child: Text('ลบ', style: hdr, textAlign: TextAlign.center)),
        ],
      ),
    );
  }

  String dispName(int i) {
    if (contrl.allPOS[i].type == 'car') {
      return 'ทะเบียนรถ: ${contrl.allPOS[i].name}';
    }
    if (contrl.allPOS[i].type == 'hos') {
      return 'รพ: ${contrl.allPOS[i].name}';
    }
    if (contrl.allPOS[i].type == 'fac') {
      return 'ศูนย์: ${contrl.allPOS[i].name}';
    }
    if (contrl.allPOS[i].type == 'zon') {
      return 'สาย: ${contrl.allPOS[i].name}';
    }
    return '';
  }

  Widget listTank() {
    return ListView.builder(
      padding: const EdgeInsets.only(bottom: 100),
      itemCount: contrl.datas.length,
      itemBuilder: (context, index) {
        final qid = contrl.datas[index].qid;
        final qr = contrl.getQrCodeInLocalStorage(qid);
        final tankW = contrl.getTankWeightInLocalStorage(qid);
        final wasteW = Services().fnnum(
          (double.parse(contrl.datas[index].wg) -
              double.parse(tankW)),
          2,
        );
        final totalW = Services().fnnum(
          Services().fnnum(double.parse(contrl.datas[index].wg), 2),
          2,
        );

        return TesListCard(
          margin: const EdgeInsets.symmetric(
            horizontal: AppTheme.screenPaddingH,
            vertical: 3,
          ),
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
          child: Row(
            children: [
              SizedBox(
                width: 28,
                child: Text(
                  '${index + 1}.',
                  style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray600),
                  textAlign: TextAlign.center,
                ),
              ),
              Expanded(
                flex: 3,
                child: Text(qr, style: AppTheme.prompt(fontSize: 11)),
              ),
              Expanded(
                flex: 2,
                child: Text(
                  tankW,
                  style: AppTheme.prompt(fontSize: 10),
                  textAlign: TextAlign.right,
                ),
              ),
              Expanded(
                flex: 2,
                child: Text(
                  wasteW,
                  style: AppTheme.prompt(fontSize: 10),
                  textAlign: TextAlign.right,
                ),
              ),
              Expanded(
                flex: 2,
                child: Text(
                  totalW,
                  style: AppTheme.prompt(fontSize: 10),
                  textAlign: TextAlign.right,
                ),
              ),
              SizedBox(
                width: 44,
                child: IconButton(
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(),
                  icon: const Icon(
                    Icons.delete_outline_rounded,
                    color: AppTheme.error,
                    size: 22,
                  ),
                  onPressed: () {
                    Services()
                        .alertYesNo(
                          context,
                          'ลบรายการ!!!',
                          'ยืนยันลบคิวอาร์ #$qr ลบหรือไม่!!!',
                        )
                        .then((value) {
                      if (value != true) return;
                      if (!context.mounted) return;
                      contrl.removeQrCodeScanToLocalStorage(
                        context,
                        setState,
                        index,
                      );
                    });
                  },
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  void getDATA() {
    contrl.dataid = '';
    contrl.getDATA().then((value) {
      setState(() {
        contrl.duplicatehost.addAll(value);
        contrl.allPOS.addAll(value);
      });
    });

    contrl.getAllQrCodeLocalStorage().then((value) {
      contrl.qrCODE.addAll(value);
    });
  }
}
