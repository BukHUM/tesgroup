import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:pdf/widgets.dart' as pw;

import 'printdetail_pdf_layout.dart';
import 'printdetail_pdf_styles.dart';

mixin PrintDetailPdfTable on PrintDetailPdfLayout, PrintDetailPdfStyles {
  tableDetailHead(){
    return
    pw.Container(
    padding: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),
    alignment: pw.Alignment.centerLeft,
    child:
    pw.Row(
    mainAxisSize: pw.MainAxisSize.min,
    children: [
    
    tableText1Line('จำนวนถัง',32,24,pwTextStyleFontSizeWeight(10)),
    tableText2Line('น้ำหนักมูลฝอยติดเชื้อ รวมถัง(กิโลกรัม)','รวมถัง(กิโลกรัม)',150,24,pwTextStyleFontSizeWeight(10)),
    tableText2Line('น้ำหนักถัง','(กิโลกรัม)',100,24,pwTextStyleFontSizeWeight(10)),
    tableText2Line('คงเหลือน้ำหนัก','มูลฝอยติดเชื้อสุทธิ(กิโลกรัม)',120,24,pwTextStyleFontSizeWeight(10)),
    tableText1Line('หมายเหตุ',164,24,pwTextStyleFontSizeWeight(10)),

    ]),
    );
  }
  tableDetailBody(int seq){
    List<pw.Widget> dt = getTableDetailBody(seq);
    return
    pw.Container(
    padding: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),
    alignment: pw.Alignment.centerLeft,
    child:
    pw.Column(
    mainAxisSize: pw.MainAxisSize.min,
    children: dt
    ),
    );
  }
  List<pw.Widget> getTableDetailBody(int seq){
    appDebugLog('seq: $seq');
    List<pw.Widget> dt = [];
    double height = 11;
    for(int i=(datas.length-seq)-1;i>=0;i--){
      pw.Widget tmp = 
      pw.Row(
      mainAxisSize: pw.MainAxisSize.min,
      children: [
      tableText1Line(datas[i].seq,32,height,pwTextStyleFontSizeWeight(10)),
      tableText1Line(datas[i].tankwasteweight,150,height,pwTextStyleFontSizeWeight(10)),
      tableText1Line(datas[i].tankweight,100,height,pwTextStyleFontSizeWeight(10)),
      tableText1Line(datas[i].wasteweight,120,height,pwTextStyleFontSizeWeight(10)),
      tableText1Line('',164,height,pwTextStyleFontSizeWeight(10)),
      ]);
      dt.add(tmp);
      if(dt.length>seq1PerPage-1){break;}
    }
    

    for(int i=(dt.length);i<seqSpacePerPage;i++){
      // String strSeq = (i+1).toString();
      pw.Widget tmp = 
      pw.Row(
      mainAxisSize: pw.MainAxisSize.min,
      children: [
      tableText1Line('',32,height,pwTextStyleFontSizeWeight(10)),
      tableText1Line('',150,height,pwTextStyleFontSizeWeight(10)),
      tableText1Line('',100,height,pwTextStyleFontSizeWeight(10)),
      tableText1Line('',120,height,pwTextStyleFontSizeWeight(10)),
      tableText1Line('',164,height,pwTextStyleFontSizeWeight(10)),
      ]);
      dt.add(tmp);
    }
    // appDebugLog(dt.length);
    return dt;
  }
}
