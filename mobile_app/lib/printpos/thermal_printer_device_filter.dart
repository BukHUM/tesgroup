/// Heuristic filter for bonded Bluetooth devices that look like slip/thermal printers.
///
/// Classic SPP printers usually advertise names containing printer/POS brand tokens.
/// Phones also pair watches, cars, earbuds — those must not appear on the print screen.
class ThermalPrinterDeviceFilter {
  ThermalPrinterDeviceFilter._();

  /// Name fragments typical of 58mm ESC/POS / mobile thermal printers.
  static const List<String> allowKeywords = [
    'printer',
    'thermal',
    'innerprinter',
    'inner printer',
    'bluetooth printer',
    'blue tooth printer',
    'mobile printer',
    'pos printer',
    'pos-',
    'mtp-',
    'mtp',
    'rpp',
    'xprinter',
    'goojprt',
    'munbyn',
    'rongta',
    'hprt',
    'bixolon',
    'sunmi',
    'zjiang',
    'cashino',
    'hoin',
    'sprt',
    'datecs',
    'woosim',
    'citizen',
    'epson',
    '58mm',
    'slip',
    'receipt',
    'pt-210',
    'pt210',
    'xp-p',
    'xp-',
    'qsprinter',
    'qs-',
    'jellycomb',
    'softbank',
    'print',
  ];

  /// Devices that are never slip printers (scales, wearables, cars, audio).
  static const List<String> denyKeywords = [
    'hc-05',
    'tes-group',
    'amazfit',
    'xiaomi',
    'smart band',
    'smartband',
    'mi band',
    'galaxy watch',
    'apple watch',
    'soundcore',
    'airpods',
    'earbuds',
    'earbud',
    'headset',
    'headphone',
    'buds',
    'jbl',
    'speaker',
    'mazda',
    'mycar',
    'car multimedia',
    'multimedia',
    'fitbit',
    'garmin',
    'huawei watch',
    'honor band',
    'oppo watch',
    'realme band',
    'meter+',
  ];

  static bool looksLikeSlipPrinterName(String? name) {
    final n = (name ?? '').trim().toLowerCase();
    if (n.isEmpty) {
      return false;
    }
    if (_containsAny(n, denyKeywords)) {
      return false;
    }
    return _containsAny(n, allowKeywords);
  }

  static List<T> filterByName<T>(
    Iterable<T> devices,
    String? Function(T device) nameOf,
  ) {
    return devices
        .where((d) => looksLikeSlipPrinterName(nameOf(d)))
        .toList(growable: false);
  }

  static bool _containsAny(String haystack, List<String> needles) {
    for (final needle in needles) {
      if (haystack.contains(needle)) {
        return true;
      }
    }
    return false;
  }
}
