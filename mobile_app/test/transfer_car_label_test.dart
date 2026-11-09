import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_yard_page.dart';

void main() {
  test('shows plate with the Thai kind label from the API', () {
    expect(
      transferCarOptionLabel({
        'car_no': 'AB-1',
        'vehicle_kind_label': 'สิบล้อ',
      }),
      'AB-1 · สิบล้อ',
    );
  });

  test('shows only the plate when the API sends no kind label', () {
    expect(
      transferCarOptionLabel({'car_no': 'AB-1', 'vehicle_kind_label': null}),
      'AB-1',
    );
    expect(transferCarOptionLabel({'car_no': 'AB-1'}), 'AB-1');
  });

  test('never shows the raw vehicle_kind code', () {
    final label = transferCarOptionLabel({
      'car_no': 'AB-1',
      'vehicle_kind': 'head_10w',
    });
    expect(label, 'AB-1');
    expect(label, isNot(contains('head_10w')));
  });
}
