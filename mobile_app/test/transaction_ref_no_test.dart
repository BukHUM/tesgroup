import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/transaction_ref_no.dart';

void main() {
  test('display prefers ref_no', () {
    expect(
      TransactionRefNo.display('TN-26060300012', '75887914'),
      'TN-26060300012',
    );
  });

  test('isStandardFormat accepts current and legacy patterns', () {
    expect(TransactionRefNo.isStandardFormat('TN-2606140002'), isTrue);
    expect(TransactionRefNo.isStandardFormat('TN-26061400002'), isTrue);
    expect(TransactionRefNo.isStandardFormat('TN-75887914'), isFalse);
  });

  test('display falls back to TN-padded id', () {
    expect(TransactionRefNo.display('', '99'), 'TN-00000099');
    expect(TransactionRefNo.display(null, '75887914'), 'TN-75887914');
  });
}
