import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/offline/offline_transaction_draft.dart';
import 'package:flutterapp/offline/offline_transaction_payload_builder.dart';
import 'package:flutterapp/offline/offline_uuid.dart';

void main() {
  test('generateOfflineClientTxnId returns uuid v4 shape', () {
    final id = generateOfflineClientTxnId();
    expect(
      RegExp(
        r'^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$',
      ).hasMatch(id),
      isTrue,
    );
  });

  test('weightsBody uses bag mode when tankcar is N', () {
    final draft = OfflineTransactionDraft(
      clientTxnId: '550e8400-e29b-41d4-a716-446655440000',
      hospitalId: 1,
      hospitalName: 'Test',
      docDate: '2026-07-07',
      lines: [
        OfflineDraftLine(
          qrcode: '01-0000000',
          qrId: '0',
          weightKg: '10.5',
        ),
        OfflineDraftLine(
          qrcode: '01-0000000',
          qrId: '0',
          weightKg: '8.0',
        ),
      ],
      status: OfflineDraftStatus.localDraft,
      createdAtMs: 0,
      updatedAtMs: 0,
      tankcar: 'N',
    );

    final body = OfflineTransactionPayloadBuilder.weightsBody(draft);
    expect(body['bag_mode'], isTrue);
    expect(body['bag_count'], 2);
    expect(body['total_weight_kg'], 18.5);
  });

  test('bagWeightsBody sums bag counts from round labels', () {
    final body = OfflineTransactionPayloadBuilder.bagWeightsBody([
      OfflineDraftLine(
        qrcode: 'ถุงติดเชื้อ x3',
        qrId: '0',
        weightKg: '25.5',
      ),
      OfflineDraftLine(
        qrcode: 'ถุงติดเชื้อ x2',
        qrId: '0',
        weightKg: '10.25',
      ),
    ]);
    expect(body['bag_count'], 5);
    expect(body['total_weight_kg'], 35.75);
  });

  test('weightsBody builds tank lines for normal mode', () {
    final draft = OfflineTransactionDraft(
      clientTxnId: '550e8400-e29b-41d4-a716-446655440000',
      hospitalId: 1,
      hospitalName: 'Test',
      docDate: '2026-07-07',
      lines: [
        OfflineDraftLine(
          qrcode: '01-0000123',
          qrId: '100',
          weightKg: '100.50',
          isScan: 'Y',
        ),
      ],
      status: OfflineDraftStatus.localDraft,
      createdAtMs: 0,
      updatedAtMs: 0,
      tankcar: 'Y',
    );

    final body = OfflineTransactionPayloadBuilder.weightsBody(draft);
    expect(body['lines'], isA<List>());
    final lines = body['lines'] as List;
    expect(lines.length, 1);
    expect(lines.first['qrcode'], '01-0000123');
  });

  test('idempotency key format matches backend contract', () {
    expect(
      OfflineTransactionPayloadBuilder.idempotencyKey(
        '550e8400-e29b-41d4-a716-446655440000',
        'create',
      ),
      'offline-txn:550e8400-e29b-41d4-a716-446655440000:create',
    );
  });
}
