import 'package:flutter/material.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.controller.dart';
import 'package:flutterapp/reqchangepos/reqchangepos_labels.dart';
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
  ReqChangePosController contrl = ReqChangePosController();
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    contrl.dataid = '';
    contrl.dataType = '';
    contrl.dataName = '';
    contrl.rowid = '';
    contrl.inactive = '0';
    Future.delayed(const Duration(milliseconds: 10), getDATA);
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ร้องขอเปลี่ยนข้อมูลถัง',
      onRefresh: getDATA,
      leading: IconButton(
        icon: const Icon(Icons.arrow_back),
        onPressed: () => Navigator.pop(context, null),
      ),
      body: searchData(),
      floatingActionButton: _fab(),
    );
  }

  Widget? _fab() {
    if (contrl.dataid == '' || contrl.dataName == contrl.txtClickSelectData) {
      return null;
    }
    return FloatingActionButton.extended(
      onPressed: () {
        contrl.scanQR(context, setState).then((qr) {
          if (!mounted) return;
          contrl.rowid = '';
          contrl.inactive = '0';
          if (qr != '') {
            contrl.saveDATA(context, setState, qr);
          }
        });
      },
      backgroundColor: AppTheme.primary600,
      foregroundColor: Colors.white,
      icon: const Icon(Icons.qr_code_scanner),
      label: Text(
        'สแกนคิวอาร์โค้ด',
        style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
      ),
    );
  }

  Widget searchData() {
    if (contrl.dataid != '') {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Material(
            color: AppTheme.primaryContainer,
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
                  vertical: 14,
                ),
                child: Text(
                  'ลงถังไว้ที่ : ${contrl.dataName}',
                  style: GoogleFonts.prompt(
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.primary700,
                  ),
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
              'คิวอาร์โค้ดที่ต้องการเปลี่ยนข้อมูล (${contrl.reqData.length}ถัง)',
              style: GoogleFonts.prompt(
                fontSize: 16,
                fontWeight: FontWeight.w600,
                color: const Color(0xFFF59E0B),
              ),
            ),
          ),
          Expanded(child: listTank()),
        ],
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: <Widget>[
        if (_isLoading) const InlineLoadingBanner(message: 'กำลังโหลดรายการ…'),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapLg,
            AppTheme.screenPaddingH,
            AppTheme.gapSm,
          ),
          child: TextField(
            onChanged: (value) {
              contrl.filterSearchResults(context, setState, value);
            },
            controller: contrl.editingController,
            decoration: InputDecoration(
              labelText: 'ค้นหา',
              hintText: 'ค้นหา',
              prefixIcon: const Icon(Icons.search),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              ),
            ),
          ),
        ),
        Expanded(
          child: _isLoading && contrl.host.isEmpty
              ? const SizedBox.shrink()
              : contrl.host.isEmpty
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(AppTheme.screenPaddingH),
                        child: Text(
                          'ไม่พบรายการปลายทาง',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.prompt(
                            fontSize: 15,
                            color: AppTheme.gray600,
                          ),
                        ),
                      ),
                    )
                  : ListView.builder(
            physics: tesRefreshScrollPhysics,
            padding: const EdgeInsets.only(bottom: 88),
            itemCount: contrl.host.length,
            itemBuilder: (context, index) {
              return TesListCard(
                onTap: () {
                  setState(() {
                    contrl.dataid = contrl.host[index].id;
                    contrl.dataType = contrl.host[index].type;
                    contrl.dataName = contrl.host[index].name;
                  });
                },
                padding: const EdgeInsets.symmetric(
                  vertical: AppTheme.gapMd,
                ),
                child: Align(
                  alignment: Alignment.centerLeft,
                  child: Text(
                    dispName(index),
                    style: GoogleFonts.prompt(
                      fontSize: 15,
                      color: AppTheme.gray800,
                    ),
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  String dispName(int i) {
    return reqChangePosDestinationLabel(
      contrl.host[i].type,
      contrl.host[i].name,
    );
  }

  Widget listTank() {
    return ListView.builder(
      physics: tesRefreshScrollPhysics,
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.gapSm),
      itemCount: contrl.reqData.length,
      itemBuilder: (context, index) {
        return Card(
          margin: const EdgeInsets.symmetric(
            vertical: 4,
            horizontal: AppTheme.gapSm,
          ),
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            side: const BorderSide(color: AppTheme.gray200),
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
            child: Row(
              children: [
                SizedBox(
                  width: 22,
                  child: Text(
                    '${index + 1}.',
                    style: GoogleFonts.prompt(fontSize: 11),
                  ),
                ),
                SizedBox(
                  width: 72,
                  child: Text(
                    contrl.reqData[index].qrcode,
                    style: GoogleFonts.prompt(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
                Expanded(
                  child: Text(
                    contrl.reqData[index].dataname,
                    style: GoogleFonts.prompt(fontSize: 11),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                TextButton(
                  style: TextButton.styleFrom(
                    foregroundColor: AppTheme.error,
                    padding: EdgeInsets.zero,
                    minimumSize: Size.zero,
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  ),
                  onPressed: () {
                    if (contrl.dataName == '' ||
                        contrl.dataName == contrl.txtClickSelectData) {
                      Services().alertOK(
                        context,
                        'ลงถังไว้ที่',
                        'โปรดกดเลือก ลงถังไว้ที่',
                      );
                      return;
                    }
                    final qr = contrl.reqData[index].qrcode;
                    Services()
                        .alertYesNo(
                      context,
                      'ลบรายการ!!!',
                      'ยืนยันลบคิวอาร์ #$qr ลบหรือไม่!!!',
                    )
                        .then((value) {
                      if (value != true) return;
                      if (!context.mounted) return;
                      contrl.rowid = contrl.reqData[index].id;
                      contrl.dataid = contrl.reqData[index].dataid;
                      contrl.dataType = contrl.reqData[index].datatype;
                      contrl.inactive = '1';
                      contrl.saveDATA(context, setState, qr);
                    });
                  },
                  child: Text(
                    'ลบ',
                    style: GoogleFonts.prompt(
                      fontSize: 11,
                      color: AppTheme.error,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Future<void> getDATA() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      await contrl.getDataByUser(context, setState);
      if (!mounted) return;
      contrl.host.clear();
      contrl.duplicatehost.clear();
      await contrl.getALLName(context, setState);
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }
}
