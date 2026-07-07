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
}
