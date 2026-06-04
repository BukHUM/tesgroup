import 'package:flutter/services.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';

import 'printdetail_pdf_footer.dart';
import 'printdetail_pdf_headers.dart';
import 'printdetail_pdf_layout.dart';
import 'printdetail_pdf_page.dart';
import 'printdetail_pdf_styles.dart';
import 'printdetail_pdf_table.dart';

/// Legacy hospital weight receipt PDF (detail list).
class PrintDetail extends PrintDetailPdfLayout
    with
        PrintDetailPdfStyles,
        PrintDetailPdfHeaders,
        PrintDetailPdfTable,
        PrintDetailPdfFooter,
        PrintDetailPdfPage {
  PrintDetail({
    super.context,
    required super.datas,
    required super.feildData,
  });

  void printDocument() {
    subPrintDocument();
  }

  void subPrintDocument() {
    Printing.layoutPdf(
      onLayout: (pageFormat) async {
        final doc = pw.Document();
        pageFormat = PdfPageFormat.a4;
        final font = await rootBundle.load('images/fonts/THSarabunNew.ttf');
        ttf = pw.Font.ttf(font);

        tesSign = pw.MemoryImage(getIMG(feildData.driversign));
        hosSign = pw.MemoryImage(getIMG(feildData.hospempsign));

        totalPage = 0;
        do {
          totalPage++;
        } while ((totalPage * seq1PerPage) < datas.length);

        int perPage = seq1PerPage;
        int pages = 0;
        if (perPage > datas.length) {
          perPage = datas.length;
        }
        for (int i = 0; i < datas.length; i += perPage) {
          pages++;
          final page = pages;
          doc.addPage(
            pw.Page(
              pageFormat: PdfPageFormat.a4,
              margin: pw.EdgeInsets.all(0),
              build: (pw.Context context) {
                return contentDocument(i, page);
              },
            ),
          );
        }

        return doc.save();
      },
    );
  }
}
