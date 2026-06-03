/// รหัสรายการขนส่ง — สอดคล้อง [TransactionRefNo] บน Laravel (TN-yymmddxxxxx)
class TransactionRefNo {
  TransactionRefNo._();

  static const String prefix = 'TN-';

  static final RegExp _standardPattern = RegExp(r'^TN-\d{11}$');

  static bool isStandardFormat(String? refNo) {
    final s = refNo?.trim() ?? '';
    return s.isNotEmpty && _standardPattern.hasMatch(s);
  }

  /// แสดง ref_no จาก DB หรือสำรอง TN-{id} 8 หลัก
  static String display(String? refNo, String? id) {
    final ref = refNo?.trim() ?? '';
    if (ref.isNotEmpty && ref.toLowerCase() != 'null') {
      return ref;
    }
    final idStr = id?.trim() ?? '';
    if (idStr.isNotEmpty) {
      final n = int.tryParse(idStr);
      if (n != null) {
        return '$prefix${n.toString().padLeft(8, '0')}';
      }
    }
    return '—';
  }
}
