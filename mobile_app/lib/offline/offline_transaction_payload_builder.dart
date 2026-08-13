import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/offline/offline_transaction_draft.dart';

/// Builds offline ingest request bodies from local drafts.
class OfflineTransactionPayloadBuilder {
  static Map<String, dynamic> createBody({
    required OfflineTransactionDraft draft,
    required int factoryId,
    required int driverId,
    int carId = 0,
  }) {
    return {
      'client_txn_id': draft.clientTxnId,
      'hospital_id': draft.hospitalId,
      'factory_id': factoryId,
      'driver_id': driverId,
      'car_id': carId,
      'doc_date': draft.docDate,
      'waste_type_id': draft.wasteTypeId,
      'tankcar': draft.tankcar,
      'qty': 0,
      'is_emergency_origin': true,
    };
  }

  static Map<String, dynamic> weightsBody(OfflineTransactionDraft draft) {
    if (draft.tankcar == 'N') {
      return bagWeightsBody(draft.lines);
    }
    return {
      'lines': draft.lines
          .map(
            (line) => {
              'qrcode': line.qrcode,
              'tank_weight': '0',
              'waste_weight': line.weightKg,
              'tank_waste_weight': line.weightKg,
              'is_scan': line.isScan,
            },
          )
          .toList(),
    };
  }

  static Map<String, dynamic> bagWeightsBody(List<OfflineDraftLine> lines) {
    var bagCount = 0;
    var total = 0.0;
    for (final line in lines) {
      final fromLabel = TransactionCollectionMode.bagCountFromLabel(line.qrcode);
      bagCount += fromLabel > 0 ? fromLabel : 1;
      total += double.tryParse(line.weightKg) ?? 0;
    }
    return {
      'bag_mode': true,
      'bag_count': bagCount,
      'total_weight_kg': total,
    };
  }

  static String idempotencyKey(String clientTxnId, String step) {
    return 'offline-txn:$clientTxnId:$step';
  }
}
