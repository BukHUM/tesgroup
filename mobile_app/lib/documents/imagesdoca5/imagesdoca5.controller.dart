import 'dart:convert';

import 'package:flutterapp/utils/services.dart';
import 'package:share_plus/share_plus.dart';

class ImageDocA5Controller {
  String docno = '';
  String docname = '';
  List<DocA5URL> doca5 = <DocA5URL>[];

  Future<void> getData(context, setState) async {
    Services().loadingService(context).show();
    final Services sv = Services();

    try {
      sv.apiUrl =
          'api/mobile/documents/a5?no=${Uri.encodeQueryComponent(docno)}&doc=${Uri.encodeQueryComponent(docname)}';
      final msg = await sv.getData(null, context, null);
      if (msg['statusCode'].toString() == '200') {
        final body =
            json.decode(msg['body'].toString()) as Map<String, dynamic>;
        final fn = body['fnsuccess']?.toString() ?? '';
        final raw = body['data'];
        if (fn == 'true' && raw is List<dynamic>) {
          applyDocA5List(raw, context, setState);
        } else {
          await sv.alertOK(
            context,
            'เอกสาร',
            body['message']?.toString() ?? 'ยังไม่เปิดบริการบนเซิร์ฟเวอร์ใหม่',
          );
        }
      } else {
        await sv.alertOK(
          context,
          'เอกสารผิดพลาด!!!',
          'HTTP ${msg['statusCode']}',
        );
      }
    } catch (e) {
      await Services().alertOK(
        context,
        'เอกสารผิดพลาด!!!',
        'เอกสารเกิดผิดพลาด !!!$e',
      );
    } finally {
      Services().loadingService(context).hide();
    }
  }

  void applyDocA5List(List<dynamic> data, context, setState) {
    doca5.clear();
    for (final item in data) {
      final map = item as Map<String, dynamic>;
      final tmp = DocA5URL(
        url: map['URL']?.toString() ?? '',
        doc: map['DOC']?.toString() ?? '',
      );
      setState(() {
        doca5.add(tmp);
      });
    }
  }

  Future<void> sendimagetoexternal(int index) async {
    final raw = doca5[index].url;
    final bytes = base64Decode(raw);
    final xf = XFile.fromData(
      bytes,
      name: 'TESGROUP.png',
      mimeType: 'image/png',
    );
    await Share.shareXFiles([xf], text: 'TES.GROUP');
  }
}

class DocA5URL {
  String url;
  String doc;
  DocA5URL({this.url = '', this.doc = ''});
}
