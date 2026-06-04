import 'package:flutterapp/documents/data.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:pdf/widgets.dart' as pw;

/// Shared state for hospital weight receipt PDF layout.
class PrintDetailPdfLayout {
  dynamic context;
  FeildData feildData;
  List<HospTransectionModel> datas;

  PrintDetailPdfLayout({
    this.context,
    required this.datas,
    required this.feildData,
  });

  final seq1PerPage = 15;
  final seqSpacePerPage = 15;

  dynamic ttf;
  int totalPage = 0;
  late pw.MemoryImage tesSign;
  late pw.MemoryImage hosSign;
}
