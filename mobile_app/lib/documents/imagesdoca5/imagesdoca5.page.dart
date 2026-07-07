import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/printpos/printreceipt.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'imagesdoca5.controller.dart';


class ImagesDocA5Page extends StatefulWidget {
  final String docno;
  final String docname;
  const ImagesDocA5Page({
    super.key,
    required this.docno,
    required this.docname,
  });

  @override
  State<ImagesDocA5Page> createState() => _ImagesDocA5PageState();
}





class _ImagesDocA5PageState extends State<ImagesDocA5Page> {
  ImageDocA5Controller contrl = ImageDocA5Controller();
  bool _isLoading = true;

@override
  void initState() {
  super.initState();
  contrl.docno = widget.docno;
  contrl.docname = widget.docname;
  contrl.doca5 = <DocA5URL>[];
  Future.delayed(const Duration(milliseconds: 100), _loadDocs);
}

  Future<void> _loadDocs() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      await contrl.getData(context, setState);
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }




  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการพิมพ์เอกสาร',
      onRefresh: _loadDocs,
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (_isLoading) _loadingBanner(),
          Expanded(
            child: _isLoading && contrl.doca5.isEmpty
                ? const TesScrollableForRefresh(
                    child: SizedBox.shrink(),
                  )
                : ListView.builder(
              physics: tesRefreshScrollPhysics,
              shrinkWrap: true,
              itemCount: contrl.doca5.length,
              itemBuilder: (context, index) {
                return Material(
                  color: AppTheme.gray50,
                  child: InkWell(
                      onTap: () {
                        contrl.sendimagetoexternal(index);
                      },  
                      child: Padding(
                        padding: const EdgeInsets.fromLTRB(0, 8, 0, 8),
                        child: Image.memory(base64Decode(contrl.doca5[index].url)),
                      ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
      bottomNavigationBar: TesBottomBar(child: btnPrintReceipt()),
    );
  }

  Widget btnPrintReceipt() {
    return TesGradientActionButton(
      label: 'พิมพ์ฉบับย่อ',
      height: 48,
      gradientColors: AppGradients.scanQr,
      onPressed: () async {
        final docno = contrl.docno;

        final sv = Services();
        sv.apiUrl =
            'api/mobile/documents/receipt?no=${Uri.encodeQueryComponent(docno)}';
        final envelope = await sv.getEnvelope(null);
        if (!mounted) return;
        if (!envelope.success || envelope.data is! Map) {
          await sv.alertOK(
            context,
            'ใบเสร็จ',
            envelope.userMessage.isNotEmpty
                ? envelope.userMessage
                : (envelope.message.isNotEmpty
                    ? envelope.message
                    : 'ไม่สามารถสร้างใบเสร็จ'),
          );
          return;
        }
        final thermal = Map<String, dynamic>.from(envelope.data as Map);
        if (!mounted) return;
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => PrintReceipt([
              {
                'docno': docno,
                ...thermal,
              },
            ]),
          ),
        );
      },
    );
  }

  Widget _loadingBanner() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const SizedBox(
            width: 18,
            height: 18,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 10),
          Text(
            'กำลังโหลดเอกสาร…',
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }

}