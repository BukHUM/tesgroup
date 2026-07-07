import 'package:flutterapp/cache/mobile_outbox_store.dart';
import 'package:flutterapp/offline/offline_flush_result.dart';
import 'package:flutterapp/offline/offline_transaction_context_resolver.dart';
import 'package:flutterapp/offline/offline_pending_notifier.dart';
import 'package:flutterapp/offline/offline_transaction_draft.dart';
import 'package:flutterapp/offline/offline_transaction_draft_store.dart';
import 'package:flutterapp/offline/offline_transaction_payload_builder.dart';
import 'package:flutterapp/services/mobile_outbox_sync_service.dart';

/// Enqueues offline emergency drafts into the mobile outbox.
class OfflineTransactionOutboxProducer {
  OfflineTransactionOutboxProducer._();

  static Future<int> enqueueReadyDrafts(Map<String, dynamic> userinfo) async {
    final context = await OfflineTransactionContextResolver.resolve(userinfo);
    if (!context.isReadyForCreate) {
      return 0;
    }

    final drafts = await OfflineTransactionDraftStore.instance.listActive();
    var enqueued = 0;

    for (final draft in drafts) {
      if (!draft.hasLines || draft.status == OfflineDraftStatus.synced) {
        continue;
      }
      if (draft.status == OfflineDraftStatus.outboxPending) {
        continue;
      }

      await OfflineTransactionDraftStore.instance.updateContext(
        clientTxnId: draft.clientTxnId,
        factoryId: context.factoryId,
        carId: context.carId,
        driverId: context.driverId,
      );

      final createKey = OfflineTransactionPayloadBuilder.idempotencyKey(
        draft.clientTxnId,
        'create',
      );
      final weightsKey = OfflineTransactionPayloadBuilder.idempotencyKey(
        draft.clientTxnId,
        'weights',
      );

      if (!await _outboxHasKey(createKey)) {
        await MobileOutboxStore.instance.enqueue(
          apiPath: 'api/mobile/offline-transactions',
          body: OfflineTransactionPayloadBuilder.createBody(
            draft: draft,
            factoryId: context.factoryId,
            driverId: context.driverId,
            carId: context.carId,
          ),
          idempotencyKey: createKey,
        );
      }

      if (!await _outboxHasKey(weightsKey)) {
        await MobileOutboxStore.instance.enqueue(
          apiPath:
              'api/mobile/offline-transactions/${draft.clientTxnId}/weights',
          body: OfflineTransactionPayloadBuilder.weightsBody(draft),
          idempotencyKey: weightsKey,
        );
      }

      await OfflineTransactionDraftStore.instance.updateStatus(
        clientTxnId: draft.clientTxnId,
        status: OfflineDraftStatus.outboxPending,
      );
      enqueued++;
    }

    return enqueued;
  }

  static Future<OfflineFlushResult> flushAll() async {
    final sent = await MobileOutboxSyncService.instance.flushPending();
    final synced = await _markSyncedDraftsFromOutbox();
    if (sent > 0 || synced > 0) {
      OfflinePendingNotifier.instance.bump();
    }
    return OfflineFlushResult(
      outboxRequestsSent: sent,
      draftsSynced: synced,
    );
  }

  static Future<OfflineFlushResult> retryAll(Map<String, dynamic> userinfo) async {
    await enqueueReadyDrafts(userinfo);
    await MobileOutboxStore.instance.requeueFailed();
    return flushAll();
  }

  static Future<bool> _outboxHasKey(String idempotencyKey) async {
    final db = await MobileOutboxStore.instance.hasIdempotencyKey(idempotencyKey);
    return db;
  }

  static Future<int> _markSyncedDraftsFromOutbox() async {
    var synced = 0;
    final drafts = await OfflineTransactionDraftStore.instance.listActive();
    for (final draft in drafts) {
      if (draft.status != OfflineDraftStatus.outboxPending) continue;
      final createKey = OfflineTransactionPayloadBuilder.idempotencyKey(
        draft.clientTxnId,
        'create',
      );
      final weightsKey = OfflineTransactionPayloadBuilder.idempotencyKey(
        draft.clientTxnId,
        'weights',
      );
      final createDone = await MobileOutboxStore.instance.isKeyDone(createKey);
      final weightsDone = await MobileOutboxStore.instance.isKeyDone(weightsKey);
      if (createDone && weightsDone) {
        await OfflineTransactionDraftStore.instance.updateStatus(
          clientTxnId: draft.clientTxnId,
          status: OfflineDraftStatus.synced,
        );
        synced++;
      }
    }
    return synced;
  }
}
