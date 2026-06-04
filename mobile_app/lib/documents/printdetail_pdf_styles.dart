import 'dart:convert';
import 'dart:typed_data';

import 'package:pdf/widgets.dart' as pw;

import 'printdetail_pdf_layout.dart';

mixin PrintDetailPdfStyles on PrintDetailPdfLayout {
  tableText1Line(String line1,double width,double height,pw.TextStyle pwTextStyle){
    return
    pw.Container(
    width: width, height: height,
    alignment: pw.Alignment.center,
    decoration: pw.BoxDecoration(border: pw.Border.all(width: 1, style: pw.BorderStyle.solid)),
    child: pw.Text(line1,style: pwTextStyle));
  }
  tableText2Line(String line1,String line2,double width,double height,pw.TextStyle pwTextStyle){
    return
    pw.Container(
    width: width, height: height,
    alignment: pw.Alignment.center,
    decoration: pw.BoxDecoration(border: pw.Border.all(width: 1, style: pw.BorderStyle.solid)),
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

  pw.TextStyle pwTextStyleFontSizeWeight(double fontSize){return pw.TextStyle(font: ttf,fontSize: fontSize,fontWeight: pw.FontWeight.bold);}
  pw.TextStyle pwTextStyleFontSize(double fontSize){return pw.TextStyle(font: ttf,fontSize: fontSize);}

  Uint8List getIMG(String data){
    Uint8List bytes = base64.decode(data);
    //return new Image.memory(bytes);
    return bytes;
  }

}
