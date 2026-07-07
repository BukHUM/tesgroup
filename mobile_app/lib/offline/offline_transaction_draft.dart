class OfflineDraftLine {
  OfflineDraftLine({
    required this.qrcode,
    required this.qrId,
    required this.weightKg,
    this.isScan = 'Y',
  });

  final String qrcode;
  final String qrId;
  final String weightKg;
  final String isScan;

  Map<String, dynamic> toJson() => {
        'qrcode': qrcode,
        'qr_id': qrId,
        'weight_kg': weightKg,
        'is_scan': isScan,
      };

  factory OfflineDraftLine.fromJson(Map<String, dynamic> json) {
    return OfflineDraftLine(
      qrcode: json['qrcode']?.toString() ?? '',
      qrId: json['qr_id']?.toString() ?? '',
      weightKg: json['weight_kg']?.toString() ?? '0',
      isScan: json['is_scan']?.toString() ?? 'Y',
    );
  }
}

class OfflineTransactionDraft {
  OfflineTransactionDraft({
    required this.clientTxnId,
    required this.hospitalId,
    required this.hospitalName,
    required this.docDate,
    required this.lines,
    required this.status,
    required this.createdAtMs,
    required this.updatedAtMs,
    this.factoryId,
    this.carId,
    this.driverId,
    this.wasteTypeId = 1,
    this.tankcar = 'Y',
    this.serverTransactionId,
  });

  final String clientTxnId;
  final int hospitalId;
  final String hospitalName;
  final int? factoryId;
  final int? carId;
  final int? driverId;
  final int wasteTypeId;
  final String tankcar;
  final String docDate;
  final String status;
  final int? serverTransactionId;
  final List<OfflineDraftLine> lines;
  final int createdAtMs;
  final int updatedAtMs;

  bool get hasLines => lines.isNotEmpty;

  OfflineTransactionDraft copyWith({
    String? status,
    int? serverTransactionId,
    List<OfflineDraftLine>? lines,
    int? factoryId,
    int? carId,
    int? driverId,
    int? wasteTypeId,
    String? tankcar,
    int? updatedAtMs,
  }) {
    return OfflineTransactionDraft(
      clientTxnId: clientTxnId,
      hospitalId: hospitalId,
      hospitalName: hospitalName,
      factoryId: factoryId ?? this.factoryId,
      carId: carId ?? this.carId,
      driverId: driverId ?? this.driverId,
      wasteTypeId: wasteTypeId ?? this.wasteTypeId,
      tankcar: tankcar ?? this.tankcar,
      docDate: docDate,
      status: status ?? this.status,
      serverTransactionId: serverTransactionId ?? this.serverTransactionId,
      lines: lines ?? this.lines,
      createdAtMs: createdAtMs,
      updatedAtMs: updatedAtMs ?? this.updatedAtMs,
    );
  }
}

class OfflineDraftStatus {
  static const localDraft = 'local_draft';
  static const outboxPending = 'outbox_pending';
  static const synced = 'synced';
}
