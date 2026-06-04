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
  }) {
    return HospitalsModel(
      id: id,
      docdate: '2026-06-04',
      status: status,
      checkedInAt: checkedInAt,
      sumwg: sumwg,
      tankhos: tankhos,
      qty: qty,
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

  test('atHospital enables work and checkout when sum recorded', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
        sumwg: '12.5',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(ui.phase, HospitalCardActionPhase.atHospital);
    expect(ui.showDepart, isFalse);
    expect(ui.showMap, isFalse);
    expect(ui.enableUnload, isTrue);
    expect(ui.enableCollect, isTrue);
    expect(ui.showCheckOut, isTrue);
    expect(ui.enableCheckOut, isTrue);
  });

  test('checkout disabled until work recorded', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(
        status: 'in_progress',
        checkedInAt: '2026-06-04 10:00',
      ),
      activeDepartureTransactionId: '1',
      withinCheckInRadius: true,
      checkingProximity: false,
    );
    expect(ui.enableCheckOut, isFalse);
    expect(ui.checkOutSubtitle, 'ทำเก็บขนให้ครบก่อน');
  });

  test('resolveActiveDepartureTransactionId from list status', () {
    final active = resolveActiveDepartureTransactionId([
      row(id: '1', status: 'pending'),
      row(id: '2', status: 'departing'),
    ]);
    expect(active, '2');
  });

  test('leg finished hides actions', () {
    final ui = buildHospitalCollectionActionUi(
      d: row(status: 'en_route_factory'),
      activeDepartureTransactionId: null,
      withinCheckInRadius: false,
      checkingProximity: false,
    );
    expect(ui.hasAnyAction, isFalse);
  });
}
