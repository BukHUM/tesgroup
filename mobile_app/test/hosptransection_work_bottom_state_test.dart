import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_work_bottom_state.dart';

void main() {
  test('bag mode weigh labels', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 0,
      emp: ResultTransectionEMP(),
      signCount: 0,
      isBagOnly: true,
    );

    expect(state.weighLabel, 'ชั่งถุง');
    expect(
      state.weighSubtitle('3 ถุง', 'นน. 25.50 กก.'),
      contains('จำนวนถุง + ชั่งรวม'),
    );
    expect(
      state.weighSubtitle('3 ถุง', 'นน. 25.50 กก.'),
      isNot(contains('สแกน QR')),
    );
  });

  test('bag mode allows TES without customer PIN after photos', () {
    final emp = ResultTransectionEMP()
      ..photosComplete = true
      ..customerConfirmed = false
      ..tessign = '-';
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 2,
      emp: emp,
      signCount: 0,
      isBagOnly: true,
    );

    expect(state.customerConfirmRequired, isFalse);
    expect(state.canPin, isTrue);
    expect(state.pinSubtitle, 'ไม่บังคับ');
    expect(state.canTesSign, isTrue);
    expect(state.readyForCheckout, isFalse);
    expect(state.tesSubtitle, 'TES');
  });

  test('bag mode ready for checkout only after TES sign', () {
    final emp = ResultTransectionEMP()
      ..photosComplete = true
      ..customerConfirmed = false
      ..tessign = 'Y';
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 2,
      emp: emp,
      signCount: 1,
      isBagOnly: true,
    );

    expect(state.readyForCheckout, isTrue);
  });

  test('tank mode still requires customer PIN before TES', () {
    final emp = ResultTransectionEMP()
      ..photosComplete = true
      ..customerConfirmed = false
      ..tessign = '-';
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 2,
      emp: emp,
      signCount: 0,
      isBagOnly: false,
    );

    expect(state.customerConfirmRequired, isTrue);
    expect(state.canTesSign, isFalse);
    expect(state.readyForCheckout, isFalse);
    expect(state.tesSubtitle, 'ลูกค้าก่อน');
  });
}
