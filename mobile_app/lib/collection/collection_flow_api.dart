import 'package:flutterapp/api/mobile_api_envelope.dart';
import 'package:flutterapp/utils/services.dart';

/// API client for collection photos, PIN confirmation, equipment-on-truck.
class CollectionFlowApi {
  CollectionFlowApi({Services? services}) : _sv = services ?? Services();

  final Services _sv;

  String _txnPath(int transactionId, String suffix) =>
      'api/mobile/transaction/$transactionId/$suffix';

  Future<MobileApiEnvelope> fetchStatus(int transactionId) async {
    _sv.apiUrl = _txnPath(transactionId, 'customer-confirm/status');
    return _sv.getEnvelope(null);
  }

  Future<MobileApiEnvelope> listPhotos(int transactionId) async {
    _sv.apiUrl = _txnPath(transactionId, 'photos');
    return _sv.getEnvelope(null);
  }

  Future<MobileApiEnvelope> savePhoto(
    int transactionId, {
    required String base64,
    String kind = 'evidence',
    double? latitude,
    double? longitude,
  }) async {
    _sv.apiUrl = _txnPath(transactionId, 'photos');
    final payload = <String, dynamic>{
      'base64': base64,
      'kind': kind,
    };
    if (latitude != null && longitude != null) {
      payload['lat'] = latitude.toString();
      payload['lng'] = longitude.toString();
    }
    return _sv.postEnvelope(payload, null);
  }

  Future<MobileApiEnvelope> confirmPin(
    int transactionId,
    String pin, {
    double? latitude,
    double? longitude,
  }) async {
    _sv.apiUrl = _txnPath(transactionId, 'customer-confirm');
    final payload = <String, dynamic>{'pin': pin};
    if (latitude != null && longitude != null) {
      payload['lat'] = latitude.toString();
      payload['lng'] = longitude.toString();
    }
    return _sv.postEnvelope(payload, null);
  }

  /// โหมดลายเซ็น: ตรวจ PIN ก่อนเปิดแผ่นเซ็น (ยังไม่ปิดงานยืนยัน)
  Future<MobileApiEnvelope> verifyPinForSignature(
    int transactionId,
    String pin, {
    double? latitude,
    double? longitude,
  }) async {
    _sv.apiUrl = _txnPath(transactionId, 'customer-confirm/verify-pin-for-signature');
    final payload = <String, dynamic>{'pin': pin};
    if (latitude != null && longitude != null) {
      payload['lat'] = latitude.toString();
      payload['lng'] = longitude.toString();
    }
    return _sv.postEnvelope(payload, null);
  }

  Future<MobileApiEnvelope> confirmCustomerAuto(int transactionId) async {
    _sv.apiUrl = _txnPath(transactionId, 'customer-confirm/auto');
    return _sv.postEnvelope({}, null);
  }

  /// โรงกำจัดเปิดสิทธิ์แล้ว — พนักงาน mark ให้ลูกค้ายืนยันพอร์ทัลทีหลัง
  Future<MobileApiEnvelope> deferPortalConfirm(int transactionId) async {
    _sv.apiUrl = _txnPath(transactionId, 'customer-confirm/defer-portal');
    return _sv.postEnvelope({}, null);
  }

  Future<MobileApiEnvelope> autoConfirmSignature(
    int transactionId, {
    required String signType,
  }) async {
    _sv.apiUrl =
        'api/mobile/transaction/$transactionId/signatures/auto-confirm';
    return _sv.postEnvelope({'sign_type': signType}, null);
  }

  Future<MobileApiEnvelope> markEquipmentOnTruck(
    int transactionId, {
    required String qrcode,
  }) async {
    _sv.apiUrl = _txnPath(transactionId, 'equipment-on-truck');
    return _sv.postEnvelope({'qrcode': qrcode}, null);
  }

  Future<MobileApiEnvelope> bagWeigh(
    int transactionId, {
    required int bagCount,
    required double totalWeightKg,
    double? latitude,
    double? longitude,
  }) async {
    _sv.apiUrl = _txnPath(transactionId, 'bag-weigh');
    final payload = <String, dynamic>{
      'bag_count': bagCount,
      'total_weight_kg': totalWeightKg,
    };
    if (latitude != null && longitude != null) {
      payload['lat'] = latitude.toString();
      payload['lng'] = longitude.toString();
    }
    return _sv.postEnvelope(payload, null);
  }
}
