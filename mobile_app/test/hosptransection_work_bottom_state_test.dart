import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_work_bottom_state.dart';

void main() {
  test('secondary actions locked until first weigh', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 0,
      emp: ResultTransectionEMP(),
      signCount: 0,
    );

    expect(state.canWeigh, isTrue);
    expect(state.canPhotos, isFalse);
    expect(state.canPin, isFalse);
    expect(state.canTesSign, isFalse);
    expect(state.photosSubtitle, 'ชั่งก่อน');
    expect(state.pinSubtitle, 'ชั่งก่อน');
    expect(state.tesSubtitle, 'ชั่งก่อน');
  });

  test('photos unlock after weigh', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 1,
      emp: ResultTransectionEMP(),
      signCount: 0,
    );

    expect(state.canPhotos, isTrue);
    expect(state.canPin, isFalse);
    expect(state.canTesSign, isFalse);
    expect(state.photosSubtitle, 'ถัดไป');
    expect(state.pinSubtitle, 'ถ่ายรูปก่อน');
  });

  test('photos grey out after complete', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 1,
      emp: ResultTransectionEMP(photosComplete: true),
      signCount: 0,
    );

    expect(state.canPhotos, isFalse);
    expect(state.photosSubtitle, 'ครบแล้ว');
  });

  test('pin unlocks after photos', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 2,
      emp: ResultTransectionEMP(photosComplete: true),
      signCount: 0,
    );

    expect(state.canPin, isTrue);
    expect(state.canTesSign, isFalse);
    expect(state.pinSubtitle, 'ถัดไป');
    expect(state.tesSubtitle, 'PIN ก่อน');
  });

  test('tes sign unlocks after pin', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 2,
      emp: ResultTransectionEMP(
        photosComplete: true,
        customerConfirmed: true,
      ),
      signCount: 0,
    );

    expect(state.canTesSign, isTrue);
  });

  test('weigh label and subtitle copy', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 0,
      emp: ResultTransectionEMP(),
      signCount: 0,
    );

    expect(state.weighLabel, 'ชั่งน้ำหนัก');
    expect(
      state.weighSubtitle('0 ถัง', 'นน. 0.00 กก.'),
      'สแกน QR → ชั่ง → ยืนยัน · 0 ถัง / นน. 0.00 กก.',
    );
  });

  test('weigh blocked when tes signature recorded', () {
    final state = HosptransectionWorkBottomState(
      weighedTankCount: 1,
      emp: ResultTransectionEMP(tessign: 'Y'),
      signCount: 0,
    );

    expect(state.canWeigh, isFalse);
    expect(state.canTesSign, isFalse);
  });
}
