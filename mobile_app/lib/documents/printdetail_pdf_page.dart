import 'package:pdf/widgets.dart' as pw;

import 'printdetail_pdf_footer.dart';
import 'printdetail_pdf_headers.dart';
import 'printdetail_pdf_layout.dart';
import 'printdetail_pdf_styles.dart';
import 'printdetail_pdf_table.dart';

mixin PrintDetailPdfPage
    on
        PrintDetailPdfLayout,
        PrintDetailPdfStyles,
        PrintDetailPdfHeaders,
        PrintDetailPdfTable,
        PrintDetailPdfFooter {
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
}
