import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/utils/services.dart';

class FactoryVisitApi {
  FactoryVisitApi({Services? services}) : _sv = services ?? Services();

  final Services _sv;

  Future<List<Map<String, dynamic>>> listVisits({String? date}) async {
    final detailed = await listVisitsDetailed(date: date);
    return detailed.items;
  }

  Future<({bool ok, String message, List<Map<String, dynamic>> items})>
      listVisitsDetailed({String? date}) async {
    _sv.apiUrl =
        'api/mobile/factory-visit/list${date != null ? '?date=$date' : ''}';
    final envelope = await _sv.getEnvelope(null);
    if (!envelope.success) {
      return (
        ok: false,
        message: envelope.userMessage.trim().isNotEmpty
            ? envelope.userMessage
            : 'โหลดรายการไม่สำเร็จ',
        items: <Map<String, dynamic>>[],
      );
    }
    return (ok: true, message: '', items: _listFrom(envelope));
  }

  Future<MobileApiEnvelope> showVisit(int id) async {
    _sv.apiUrl = 'api/mobile/factory-visit/$id';
    return _sv.getEnvelope(null);
  }

  Future<MobileApiEnvelope> eligible({
    required int carId,
    required int factoryId,
    String? date,
  }) async {
    _sv.apiUrl = 'api/mobile/factory-visit/eligible';
    return _sv.postEnvelope({
      'car_id': carId,
      'factory_id': factoryId,
      if (date != null) 'date': date,
    }, null);
  }

  Future<MobileApiEnvelope> openVisit({
    required int carId,
    required int factoryId,
    required List<int> transactionIds,
    String? date,
  }) async {
    _sv.apiUrl = 'api/mobile/factory-visit/open';
    return _sv.postEnvelope({
      'car_id': carId,
      'factory_id': factoryId,
      'transaction_ids': transactionIds,
      if (date != null) 'date': date,
    }, null);
  }

  Future<MobileApiEnvelope> weighGross(int visitId, double weightKg) async {
    _sv.apiUrl = 'api/mobile/factory-visit/$visitId/weigh-gross';
    return _sv.postEnvelope({'weight_kg': weightKg}, null);
  }

  Future<MobileApiEnvelope> markUnloaded(int visitId) async {
    _sv.apiUrl = 'api/mobile/factory-visit/$visitId/mark-unloaded';
    return _sv.postEnvelope({}, null);
  }

  Future<MobileApiEnvelope> weighTare(int visitId, double weightKg) async {
    _sv.apiUrl = 'api/mobile/factory-visit/$visitId/weigh-tare';
    return _sv.postEnvelope({'weight_kg': weightKg}, null);
  }

  Future<MobileApiEnvelope> approve(
    int visitId, {
    List<int>? transactionIds,
    required String signName,
    required String signBase64,
    double? latitude,
    double? longitude,
    String? chkAddress,
  }) async {
    _sv.apiUrl = 'api/mobile/factory-visit/$visitId/approve';
    return _sv.postEnvelope({
      if (transactionIds != null) 'transaction_ids': transactionIds,
      'sign_name': signName,
      'base64': signBase64,
      if (latitude != null) 'latitude': latitude,
      if (longitude != null) 'longitude': longitude,
      if (chkAddress != null && chkAddress.trim().isNotEmpty)
        'chk_address': chkAddress.trim(),
    }, null);
  }

  Future<MobileApiEnvelope> updateCargoWeights({
    required int visitId,
    required int transactionId,
    required List<Map<String, dynamic>> details,
  }) async {
    _sv.apiUrl =
        'api/mobile/factory-visit/$visitId/cargo-weights/$transactionId';
    return _sv.postEnvelope({'details': details}, null);
  }

  Future<MobileApiEnvelope> requestWeightEdit({
    required int visitId,
    required int transactionId,
    required String reason,
  }) async {
    _sv.apiUrl =
        'api/mobile/factory-visit/$visitId/request-weight-edit/$transactionId';
    return _sv.postEnvelope({'reason': reason}, null);
  }

  Future<MobileApiEnvelope> reopenForEdit({
    required int visitId,
    required int transactionId,
  }) async {
    _sv.apiUrl = 'api/mobile/factory-visit/$visitId/reopen/$transactionId';
    return _sv.postEnvelope({}, null);
  }

  List<Map<String, dynamic>> _listFrom(MobileApiEnvelope envelope) {
    final data = envelope.data;
    if (data is List) {
      return data.map((e) => Map<String, dynamic>.from(e as Map)).toList();
    }
    return <Map<String, dynamic>>[];
  }
}
