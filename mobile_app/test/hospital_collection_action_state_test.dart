import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_collection_action_state.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

void main() {
  HospitalsModel row({
    String id = '1',
    String status = 'pending',
    String checkedInAt = '',
    String sumwg = '0',
    String tankhos = '0',
    String qty = '0',
    String tankcar = '',
    bool checkoutReady = false,
    String checkoutHint = '',
  }) {
    return HospitalsModel(
      id: id,
      docdate: '2026-06-04',
      status: status,
      checkedInAt: checkedInAt,
      sumwg: sumwg,
      tankhos: tankhos,
      qty: qty,
      tankcar: tankcar,
      checkoutReady: checkoutReady,
      checkoutHint: checkoutHint,
    );
  }

  test('notStarted shows depart unload collect only depart enabled', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(),
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
    );
    expect(ui.phase, HospitalCardActionPhase.notStarted);
    expect(ui.showDepart, isTrue);
    expect(ui.enableDepart, isTrue);
    expect(ui.showMap, isFalse);
    expect(ui.showCheckIn, isFalse);
    expect(ui.showUnload, isTrue);
    expect(ui.enableUnload, isFalse);
    expect(ui.showCollect, isTrue);
    expect(ui.enableCollect, isFalse);
  });

  test('other active departure disables depart on pending card', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(id: '2'),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: false,
      checkingProximity: false,
    );
    expect(ui.enableDepart, isFalse);
    expect(ui.departLabel, 'รอรายการก่อนหน้า');
    expect(ui.departSubtitle, contains('เช็คเอาท์'));
  });

  test('departure prerequisites show missing subtitle on depart button', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(),
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
      departureAllowed: false,
      departureMissingSubtitle: 'สแกนรถ (หน้าเช็คอินเตรียมงาน)',
    );
    expect(ui.enableDepart, isFalse);
    expect(ui.departLabel, 'สแกนไม่ครบ');
    expect(ui.departSubtitle, contains('สแกนรถ'));
    expect(ui.workBlockedHint, isNotNull);
  });

  test('enRoute shows map check-in disabled unload until check-in', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(status: 'departing'),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: false,
      checkingProximity: false,
    );
    expect(ui.phase, HospitalCardActionPhase.enRoute);
    expect(ui.showMap, isTrue);
    expect(ui.showCheckIn, isTrue);
    expect(ui.enableCheckIn, isFalse);
    expect(ui.enableDepart, isFalse);
    expect(ui.enableUnload, isFalse);
  });

  test('atHospital enables work and checkout when ready from API', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
        checkoutReady: true,
        checkoutHint: 'แจ้ง LINE ประเมิน',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(ui.phase, HospitalCardActionPhase.atHospital);
    expect(ui.showDepart, isFalse);
    expect(ui.showMap, isFalse);
    // พร้อมเช็คเอาท์แล้วยังเข้าเก็บขนต่อได้ (เช่น ลงชื่อ TES)
    expect(ui.showUnload, isTrue);
    expect(ui.enableUnload, isTrue);
    expect(ui.showCollect, isTrue);
    expect(ui.enableCollect, isTrue);
    expect(ui.showCheckOut, isTrue);
    expect(ui.enableCheckOut, isTrue);
  });

  test('atHospital shows unload collect until checkout ready', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
        checkoutHint: 'ยังไม่ชั่งน้ำหนัก',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(ui.showUnload, isTrue);
    expect(ui.enableUnload, isTrue);
    expect(ui.showCollect, isTrue);
    expect(ui.enableCollect, isTrue);
    expect(ui.showCheckOut, isFalse);
  });

  test('checkout disabled until work recorded', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
        checkoutHint: 'ยังไม่ชั่งน้ำหนัก',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(ui.showCheckOut, isFalse);
    expect(ui.enableCheckOut, isFalse);
    expect(ui.checkOutSubtitle, 'ยังไม่ชั่งน้ำหนัก');
  });

  test('checkout hidden until ready then shown', () {
    final hidden = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
        checkoutHint: 'ยังไม่ถ่ายรูป',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(hidden.showCheckOut, isFalse);

    final ready = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
        checkoutReady: true,
        checkoutHint: 'แจ้ง LINE ประเมิน',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(ready.showCheckOut, isTrue);
    expect(ready.enableCheckOut, isTrue);
  });

  test('stale blocking hint without checkoutReady hides checkout', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
        sumwg: '480',
        checkoutReady: false,
        checkoutHint: 'รอลูกค้ายืนยัน PIN',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(ui.showCheckOut, isFalse);
    expect(ui.showCollect, isTrue);
  });

  test(
    'after collect return checkoutReady true shows checkout immediately',
    () {
      final ui = buildHospitalCollectionActionUi(
        d: row(
          status: 'in_progress',
          checkedInAt: '2026-06-04 10:00',
          sumwg: '480',
          checkoutReady: true,
          checkoutHint: 'แจ้ง LINE ประเมิน',
        ),
        activeDepartureTransactionId: '1',
        withinCheckInRadius: true,
        checkingProximity: false,
      );
      expect(ui.showCheckOut, isTrue);
      expect(ui.showCollect, isTrue);
      expect(ui.showUnload, isTrue);
    },
  );

  test('resolveActiveDepartureTransactionId from list status', () {
    final active = resolveActiveDepartureTransactionId([
      row(id: '1', status: 'pending'),
      row(id: '2', status: 'departing'),
    ]);
    expect(active, '2');
  });

  test('leg finished hides reprint and other actions by default', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(status: 'en_route_factory'),
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
    );
    expect(ui.showReprint, isFalse);
    expect(ui.hasAnyAction, isFalse);
    expect(ui.showDepart, isFalse);
    expect(ui.showCheckOut, isFalse);
  });

  test('leg finished allows view and reprint when allowFinishedReview', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(status: 'completed', sumwg: '198.62'),
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
      allowFinishedReview: true,
    );
    expect(ui.phase, HospitalCardActionPhase.legFinished);
    expect(ui.showCollect, isTrue);
    expect(ui.enableCollect, isTrue);
    expect(ui.collectLabel, 'ดูรายการเก็บขน');
    expect(ui.collectSubtitle, '198.62 กก.');
    expect(ui.showReprint, isTrue);
    expect(ui.enableReprint, isTrue);
    expect(ui.showCheckOut, isFalse);
    expect(ui.showDepart, isFalse);
  });

  test('leg finished allows reprint without finished review permission', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(status: 'completed', sumwg: '198.62'),
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
      allowFinishedReprint: true,
    );
    expect(ui.phase, HospitalCardActionPhase.legFinished);
    expect(ui.showCollect, isFalse);
    expect(ui.enableCollect, isFalse);
    expect(ui.showReprint, isTrue);
    expect(ui.enableReprint, isTrue);
  });

  test('read-only monitor can reprint a finished collection', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(status: 'completed'),
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
      readOnlyMonitor: true,
      allowFinishedReprint: true,
    );
    expect(ui.phase, HospitalCardActionPhase.legFinished);
    expect(ui.showCollect, isFalse);
    expect(ui.showReprint, isTrue);
    expect(ui.enableReprint, isTrue);
  });

  test('tripLocked disables depart and work actions', () {
    final ui = buildHospitalCollectionActionUi(
      d: row()
        ..tripLocked = true
        ..tripLockHint = 'รอเที่ยว 1 เสร็จก่อน'
        ..tripNo = 2,
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
    );
    expect(ui.enableDepart, isFalse);
    expect(ui.departLabel, 'รอเที่ยวก่อน');
    expect(ui.departSubtitle, 'รอเที่ยว 1 เสร็จก่อน');
    expect(ui.enableCollect, isFalse);
    expect(ui.enableUnload, isFalse);
    expect(ui.enableCheckIn, isFalse);
    expect(ui.workBlockedHint, 'รอเที่ยว 1 เสร็จก่อน');
  });

  test('current trip still allows depart', () {
    final ui = buildHospitalCollectionActionUi(
      d: row()
        ..tripNo = 1
        ..tripLocked = false,
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
    );
    expect(ui.enableDepart, isTrue);
    expect(ui.departLabel, 'กำลังเดินทาง');
  });

  test('bag-only atHospital hides unload and labels collect as weigh bags', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
        tankcar: 'N',
        qty: '10',
        checkoutHint: 'ยังไม่ชั่งน้ำหนัก',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(ui.showUnload, isFalse);
    expect(ui.showCollect, isTrue);
    expect(ui.enableCollect, isTrue);
    expect(ui.collectLabel, 'ชั่งถุง');
    expect(ui.collectSubtitle, 'ถุงติดเชื้อ · จำนวน 10 ถุง');
  });

  test('readOnlyMonitor hides all actions', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(status: 'in_progress', checkedInAt: '2026-06-04 10:00'),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
      readOnlyMonitor: true,
    );
    expect(ui.hasAnyAction, isFalse);
  });
}
