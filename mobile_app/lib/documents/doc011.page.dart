import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';

class Doc011Page extends StatefulWidget {
  const Doc011Page({super.key});

  @override
  State<Doc011Page> createState() => _Doc011PageState();
}

class _Doc011PageState extends State<Doc011Page> {
  String title = 'Printing Demo';
  final double millimeter = 3.7795275591;
  

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
        title: title,
        onRefresh: () async => setState(() {}),
        body: TesScrollableForRefresh(
          child: Center(
            child: FilledButton.icon(
              icon: const Icon(Icons.print),
              label: const Text('พิมพ์ตัวอย่าง'),
              onPressed: _printDocument,
            ),
          ),
        ),
      );
  }


  void _printDocument() {
    Printing.layoutPdf(
      onLayout: (pageFormat) async {
        final doc = pw.Document();
        pageFormat = PdfPageFormat.a4;
        final font = await rootBundle.load("images/fonts/THSarabunNew.ttf");
        final ttf = pw.Font.ttf(font); 

        final image = await imageFromAssetBundle('images/doc011.jpg');

        doc.addPage(
          pw.Page(
            pageFormat: PdfPageFormat.a4,
            //orientation: pw.PageOrientation.portrait,
            margin: pw.EdgeInsets.all(0),
            build: (pw.Context context) {
              return contentDocument(ttf,image);     
            }
          ),
        );
        return doc.save();
      },
    );
  }



  contentDocument(ttf,image){
    //const imgDoc011 = const AssetImage('assets/doc011.jpg');
    //String docno = '00000001';
    
    double fontSize = 12;
    double fontSize1 = 10;
    return
      // pw.Center(child: 
        pw.Container(
          child: pw.Stack(
            children: [
                pw.Image(image,
                  //height: 340,
                  //width: 600,
                  //fit: pw.BoxFit.fitWidth,
                ),
              // pw.Image(image),
              pw.Row(
                children: [
                  pw.SizedBox(height: 52,),
                  //เล่มที่
                  pw.SizedBox(width:  100,),pw.SizedBox(width:  150,child: pw.Text('111111111111111111111111111111111111111111111111111',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //เลขที่
                  pw.SizedBox(width:  220,),pw.SizedBox(width:  150,child: pw.Text('22222',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 263,),
                  //เลขทะเบียนรถ
                  pw.SizedBox(width:  115,),pw.SizedBox(width:  80,child: pw.Text('333333333333333333',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //ชื่อคนขับรถ
                  pw.SizedBox(width:  60,),pw.SizedBox(width:  80,child: pw.Text('44444444444444',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //เบอร์โทรศัพท์
                  pw.SizedBox(width:  95,),pw.SizedBox(width:  80,child: pw.Text('555555555555',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 303,),
                  //ชื่อพนักงานเก็บขน
                  pw.SizedBox(width:  145,),pw.SizedBox(width:  80,child: pw.Text('66666',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //-------
                  pw.SizedBox(width:  55,),pw.SizedBox(width:  80,child: pw.Text('77777',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //เบอร์โทรศัพท์
                  pw.SizedBox(width:  73,),pw.SizedBox(width:  80,child: pw.Text('88888',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 515,),
                  //ว.ด.ป.
                  pw.SizedBox(width:  68,),pw.SizedBox(width:  44,child: pw.Text('25/12/2563',style: pw.TextStyle(font: ttf,fontSize: fontSize1,color: PdfColor.fromHex('#FF2D00'))),),
                  //ชื่อแหล่งกำเนิดมูลฝอยติดเชื้อ
                  pw.SizedBox(width:  0,),pw.SizedBox(width:  120,child: pw.Text('โรางพยาบาลพระมงกุฏ',style: pw.TextStyle(font: ttf,fontSize: fontSize1,color: PdfColor.fromHex('#FF2D00'))),),
                  //เวลาเข้าเก็บ
                  pw.SizedBox(width:  11,),pw.SizedBox(width:  32,child: pw.Text('08.30',style: pw.TextStyle(font: ttf,fontSize: fontSize1,color: PdfColor.fromHex('#FF2D00'))),),
                  //เวลาเข้าออก
                  pw.SizedBox(width:  11,),pw.SizedBox(width:  33,child: pw.Text('11.15',style: pw.TextStyle(font: ttf,fontSize: fontSize1,color: PdfColor.fromHex('#FF2D00'))),),
                  //ปริมาณมูลฝอย
                  pw.SizedBox(width:  17,),pw.SizedBox(width:  40,child: pw.Text('1550.50',style: pw.TextStyle(font: ttf,fontSize: fontSize1,color: PdfColor.fromHex('#FF2D00'))),),
                  //ชื่อเจ้าหน้าที่ส่งมอบมูลฝอย
                  pw.SizedBox(width:  10,),pw.SizedBox(width:  100,child: pw.Text('นายทดสอบ ทดสอบทดสอบ',style: pw.TextStyle(font: ttf,fontSize: fontSize1,color: PdfColor.fromHex('#FF2D00'))),),
                  //ลายเซ็นต์
                  pw.SizedBox(width:  5,),pw.SizedBox(width:  80,child: pw.Text('ลายเซ็นต์ลายเซ็นต์ลายเซ็นต์',style: pw.TextStyle(font: ttf,fontSize: fontSize1,color: PdfColor.fromHex('#FF2D00'))),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 602,),
                  //ชื่อพนักงานเก็บขน
                  pw.SizedBox(width:  135,),pw.SizedBox(width:  80,child: pw.Text('66666',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //-------
                  pw.SizedBox(width:  55,),pw.SizedBox(width:  80,child: pw.Text('77777',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //ลายเซ็นต์
                  pw.SizedBox(width:  85,),pw.SizedBox(width:  80,child: pw.Text('88888',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 671,),
                  //ชื่อสถานที่กำจัด
                  pw.SizedBox(width:  135,),pw.SizedBox(width:  188,child: pw.Text('66666',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //ที่อยู่
                  pw.SizedBox(width:  27,),pw.SizedBox(width:  150,child: pw.Text('88888',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 742,),
                  //ปริมาณสุทธิ
                  pw.SizedBox(width:  440,),pw.SizedBox(width:  80,child: pw.Text('66666',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 780,),
                  //ชื่อผู้กำจัด
                  pw.SizedBox(width:  120,),pw.SizedBox(width:  110,child: pw.Text('66666',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //ลายเซ็นต์
                  pw.SizedBox(width:  36,),pw.SizedBox(width:  70,child: pw.Text('88888',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                  //ว.ด.ป.
                  pw.SizedBox(width:  18,),pw.SizedBox(width:  80,child: pw.Text('30/01/2563',style: pw.TextStyle(font: ttf,fontSize: fontSize,color: PdfColor.fromHex('#FF2D00'))),),
                ],
              ),

            ],
          ),

      );
  }



}

