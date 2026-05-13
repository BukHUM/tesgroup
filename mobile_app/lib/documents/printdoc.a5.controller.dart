import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';
import 'data.model.dart';

class PrintDocumentA5 {
  dynamic context;
  FeildData feildData;
  String printDocName;

  PrintDocumentA5({
    this.context,
    required this.feildData,
    required this.printDocName,
  });

  //final double millimeter = 3.7795275591;
  


  printDocument() {
    // new Future.delayed(const Duration(milliseconds: 10), setDataStartPage);
    printDocName == '01/1' ? printDocument011() :
    printDocName == '01/2' ? printDocument012() :
    printDocName == '02' ? printDocument02() :
    printDocName == '03' ? printDocument03() :
    printDocName == '04' ? printDocument04() : printDocument05();
    // printDocName == '05' ? printDocument05() :
    // null;
  }

  void printDocument011() {
    subPrintDocument('doc011');
  }
  void printDocument012() {
    subPrintDocument('doc012');
  }
  void printDocument02() {
    subPrintDocument('doc02');
  }
  void printDocument03() {
    subPrintDocument('doc03');
  }
  void printDocument04() {
    subPrintDocument('doc04');
  }
  void printDocument05() {
    subPrintDocument('doc05');
  }

  void subPrintDocument(String docname) {
    //String docname = 'doc011';
    Printing.layoutPdf(
      onLayout: (pageFormat) async {
        final doc = pw.Document();
        pageFormat = PdfPageFormat.a4;
        final font = await rootBundle.load("images/fonts/THSarabunNew.ttf");
        final ttf = pw.Font.ttf(font); 

        final String assetKey = switch (docname) {
          'doc011' => 'images/doc011.jpg',
          'doc012' => 'images/doc012.jpg',
          'doc02' => 'images/doc02.jpg',
          'doc03' => 'images/doc03.jpg',
          'doc04' => 'images/doc04.jpg',
          'doc05' => 'images/doc05.jpg',
          _ => 'images/doc011.jpg',
        };
        final pw.ImageProvider bgImage = await imageFromAssetBundle(assetKey);

        final sign = SignImage(
          tesSign: feildData.driversign == '-'
              ? null
              : pw.MemoryImage(getIMG(feildData.driversign)),
          hosSign: feildData.hospempsign == '-'
              ? null
              : pw.MemoryImage(getIMG(feildData.hospempsign)),
          facSign: feildData.facempsign == '-'
              ? null
              : pw.MemoryImage(getIMG(feildData.facempsign)),
        );

        doc.addPage(
          pw.Page(
            pageFormat: PdfPageFormat.a4,
            //orientation: pw.PageOrientation.portrait,
            margin: pw.EdgeInsets.all(0),
            build: (pw.Context context) {
              return contentDocument(sign, ttf, bgImage, docname);     
            }
          ),
        );
        return doc.save();
      },
    ).then((value){
      //Navigator.pop(context);
    });
  }

  contentDocument(SignImage sign, pw.Font ttf, pw.ImageProvider image, String docname) {
    pw.TextStyle textStyle1 = pw.TextStyle(font: ttf,fontSize: 12,color: PdfColor.fromHex('#002080'),fontWeight: pw.FontWeight.bold);
    pw.TextStyle textStyle2 = pw.TextStyle(font: ttf,fontSize: 10,color: PdfColor.fromHex('#002080'),fontWeight: pw.FontWeight.bold);

    LineModel line = LineModel();
    line = getLine(docname);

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
                  pw.SizedBox(height: 52+line.line1,),
                  //เล่มที่
                  pw.SizedBox(width:  100+line.left1,),pw.SizedBox(width:  150,child: pw.Text(feildData.bookno,style: textStyle1),),
                  //เลขที่
                  pw.SizedBox(width:  220+line.left1,),pw.SizedBox(width:  150,child: pw.Text(feildData.docno,style: textStyle1),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 263+line.line2,),
                  //เลขทะเบียนรถ
                  pw.SizedBox(width:  115+line.left2,),pw.SizedBox(width:  80,child: pw.Text(feildData.carno,style: textStyle1),),
                  //ชื่อคนขับรถ
                  pw.SizedBox(width:  60+line.left2,),pw.SizedBox(width:  80,child: pw.Text(feildData.driver,style: textStyle1),),
                  //เบอร์โทรศัพท์
                  pw.SizedBox(width:  95+line.left2,),pw.SizedBox(width:  80,child: pw.Text(feildData.driverphone,style: textStyle1),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 303+line.line3,),
                  //ชื่อพนักงานเก็บขน
                  pw.SizedBox(width:  132+line.left3,),pw.SizedBox(width:  320,child: pw.Text(feildData.worker1 + feildData.worker2 + feildData.worker3 ,style: textStyle1),),
                  //-------
                  pw.SizedBox(width:  55+line.left3,),pw.SizedBox(width:  80,child: pw.Text('',style: textStyle1),),
                  //เบอร์โทรศัพท์
                  pw.SizedBox(width:  73+line.left3,),pw.SizedBox(width:  80,child: pw.Text(feildData.workerphone,style: textStyle1),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 328+line.line3,),
                  //ชื่อพนักงานเก็บขน
                  pw.SizedBox(width:  132+line.left3,),pw.SizedBox(width:  320,child: pw.Text(feildData.worker4 + feildData.worker5 ,style: textStyle1),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 515+line.line4,),
                  //ว.ด.ป.
                  pw.SizedBox(width:  68+line.left4,),pw.SizedBox(width:  44,child: pw.Text(feildData.docdate,style: textStyle2),),
                  //ชื่อแหล่งกำเนิดมูลฝอยติดเชื้อ
                  pw.SizedBox(width:  0+line.left4,),pw.SizedBox(width:  120,child: pw.Text(feildData.hospitalname,style: textStyle2),),
                  //เวลาเข้าเก็บ
                  pw.SizedBox(width:  11+line.left4,),pw.SizedBox(width:  32,child: pw.Text(feildData.timein,style: textStyle2),),
                  //เวลาเข้าออก
                  pw.SizedBox(width:  11+line.left4,),pw.SizedBox(width:  33,child: pw.Text(feildData.timeout,style: textStyle2),),
                  //ปริมาณมูลฝอย
                  pw.SizedBox(width:  17+line.left4,),pw.SizedBox(width:  40,child: pw.Text(feildData.hosweight,style: textStyle2),),
                  //ชื่อ จนท.รพ. ชื่อเจ้าหน้าที่ส่งมอบมูลฝอย
                  pw.SizedBox(width:  20+line.left4-(docname=='doc05' ? 10 : 0),),pw.Container(width:  docname=='doc05' ? 70 : 90,child: pw.Text(feildData.hospempname,style: textStyle2,textAlign: pw.TextAlign.center),),
                  // pw.SizedBox(width:  30+line.left4-(docname=='doc05' ? 10 : 0),),pw.SizedBox(height: 30,child: pw.Image(sign.hosSign),),
                  // pw.SizedBox(width:  95+line.left4,),pw.SizedBox(height: 30,child: pw.Text(""),),
                  //ลายเซ็นต์
                  pw.SizedBox(width:  5+line.left4,),pw.SizedBox(height:  30, child: signMemoryImage(sign.hosSign),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 602+line.line5,),
                  //ชื่อพนักงานขับรถตัวบรรจง
                  pw.SizedBox(width:  135+line.left5,),pw.SizedBox(width:  80,child: pw.Text(feildData.driver1,style: textStyle1),),
                  // pw.SizedBox(width:  135+line.left5,),pw.SizedBox(width:  80,child: pw.Text("",style: textStyle1),),
                  //-------
                  pw.SizedBox(width:  55+line.left5,),pw.SizedBox(width:  80,child: pw.Text('',style: textStyle1),),
                  //ลายเซ็นต์
                  //pw.SizedBox(width:  85+line.left5,),pw.SizedBox(width:  80,child: pw.Text(feildData.driversign,style: textStyle1),),
                  pw.SizedBox(width:  85+line.left5,),pw.SizedBox(height:  30, child: signMemoryImage(sign.tesSign),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 671+line.line6,),
                  //ชื่อสถานที่กำจัด
                  pw.SizedBox(width:  135+line.left6,),pw.SizedBox(width:  188,child: pw.Text(feildData.factoryname,style: textStyle1),),
                  //ที่อยู่
                  pw.SizedBox(width:  40+line.left6,),pw.Container(width:  190, height: 35,margin: pw.EdgeInsets.fromLTRB(0, 20, 0, 0),child: pw.Text(feildData.facaddress,style: textStyle1),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 742+line.line7,),
                  //ปริมาณสุทธิ
                  pw.SizedBox(width:  440+line.left7,),pw.SizedBox(width:  80,child: pw.Text(feildData.facweight,style: textStyle1),),
                ],
              ),

              pw.Row(
                children: [
                  pw.SizedBox(height: 750+line.line8,),
                  //ชื่อผู้กำจัด
                  pw.SizedBox(width:  120+line.left8,),pw.SizedBox(width:  40,child: pw.Text(feildData.facempname,style: textStyle1),),
                  //ลายเซ็นต์
                  pw.SizedBox(width:  36+line.left8,),pw.SizedBox(width:  70,child: pw.Text(feildData.facempsign,style: textStyle1),),
                  // pw.SizedBox(width:  36+line.left8,),pw.SizedBox(width:  70,child: pw.Image(sign.facSign),),
                  pw.SizedBox(width:  36+line.left8,),pw.SizedBox(height:  30,child: imageSignFAC(sign),),
                  //ว.ด.ป.
                  pw.SizedBox(width:  18+line.left8,),pw.SizedBox(width:  80,child: pw.Text(feildData.facdate,style: textStyle1),),
                ],
              ),

            ],
          ),

      );
  }

  pw.Widget signMemoryImage(pw.MemoryImage? img) {
    if (img == null) return pw.SizedBox(height: 30);
    return pw.Image(img, height: 30);
  }

  pw.Widget imageSignFAC(SignImage sign) {
    return signMemoryImage(sign.facSign);
  }


  LineModel getLine(String docname){
    LineModel line = LineModel();
    if(docname=='doc011'){line.line1 = 2; line.line2 = 0; line.line3 = 0; line.line4 = 0; line.line5 = 0; line.line6 = 0; line.line7 = 0; line.line8 = 0;}
    if(docname=='doc012'){line.line1 = 5; line.line2 = 3; line.line3 = 2; line.line4 = 0; line.line5 = 3; line.line6 = 5; line.line7 = 3; line.line8 = 3;}
    if(docname=='doc02') {line.line1 = 17; line.line2 = 15; line.line3 = 13; line.line4 = 13; line.line5 = 14; line.line6 = 15; line.line7 = 14; line.line8 = 14;}
    if(docname=='doc03') {line.line1 = 7; line.line2 = 7; line.line3 = 7; line.line4 = 5; line.line5 = 5; line.line6 = 5; line.line7 = 5; line.line8 = 5;}
    if(docname=='doc04') {line.line1 = 0; line.line2 = 0; line.line3 = 0; line.line4 = 0; line.line5 = 0; line.line6 = 0; line.line7 = 0; line.line8 = 0;}
    if(docname=='doc05') {line.line1 = 40; line.line2 = 32; line.line3 = 30; line.line4 = 25; line.line5 = 20; line.line6 = 20; line.line7 = 15; line.line8 = 15;}

    if(docname=='doc011'){line.left1 = 0; line.left2 = 0; line.left3 = 0; line.left4 = 0; line.left5 = 0; line.left6 = 0; line.left7 = 0; line.left8 = 0;}
    if(docname=='doc012'){line.left1 = 0; line.left2 = 0; line.left3 = 0; line.left4 = 0; line.left5 = 0; line.left6 = 0; line.left7 = 0; line.left8 = 0;}
    if(docname=='doc02') {line.left1 = -3; line.left2 = -3; line.left3 = -3; line.left4 = -3; line.left5 = -3; line.left6 = -3; line.left7 = -3; line.left8 = -3;}
    if(docname=='doc03') {line.left1 = -3; line.left2 = -3; line.left3 = -3; line.left4 = -3; line.left5 = -3; line.left6 = -3; line.left7 = -3; line.left8 = -3;}
    // if(docname=='doc03') {line.left1 = 7; line.left2 = 7; line.left3 = 7; line.left4 = 5; line.left5 = 5; line.left6 = 5; line.left7 = 5; line.left8 = 5;}
    if(docname=='doc04') {line.left1 = 0; line.left2 = 0; line.left3 = 0; line.left4 = 0; line.left5 = 0; line.left6 = 0; line.left7 = 0; line.left8 = 0;}
    if(docname=='doc05') {line.left1 = 0; line.left2 = 0; line.left3 = 3; line.left4 = 2; line.left5 = 0; line.left6 = 0; line.left7 = 0; line.left8 = 0;}
    return line;
  }

  Uint8List getIMG(String data){
    Uint8List bytes = base64.decode(data);
    //return new Image.memory(bytes);
    return bytes;
  }

}


  class LineModel {
    double line1 = 0;
    double line2 = 0;
    double line3 = 0;
    double line4 = 0;
    double line5 = 0;
    double line6 = 0;
    double line7 = 0;
    double line8 = 0;
    double left1 = 0;
    double left2 = 0;
    double left3 = 0;
    double left4 = 0;
    double left5 = 0;
    double left6 = 0;
    double left7 = 0;
    double left8 = 0;
  }

  class SignImage {
    final pw.MemoryImage? tesSign;
    final pw.MemoryImage? hosSign;
    final pw.MemoryImage? facSign;
    const SignImage({this.tesSign, this.hosSign, this.facSign});
  }