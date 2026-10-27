import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/utils/services.dart';

class TransferHubApi {
  TransferHubApi({Services? services}) : _sv = services ?? Services();

  final Services _sv;

  Future<
    ({
      bool ok,
      String message,
      List<Map<String, dynamic>> yard,
      List<Map<String, dynamic>> loads,
      List<Map<String, dynamic>> hubs,
      List<Map<String, dynamic>> cars,
    })
  >
  yardQueue({int? transferFactoryId}) async {
    final qs = transferFactoryId != null && transferFactoryId > 0
        ? '?transfer_factory_id=$transferFactoryId'
        : '';
    _sv.apiUrl = 'api/mobile/transfer-hub/yard-queue$qs';
    final envelope = await _sv.getEnvelope(null);
    if (!envelope.success) {
      return (
        ok: false,
        message: envelope.userMessage.trim().isNotEmpty
            ? envelope.userMessage
            : 'โหลดรายการหน้าลานไม่สำเร็จ',
        yard: <Map<String, dynamic>>[],
        loads: <Map<String, dynamic>>[],
        hubs: <Map<String, dynamic>>[],
        cars: <Map<String, dynamic>>[],
      );
    }
    final data = envelope.data;
    Map<String, dynamic> map = <String, dynamic>{};
    if (data is Map) {
      map = Map<String, dynamic>.from(data);
    }
    return (
      ok: true,
      message: '',
      yard: _mapList(map['yard']),
      loads: _mapList(map['unassigned_loads']),
      hubs: _mapList(map['hubs']),
      cars: _mapList(map['cars']),
    );
  }

  Future<MobileApiEnvelope> receive({
    required int transactionId,
    int? transferFactoryId,
  }) async {
    _sv.apiUrl = 'api/mobile/transfer-hub/receive';
    return _sv.postEnvelope({
      'transaction_id': transactionId,
      if (transferFactoryId != null) 'transfer_factory_id': transferFactoryId,
    }, null);
  }

  Future<MobileApiEnvelope> storeLoad({
    required int transactionId,
    required int loadedOntoCarId,
    required double weightKg,
  }) async {
    _sv.apiUrl = 'api/mobile/transfer-hub/loads';
    return _sv.postEnvelope({
      'transaction_id': transactionId,
      'loaded_onto_car_id': loadedOntoCarId,
      'weight_kg': weightKg,
    }, null);
  }

  Future<MobileApiEnvelope> storeShipment({
    required int transferFactoryId,
    required List<int> loadIds,
    int? destinationFactoryId,
    int? headCarId,
    int? trailerCarId,
    String? tripLabel,
    String? note,
  }) async {
    _sv.apiUrl = 'api/mobile/transfer-hub/shipments';
    return _sv.postEnvelope({
      'transfer_factory_id': transferFactoryId,
      'load_ids': loadIds,
      if (destinationFactoryId != null)
        'destination_factory_id': destinationFactoryId,
      if (headCarId != null) 'head_car_id': headCarId,
      if (trailerCarId != null) 'trailer_car_id': trailerCarId,
      if (tripLabel != null && tripLabel.trim().isNotEmpty)
        'trip_label': tripLabel.trim(),
      if (note != null && note.trim().isNotEmpty) 'note': note.trim(),
    }, null);
  }

  Future<({bool ok, String message, List<Map<String, dynamic>> items})>
  listShipments({int? transferFactoryId, String? status}) async {
    final parts = <String>[];
    if (transferFactoryId != null && transferFactoryId > 0) {
      parts.add('transfer_factory_id=$transferFactoryId');
    }
    if (status != null && status.isNotEmpty) {
      parts.add('status=$status');
    }
    final qs = parts.isEmpty ? '' : '?${parts.join('&')}';
    _sv.apiUrl = 'api/mobile/transfer-hub/shipments$qs';
    final envelope = await _sv.getEnvelope(null);
    if (!envelope.success) {
      return (
        ok: false,
        message: envelope.userMessage.trim().isNotEmpty
            ? envelope.userMessage
            : 'โหลดเที่ยวส่งต่อไม่สำเร็จ',
        items: <Map<String, dynamic>>[],
      );
    }
    return (ok: true, message: '', items: _listFromEnvelope(envelope));
  }

  /// รายละเอียดเที่ยวเดียว (รูปแบบเดียวกับแต่ละแถวของ [listShipments])
  Future<({bool ok, String message, Map<String, dynamic>? trip})> showShipment(
    int shipmentId,
  ) async {
    _sv.apiUrl = 'api/mobile/transfer-hub/shipments/$shipmentId';
    final envelope = await _sv.getEnvelope(null);
    final data = envelope.data;
    if (!envelope.success || data is! Map) {
      return (
        ok: false,
        message: envelope.userMessage.trim().isNotEmpty
            ? envelope.userMessage
            : 'โหลดรายละเอียดไม่สำเร็จ',
        trip: null,
      );
    }
    return (ok: true, message: '', trip: Map<String, dynamic>.from(data));
  }

  /// ส่งมอบโรงกำจัด — เปิดรอบรับรถที่ปลายทาง ตอบ `visit_id` สำหรับเข้า wizard ชั่งทั้งคัน
  Future<MobileApiEnvelope> handoverShipment(int shipmentId) async {
    _sv.apiUrl = 'api/mobile/transfer-hub/shipments/$shipmentId/handover';
    return _sv.postEnvelope(const <String, dynamic>{}, null);
  }

  Future<MobileApiEnvelope> updateShipment({
    required int shipmentId,
    required String action,
    int? destinationFactoryId,
    int? headCarId,
    int? trailerCarId,
    double? nonHeadKg,
    double? nonTrailerKg,
    String? disposedDate,
    String? note,
  }) async {
    _sv.apiUrl = 'api/mobile/transfer-hub/shipments/$shipmentId';
    return _sv.postEnvelope({
      'action': action,
      if (destinationFactoryId != null)
        'destination_factory_id': destinationFactoryId,
      if (headCarId != null) 'head_car_id': headCarId,
      if (trailerCarId != null) 'trailer_car_id': trailerCarId,
      if (nonHeadKg != null) 'non_head_kg': nonHeadKg,
      if (nonTrailerKg != null) 'non_trailer_kg': nonTrailerKg,
      if (disposedDate != null) 'disposed_date': disposedDate,
      if (note != null) 'note': note,
    }, null);
  }

  List<Map<String, dynamic>> _listFromEnvelope(MobileApiEnvelope envelope) {
    final data = envelope.data;
    if (data is List) {
      return data
          .whereType<Map>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
    if (data is Map && data['items'] is List) {
      return (data['items'] as List)
          .whereType<Map>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
    return _mapList(data);
  }

  List<Map<String, dynamic>> _mapList(Object? raw) {
    if (raw is! List) {
      return <Map<String, dynamic>>[];
    }
    return raw
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }
}
