import 'dart:typed_data';

import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;

/// Builds a shareable PDF slip from the high-res receipt preview PNG.
class ThermalReceiptSharePdf {
  ThermalReceiptSharePdf._();

  /// A5 portrait — matches DocA5 preview proportions (~1240×1754).
  static Future<Uint8List> fromPreviewPng(Uint8List previewPng) async {
    final doc = pw.Document();
    final image = pw.MemoryImage(previewPng);

    doc.addPage(
      pw.Page(
        pageFormat: PdfPageFormat.a5,
        margin: const pw.EdgeInsets.all(12),
        build: (context) {
          return pw.Center(
            child: pw.Image(image, fit: pw.BoxFit.contain),
          );
        },
      ),
    );

    return doc.save();
  }

  static String fileName(String docno) {
    final safe = docno.trim().replaceAll(RegExp(r'[^\w.\-]+'), '_');
    if (safe.isEmpty) {
      return 'TES_slip.pdf';
    }
    return 'TES_slip_$safe.pdf';
  }
}
