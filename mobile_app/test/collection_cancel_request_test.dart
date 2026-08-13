import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/collection/collection_cancel_request.dart';
import 'package:flutterapp/hospitals/hospital_collection_action_state.dart';
import 'package:flutterapp/hospitals/hospital_collection_status_visual.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  group('CollectionCancelReasonOption', () {
    test('maps Thai labels and other requires note', () {
      expect(CollectionCancelReasonOption.defaults.length, 3);
      expect(
        CollectionCancelReasonOption.byCode('customer_absent')?.label,
        'ลูกค้าไม่อยู่',
      );
      expect(
        CollectionCancelReasonOption.byCode('cannot_collect')?.label,
        'ทำรายการไม่ได้',
      );
      expect(CollectionCancelReasonOption.byCode('other')?.noteRequired, isTrue);
      expect(
        CollectionCancelReasonOption.byCode('customer_absent')?.noteRequired,
        isFalse,
      );
    });
  });

  group('CollectionCancelRequestInfo', () {
    test('parses pending payload', () {
      final info = CollectionCancelRequestInfo.tryParse({
        'id': 9,
        'transaction_id': 42,
        'status': 'pending',
        'status_label': 'รออนุมัติ',
        'reason_code': 'customer_absent',
        'reason_label': 'ลูกค้าไม่อยู่',
      });
      expect(info, isNotNull);
      expect(info!.isPending, isTrue);
      expect(info.reasonCode, 'customer_absent');
    });

    test('ignores empty maps', () {
      expect(CollectionCancelRequestInfo.tryParse({}), isNull);
      expect(CollectionCancelRequestInfo.tryParse(null), isNull);
    });
  });

  HospitalsModel atHospital({CollectionCancelRequestInfo? cancel}) {
    return HospitalsModel(
      id: '1',
      docdate: '2026-08-13',
      status: 'in_progress',
      checkedInAt: '2026-08-13 09:00',
      cancelRequest: cancel,
    );
  }

  test('cancel button shows only after check-in at hospital', () {
    final pending = buildHospitalCollectionActionUi(
      d: HospitalsModel(id: '1', status: 'pending'),
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
    );
    expect(pending.showCancelRequest, isFalse);

    final atSite = buildHospitalCollectionActionUi(
      d: atHospital(),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(atSite.phase, HospitalCardActionPhase.atHospital);
    expect(atSite.showCancelRequest, isTrue);
    expect(atSite.enableCancelRequest, isTrue);
  });

  test('pending cancel blocks collect and checkout', () {
    final ui = buildHospitalCollectionActionUi(
      d: atHospital(
        cancel: const CollectionCancelRequestInfo(
          id: 3,
          status: 'pending',
          reasonLabel: 'ลูกค้าไม่อยู่',
        ),
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
      bypassProximity: true,
    );
    expect(ui.cancelPending, isTrue);
    expect(ui.showCancelRequest, isFalse);
    expect(ui.enableCollect, isFalse);
    expect(ui.enableUnload, isFalse);
    expect(ui.enableCheckOut, isFalse);
    expect(ui.workBlockedHint, contains('อนุมัติ'));
  });

  test('readOnlyMonitor still hides cancel', () {
    final ui = buildHospitalCollectionActionUi(
      d: atHospital(),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
      readOnlyMonitor: true,
    );
    expect(ui.showCancelRequest, isFalse);
    expect(ui.hasAnyAction, isFalse);
  });

  test('status visual shows waiting for cancel approval', () {
    final v = HospitalCollectionStatusVisual.forModel(
      atHospital(
        cancel: const CollectionCancelRequestInfo(
          id: 3,
          status: 'pending',
        ),
      ),
    );
    expect(v.phase, 'cancel_pending');
    expect(v.label, 'รออนุมัติยกเลิก');
  });
}
