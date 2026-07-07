import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';

void main() {
  test('isBagOnly true when tankcar is N', () {
    expect(TransactionCollectionMode.isBagOnly('N'), isTrue);
    expect(TransactionCollectionMode.isBagOnly('n'), isTrue);
  });

  test('isBagOnly false for tank modes', () {
    expect(TransactionCollectionMode.isBagOnly('Y'), isFalse);
    expect(TransactionCollectionMode.isBagOnly('X'), isFalse);
    expect(TransactionCollectionMode.isBagOnly(''), isFalse);
  });

  test('isBagDetailQrcode recognizes bag labels', () {
    expect(
      TransactionCollectionMode.isBagDetailQrcode('ถุงติดเชื้อ x3'),
      isTrue,
    );
    expect(
      TransactionCollectionMode.isBagDetailQrcode('01-0000000'),
      isTrue,
    );
    expect(
      TransactionCollectionMode.isBagDetailQrcode('01-0000123'),
      isFalse,
    );
  });
}
