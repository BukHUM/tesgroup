import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';

class CollectionCancelReasonOption {
  const CollectionCancelReasonOption({
    required this.code,
    required this.label,
    this.noteRequired = false,
  });

  final String code;
  final String label;
  final bool noteRequired;

  static const List<CollectionCancelReasonOption> defaults = [
    CollectionCancelReasonOption(
      code: 'customer_absent',
      label: 'ลูกค้าไม่อยู่',
    ),
    CollectionCancelReasonOption(
      code: 'cannot_collect',
      label: 'ทำรายการไม่ได้',
    ),
    CollectionCancelReasonOption(
      code: 'other',
      label: 'อื่น ๆ',
      noteRequired: true,
    ),
  ];

  static CollectionCancelReasonOption? byCode(String code) {
    for (final o in defaults) {
      if (o.code == code) return o;
    }
    return null;
  }
}

class CollectionCancelRequestInfo {
  const CollectionCancelRequestInfo({
    required this.id,
    required this.status,
    this.transactionId = 0,
    this.statusLabel = '',
    this.reasonCode = '',
    this.reasonLabel = '',
    this.reasonNote = '',
    this.rejectReason = '',
    this.requesterName = '',
    this.hospitalName = '',
    this.refNo = '',
    this.docDate = '',
    this.requestedAt = '',
  });

  final int id;
  final int transactionId;
  final String status;
  final String statusLabel;
  final String reasonCode;
  final String reasonLabel;
  final String reasonNote;
  final String rejectReason;
  final String requesterName;
  final String hospitalName;
  final String refNo;
  final String docDate;
  final String requestedAt;

  bool get isPending => status == 'pending';
  bool get isRejected => status == 'rejected';
  bool get isApproved => status == 'approved';

  Map<String, dynamic> toJson() => {
        'id': id,
        'transaction_id': transactionId,
        'status': status,
        'status_label': statusLabel,
        'reason_code': reasonCode,
        'reason_label': reasonLabel,
        'reason_note': reasonNote,
        'reject_reason': rejectReason,
        'requester_name': requesterName,
        'hospital_name': hospitalName,
        'ref_no': refNo,
        'doc_date': docDate,
        'requested_at': requestedAt,
      };

  static CollectionCancelRequestInfo? tryParse(dynamic raw) {
    if (raw is! Map) return null;
    final id = int.tryParse(raw['id']?.toString() ?? '') ?? 0;
    if (id < 1) return null;
    return CollectionCancelRequestInfo(
      id: id,
      transactionId:
          int.tryParse(raw['transaction_id']?.toString() ?? '') ?? 0,
      status: raw['status']?.toString() ?? '',
      statusLabel: raw['status_label']?.toString() ?? '',
      reasonCode: raw['reason_code']?.toString() ?? '',
      reasonLabel: raw['reason_label']?.toString() ?? '',
      reasonNote: raw['reason_note']?.toString() ?? '',
      rejectReason: raw['reject_reason']?.toString() ?? '',
      requesterName: raw['requester_name']?.toString() ?? '',
      hospitalName: raw['hospital_name']?.toString() ?? '',
      refNo: raw['ref_no']?.toString() ?? '',
      docDate: raw['doc_date']?.toString() ?? '',
      requestedAt: raw['requested_at']?.toString() ?? '',
    );
  }
}

class CollectionCancelApi {
  CollectionCancelApi({Services? services}) : _sv = services ?? Services();

  final Services _sv;

  Future<({bool ok, String message, CollectionCancelRequestInfo? request})>
      submit({
    required int transactionId,
    required String reasonCode,
    String? reasonNote,
  }) async {
    double? lat;
    double? lng;
    try {
      final pos = await GeoLocateServices().resolveUserLocation();
      lat = pos.latitude;
      lng = pos.longitude;
    } catch (_) {}

    _sv.apiUrl = 'api/mobile/collection-cancel-requests';
    final envelope = await _sv.postEnvelope({
      'transaction_id': transactionId,
      'reason_code': reasonCode,
      if (reasonNote != null && reasonNote.trim().isNotEmpty)
        'reason_note': reasonNote.trim(),
      if (lat != null) 'latitude': lat,
      if (lng != null) 'longitude': lng,
    }, null);

    return (
      ok: envelope.success,
      message: _message(envelope, fallback: 'ส่งคำขอไม่สำเร็จ'),
      request: CollectionCancelRequestInfo.tryParse(envelope.data),
    );
  }

  Future<({bool ok, String message, List<CollectionCancelRequestInfo> items})>
      list({String status = 'pending'}) async {
    _sv.apiUrl = 'api/mobile/collection-cancel-requests?status=$status';
    final envelope = await _sv.getEnvelope(null);
    if (!envelope.success) {
      return (
        ok: false,
        message: _message(envelope, fallback: 'โหลดรายการไม่สำเร็จ'),
        items: <CollectionCancelRequestInfo>[],
      );
    }
    final raw = envelope.data;
    final list = raw is List ? raw : const [];
    final items = <CollectionCancelRequestInfo>[];
    for (final row in list) {
      final parsed = CollectionCancelRequestInfo.tryParse(row);
      if (parsed != null) items.add(parsed);
    }
    return (ok: true, message: '', items: items);
  }

  Future<({bool ok, String message})> approve(int id) async {
    _sv.apiUrl = 'api/mobile/collection-cancel-requests/$id/approve';
    final envelope = await _sv.postEnvelope({}, null);
    return (
      ok: envelope.success,
      message: _message(envelope, fallback: 'อนุมัติไม่สำเร็จ'),
    );
  }

  Future<({bool ok, String message})> reject(int id, {String? reason}) async {
    _sv.apiUrl = 'api/mobile/collection-cancel-requests/$id/reject';
    final envelope = await _sv.postEnvelope({
      if (reason != null && reason.trim().isNotEmpty)
        'reject_reason': reason.trim(),
    }, null);
    return (
      ok: envelope.success,
      message: _message(envelope, fallback: 'ปฏิเสธไม่สำเร็จ'),
    );
  }

  Future<({bool ok, String message})> withdraw(int id) async {
    _sv.apiUrl = 'api/mobile/collection-cancel-requests/$id/withdraw';
    final envelope = await _sv.postEnvelope({}, null);
    return (
      ok: envelope.success,
      message: _message(envelope, fallback: 'ถอนคำขอไม่สำเร็จ'),
    );
  }

  String _message(MobileApiEnvelope envelope, {required String fallback}) {
    final msg = envelope.userMessage.trim();
    return msg.isNotEmpty ? msg : fallback;
  }
}
