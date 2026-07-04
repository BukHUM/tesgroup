/// สถานะชั่ง + สแกน QR ต่อ 1 ถัง — ทำลำดับไหนก่อนก็ได้ แต่ต้องครบทั้งคู่ก่อนบันทึก
class HosptransectionWeighScanPair {
  const HosptransectionWeighScanPair({
    this.qrCode,
    this.weightKg,
  });

  final String? qrCode;
  final String? weightKg;

  bool get hasQr => qrCode != null && qrCode!.trim().isNotEmpty;

  bool get hasWeight {
    final w = double.tryParse(weightKg ?? '');
    return w != null && w > 0;
  }

  bool get readyToSave => hasQr && hasWeight;

  String statusLabel(String formattedWeight) {
    final qrPart = hasQr ? 'QR ✓' : 'QR —';
    final wgPart = hasWeight ? 'ชั่ง ✓ ($formattedWeight กก.)' : 'ชั่ง —';
    return '$qrPart · $wgPart';
  }

  HosptransectionWeighScanPair copyWith({
    String? qrCode,
    String? weightKg,
    bool clearQr = false,
    bool clearWeight = false,
  }) {
    return HosptransectionWeighScanPair(
      qrCode: clearQr ? null : (qrCode ?? this.qrCode),
      weightKg: clearWeight ? null : (weightKg ?? this.weightKg),
    );
  }
}
