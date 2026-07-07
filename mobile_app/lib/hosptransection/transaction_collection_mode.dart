/// Mirrors backend `TransactionCollectionMode` for bag-only hospital collection.
class TransactionCollectionMode {
  TransactionCollectionMode._();

  static const bagVirtualQrcode = '01-0000000';
  static const bagDisplayLabel = 'ถุงติดเชื้อ';

  static bool isBagOnly(String? tankcar) =>
      (tankcar ?? '').trim().toUpperCase() == 'N';

  static bool isBagDetailQrcode(String? qrcode) {
    final q = (qrcode ?? '').trim();
    return q == bagVirtualQrcode ||
        q == bagDisplayLabel ||
        q.startsWith(bagDisplayLabel);
  }
}
