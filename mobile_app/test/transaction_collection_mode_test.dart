import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';

void main() {
  test('isBagOnly true when tankcar is N', () {
    expect(TransactionCollectionMode.isBagOnly('N'), isTrue);
    expect(TransactionCollectionMode.isBagOnly('n'), isTrue);
    expect(TransactionCollectionMode.normalize('null'), '');
    expect(TransactionCollectionMode.isBagOnly('null'), isFalse);
  });

  test('isBagOnly false for tank modes', () {
    expect(TransactionCollectionMode.isBagOnly('Y'), isFalse);
    expect(TransactionCollectionMode.isBagOnly('X'), isFalse);
    expect(TransactionCollectionMode.isBagOnly(''), isFalse);
  });

  test('requiresDepartureTankScan only for full tank load Y', () {
    expect(TransactionCollectionMode.requiresDepartureTankScan('Y'), isTrue);
    expect(TransactionCollectionMode.requiresDepartureTankScan('N'), isFalse);
    expect(TransactionCollectionMode.requiresDepartureTankScan('X'), isFalse);
    expect(TransactionCollectionMode.requiresDepartureTankScan(''), isFalse);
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
    expect(
      TransactionCollectionMode.isBagDetailQrcode('ขยะโยน'),
      isTrue,
    );
  });

  test('bagCountFromLabel parses round labels', () {
    expect(TransactionCollectionMode.bagRoundLabel(1), 'ถุงติดเชื้อ');
    expect(TransactionCollectionMode.bagRoundLabel(3), 'ถุงติดเชื้อ x3');
    expect(TransactionCollectionMode.bagCountFromLabel('ถุงติดเชื้อ x3'), 3);
    expect(TransactionCollectionMode.bagCountFromLabel('ถุงติดเชื้อ'), 1);
    expect(TransactionCollectionMode.bagCountFromLabel('ขยะโยน'), 1);
    expect(TransactionCollectionMode.bagCountFromLabel('01-0000000'), 1);
    expect(TransactionCollectionMode.bagCountFromLabel('01-0000123'), 0);
    expect(
      TransactionCollectionMode.bagRoundDisplayLabel('ถุงติดเชื้อ x1'),
      'ถุงติดเชื้อ',
    );
    expect(
      TransactionCollectionMode.bagRoundDisplayLabel('01-0000000'),
      'ถุงติดเชื้อ',
    );
    expect(
      TransactionCollectionMode.bagRoundDisplayLabel('ถุงติดเชื้อ x3'),
      'ถุงติดเชื้อ',
    );
    expect(
      TransactionCollectionMode.bagRoundDisplayLabel('ขยะโยน'),
      'ถุงติดเชื้อ',
    );
  });
}
