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

@override
  void initState() {
  super.initState();
  contrl.docno = widget.docno;
  contrl.docname = widget.docname;
  contrl.doca5 = <DocA5URL>[];
  Future.delayed(const Duration(milliseconds: 100),(){
    if (!mounted) return;
    contrl.getData(context, setState);

  });
}




  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการพิมพ์เอกสาร',
      body: ListView.builder(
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
      bottomNavigationBar: TesBottomBar(child: btnPrintReceipt()),
    );
  }

  Widget btnPrintReceipt() {
    return TesGradientActionButton(
      label: 'พิมพ์ฉบับย่อ',
      height: 48,
      gradientColors: const [Color(0xFFF57F17), Color(0xFFFDD835)],
      onPressed: () async {
        final docno = contrl.docno;

        final sv = Services();
        sv.apiUrl =
            'api/mobile/documents/a5?no=${Uri.encodeQueryComponent(docno)}&doc=receipt';
        final msg = await sv.getData(null, context, null);
        final code = msg['statusCode'];
        final okHttp = code == 200 || code.toString() == '200';
        if (!mounted) return;
        if (!okHttp) {
          await sv.alertOK(context, 'ใบเสร็จ', 'HTTP ${msg['statusCode']}');
          return;
        }
        final body = json.decode(msg['body'].toString()) as Map<String, dynamic>;
        final fn = body['fnsuccess']?.toString() ?? '';
        final raw = body['data'];
        if (fn != 'true' || raw is! List<dynamic> || raw.isEmpty) {
          await sv.alertOK(
            context,
            'ใบเสร็จ',
            body['message']?.toString() ?? 'ไม่สามารถสร้างใบเสร็จ',
          );
          return;
        }
        final map = raw.first as Map<String, dynamic>;
        final b64 = map['URL']?.toString() ?? '';
        if (b64.isEmpty) {
          await sv.alertOK(context, 'ใบเสร็จ', 'ไม่มีข้อมูลรูป');
          return;
        }
        if (!mounted) return;
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => PrintReceipt(<Map<String, dynamic>>[
              {
                'title': 'ใบเสร็จ (Laravel)',
                'docno': docno,
                'preview_png_base64': b64,
                'price': 0,
                'qty': 0,
                'total_price': 0,
              },
            ]),
          ),
        );
      },
    );
  }

}