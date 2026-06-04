import 'package:pdf/widgets.dart' as pw;

import 'printdetail_pdf_layout.dart';
import 'printdetail_pdf_styles.dart';

mixin PrintDetailPdfHeaders on PrintDetailPdfLayout, PrintDetailPdfStyles {
  txtPageHead(int inxPage){
    String strPage = 'หน้า $inxPage/$totalPage';
    return
    pw.Container(
    margin: pw.EdgeInsets.fromLTRB(0, -20, 15, 0),
    alignment: pw.Alignment.centerRight,
    child: 
    pw.Text(strPage,style: pwTextStyleFontSize(9)),
    );
  }


  txtHeader(){
    return pw.Text('โครงการบริหารจัดการมูลฝอยติดเชื้อ',style: pwTextStyleFontSizeWeight(14));
  }
  txtHospitalHead(){
    return pw.Container(
      alignment: pw.Alignment.center,
      child: 
      pw.Row(
      mainAxisSize: pw.MainAxisSize.min,
      children: [
      pw.Text('ใบตรวจรับน้ำหนักมูลฝอยติดเชื้อโรงพยาบาล',style: pwTextStyleFontSizeWeight(10)),
      pw.Container(
      decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
      width: 280,
      height: 13,
      margin: pw.EdgeInsets.fromLTRB(0, -4, 0, 0),
      child: 
      pw.Stack(
      children: [
      pw.Positioned(
      top: 0,
      left: 5,
      child: pw.Text(feildData.hospitalname,style: pwTextStyleFontSizeWeight(11)),),
      ],
      )
      ),
    ]),
    );
  }
  txtDocDateHead(){
    return
      pw.Container(
      alignment: pw.Alignment.centerRight,
      child: 
      pw.Row(
      mainAxisSize: pw.MainAxisSize.min, 
      children: [
      pw.Text('วันที่ปฏิบัตงาน',style: pwTextStyleFontSize(10)),
      pw.Container(
      decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
      width: 50,
      height: 13,
      margin: pw.EdgeInsets.fromLTRB(0, -4, 0, 0),
      child: 
      pw.Stack(
      children: [
      pw.Positioned(
      top: 2,
      left: 5,
      child: pw.Text(feildData.docdate,style: pwTextStyleFontSizeWeight(10)),),
      ],
      )
      ),
      pw.SizedBox(width: 15),
      ]),
      );
  }
  txtCarNoHead(){
    return
      pw.Container(
      alignment: pw.Alignment.centerRight,
      child: 
      pw.Row(
      mainAxisSize: pw.MainAxisSize.min, 
      children: [
      pw.Text('เลขทะเบียนรถ',style: pwTextStyleFontSize(10)),
      pw.Container(
      decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
      width: 50,
      height: 13,
      margin: pw.EdgeInsets.fromLTRB(0, -4, 0, 0),
      child: 
      pw.Stack(
      children: [
      pw.Positioned(
      top: 2,
      left: 5,
      child: pw.Text(feildData.carno,style: pwTextStyleFontSizeWeight(10)),),
      ],
      )
      ),
      pw.SizedBox(width: 15),
      ]),
      );
  }
  txtEmployeeNameHead(int no){
    String leftNo = '$no)';
    String rightNo = '${no+3})';
    String leftName = '';
    String rightName = '';
    double lineWidth = 230;

    if(no==1){leftName=feildData.driver1.replaceAll(',', '').trim();rightName=feildData.worker3.replaceAll(',', '').trim();}
    if(no==2){leftName=feildData.worker1.replaceAll(',', '').trim();rightName=feildData.worker4.replaceAll(',', '').trim();}
    if(no==3){leftName=feildData.worker2.replaceAll(',', '').trim();rightName=feildData.worker5.replaceAll(',', '').trim();}

    return
    pw.Container(
      alignment: pw.Alignment.center,
      child: 
      pw.Row(
      mainAxisSize: pw.MainAxisSize.min,
      children: [
      pw.Text(leftNo,style: pwTextStyleFontSize(10)),
      pw.Container(
      decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
      width: lineWidth,
      height: 13,
      margin: pw.EdgeInsets.fromLTRB(0, -4, 0, 0),
      child: 
      pw.Stack(
      children: [
      pw.Positioned(
      top: 2,
      left: 5,
      child: pw.Text(leftName,style: pwTextStyleFontSizeWeight(10)),),
      ],)
      ),

      pw.SizedBox(width: 10),

      pw.Text(rightNo,style: pwTextStyleFontSize(10)),
      pw.Container(
      decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
      width: lineWidth,
      height: 13,
      margin: pw.EdgeInsets.fromLTRB(0, -4, 0, 0),
      child: 
      pw.Stack(
      children: [
      pw.Positioned(
      top: 2,
      left: 5,
      child: pw.Text(rightName,style: pwTextStyleFontSizeWeight(10)),),
      ],
      )
      ),
      ]),
    );
  }
  txtRefNoHead(){
    return
    pw.Container(
    alignment: pw.Alignment.centerLeft,
    margin: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),
    child: 
    pw.Row(
    mainAxisSize: pw.MainAxisSize.min,
    children: [
    pw.Text('ทางบริษัทฯได้รับมอบมูลฝอยติดเชื้อตามสัญญาจ้างเลขที่',style: pwTextStyleFontSize(10)),
    pw.Container(
    decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
    width: 250,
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
    width: 250,
    alignment: pw.Alignment.center,
    child: 
    pw.Text(feildData.bookno,style: pwTextStyleFontSizeWeight(12)),
    ) 
    ),
    ],)
    ),


    pw.Text('ลงวันที่',style: pwTextStyleFontSize(10)),
    pw.Container(
    decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
    width: 110,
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
    width: 110,
    child: 
    pw.Text('',style: pwTextStyleFontSizeWeight(12)),),
    )
    ],)
    ),


    ])
    );
  }
  txtTimeInTimeOut(){
    return
    pw.Container(
    alignment: pw.Alignment.centerLeft,
    padding: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),
    child: 
    pw.Row(
    children: [
    pw.Text('เวลาเข้าโรงพยาบาล',style: pwTextStyleFontSize(10)),
    pw.Container(
    decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
    width: 100,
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
    width: 100,
    child: 
    pw.Text(feildData.timein,style: pwTextStyleFontSizeWeight(12)),),
    )
    ],)
    ),
    pw.Text('น.',style: pwTextStyleFontSizeWeight(10)),


    pw.Expanded(
    child: pw.Text(''),
    ),


    pw.Text('เวลาออกจากโรงพยาบาล',style: pwTextStyleFontSize(10)),
    pw.Container(
    decoration: pw.BoxDecoration(border: pw.Border(bottom: pw.BorderSide(width: 1, style: pw.BorderStyle.dotted))),
    width: 100,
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
    width: 100,
    child: 
    pw.Text(feildData.timeout,style: pwTextStyleFontSizeWeight(12)),),
    )
    ],)
    ),
    pw.Text('น.',style: pwTextStyleFontSizeWeight(10)),


    pw.SizedBox(width: 15),
    ])
    );
  }
}
