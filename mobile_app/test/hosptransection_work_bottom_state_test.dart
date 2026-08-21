import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_work_bottom_state.dart';

void main() {
  test('bag mode allows photos before weigh and up to five', () {
    final emp = ResultTransectionEMP()
      ..photosComplete = false
      ..photoCount = 0
      ..photosMax = 5;
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 0,
      emp: emp,
      signCount: 0,
      isBagOnly: true,
    );

    expect(state.canPhotos, isTrue);
    expect(state.photosSubtitle, 'ถุงแดง');
    expect(state.photosSubtitle, isNot(contains('ก่อนเช็คเอาท์')));
    expect(state.photosSubtitle, isNot(contains('กระเพาะ')));
    expect(state.canTesSign, isFalse);

    emp.photosComplete = true;
    emp.photoCount = 1;
    expect(state.canPhotos, isTrue);
    expect(state.photosSubtitle, contains('1/5'));

    emp.photoCount = 5;
    expect(state.canPhotos, isFalse);
    expect(state.photosAtMax, isTrue);
  });

  test('tank mode still requires weigh before photos', () {
    final emp = ResultTransectionEMP()
      ..photosComplete = false
      ..photoCount = 0;
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 0,
      emp: emp,
      signCount: 0,
      isBagOnly: false,
    );

    expect(state.canPhotos, isFalse);
    expect(state.photosSubtitle, 'ชั่งก่อน');
  });

  test('bag mode weigh labels', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 0,
      emp: ResultTransectionEMP(),
      signCount: 0,
      isBagOnly: true,
    );

    expect(state.weighLabel, 'ชั่งถุง');
    expect(
      state.weighSubtitle('5 รายการ', 'นน. 177.50 กก.'),
      'จำนวน : 5 รายการ / นน. 177.50 กก.',
    );
    expect(
      state.weighSubtitle('5 รายการ', 'นน. 177.50 กก.'),
      isNot(contains('ชั่งได้หลายรอบ')),
    );
    expect(
      state.weighSubtitle('5 รายการ', 'นน. 177.50 กก.'),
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
    expect(state.pinSubtitle, 'ลูกค้า');
    expect(state.pinSubtitle, isNot(contains('ไม่บังคับ')));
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

  test('tank mode allows TES or customer in either order after photos', () {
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
    expect(state.canPin, isTrue);
    expect(state.canTesSign, isTrue);
    expect(state.readyForCheckout, isFalse);
    expect(state.tesSubtitle, 'TES');
    expect(state.tesSubtitle, isNot(contains('ลูกค้าก่อน')));
  });

  test('tank mode customer can still confirm after TES signed first', () {
    final emp = ResultTransectionEMP()
      ..photosComplete = true
      ..customerConfirmed = false
      ..tessign = 'Y';
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 2,
      emp: emp,
      signCount: 1,
      isBagOnly: false,
    );

    expect(state.canTesSign, isFalse);
    expect(state.canPin, isTrue);
    expect(state.readyForCheckout, isFalse);

    emp.customerConfirmed = true;
    emp.hossign = 'Y';
    expect(state.readyForCheckout, isTrue);
  });
}
