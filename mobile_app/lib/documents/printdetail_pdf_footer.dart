import 'package:pdf/widgets.dart' as pw;

import 'printdetail_pdf_layout.dart';
import 'printdetail_pdf_styles.dart';

mixin PrintDetailPdfFooter on PrintDetailPdfLayout, PrintDetailPdfStyles {
  txtTotalWeightFooter(){
    String totalSeq = '(${datas.length} รายการ)';
    return
      pw.Container(
      padding: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),
      alignment: pw.Alignment.centerLeft,
      child: 
      pw.Row(
      mainAxisSize: pw.MainAxisSize.min, 
      children: [
      pw.Text('คิดเป็นน้ำหนักมูลฝอยติดเชื้อสุทธิรวมทั้งสิ้น $totalSeq',style: pwTextStyleFontSize(10)),
      pw.Container(
      decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
      width: 190,
      height: 13,
      margin: pw.EdgeInsets.fromLTRB(0, -4, 0, 0),
      child: 
      pw.Stack(
      children: [
      pw.Positioned(
      top: 1,
      left: 5,
      child: 
      pw.Container(
      alignment: pw.Alignment.center,
      width: 190,
      child: 
      pw.Text(feildData.hosweight,style: pwTextStyleFontSizeWeight(12)),),      
      ),
      ],
      )
      ),
      pw.Text('กิโลกรัม',style: pwTextStyleFontSizeWeight(10)),
      pw.SizedBox(width: 15),
      ]),
      );    
  }
  txtSendAndReceiveNameFooter(){
    double width = 150;
    return
    pw.Container(
    alignment: pw.Alignment.centerLeft,
    padding: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),
    child: 
    pw.Row(
    children: [
    pw.Text('เจ้าหน้าที่โรงพยาบาลที่ส่งมอบ',style: pwTextStyleFontSize(10)),
    pw.Container(
    decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
    width: width,
    height: 13,
    margin: pw.EdgeInsets.fromLTRB(0, -4, 0, 0),
    child: 
    pw.Stack(
    children: [
    pw.Positioned(
    top: 1,
    left: 2,
    child: 
    pw.Container(
    alignment: pw.Alignment.center,
    width: width,
    child: 
    pw.Text('',style: pwTextStyleFontSizeWeight(12)),),
    )
    ],)
    ),


    pw.Expanded(
    child: pw.Text(''),
    ),


    pw.Text('เจ้าหน้าที่บริษัทฯ ที่รับมอบ',style: pwTextStyleFontSize(10)),
    pw.Container(
    decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
    width: width,
    height: 13,
    margin: pw.EdgeInsets.fromLTRB(0, -4, 0, 0),
    child: 
    pw.Stack(
    children: [
    pw.Positioned(
    top: 1,
    left: 2,
    child: 
    pw.Container(
    alignment: pw.Alignment.center,
    width: width,
    child: 
    // pw.Text(feildData.driver,style: pwTextStyleFontSizeWeight(12)),),
    pw.Text("",style: pwTextStyleFontSizeWeight(12)),),
    )
    ],)
    ),


    pw.SizedBox(width: 15),
    ])
    );     
  }
  txtSendAndReceiveSignFooter(){
    double width = 150;
    return
    pw.Container(
    alignment: pw.Alignment.centerLeft,
    padding: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),
    child: 
    pw.Row(
    children: [
    pw.Text('ลายเซ็นต์เจ้าหน้าที่โรงพยาบาลที่ส่งมอบ',style: pwTextStyleFontSize(10)),
    pw.Container(
    decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
    width: width,
    height: 40,
    margin: pw.EdgeInsets.fromLTRB(0, -33, 0, 0),
    child: 
    pw.Stack(
    children: [
    pw.Positioned(
    top: 1,
    left: 2,
    child: 
    pw.Container(
    alignment: pw.Alignment.center,
    width: width,
    child: 
    pw.SizedBox(height:  40,child: pw.Image(hosSign),),
    ),
    //pw.Text(feildData.hospempsign,style: pwTextStyleFontSizeWeight(12)),),
    )
    ],)
    ),


    pw.Expanded(
    child: pw.Text(''),
    ),


    pw.Text('ลายเซ็นต์เจ้าหน้าที่บริษัทฯ ที่รับมอบ',style: pwTextStyleFontSize(10)),
    pw.Container(
    decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
    width: width,
    height: 40,
    margin: pw.EdgeInsets.fromLTRB(0, -33, 0, 0),
    child: 
    pw.Stack(
    children: [
    pw.Positioned(
    top: 1,
    left: 2,
    child: 
    pw.Container(
    alignment: pw.Alignment.center,
    width: width,
    child: 
    //pw.Image(tesSign),),
    pw.SizedBox(height:  40,child: pw.Image(tesSign),),
    ),
    //pw.Text(feildData.driversign,style: pwTextStyleFontSizeWeight(12)),),
    )
    ],)
    ),


    pw.SizedBox(width: 15),
    ])
    );     
  }
}
