
import 'dart:convert';
import 'dart:typed_data';

import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';
import 'package:flutter/services.dart';
import 'data.model.dart';


class PrintDetail {
  dynamic context;
  FeildData feildData;
  List<HospTransectionModel> datas;

  PrintDetail({
    this.context,
    this.datas,
    this.feildData,
  });




  final seq1PerPage = 15;
  final seqSpacePerPage = 15;
  
  dynamic ttf;
  int totalPage = 0;
  PdfImage tesSign;
  PdfImage hosSign;
  // PdfImage facSign;



  printDocument() {
    subPrintDocument();
  }
  

  void subPrintDocument() {
    Printing.layoutPdf(
      onLayout: (pageFormat) async {
        final doc = pw.Document();
        pageFormat = PdfPageFormat.a4;
        final font = await rootBundle.load("images/fonts/THSarabunNew.ttf");
        ttf = pw.Font.ttf(font); 


        tesSign = PdfImage.file(doc.document, bytes: getIMG(feildData.driversign));
        hosSign = PdfImage.file(doc.document, bytes: getIMG(feildData.hospempsign));


        totalPage = 0;
        do {
        totalPage++;
        } while ((totalPage*seq1PerPage) < datas.length);
        
        int perPage = seq1PerPage;
        int pages = 0;
        if(perPage>datas.length){perPage=datas.length;}
        for(int i=0;i<datas.length;i+=perPage){
          pages++;
          int page = pages;
          doc.addPage(
          pw.Page(
          pageFormat: PdfPageFormat.a4,
          //orientation: pw.PageOrientation.portrait,
          margin: pw.EdgeInsets.all(0),
          build: (pw.Context context) {
          return contentDocument(i,page);
          }),
          );
        }
        

        return doc.save();
      },
    ).then((value){
      //Navigator.pop(context);
    });
  }

  contentDocument(int seq,int page){
    return
    pw.Container(
      //color: PdfColor.fromHex('#f2f2f2'),
      width: 794,
      height: 410,
      child: pw.Column(
        children: [
          txtHeader(),
          txtPageHead(page),
          pw.SizedBox(height: 5),
          txtHospitalHead(),
          pw.SizedBox(height: 5),
          txtDocDateHead(),
          pw.SizedBox(height: 0),
          txtCarNoHead(),
          pw.SizedBox(height: 0),
          pw.Container(alignment: pw.Alignment.centerLeft,margin: pw.EdgeInsets.fromLTRB(15, -15, 0, 0),child: pw.Text('เจ้าหน้าที่บริษัทฯ ผู้รับผิดชอบ',style: pwTextStyleFontSize(10)),),
          pw.SizedBox(height: 0),
          txtEmployeeNameHead(1),
          txtEmployeeNameHead(2),
          txtEmployeeNameHead(3),
          pw.SizedBox(height: 5),
          txtRefNoHead(),
          pw.Container(alignment: pw.Alignment.centerLeft,margin: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),child: pw.Text('จากโรงพยาบาลไว้เป็นที่เรียบร้อยแล้ว ดังนี้',style: pwTextStyleFontSize(10)),),
          pw.SizedBox(height: 0),
          txtTimeInTimeOut(),
          pw.SizedBox(height: 5),
          tableDetailHead(),
          tableDetailBody(seq),
          pw.SizedBox(height: 10),
          txtTotalWeightFooter(),
          pw.SizedBox(height: 5),
          txtSendAndReceiveNameFooter(),
          pw.SizedBox(height: 5),
          txtSendAndReceiveSignFooter(),
        ],
      ),
    );
  }



  txtPageHead(int inxPage){
    String strPage = 'หน้า ' + inxPage.toString() + '/' + totalPage.toString();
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
      decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
      decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
      decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    String leftNo = no.toString() + ')';
    String rightNo = (no+3).toString() + ')';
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
      decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
      decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    print('seq: '+seq.toString());
    List<pw.Widget> dt = List();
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
    // print(dt.length);
    return dt;
  }

  
  txtTotalWeightFooter(){
    String totalSeq = '(' + datas.length.toString() + ' รายการ)';
    return
      pw.Container(
      padding: pw.EdgeInsets.fromLTRB(15, 0, 0, 0),
      alignment: pw.Alignment.centerLeft,
      child: 
      pw.Row(
      mainAxisSize: pw.MainAxisSize.min, 
      children: [
      pw.Text('คิดเป็นน้ำหนักมูลฝอยติดเชื้อสุทธิรวมทั้งสิ้น ' + totalSeq,style: pwTextStyleFontSize(10)),
      pw.Container(
      decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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
    decoration: pw.BoxDecoration(border: pw.BoxBorder(bottom: true,width: 1,style: pw.BorderStyle.dotted),),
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




  tableText1Line(String line1,double width,double height,pw.TextStyle pwTextStyle){
    return
    pw.Container(
    width: width, height: height,
    alignment: pw.Alignment.center,
    decoration: pw.BoxDecoration(border: pw.BoxBorder(top: true,left: true,right: true, bottom: true,width: 1,style: pw.BorderStyle.solid),),
    child: pw.Text(line1,style: pwTextStyle));
  }
  tableText2Line(String line1,String line2,double width,double height,pw.TextStyle pwTextStyle){
    return
    pw.Container(
    width: width, height: height,
    alignment: pw.Alignment.center,
    decoration: pw.BoxDecoration(border: pw.BoxBorder(top: true,left: true,right: true, bottom: true,width: 1,style: pw.BorderStyle.solid),),
    child: pw.Column(mainAxisSize: pw.MainAxisSize.min,
    children: [
    pw.Container(
    margin: pw.EdgeInsets.fromLTRB(0, 0, 0, 0),
    child: 
    pw.Text(line1,style: pwTextStyle,textAlign: pw.TextAlign.center),    
    ),
    pw.Container(
    margin: pw.EdgeInsets.fromLTRB(0, -3, 0, 0),
    child: 
    pw.Text(line2,style: pwTextStyle,textAlign: pw.TextAlign.center),
    ),
    ]) 
    );    
  }

  pw.TextStyle pwTextStyleFontSizeWeight(double _fontSize){return pw.TextStyle(font: ttf,fontSize: _fontSize,fontWeight: pw.FontWeight.bold);}
  pw.TextStyle pwTextStyleFontSize(double _fontSize){return pw.TextStyle(font: ttf,fontSize: _fontSize);}

  Uint8List getIMG(String data){
    Uint8List bytes = base64.decode(data);
    //return new Image.memory(bytes);
    return bytes;
  }

}